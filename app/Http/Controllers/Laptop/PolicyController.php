<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use App\Model\Policy;
use App\Model\CategoryPolicy;
use App\Model\WarrantyBrand;
use App\Model\WarrantyCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class PolicyController extends Controller
{
    /**
     * Cache kiểm tra cấu trúc bảng để an toàn tuyệt đối dù chạy code trước hay sau khi chạy SQL ALTER TABLE
     */
    private $schemaInfo = null;

    private function getSchemaInfo()
    {
        if ($this->schemaInfo !== null) {
            return $this->schemaInfo;
        }

        $policyTable = (new Policy())->getTable();
        $catTable = (new CategoryPolicy())->getTable();

        try {
            $this->schemaInfo = [
                'policy_has_en'      => Schema::hasColumn($policyTable, 'question_en') && Schema::hasColumn($policyTable, 'answer_en'),
                'policy_has_slug_en' => Schema::hasColumn($policyTable, 'slug_en'),
                'policy_has_is_en'   => Schema::hasColumn($policyTable, 'is_en'),
                'policy_has_type'    => Schema::hasColumn($policyTable, 'type'),
                'policy_has_parent'  => Schema::hasColumn($policyTable, 'parent_id'),
                'cat_has_parent'     => Schema::hasColumn($catTable, 'parent_id'),
                'cat_has_en'         => Schema::hasColumn($catTable, 'name_en'),
                'cat_has_is_en'      => Schema::hasColumn($catTable, 'is_en'),
            ];
        } catch (\Exception $e) {
            $this->schemaInfo = [
                'policy_has_en'      => false,
                'policy_has_slug_en' => false,
                'policy_has_is_en'   => false,
                'policy_has_type'    => true,
                'policy_has_parent'  => true,
                'cat_has_parent'     => false,
                'cat_has_en'         => false,
                'cat_has_is_en'      => false,
            ];
        }

        return $this->schemaInfo;
    }

    /**
     * Xác định ngôn ngữ hiện tại từ URL (/en/faq...) hoặc query (?lang=en)
     */
    private function resolveLang(Request $request, $forceLang = null)
    {
        if ($forceLang === 'en' || $forceLang === 'vi') {
            $lang = $forceLang;
        } elseif ($request->is('en') || $request->is('en/*')) {
            $lang = 'en';
        } elseif (in_array($request->query('lang'), ['vi', 'en'], true)) {
            $lang = $request->query('lang');
        } else {
            $lang = 'vi';
        }

        app()->setLocale($lang);
        return $lang;
    }

    /**
     * Truy vấn toàn bộ Cây danh mục + Bài viết Chính sách chỉ với 2 câu SQL (Khử hoàn toàn N+1 query)
     */
    private function buildSidebarCategories($lang = 'vi', $currentPolicy = null)
    {
        $schema = $this->getSchemaInfo();

        // 1. Lấy danh sách CategoryPolicy
        $catQuery = CategoryPolicy::query();
        if ($lang === 'en' && $schema['cat_has_is_en']) {
            $hasEnCat = CategoryPolicy::where('is_en', 1)->exists();
            if ($hasEnCat) {
                $catQuery->where(function ($q) use ($currentPolicy) {
                    $q->where('is_en', 1);
                    if ($currentPolicy && !empty($currentPolicy->category_id)) {
                        $q->orWhere('id', $currentPolicy->category_id);
                    }
                });
            }
        }
        $allCategories = $catQuery->orderBy('position', 'asc')->orderBy('id', 'asc')->get();

        // 2. Lấy toàn bộ bài viết Policy đang active
        $policyQuery = Policy::query();
        if ($lang !== 'vi') {
            $policyQuery->withTranslation($lang);
        }
        if ($schema['policy_has_type']) {
            $policyQuery->where('type', 'active');
        }

        // Nếu đã có bài bật is_en = 1 thì lọc chuẩn cho trang EN; nếu chưa có bài nào thì tự fallback bài active
        $filterStrictEnPolicies = false;
        if ($lang === 'en' && $schema['policy_has_is_en']) {
            $activeEnCheck = Policy::query();
            if ($schema['policy_has_type']) {
                $activeEnCheck->where('type', 'active');
            }
            $filterStrictEnPolicies = $activeEnCheck->where('is_en', 1)->exists();
        }

        if ($filterStrictEnPolicies) {
            $policyQuery->where(function ($q) use ($currentPolicy) {
                $q->where('is_en', 1);
                if ($currentPolicy) {
                    $q->orWhere('id', $currentPolicy->id);
                    if (!empty($currentPolicy->parent_id)) {
                        $q->orWhere('id', $currentPolicy->parent_id);
                    }
                }
            });
        }

        $allPolicies = $policyQuery->orderBy('position', 'asc')->orderBy('id', 'asc')->get();

        // 3. Gom bài viết con (parent_id > 0) vào bài viết cha ($policy->child)
        $topPolicies = collect();
        if ($schema['policy_has_parent']) {
            $childrenByParentPolicy = $allPolicies->filter(function ($p) {
                return !empty($p->parent_id) && (int) $p->parent_id > 0;
            })->groupBy('parent_id');

            $topPolicies = $allPolicies->filter(function ($p) {
                return empty($p->parent_id) || (int) $p->parent_id === 0;
            })->values();

            foreach ($topPolicies as $tp) {
                $tp->setRelation('child', $childrenByParentPolicy->get($tp->id, collect())->values());
            }
        } else {
            $topPolicies = $allPolicies;
            foreach ($topPolicies as $tp) {
                $tp->setRelation('child', collect());
            }
        }

        // 4. Gắn bài viết vào từng Danh mục ($category->policies)
        $policiesByCat = $topPolicies->groupBy('category_id');
        foreach ($allCategories as $cat) {
            $cat->setRelation('policies', $policiesByCat->get($cat->id, collect())->values());
        }

        // 5. Tổ chức Cây danh mục 2 cấp (Danh mục gốc -> childCategories)
        if ($schema['cat_has_parent']) {
            $catById = $allCategories->keyBy('id');
            $rootCategories = collect();
            $subCatsByParent = collect();

            foreach ($allCategories as $cat) {
                $pid = (int) ($cat->parent_id ?? 0);
                if ($pid > 0 && $catById->has($pid)) {
                    if (!$subCatsByParent->has($pid)) {
                        $subCatsByParent->put($pid, collect());
                    }
                    $subCatsByParent->get($pid)->push($cat);
                } else {
                    $rootCategories->push($cat);
                }
            }

            foreach ($rootCategories as $root) {
                $subList = $subCatsByParent->get($root->id, collect())->filter(function ($sub) use ($lang, $schema) {
                    $subLink = ($lang === 'en' && $schema['cat_has_en'] && !empty($sub->link_en))
                        ? $sub->link_en
                        : ($lang === 'vi' ? $sub->link : null);
                    return !empty($subLink) || ($sub->policies && $sub->policies->count() > 0);
                })->values();

                $root->setRelation('childCategories', $subList);
            }

            return $rootCategories->values();
        }

        foreach ($allCategories as $cat) {
            $cat->setRelation('childCategories', collect());
        }

        return $allCategories->values();
    }

    /**
     * Chọn bài viết mặc định hợp lệ đầu tiên khi vào trang gốc
     */
    private function pickDefaultPolicy($categories, $lang = 'vi')
    {
        foreach ($categories as $cat) {
            if (!empty($cat->link) && $lang === 'vi') {
                continue;
            }
            if ($cat->policies && $cat->policies->count() > 0) {
                $first = $cat->policies->first();
                if ($first->child && $first->child->count() > 0 && empty(trim(strip_tags($first->answer ?? '')))) {
                    return $first->child->first();
                }
                return $first;
            }
            if ($cat->childCategories && $cat->childCategories->count() > 0) {
                foreach ($cat->childCategories as $subCat) {
                    if ($subCat->policies && $subCat->policies->count() > 0) {
                        return $subCat->policies->first();
                    }
                }
            }
        }

        $schema = $this->getSchemaInfo();
        $fallbackQuery = Policy::query();
        if ($lang !== 'vi') {
            $fallbackQuery->withTranslation($lang);
        }
        if ($schema['policy_has_type']) {
            $fallbackQuery->where('type', 'active');
        }
        if ($lang === 'en' && $schema['policy_has_is_en']) {
            $enFirst = (clone $fallbackQuery)->where('is_en', 1)->orderBy('position', 'asc')->first();
            if ($enFirst) {
                return $enFirst;
            }
        }

        return $fallbackQuery->orderBy('position', 'asc')->orderBy('id', 'asc')->first() ?: Policy::first();
    }

    public function index(Request $request)
    {
        return $this->renderIndexPage($request, null);
    }

    public function indexEn(Request $request)
    {
        return $this->renderIndexPage($request, 'en');
    }

    private function renderIndexPage(Request $request, $forceLang = null)
    {
        $lang = $this->resolveLang($request, $forceLang);
        $categories = $this->buildSidebarCategories($lang, null);
        $this_policy = $this->pickDefaultPolicy($categories, $lang);
        $slug = '';

        return view('laptop.policy.index', compact('categories', 'this_policy', 'slug', 'lang'));
    }

    public function show(Request $request, $slug)
    {
        return $this->renderShowPage($request, $slug, null);
    }

    public function showEn(Request $request, $slug)
    {
        return $this->renderShowPage($request, $slug, 'en');
    }

    private function renderShowPage(Request $request, $slug, $forceLang = null)
    {
        $lang = $this->resolveLang($request, $forceLang);
        $schema = $this->getSchemaInfo();

        $policyQuery = Policy::query();
        if ($lang !== 'vi') {
            $policyQuery->withTranslation($lang);
        }
        if ($schema['policy_has_slug_en']) {
            $policyQuery->where(function ($q) use ($slug) {
                $q->where('slug', $slug)
                  ->orWhere('slug_en', $slug);
            });
        } else {
            $policyQuery->where('slug', $slug);
        }

        $this_policy = $policyQuery->first();

        // Hỗ trợ tìm theo slug tiếng Anh trong bảng mới entity_translations
        if (!$this_policy && Schema::hasTable('entity_translations')) {
            $etId = \Illuminate\Support\Facades\DB::table('entity_translations')
                ->where('entity_type', 'policy')
                ->where('field', 'slug')
                ->where('value', $slug)
                ->value('entity_id');
            if ($etId) {
                $qEt = Policy::query();
                if ($lang !== 'vi') {
                    $qEt->withTranslation($lang);
                }
                $this_policy = $qEt->find($etId);
                if ($this_policy && $forceLang === null && !$request->has('lang')) {
                    $lang = $this->resolveLang($request, 'en');
                    if ($lang !== 'vi') {
                        $this_policy->load(['entityTranslations' => function ($q) use ($lang) {
                            $q->where('locale', $lang);
                        }]);
                    }
                }
            }
        }

        if (!$this_policy) {
            abort(404);
        }

        if ($forceLang === null && !$request->has('lang') && $schema['policy_has_slug_en']) {
            if (!empty($this_policy->slug_en) && $this_policy->slug_en === $slug && $this_policy->slug !== $slug) {
                $lang = $this->resolveLang($request, 'en');
            }
        }

        $categories = $this->buildSidebarCategories($lang, $this_policy);

        if ($this_policy->slug === 'dai-tiec-build-pc-rinh-tron-goc-may') {
            return view('laptop.policy.buildpc', compact('categories', 'this_policy', 'slug', 'lang'));
        } elseif ($this_policy->slug === 'giam-gia-mua-tuu-truong-tro-gia-toan-dien-ngap-tran-uu-dai-2026') {
            return view('laptop.policy.backtoschool', compact('categories', 'this_policy', 'slug', 'lang'));
        }

        return view('laptop.policy.index', compact('categories', 'this_policy', 'slug', 'lang'));
    }

    public function brandPolicy($slug, $brand, Request $request)
    {
        $lang = $this->resolveLang($request, null);
        $this_brand = WarrantyBrand::where('slug', $brand)->first();

        if (!$this_brand) {
            $meta = [
                'title'       => 'Tra cứu trung tâm bảo hành - Thanh Hương Technology',
                'description' => 'Thông tin trung tâm bảo hành chính hãng tại Thanh Hương Technology.',
                'image'       => '/templates/laptopre/assets/images/trang-chu/bao-hanh.jpg',
            ];
            return view('laptop.warranty.empty', compact('meta', 'slug'));
        }

        $categories = $this->buildSidebarCategories($lang, null);

        $centers = WarrantyCenter::where('warranty_brand_id', $this_brand->id)
            ->when($request->city, function ($q) use ($request) {
                return $q->where('city', 'LIKE', '%' . $request->city . '%');
            })
            ->when($request->keyword, function ($q) use ($request) {
                return $q->where('address', 'LIKE', '%' . $request->keyword . '%');
            })
            ->orderBy('city', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString();

        $allCenters = WarrantyCenter::where('warranty_brand_id', $this_brand->id)
            ->orderBy('city', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $cities = WarrantyCenter::where('warranty_brand_id', $this_brand->id)
            ->whereNotNull('city')
            ->where('city', '<>', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $allBrands = WarrantyBrand::orderBy('name', 'asc')->get();

        $meta = [
            'title'       => ($lang === 'en')
                ? ($this_brand->name . ' Official Warranty & Service Centers - Thanh Huong Technology')
                : ('Chính sách bảo hành và đổi trả của ' . $this_brand->name),
            'description' => ($lang === 'en')
                ? ('Official warranty policy and authorized service centers for ' . $this_brand->name . ' at Thanh Huong Technology.')
                : ('Chính sách bảo hành và đổi trả của ' . $this_brand->name . ' tại Thanh Hương Technology.'),
            'image'       => '/templates/laptopre/assets/images/trang-chu/bao-hanh.jpg',
        ];

        return view('laptop.policy.brand', compact(
            'this_brand', 'allCenters', 'cities', 'allBrands', 'meta', 'categories', 'centers', 'lang'
        ));
    }

    public function create() {}
    public function store(Request $request) {}
    public function edit($id) {}
    public function update(Request $request, $id) {}
    public function destroy($id) {}
}