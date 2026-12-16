<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Product;
use App\Services\ImageUploadService;
use App\Support\HomeDealsStore;
use Illuminate\Http\Request;

class HomeDealController extends Controller
{
    /**
     * Quản lý Deal Hot / Flash Sale / Banner đôi / Mua Online / Poster Chiến dịch Trang chủ.
     */
    public function index()
    {
        $config = HomeDealsStore::allRaw();
        $defaults = HomeDealsStore::defaults();
        $pickedIds = HomeDealsStore::collectAllPickedIds($config);

        $pickedProductsMap = [];
        if (!empty($pickedIds)) {
            $prods = Product::with(['color' => function ($cq) {
                    $cq->where('active', 1)->select('id', 'product_id', 'active')
                        ->with(['config' => function ($cfq) {
                            $cfq->where('active', 1)
                                ->select('id', 'color_id', 'price', 'price_promotion', 'sl_inventory');
                        }]);
                }])
                ->whereIn('id', $pickedIds)
                ->get(['id', 'name', 'slug', 'type', 'picture', 'resize_picture', 'flash_sale', 'active', 'status']);

            foreach ($prods as $p) {
                $pickedProductsMap[(int) $p->id] = $this->formatPickerProduct($p);
            }
        }

        return view('admin.home_deals.index', compact('config', 'defaults', 'pickedProductsMap'));
    }

    /**
     * AJAX tìm nhanh sản phẩm theo ID, tên hoặc ngành hàng để pick vào Deal Stage / Poster.
     */
    public function searchProducts(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $type = trim((string) $request->input('type', ''));

        $query = Product::with(['color' => function ($cq) {
                $cq->where('active', 1)->select('id', 'product_id', 'active')
                    ->with(['config' => function ($cfq) {
                        $cfq->where('active', 1)
                            ->select('id', 'color_id', 'price', 'price_promotion', 'sl_inventory');
                    }]);
            }])
            ->where('active', 1)
            ->select('id', 'name', 'slug', 'type', 'picture', 'resize_picture', 'flash_sale', 'active', 'status');

        if ($type !== '' && $type !== 'all') {
            $query->where('type', $type);
        }

        if ($q !== '') {
            if (ctype_digit($q)) {
                $numId = (int) $q;
                $query->where(function ($sub) use ($numId, $q) {
                    $sub->where('id', $numId)->orWhere('name', 'like', '%' . $q . '%');
                });
            } else {
                $query->where('name', 'like', '%' . $q . '%');
            }
        } else {
            $query->orderBy('flash_sale', 'desc')->orderBy('status', 'desc');
        }

        $rows = $query->orderByRaw('status = 1 DESC')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        $items = [];
        foreach ($rows as $p) {
            $items[] = $this->formatPickerProduct($p);
        }

        return response()->json(['items' => $items]);
    }

    /**
     * Lưu toàn bộ cấu hình Deal Hot, Banner đôi, Mua Online và Poster Chiến dịch.
     */
    public function save(Request $request)
    {
        $defaults = HomeDealsStore::defaults();
        $uploader = app(ImageUploadService::class);
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];

        $handleUpload = function ($fileKey, $prefix, $fallbackUrl) use ($request, $uploader, $allowedExt) {
            if ($request->hasFile($fileKey)) {
                $file = $request->file($fileKey);
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
                    if (in_array($ext, $allowedExt, true)) {
                        $stored = $uploader->storeUploaded($file, 'flashsale', [
                            'profile'            => 'banner',
                            'prefix'             => $prefix,
                            'with_upload_prefix' => true,
                        ]);
                        if ($stored) {
                            return $stored;
                        }
                    }
                }
            }
            return $fallbackUrl;
        };

        // 1. Deal Stage
        $dsIn = (array) $request->input('deal_stage', []);
        $headerBanner = HomeDealsStore::normalizeImg($dsIn['header_banner'] ?? '', $defaults['deal_stage']['header_banner']);
        if (!empty($dsIn['use_default_banner'])) {
            $headerBanner = $defaults['deal_stage']['header_banner'];
        }
        $headerBanner = $handleUpload('deal_stage_banner_file', 'deal-stage', $headerBanner);

        $tabsOut = [];
        $allDealPickedIds = [];
        $defTabs = $defaults['deal_stage']['tabs'];
        foreach ((array) ($dsIn['tabs'] ?? []) as $idx => $tabIn) {
            if (!is_array($tabIn)) {
                continue;
            }
            $defTab = $defTabs[$idx] ?? $defTabs[0];
            $pIds = HomeDealsStore::cleanIntIds($tabIn['product_ids'] ?? '');
            foreach ($pIds as $pid) {
                $allDealPickedIds[$pid] = true;
            }
            $tabsOut[] = [
                'key'         => trim((string) ($tabIn['key'] ?? $defTab['key'])),
                'label_vi'    => trim((string) ($tabIn['label_vi'] ?? $defTab['label_vi'])) ?: $defTab['label_vi'],
                'label_en'    => trim((string) ($tabIn['label_en'] ?? $defTab['label_en'])) ?: $defTab['label_en'],
                'url'         => HomeDealsStore::normalizeUrl($tabIn['url'] ?? '', $defTab['url']),
                'product_ids' => $pIds,
                'auto_fill'   => !empty($tabIn['auto_fill']),
            ];
        }

        // 2. Duo Banners
        $duoIn = (array) $request->input('duo_banners', []);
        $duoItems = [];
        $defDuo = $defaults['duo_banners']['items'];
        foreach ((array) ($duoIn['items'] ?? []) as $idx => $dIn) {
            if (!is_array($dIn)) {
                continue;
            }
            $defD = $defDuo[$idx] ?? $defDuo[0];
            $dImg = HomeDealsStore::normalizeImg($dIn['image'] ?? '', $defD['image']);
            if (!empty($dIn['use_default_img'])) {
                $dImg = $defD['image'];
            }
            $dImg = $handleUpload('duo_files.' . $idx, 'duo-' . ($idx + 1), $dImg);
            $duoItems[] = [
                'key'      => trim((string) ($dIn['key'] ?? ('duo-' . ($idx + 1)))),
                'title_vi' => trim((string) ($dIn['title_vi'] ?? $defD['title_vi'])) ?: $defD['title_vi'],
                'title_en' => trim((string) ($dIn['title_en'] ?? $defD['title_en'])) ?: $defD['title_en'],
                'url'      => HomeDealsStore::normalizeUrl($dIn['url'] ?? '', $defD['url']),
                'image'    => $dImg,
                'active'   => !empty($dIn['active']),
            ];
        }

        // 3. Online Spotlight (8 items)
        $spotIn = (array) $request->input('online_spotlight', []);
        $spotItems = [];
        $defSpot = $defaults['online_spotlight']['items'];
        foreach ((array) ($spotIn['items'] ?? []) as $idx => $sIn) {
            if (!is_array($sIn)) {
                continue;
            }
            $defS = $defSpot[$idx] ?? $defSpot[0];
            $sImg = HomeDealsStore::normalizeImg($sIn['image'] ?? '', $defS['image']);
            if (!empty($sIn['use_default_img'])) {
                $sImg = $defS['image'];
            }
            $sImg = $handleUpload('spot_files.' . $idx, 'spot-' . ($idx + 1), $sImg);
            $spotItems[] = [
                'key'      => trim((string) ($sIn['key'] ?? ('spot-' . ($idx + 1)))),
                'title_vi' => trim((string) ($sIn['title_vi'] ?? $defS['title_vi'])) ?: $defS['title_vi'],
                'title_en' => trim((string) ($sIn['title_en'] ?? $defS['title_en'])) ?: $defS['title_en'],
                'url'      => HomeDealsStore::normalizeUrl($sIn['url'] ?? '', $defS['url']),
                'image'    => $sImg,
            ];
        }

        // 4. Campaign Strip (Poster trái + slider SP)
        $csIn = (array) $request->input('campaign_strip', []);
        $defCs = $defaults['campaign_strip'];
        $csImg = HomeDealsStore::normalizeImg($csIn['poster_image'] ?? '', $defCs['poster_image']);
        if (!empty($csIn['use_default_poster'])) {
            $csImg = $defCs['poster_image'];
        }
        $csImg = $handleUpload('campaign_poster_file', 'poster-campaign', $csImg);
        $csProductIds = HomeDealsStore::cleanIntIds($csIn['product_ids'] ?? '');

        $payload = [
            'deal_stage' => [
                'active'        => !empty($dsIn['active']),
                'header_banner' => $headerBanner,
                'title_vi'      => trim((string) ($dsIn['title_vi'] ?? $defaults['deal_stage']['title_vi'])) ?: $defaults['deal_stage']['title_vi'],
                'title_en'      => trim((string) ($dsIn['title_en'] ?? $defaults['deal_stage']['title_en'])) ?: $defaults['deal_stage']['title_en'],
                'subtitle_vi'   => trim((string) ($dsIn['subtitle_vi'] ?? $defaults['deal_stage']['subtitle_vi'])) ?: $defaults['deal_stage']['subtitle_vi'],
                'subtitle_en'   => trim((string) ($dsIn['subtitle_en'] ?? $defaults['deal_stage']['subtitle_en'])) ?: $defaults['deal_stage']['subtitle_en'],
                'per_tab_limit' => max(6, min(24, (int) ($dsIn['per_tab_limit'] ?? 12))),
                'tabs'          => !empty($tabsOut) ? $tabsOut : $defTabs,
            ],
            'duo_banners' => [
                'active' => !empty($duoIn['active']),
                'items'  => !empty($duoItems) ? $duoItems : $defDuo,
            ],
            'online_spotlight' => [
                'active'     => !empty($spotIn['active']),
                'heading_vi' => trim((string) ($spotIn['heading_vi'] ?? $defaults['online_spotlight']['heading_vi'])) ?: $defaults['online_spotlight']['heading_vi'],
                'heading_en' => trim((string) ($spotIn['heading_en'] ?? $defaults['online_spotlight']['heading_en'])) ?: $defaults['online_spotlight']['heading_en'],
                'items'      => !empty($spotItems) ? $spotItems : $defSpot,
            ],
            'campaign_strip' => [
                'active'       => !empty($csIn['active']),
                'heading_vi'   => trim((string) ($csIn['heading_vi'] ?? $defCs['heading_vi'])) ?: $defCs['heading_vi'],
                'heading_en'   => trim((string) ($csIn['heading_en'] ?? $defCs['heading_en'])) ?: $defCs['heading_en'],
                'poster_image' => $csImg,
                'poster_url'   => HomeDealsStore::normalizeUrl($csIn['poster_url'] ?? '', $defCs['poster_url']),
                'more_url'     => HomeDealsStore::normalizeUrl($csIn['more_url'] ?? '', $defCs['more_url']),
                'product_ids'  => $csProductIds,
            ],
        ];

        // Đồng bộ flash_sale=1 trong DB nếu Admin bật tùy chọn này
        if (!empty($request->input('sync_flash_sale')) && !empty($allDealPickedIds)) {
            Product::whereIn('id', array_keys($allDealPickedIds))->update(['flash_sale' => 1]);
        }

        HomeDealsStore::saveConfig($payload);

        return redirect()->route('admin.home_deals.index')
            ->with('success', 'Đã lưu cấu hình Deal Hot, Banner đồng bộ & Sản phẩm chọn lọc Trang chủ!');
    }

    /**
     * Khôi phục lại cấu hình mặc định ban đầu.
     */
    public function reset()
    {
        HomeDealsStore::resetToDefaults();

        return redirect()->route('admin.home_deals.index')
            ->with('success', 'Đã khôi phục toàn bộ banner & cấu hình Deal Hot mặc định.');
    }

    private function formatPickerProduct(Product $p)
    {
        $fc = $p->color ? $p->color->first() : null;
        $cfg = ($fc && $fc->config) ? $fc->config->first() : null;
        $price = $cfg ? (float) ($cfg->price ?? 0) : 0;
        $proPrice = $cfg ? (float) ($cfg->price_promotion ?: $price) : $price;
        if ($price < $proPrice) {
            $price = $proPrice;
        }

        $raw = ltrim((string) ($p->resize_picture ?: $p->picture), '/');
        if (strpos($raw, 'upload/') === 0) {
            $raw = substr($raw, 7);
        }
        if (strpos($raw, 'resize/') === 0) {
            $raw = substr($raw, 7);
        }
        $img = ($p->type === 'may-ban')
            ? '/templates/laptopre/assets/images/default-pc.jpg'
            : '/templates/laptopre/assets/images/default-laptop.jpg';
        if ($raw !== '') {
            if (is_file(public_path('upload/resize/' . $raw))) {
                $img = '/upload/resize/' . $raw;
            } elseif (is_file(public_path('upload/' . $raw))) {
                $img = '/upload/' . $raw;
            }
        }

        return [
            'id'         => (int) $p->id,
            'name'       => (string) $p->name,
            'type'       => (string) ($p->type ?: 'laptop'),
            'img'        => $img,
            'price'      => $price,
            'pro_price'  => $proPrice,
            'flash_sale' => (int) $p->flash_sale === 1,
            'in_stock'   => (int) $p->status === 1,
        ];
    }
}
