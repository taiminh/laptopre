<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Policy;
use App\Model\CategoryPolicy;
use App\Support\ResponsiveImageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Auth;

class PolicyController extends Controller
{
    /**
     * Làm sạch & chuẩn hoá mã HTML (Word/CKEditor/AI) về chuẩn Apple HIG thống nhất.
     * Vẫn giữ nguyên khối <style>, class component (.th-*, SVG, card...)
     */
    private function cleanAiHtml($html)
    {
        return \App\Support\AppleProseNormalizer::normalize($html);
    }

    /**
     * Sắp xếp danh mục theo cây phân cấp Cha -> Con (2 cấp)
     */
    private function getCategoryTree()
    {
        $all = CategoryPolicy::orderBy('position', 'asc')->orderBy('id', 'asc')->get();
        $parents =$all->where('parent_id', 0);
        $childrenByParent =$all->where('parent_id', '>', 0)->groupBy('parent_id');

        $tree = collect();$usedIds = [];

        foreach ($parents as $parent) {$parent->tree_level = 0;
            $tree->push($parent);
            $usedIds[] =$parent->id;

            if ($childrenByParent->has($parent->id)) {
                foreach ($childrenByParent->get($parent->id) as $child) {$child->tree_level = 1;
                    $child->parent_name =$parent->name;
                    $tree->push($child);
                    $usedIds[] =$child->id;
                }
            }
        }

        foreach ($all as$item) {
            if (!in_array($item->id, $usedIds)) {$item->tree_level = 0;
                $tree->push($item);
            }
        }

        return $tree;
    }

    public function index()
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'));
        }

        $policies = Policy::orderBy('id', 'desc')->get();$categories = $this->getCategoryTree();$categoryMap = CategoryPolicy::all()->keyBy('id');

        return view('admin.policy.index', compact('policies', 'categories', 'categoryMap'));
    }

    public function create()
    {
        $categories = $this->getCategoryTree();$policies = Policy::orderBy('id', 'desc')->get();
        return view('admin.policy.add', compact('categories', 'policies'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'question' => 'required',
            'answer'   => 'required'
        ], [
            'question.required' => 'Bạn cần nhập câu hỏi (Tiếng Việt)',
            'answer.required'   => 'Bạn cần nhập nội dung câu trả lời (Tiếng Việt)',
        ]);

        $slug =$request->filled('slug') ? trim($request->slug) : Str::slug($request->question);

        $slugEn = null;
        if ($request->filled('slug_en')) {
            $slugEn = trim($request->slug_en);
        } elseif ($request->filled('question_en')) {
            $slugEn = Str::slug($request->question_en);
        }

        $iconPath = null;
        if ($request->hasFile('icon')) {
            $iconPath = app(\App\Services\ImageUploadService::class)->storeUploaded($request->file('icon'), 'picture', [
                'profile' => 'logo',
                'prefix'  => 'policy',
                'max_kb'  => 200,
            ]);
        }
        $imageMobilePath = null;
        if ($request->hasFile('image_mobile')) {
            $imageMobilePath = app(\App\Services\ImageUploadService::class)->storeUploaded($request->file('image_mobile'), 'picture', [
                'profile' => 'banner',
                'prefix'  => 'policy-mobile-cover',
                'max_kb'  => 200,
            ]);
        }
        $hasEnContent = false;
        if ($request->filled('question_en')) {
            $hasEnContent = true;
        } elseif ($request->filled('answer_en')) {
            $hasEnContent = true;
        }

        $policy = new Policy();
        $policy->question    =$request->question;
        $policy->question_en =$request->question_en;
        $policy->slug        =$slug;
        $policy->slug_en     =$slugEn;
        $policy->position    =$request->position;
        $policy->answer      = $this->cleanAiHtml($request->answer);
        $policy->answer_en   =$this->cleanAiHtml($request->answer_en);$policy->type        = $request->input('type', 'active');$policy->is_en       = (int) $request->input('is_en', ($hasEnContent ? 1 : 0));
        $policy->icon        =$iconPath;
        $policy->image_mobile =$imageMobilePath;
        $policy->mobile_images_map = $this->processPolicyMobileImagesMap($request, []);
        $policy->summary     =$request->summary;
        $policy->summary_en  =$request->summary_en;
        $policy->font_awesome =$request->font_awesome;
        $policy->home        = (int)$request->input('home', 0);
        $policy->category_id =$request->category_id;
        $policy->parent_id   = (int) $request->input('parent_id', 0);$policy->save();
        $this->syncPolicyEntityTranslations($policy);

        return redirect(route('admin.policy.index'))->with('status', 'Thêm điều khoản thành công');
    }

    public function show($id)
    {
        //
    }

    public function edit($id)
    {
        $policy = Policy::findOrFail($id);
        $policies = Policy::where('id', '!=',$id)->orderBy('id', 'desc')->get();
        $categories =$this->getCategoryTree();
        $desktopImages = ResponsiveImageHelper::extractImageUrls($policy->answer);
        $mobileImagesMap = $policy->getMobileImagesMapArray();
        return view('admin.policy.edit', compact('policy', 'categories', 'policies', 'desktopImages', 'mobileImagesMap'));
    }

    public function update(Request $request,$id)
    {
        $policy = Policy::findOrFail($id);

        $request->validate([
            'question' => 'required',
            'answer'   => 'required'
        ], [
            'question.required' => 'Bạn cần nhập câu hỏi (Tiếng Việt)',
            'answer.required'   => 'Bạn cần nhập nội dung câu trả lời (Tiếng Việt)',
        ]);

        $slug =$request->filled('slug') ? trim($request->slug) : Str::slug($request->question);

        $slugEn =$policy->slug_en;
        if ($request->filled('slug_en')) {
            $slugEn = trim($request->slug_en);
        } elseif ($request->filled('question_en')) {
            $slugEn = Str::slug($request->question_en);
        } elseif (!$request->filled('question_en')) {$slugEn = null;
        }

        $iconPath = $policy->icon;
        $imageService = app(\App\Services\ImageUploadService::class);
        if ($request->hasFile('icon')) {
            $imageService->deleteIfLocal($policy->icon);
            $iconPath = $imageService->storeUploaded($request->file('icon'), 'picture', [
                'profile' => 'logo',
                'prefix'  => 'policy',
                'max_kb'  => 200,
            ]);
        }

        $imageMobilePath = $policy->image_mobile;
        if ($request->boolean('remove_image_mobile') && !empty($imageMobilePath)) {
            $imageService->deleteIfLocal($imageMobilePath);
            $imageMobilePath = null;
        }
        if ($request->hasFile('image_mobile')) {
            if (!empty($imageMobilePath)) {
                $imageService->deleteIfLocal($imageMobilePath);
            }
            $imageMobilePath = $imageService->storeUploaded($request->file('image_mobile'), 'picture', [
                'profile' => 'banner',
                'prefix'  => 'policy-mobile-cover',
                'max_kb'  => 200,
            ]);
        }

        $existingMap = method_exists($policy, 'getMobileImagesMapArray') ? $policy->getMobileImagesMapArray() : [];
        $updatedMap = $this->processPolicyMobileImagesMap($request, $existingMap);

        $policy->question     =$request->question;
        $policy->question_en  =$request->question_en;
        $policy->slug         =$slug;
        $policy->slug_en      =$slugEn;
        $policy->position     =$request->position;
        $policy->answer       =$this->cleanAiHtml($request->answer);$policy->answer_en    = $this->cleanAiHtml($request->answer_en);
        $policy->type         =$request->input('type', 'active');
        $policy->is_en        = (int)$request->input('is_en', 0);
        $policy->icon         =$iconPath;
        $policy->image_mobile =$imageMobilePath;
        $policy->mobile_images_map = !empty($updatedMap) ? $updatedMap : null;
        $policy->summary      =$request->summary;
        $policy->summary_en   =$request->summary_en;
        $policy->font_awesome =$request->font_awesome;
        $policy->home         = (int)$request->input('home', 0);
        $policy->category_id  =$request->category_id;
        $policy->parent_id    = (int) $request->input('parent_id', 0);$policy->save();
        $this->syncPolicyEntityTranslations($policy);
        Cache::forget('detail_policy_row_' . $policy->id . '_vi');
        Cache::forget('detail_policy_row_' . $policy->id . '_en');

        return redirect(route('admin.policy.index'))
            ->with('status', 'Cập nhật câu hỏi thành công')
            ->with('success', 'Cập nhật câu hỏi thành công');
    }

    public function destroy($id)
    {
        $policy = Policy::findOrFail($id);

        if (method_exists($policy, 'products') && $policy->products &&$policy->products->count()) {
            foreach ($policy->products as $product) {$product->delete();
            }
        }

        $policy->delete();

        return redirect(route('admin.policy.index'))
            ->with('status', 'Xóa câu hỏi thành công')
            ->with('success', 'Xóa câu hỏi thành công');
    }

    /**
     * NÚT BẤM TỰ ĐỘNG GENERATE BÀI VIẾT TIẾNG ANH TỪ BẢN TIẾNG VIỆT (KHÔNG CẦN CRON)
     * Bảo toàn 100% thẻ <style>, cấu trúc khung HTML, class, bảng biểu và hình ảnh.
     */
    public function translateAi(Request $request,$id)
    {
        $policy = Policy::findOrFail($id);

        // Ưu tiên lấy nội dung đang gõ trên màn hình Edit (nếu gọi từ trang danh sách Index thì lấy từ DB)
        $viTitle   = trim((string) $request->input('question',$policy->question));
        $viSummary = trim((string)$request->input('summary', $policy->summary));$viHtml    = trim((string) $request->input('answer',$policy->answer));

        if ($viTitle === '' &&$viHtml === '') {
            return response()->json([
                'success' => false,
                'message' => 'Bài viết Tiếng Việt đang trống, không có nội dung để dịch!'
            ], 422);
        }

        $apiKey = env('GEMINI_API_KEY');
        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Chưa cấu hình GEMINI_API_KEY trong file .env!'
            ], 500);
        }

        try {
            // 1. Dịch Tiêu đề + Tóm tắt ngắn gọn trong 1 lần gọi nhẹ
            $metaPrompt = "You are a professional Vietnamese-to-English e-commerce translator for Thanh Huong Technology (laptopre.vn).\n"
                . "Translate the following Vietnamese FAQ/Policy title and short summary into natural, professional English.\n"
                . "Return STRICTLY a valid JSON object with keys \"title_en\" and \"summary_en\" (no markdown fences, no extra text).\n\n"
                . "Vietnamese Title: " . $viTitle . "\n"
                . "Vietnamese Summary: " . $viSummary;

            $metaRaw = $this->callGeminiApi($apiKey, $metaPrompt);$metaClean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($metaRaw));
            $metaJson = json_decode($metaClean, true);

            $enTitle   = !empty($metaJson['title_en']) ? trim($metaJson['title_en']) : trim(strip_tags($metaClean));
            $enSummary = isset($metaJson['summary_en']) ? trim($metaJson['summary_en']) : '';$enSlug    = Str::slug($enTitle ?: $viTitle);

            // 2. Dịch toàn bộ mã HTML câu trả lời (Giữ nguyên 100% <style>, class, id, img, table, KHÔNG dùng <h1>)
            $viHtml = $this->cleanAiHtml($viHtml);
            $enHtml = '';
            if ($viHtml !== '') {$htmlPrompt = "You are a senior front-end localization specialist for Thanh Huong Technology (laptopre.vn).\n"
                    . "Translate all human-readable Vietnamese text inside the HTML below into natural, clear, professional English for foreign customers in Vietnam.\n\n"
                    . "STRICT RULES:\n"
                    . "1. PRESERVE 100% of all <style>...</style> blocks, HTML tags, DOM hierarchy, CSS classes, inline styles, SVGs, FontAwesome icons, <table> layouts, <img> tags (keep exact src attributes), and <a> href URLs — EXCEPT NEVER output any <h1>...</h1> tags (use <h2> or <h3> instead).\n"
                    . "2. Keep company/brand names (Thanh Hương Technology, Laptopre.vn), phone numbers, bank account numbers, emails, and street numbers accurate.\n"
                    . "3. Output ONLY the raw translated HTML code. Do NOT wrap in ```html code fences and do NOT add explanations.\n\n"
                    . "SOURCE VIETNAMESE HTML:\n" . $viHtml;

                $rawTranslatedHtml = $this->callGeminiApi($apiKey, $htmlPrompt);
                $enHtml = $this->cleanAiHtml($rawTranslatedHtml);
            }

            // Lưu đồng bộ cả cột *_en trên bảng policies VÀ bảng chuẩn mới entity_translations
            $policy->answer      = $viHtml;
            $policy->question_en = $enTitle;
            $policy->slug_en     = $enSlug;
            if ($viSummary !== '') {
                $policy->summary_en = $enSummary;
            }
            $policy->answer_en   = $enHtml;
            $policy->is_en       = 1;
            $policy->save();

            $srcHash = hash('sha256', json_encode([
                'question' => $viTitle,
                'summary'  => $viSummary,
                'answer'   => $viHtml,
            ], JSON_UNESCAPED_UNICODE));
            foreach (['question' => $enTitle, 'slug' => $enSlug, 'summary' => $enSummary, 'answer' => $enHtml] as $f => $val) {
                if (trim((string) $val) === '') continue;
                \App\Model\EntityTranslation::updateOrCreate(
                    ['entity_type' => 'policy', 'entity_id' => $policy->id, 'locale' => 'en', 'field' => $f],
                    ['value' => $val, 'source_hash' => $srcHash, 'translated_at' => now()]
                );
            }

            return response()->json([
                'success'     => true,
                'question_en' => $enTitle,
                'slug_en'     => $enSlug,
                'summary_en'  => $enSummary,
                'answer_en'   => $enHtml,
                'is_en'       => 1,
                'message'     => 'Đã tự động tạo & lưu bài viết Tiếng Anh chuẩn format Tiếng Việt (Đã bật hiển thị EN)!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi dịch tự động AI: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Gọi Gemini API với cơ chế tự thử model dự phòng nếu model chính quá tải (503) hoặc đổi tên (404)
     */
    private function callGeminiApi($apiKey, $prompt)
    {
        $models = ['gemini-3.5-flash', 'gemini-2.0-flash'];
        $lastError = 'Không xác định';

        foreach ($models as $model) {
            $endpoint = "https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash-lite:generateContent?key={$apiKey}";

            $response = Http::withOptions(['verify' => false])
                ->timeout(120)
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature'     => 0.2,
                        'maxOutputTokens' => 8192,
                    ]
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                if (trim($text) !== '') {
                    return $text;
                }
                $lastError = 'AI trả về rỗng (' . ($data['candidates'][0]['finishReason'] ?? 'UNKNOWN') . ')';
            } else {
                $errJson = $response->json();
                $lastError = ($errJson['error']['message'] ?? ('HTTP ' . $response->status())) . " [{$model}]";
                // Nếu lỗi 404 hoặc 503 quá tải thì tự động chuyển sang model tiếp theo trong mảng
                if (!in_array($response->status(), [404, 429, 500, 503])) {
                    break;
                }
            }
        }

        throw new \Exception($lastError);
    }

    // =========================================================================
    // CÁC HÀM QUẢN LÝ DANH MỤC CHÍNH SÁCH (GIỮ NGUYÊN 100%)
    // =========================================================================
    public function getAdd()
    {
        $parentCategories = CategoryPolicy::where('parent_id', 0)
            ->orderBy('position', 'asc')
            ->get();

        return view('admin.policy.getAdd', compact('parentCategories'));
    }

    public function postAdd(Request $request)
    {
        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => 'Bạn cần nhập tên danh mục (Tiếng Việt)'
        ]);

        $category = new CategoryPolicy();
        $category->parent_id = (int) $request->input('parent_id', 0);
        $category->name      = $request->name;
        $category->name_en   = $request->name_en;
        $category->slug      = $request->filled('slug') ? trim($request->slug) : Str::slug($request->name);
        $category->slug_en   = $request->filled('slug_en')
            ? trim($request->slug_en)
            : ($request->filled('name_en') ? Str::slug($request->name_en) : null);
        $category->position  = (int) $request->input('position', 0);
        $category->is_en     = (int) $request->input('is_en', 1);
        $category->link      = $request->link;
        $category->link_en   = $request->link_en;
        $category->save();

        return redirect(route('admin.policy.index'))->with('status', 'Thêm danh mục thành công');
    }

    public function getEdit($id)
    {
        $category = CategoryPolicy::findOrFail($id);
        $parentCategories = CategoryPolicy::where('parent_id', 0)
            ->where('id', '!=', $id)
            ->orderBy('position', 'asc')
            ->get();

        return view('admin.policy.getEdit', compact('category', 'parentCategories'));
    }

    public function postEdit(Request $request, $id)
    {
        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => 'Bạn cần nhập tên danh mục (Tiếng Việt)'
        ]);

        $category = CategoryPolicy::findOrFail($id);
        $category->parent_id = (int) $request->input('parent_id', 0);
        $category->name      = $request->name;
        $category->name_en   = $request->name_en;
        $category->slug      = $request->filled('slug') ? trim($request->slug) : Str::slug($request->name);
        $category->slug_en   = $request->filled('slug_en')
            ? trim($request->slug_en)
            : ($request->filled('name_en') ? Str::slug($request->name_en) : null);
        $category->position  = (int) $request->input('position', 0);
        $category->is_en     = (int) $request->input('is_en', 1);
        $category->link      = $request->link;
        $category->link_en   = $request->link_en;
        $category->save();

        return redirect(route('admin.policy.index'))->with('status', 'Sửa danh mục thành công');
    }

    private function processPolicyMobileImagesMap(Request $request, array $existingMap = [])
    {
        $map = [];
        foreach ($existingMap as $k => $v) {
            $nk = ResponsiveImageHelper::normalizeImgKey($k);
            $nv = trim((string) $v);
            if ($nk !== '' && $nv !== '') {
                $map[$nk] = $nv;
            }
        }

        $desktopKeys = (array) $request->input('mobile_img_desktop', []);
        $manualUrls  = (array) $request->input('mobile_img_url', []);
        $removeFlags = (array) $request->input('mobile_img_remove', []);
        $uploadedFiles = (array) $request->file('mobile_img_file', []);
        $imageService = app(\App\Services\ImageUploadService::class);

        foreach ($desktopKeys as $idx => $desktopUrl) {
            $normKey = ResponsiveImageHelper::normalizeImgKey($desktopUrl);
            if ($normKey === '') {
                continue;
            }

            if (!empty($removeFlags[$idx])) {
                if (!empty($map[$normKey])) {
                    $imageService->deleteIfLocal($map[$normKey]);
                }
                unset($map[$normKey]);
                continue;
            }

            if (isset($uploadedFiles[$idx]) && $uploadedFiles[$idx] && $uploadedFiles[$idx]->isValid()) {
                if (!empty($map[$normKey])) {
                    $imageService->deleteIfLocal($map[$normKey]);
                }
                $map[$normKey] = $imageService->storeUploaded($uploadedFiles[$idx], 'picture', [
                    'profile'            => 'banner',
                    'prefix'             => 'policy-mob-' . $idx,
                    'max_kb'             => 200,
                    'with_upload_prefix' => true,
                ]);
            } elseif (array_key_exists($idx, $manualUrls)) {
                $urlVal = trim((string) $manualUrls[$idx]);
                if ($urlVal !== '') {
                    $map[$normKey] = $urlVal;
                }
            }
        }

        return $map;
    }

    private function syncPolicyEntityTranslations(Policy $policy)
    {
        try {
            $srcHash = hash('sha256', json_encode([
                'question' => trim((string) ($policy->question ?? '')),
                'summary'  => trim((string) ($policy->summary ?? '')),
                'answer'   => trim((string) ($policy->answer ?? '')),
            ], JSON_UNESCAPED_UNICODE));
            $map = [
                'question' => $policy->question_en ?? null,
                'slug'     => $policy->slug_en ?? null,
                'summary'  => $policy->summary_en ?? null,
                'answer'   => $policy->answer_en ?? null,
            ];
            foreach ($map as $field => $val) {
                if ($val === null || trim((string) $val) === '') continue;
                \App\Model\EntityTranslation::updateOrCreate(
                    ['entity_type' => 'policy', 'entity_id' => $policy->id, 'locale' => 'en', 'field' => $field],
                    ['value' => $val, 'source_hash' => $srcHash, 'translated_at' => now()]
                );
            }
        } catch (\Throwable $e) {
        }
    }

    public function delete($id)
    {
        $category = CategoryPolicy::findOrFail($id);
        CategoryPolicy::where('parent_id', $id)->update(['parent_id' => 0]);
        $category->delete();

        return redirect(route('admin.policy.index'))->with('status', 'Xóa danh mục thành công');
    }
}