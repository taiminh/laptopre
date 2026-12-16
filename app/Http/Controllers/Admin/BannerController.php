<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\PromoBanner;
use App\Model\Setting;
use App\Support\PromoBannerResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BannerController extends Controller
{
    /**
     * Đo dung lượng thực tế trên ổ đĩa của 1 đường dẫn ảnh Banner để hiển thị cảnh báo > 200KB trong Admin.
     */
    public static function inspectLocalBannerSize($rawPath, $warnThresholdKb = 200)
    {
        $p = trim((string) $rawPath);
        if ($p === '' || preg_match('#^data:#i', $p)) {
            return ['exists' => false, 'bytes' => 0, 'kb' => 0.0, 'over' => false];
        }
        if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)$#i', $p, $m)) {
            $p = $m[1];
        } elseif (preg_match('#^https?://#i', $p)) {
            return ['exists' => false, 'bytes' => 0, 'kb' => 0.0, 'over' => false];
        }
        $p = strtok($p, '?');
        $rel = ltrim(str_replace('\\', '/', (string) $p), '/');
        $candidates = [
            public_path($rel),
            public_path('upload/' . $rel),
        ];
        foreach ($candidates as $abs) {
            if (is_file($abs)) {
                $bytes = (int) @filesize($abs);
                $kb = round($bytes / 1024, 1);
                return [
                    'exists' => true,
                    'bytes'  => $bytes,
                    'kb'     => $kb,
                    'over'   => $bytes > ($warnThresholdKb * 1024),
                ];
            }
        }
        return ['exists' => false, 'bytes' => 0, 'kb' => 0.0, 'over' => false];
    }

    protected function collectHeavyFileWarning($file, $label, array &$warnings, $limitKb = 200)
    {
        if (!$file || !$file->isValid()) {
            return;
        }
        $bytes = (int) $file->getSize();
        if ($bytes > $limitKb * 1024) {
            $kb = round($bytes / 1024, 1);
            $warnings[] = "⚠ Cảnh báo dung lượng [{$label}]: File nặng {$kb} KB (vượt mức khuyến nghị {$limitKb} KB). Hệ thống vẫn giữ nguyên 100% độ nét gốc không nén, nhưng bạn nên tối ưu ảnh ≤ {$limitKb} KB để tốc độ tải trang nhanh nhất.";
        }
    }

    public function index()
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền quản lý Banner/Slide.');
        }

        $first_slides = Setting::where('parent_id', 58)->where('key', 'like', '%first%')->orderBy('id', 'asc')->get();
        $second_slides = Setting::where('parent_id', 58)->where('key', 'like', '%second%')->orderBy('id', 'asc')->get();
        $third_slides = Setting::where('parent_id', 58)->where('key', 'like', '%third%')->orderBy('id', 'asc')->get();
        $fourth_slides = Setting::where('parent_id', 58)->where('key', 'like', '%fourth%')->orderBy('id', 'asc')->get();
        $header_banners = Setting::where('parent_id', 58)->where(function ($query) {
            $query->where('key', 'like', '%header_banner%')
                  ->orWhere('key', 'like', '%header_link%');
        })->orderBy('id', 'asc')->get();
        $body_banners = Setting::where('parent_id', 58)->where(function ($query) {
            $query->where('key', 'like', '%body_banner%')
                  ->orWhere('key', 'like', '%body_link%');
        })->orderBy('id', 'asc')->get();
        $popups = Setting::where('parent_id', 58)->where('key', 'like', '%popup%')->orderBy('id', 'asc')->get();

        // Các banner phụ ở trang danh mục / Flash Sale (loại trừ hoàn toàn logo)
        $extra_banners = Setting::where('parent_id', '!=', 58)
            ->where(function ($q) {
                $q->where('key', 'like', '%banner%')
                  ->orWhere('key', 'like', '%slide%');
            })
            ->where('key', 'not like', '%logo%')
            ->orderBy('parent_id', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // Đếm tổng số banner ảnh & số banner đã có ảnh EN
        $allImageSlots = collect()
            ->merge($first_slides)
            ->merge($second_slides)
            ->merge($third_slides)
            ->merge($fourth_slides)
            ->merge($header_banners)
            ->merge($body_banners)
            ->merge($popups)
            ->merge($extra_banners)
            ->filter(function ($s) {
                return (str_contains($s->key, 'banner') || str_contains($s->key, 'slide'))
                    && !str_contains($s->key, 'link');
            });

        $totalImageSlots = $allImageSlots->count();
        $mobileImageSlots = $allImageSlots->filter(function ($s) {
            return trim((string) $s->rawMobileValue()) !== '';
        })->count();
        $enImageSlots = $allImageSlots->filter(function ($s) {
            return trim((string) $s->rawEnValue()) !== '';
        })->count();

        $promoTableExists = false;
        $promoBanners = collect();
        try {
            $promoTableExists = Schema::hasTable('promo_banners');
            if ($promoTableExists) {
                $promoBanners = PromoBanner::orderBy('priority', 'desc')
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('id', 'desc')
                    ->get();
            }
        } catch (\Throwable $e) {
            $promoTableExists = false;
        }

        $slotOptions = PromoBannerResolver::slotOptions();
        $scopeOptions = PromoBannerResolver::scopeOptions();
        $scopePresets = PromoBannerResolver::scopePresets();

        return view('admin.banner.index', compact(
            'first_slides', 'second_slides', 'third_slides', 'fourth_slides',
            'header_banners', 'body_banners', 'popups', 'extra_banners',
            'totalImageSlots', 'mobileImageSlots', 'enImageSlots',
            'promoTableExists', 'promoBanners', 'slotOptions', 'scopeOptions', 'scopePresets'
        ));
    }

    public function updateBanner(Request $request)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền cập nhật Banner/Slide.');
        }

        $imageService = app(\App\Services\ImageUploadService::class);
        $updatedCount = 0;
        $sizeWarnings = [];

        // 1. Cập nhật các banner theo ID (dùng chung cho cả nhóm chính parent_id=58 và nhóm phụ)
        $viLinks = (array) $request->input('vi_val', []);
        $enLinks = (array) $request->input('en_val', []);
        $viFiles = (array) $request->file('vi_file', []);
        $mobileFiles = (array) $request->file('mobile_file', []);
        $enFiles = (array) $request->file('en_file', []);

        $touchedIds = array_unique(array_merge(
            array_keys($viLinks),
            array_keys($enLinks),
            array_keys($viFiles),
            array_keys($mobileFiles),
            array_keys($enFiles)
        ));

        if (!empty($touchedIds)) {
            $settings = Setting::whereIn('id', $touchedIds)->get()->keyBy('id');
            foreach ($touchedIds as $id) {
                $setting = $settings->get($id);
                if (!$setting || str_contains(strtolower((string) $setting->key), 'logo')) {
                    continue;
                }
                $changed = false;

                $keyLower = strtolower((string) $setting->key);
                $isHeroSlide = (strpos($keyLower, 'first') !== false || strpos($keyLower, 'second_slide') !== false);
                $uploadProfile = $isHeroSlide ? 'hero_banner' : 'banner';
                $desktopMaxKb = $isHeroSlide ? 850 : 350;

                if (isset($viFiles[$id]) && $viFiles[$id] && $viFiles[$id]->isValid()) {
                    $this->collectDimensionWarning($viFiles[$id], $setting->key, 'Desktop VI', $sizeWarnings);
                    $this->collectHeavyFileWarning($viFiles[$id], $setting->key . ' (Desktop VI)', $sizeWarnings, 200);
                    $imageService->deleteIfLocal($setting->rawViValue());
                    $setting->value = $imageService->storeUploaded($viFiles[$id], 'flashsale', [
                        'profile'            => $uploadProfile,
                        'prefix'             => 'flashsale-' . $setting->key,
                        'no_compress'        => true,
                        'with_upload_prefix' => true,
                    ]);
                    $changed = true;
                } elseif (array_key_exists($id, $viLinks)) {
                    $newVal = $viLinks[$id];
                    if ((string) $newVal !== (string) $setting->rawViValue()) {
                        $setting->value = $newVal;
                        $changed = true;
                    }
                }

                if (isset($mobileFiles[$id]) && $mobileFiles[$id] && $mobileFiles[$id]->isValid()) {
                    $this->collectHeavyFileWarning($mobileFiles[$id], $setting->key . ' (Mobile VI)', $sizeWarnings, 200);
                    $imageService->deleteIfLocal($setting->rawMobileValue());
                    $setting->value_mobile = $imageService->storeUploaded($mobileFiles[$id], 'flashsale', [
                        'profile'            => $uploadProfile,
                        'prefix'             => 'mobile-' . $setting->key,
                        'no_compress'        => true,
                        'with_upload_prefix' => true,
                    ]);
                    $changed = true;
                }

                if (isset($enFiles[$id]) && $enFiles[$id] && $enFiles[$id]->isValid()) {
                    $this->collectDimensionWarning($enFiles[$id], $setting->key, 'EN', $sizeWarnings);
                    $this->collectHeavyFileWarning($enFiles[$id], $setting->key . ' (EN)', $sizeWarnings, 200);
                    $imageService->deleteIfLocal($setting->rawEnValue());
                    $setting->value_en = $imageService->storeUploaded($enFiles[$id], 'flashsale', [
                        'profile'            => $uploadProfile,
                        'prefix'             => 'flashsale-en-' . $setting->key,
                        'no_compress'        => true,
                        'with_upload_prefix' => true,
                    ]);
                    $changed = true;
                } elseif (array_key_exists($id, $enLinks)) {
                    $newEn = $enLinks[$id];
                    if ((string) $newEn !== (string) $setting->rawEnValue()) {
                        $setting->value_en = trim((string) $newEn) !== '' ? $newEn : null;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $setting->save();
                    $updatedCount++;
                }
            }
        } else {
            // Tương thích ngược nếu có form cũ gửi trực tiếp theo tên key
            foreach ($request->all() as $key => $req) {
                if (($req || str_contains($key, 'link')) && $key != '_token') {
                    $setting = Setting::where('key', 'like', $key)->first();
                    if (!$setting || str_contains(strtolower((string) $setting->key), 'logo')) {
                        continue;
                    }
                    if ((str_contains($key, 'banner') || str_contains($key, 'slide')) && $request->hasFile($key)) {
                        $this->collectDimensionWarning($request->file($key), $key, 'VI', $sizeWarnings);
                        $this->collectHeavyFileWarning($request->file($key), $key . ' (VI)', $sizeWarnings, 200);
                        $imageService->deleteIfLocal($setting->rawViValue());
                        $setting->value = $imageService->storeUploaded($request->file($key), 'flashsale', [
                            'profile'            => 'banner',
                            'prefix'             => 'flashsale-' . $key,
                            'no_compress'        => true,
                            'with_upload_prefix' => true,
                        ]);
                    } else {
                        $setting->value = $req;
                    }
                    $setting->save();
                    $updatedCount++;
                }
            }
        }

        if ($updatedCount > 0) {
            try {
                \App\Console\Commands\MediaRecoverBrokenImages::flushFrontendCaches();
            } catch (\Throwable $e) {
            }
        }

        $redirect = redirect()->back()->with('success', "Đã cập nhật thành công {$updatedCount} mục Banner/Slide (Desktop & Mobile / EN).");
        if (!empty($sizeWarnings)) {
            $redirect->with('warning', implode("\n", $sizeWarnings));
        }
        return $redirect;
    }

    protected function resolveStandardDimensions($key)
    {
        $k = strtolower((string) $key);
        if (strpos($k, 'first') !== false) {
            return [1280, 490];
        }
        if (strpos($k, 'second') !== false || strpos($k, 'third') !== false || strpos($k, 'fourth') !== false) {
            return [292, 181];
        }
        if (strpos($k, 'header_banner') !== false || strpos($k, 'body_banner') !== false) {
            return [628, 125];
        }
        if (strpos($k, 'popup') !== false) {
            return [600, 600];
        }
        return [1200, 300];
    }

    protected function collectDimensionWarning($file, $key, $lang, array &$warnings)
    {
        if (!$file || !$file->isValid()) {
            return;
        }
        $info = @getimagesize($file->getRealPath());
        if (!$info || empty($info[0]) || empty($info[1])) {
            return;
        }
        list($stdW, $stdH) = $this->resolveStandardDimensions($key);
        $w = (int) $info[0];
        $h = (int) $info[1];
        if ($w !== $stdW || $h !== $stdH) {
            $warnings[] = "{$key} ({$lang}): Size chuẩn là {$stdW}×{$stdH} px, bạn vừa tải lên {$w}×{$h} px — cần resize về {$stdW}×{$stdH} px để hiển thị full khung không bị cắt.";
        }
    }

    /**
     * Xóa riêng ảnh Banner Mobile (trên điện thoại sẽ tự fallback về ảnh Desktop)
     */
    public function deleteMobile($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền xoá Banner.');
        }

        $setting = Setting::findOrFail($id);
        if ($setting->rawMobileValue()) {
            app(\App\Services\ImageUploadService::class)->deleteIfLocal($setting->rawMobileValue());
            $setting->value_mobile = null;
            $setting->save();
            try {
                \App\Console\Commands\MediaRecoverBrokenImages::flushFrontendCaches();
            } catch (\Throwable $e) {
            }
        }

        return redirect()->back()->with('success', 'Đã xoá ảnh Mobile (trên điện thoại sẽ tự hiển thị ảnh Desktop).');
    }

    /**
     * Xóa riêng ảnh Banner Tiếng Anh (giữ nguyên bản Tiếng Việt)
     */
    public function deleteEn($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền xoá Banner.');
        }

        $setting = Setting::findOrFail($id);
        if ($setting->rawEnValue()) {
            app(\App\Services\ImageUploadService::class)->deleteIfLocal($setting->rawEnValue());
            $setting->value_en = null;
            $setting->save();
        }

        return redirect()->back()->with('success', 'Đã xoá ảnh Banner Tiếng Anh (sẽ hiển thị tạm ảnh Tiếng Việt trên bản EN).');
    }

    /**
     * Tạo mới Banner Slot động (có ưu tiên, chọn trang / danh mục áp dụng, lịch chạy, Mobile & EN).
     */
    public function storePromoBanner(Request $request)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền thêm Banner Slot.');
        }
        if (!Schema::hasTable('promo_banners')) {
            return redirect()->back()->with('error', 'Bảng promo_banners chưa được tạo. Vui lòng chạy php artisan migrate trước.');
        }

        $this->validatePromoRequest($request, true);

        $imageService = app(\App\Services\ImageUploadService::class);
        $slotKey = $this->sanitizeSlotKey($request->input('slot_key', 'hero_main'));
        $promoProfile = in_array($slotKey, ['hero_main', 'all'], true) ? 'hero_banner' : 'banner';
        $deskMaxKb = ($promoProfile === 'hero_banner') ? 850 : 380;
        $mobMaxKb = ($promoProfile === 'hero_banner') ? 650 : 260;

        $promoWarnings = [];
        $titleForWarn = trim((string) $request->input('title', 'Banner mới'));
        $this->collectHeavyFileWarning($request->file('image_desktop_file'), $titleForWarn . ' (Desktop VI)', $promoWarnings, 200);
        $this->collectHeavyFileWarning($request->file('image_mobile_file'), $titleForWarn . ' (Mobile VI)', $promoWarnings, 200);
        $this->collectHeavyFileWarning($request->file('image_en_file'), $titleForWarn . ' (Desktop EN)', $promoWarnings, 200);
        $this->collectHeavyFileWarning($request->file('image_en_mobile_file'), $titleForWarn . ' (Mobile EN)', $promoWarnings, 200);

        $desktopPath = $this->resolveUploadedOrPath(
            $request->file('image_desktop_file'),
            $request->input('image_desktop_url'),
            'promo-' . $slotKey . '-desk',
            $deskMaxKb,
            $imageService,
            $promoProfile
        );
        if ($desktopPath === '') {
            return redirect()->back()->withInput()->with('error', 'Vui lòng chọn file ảnh Desktop hoặc nhập đường dẫn ảnh hợp lệ.');
        }

        $mobilePath = $this->resolveUploadedOrPath(
            $request->file('image_mobile_file'),
            $request->input('image_mobile_url'),
            'promo-' . $slotKey . '-mob',
            $mobMaxKb,
            $imageService,
            $promoProfile
        );
        $enPath = $this->resolveUploadedOrPath(
            $request->file('image_en_file'),
            $request->input('image_en_url'),
            'promo-' . $slotKey . '-en',
            $deskMaxKb,
            $imageService,
            $promoProfile
        );
        $enMobilePath = $this->resolveUploadedOrPath(
            $request->file('image_en_mobile_file'),
            $request->input('image_en_mobile_url'),
            'promo-' . $slotKey . '-en-mob',
            $mobMaxKb,
            $imageService,
            $promoProfile
        );

        $scopes = $this->sanitizeScopes($request->input('target_scopes', []));
        $slugsText = trim((string) $request->input('category_slugs', ''));
        if (empty($scopes) && $slugsText === '') {
            $scopes = [$slotKey === 'hero_main' ? 'home' : 'all'];
        }

        $reqSort = (int) $request->input('sort_order', 0);
        $nextSortOrder = $reqSort > 0
            ? $reqSort
            : (((int) PromoBanner::where('slot_key', $slotKey)->max('sort_order')) + 1);
        $priorityVal = $request->filled('priority') ? (int) $request->input('priority') : 100;

        $banner = PromoBanner::create([
            'title'           => trim((string) $request->input('title')),
            'alt_text'        => trim((string) $request->input('alt_text', '')) ?: null,
            'alt_text_en'     => trim((string) $request->input('alt_text_en', '')) ?: null,
            'badge_text'      => trim((string) $request->input('badge_text', '')) ?: null,
            'badge_text_en'   => trim((string) $request->input('badge_text_en', '')) ?: null,
            'image_desktop'   => $desktopPath,
            'image_mobile'    => $mobilePath !== '' ? $mobilePath : null,
            'image_en'        => $enPath !== '' ? $enPath : null,
            'image_en_mobile' => $enMobilePath !== '' ? $enMobilePath : null,
            'link_url'        => $this->normalizeRelativeSiteUrl($request->input('link_url', '')) ?: null,
            'link_url_en'     => $this->normalizeRelativeSiteUrl($request->input('link_url_en', '')) ?: null,
            'slot_key'        => $slotKey,
            'target_scopes'   => json_encode($scopes, JSON_UNESCAPED_UNICODE),
            'category_slugs'  => $slugsText !== '' ? $slugsText : null,
            'priority'        => $priorityVal,
            'sort_order'      => $nextSortOrder,
            'layout_mode'     => $this->sanitizeLayoutMode($request->input('layout_mode', 'auto')),
            'open_new_tab'    => $request->has('open_new_tab'),
            'allow_close'     => $request->has('allow_close'),
            'is_active'       => $request->has('is_active'),
            'starts_at'       => $this->parseDateTime($request->input('starts_at')),
            'ends_at'         => $this->parseDateTime($request->input('ends_at')),
            'created_by'      => Auth::id(),
        ]);

        PromoBannerResolver::flushCache();

        $redirect = redirect()->back()->with('success', 'Đã thêm Banner Slot "' . $banner->title . '" với độ ưu tiên ' . $banner->priority . ' (giữ nguyên 100% độ nét gốc).');
        if (!empty($promoWarnings)) {
            $redirect->with('warning', implode("\n", $promoWarnings));
        }
        return $redirect;
    }

    /**
     * Cập nhật Banner Slot động đã có.
     */
    public function updatePromoBanner(Request $request, $id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền cập nhật Banner Slot.');
        }

        $banner = PromoBanner::findOrFail($id);
        $this->validatePromoRequest($request, false);

        $imageService = app(\App\Services\ImageUploadService::class);
        $slotKey = $this->sanitizeSlotKey($request->input('slot_key', $banner->slot_key));
        $promoProfile = in_array($slotKey, ['hero_main', 'all'], true) ? 'hero_banner' : 'banner';
        $deskMaxKb = ($promoProfile === 'hero_banner') ? 850 : 380;
        $mobMaxKb = ($promoProfile === 'hero_banner') ? 650 : 260;

        $imageFields = [
            'image_desktop'   => ['file' => 'image_desktop_file', 'url' => 'image_desktop_url', 'suffix' => 'desk', 'kb' => $deskMaxKb],
            'image_mobile'    => ['file' => 'image_mobile_file', 'url' => 'image_mobile_url', 'suffix' => 'mob', 'kb' => $mobMaxKb],
            'image_en'        => ['file' => 'image_en_file', 'url' => 'image_en_url', 'suffix' => 'en', 'kb' => $deskMaxKb],
            'image_en_mobile' => ['file' => 'image_en_mobile_file', 'url' => 'image_en_mobile_url', 'suffix' => 'en-mob', 'kb' => $mobMaxKb],
        ];

        $promoWarnings = [];
        $titleForWarn = trim((string) $request->input('title', $banner->title));

        foreach ($imageFields as $column => $cfg) {
            $uploaded = $request->file($cfg['file']);
            if ($uploaded && $uploaded->isValid()) {
                $this->collectHeavyFileWarning($uploaded, $titleForWarn . ' (' . strtoupper($cfg['suffix']) . ')', $promoWarnings, 200);
                if (!empty($banner->$column)) {
                    $imageService->deleteIfLocal($banner->$column);
                }
                $banner->$column = $imageService->storeUploaded($uploaded, 'promo-banners', [
                    'profile'            => $promoProfile,
                    'prefix'             => 'promo-' . $slotKey . '-' . $cfg['suffix'],
                    'no_compress'        => true,
                    'with_upload_prefix' => true,
                ]);
            } elseif ($request->has($cfg['url'])) {
                $urlVal = trim((string) $request->input($cfg['url']));
                if ($urlVal !== '') {
                    $banner->$column = $urlVal;
                } elseif ($column !== 'image_desktop') {
                    // Cho phép xóa URL phụ nếu admin chủ động xoá trống ô URL (desktop bắt buộc giữ nếu không nhập mới)
                }
            }
        }

        $scopes = $this->sanitizeScopes($request->input('target_scopes', []));
        $slugsText = trim((string) $request->input('category_slugs', ''));
        if (empty($scopes) && $slugsText === '') {
            $scopes = ['all'];
        }

        $banner->title = trim((string) $request->input('title', $banner->title));
        $banner->alt_text = trim((string) $request->input('alt_text', '')) ?: null;
        $banner->alt_text_en = trim((string) $request->input('alt_text_en', '')) ?: null;
        $banner->badge_text = trim((string) $request->input('badge_text', '')) ?: null;
        $banner->badge_text_en = trim((string) $request->input('badge_text_en', '')) ?: null;
        $banner->link_url = $this->normalizeRelativeSiteUrl($request->input('link_url', '')) ?: null;
        $banner->link_url_en = $this->normalizeRelativeSiteUrl($request->input('link_url_en', '')) ?: null;
        $banner->slot_key = $slotKey;
        $banner->target_scopes = json_encode($scopes, JSON_UNESCAPED_UNICODE);
        $banner->category_slugs = $slugsText !== '' ? $slugsText : null;
        $banner->priority = (int) $request->input('priority', $banner->priority);
        $banner->sort_order = (int) $request->input('sort_order', $banner->sort_order);
        $banner->layout_mode = $this->sanitizeLayoutMode($request->input('layout_mode', 'auto'));
        $banner->open_new_tab = $request->has('open_new_tab');
        $banner->allow_close = $request->has('allow_close');
        $banner->is_active = $request->has('is_active');
        $banner->starts_at = $this->parseDateTime($request->input('starts_at'));
        $banner->ends_at = $this->parseDateTime($request->input('ends_at'));
        $banner->save();

        PromoBannerResolver::flushCache();

        $redirect = redirect()->back()->with('success', 'Đã cập nhật Banner Slot "' . $banner->title . '" (giữ nguyên 100% độ nét gốc).');
        if (!empty($promoWarnings)) {
            $redirect->with('warning', implode("\n", $promoWarnings));
        }
        return $redirect;
    }

    /**
     * Bật / tắt nhanh trạng thái hiển thị của Banner Slot.
     */
    public function togglePromoBanner($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền thao tác.');
        }

        $banner = PromoBanner::findOrFail($id);
        $banner->is_active = !$banner->is_active;
        $banner->save();

        PromoBannerResolver::flushCache();

        return redirect()->back()->with('success', ($banner->is_active ? 'Đã bật: ' : 'Đã tạm ẩn: ') . $banner->title);
    }

    /**
     * Đổi vị trí lên / xuống trong danh sách banner cùng nhóm.
     */
    public function movePromoBanner(Request $request, $id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền thao tác.');
        }

        $banner = PromoBanner::findOrFail($id);
        $dir = $request->input('direction', 'up') === 'down' ? 'down' : 'up';

        $siblingsQuery = PromoBanner::orderBy('priority', 'desc')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'desc');
        if ($banner->slot_key === 'hero_main') {
            $siblingsQuery->where('slot_key', 'hero_main');
        } else {
            $siblingsQuery->where('slot_key', '!=', 'hero_main');
        }
        $siblings = $siblingsQuery->get()->values();
        $ids = $siblings->pluck('id')->all();
        $curIdx = array_search((int) $banner->id, array_map('intval', $ids), true);

        if ($curIdx !== false) {
            $swapIdx = ($dir === 'up') ? ($curIdx - 1) : ($curIdx + 1);
            if ($swapIdx >= 0 && $swapIdx < count($ids)) {
                $tmp = $ids[$curIdx];
                $ids[$curIdx] = $ids[$swapIdx];
                $ids[$swapIdx] = $tmp;
                $this->applyOrderedBannerPositions($ids, $banner->slot_key === 'hero_main');
            }
        }

        PromoBannerResolver::flushCache();

        return redirect()->back()->with('success', 'Đã cập nhật vị trí "' . $banner->title . '".');
    }

    /**
     * Lưu thứ tự kéo thả (drag-and-drop) của các Banner Slot qua AJAX.
     */
    public function reorderPromoBanners(Request $request)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return response()->json(['ok' => false, 'message' => 'Bạn không có quyền thao tác.'], 403);
        }

        if (!Schema::hasTable('promo_banners')) {
            return response()->json(['ok' => false, 'message' => 'Bảng promo_banners chưa tồn tại.'], 422);
        }

        $rawIds = $request->input('ordered_ids', []);
        $orderedIds = array_values(array_unique(array_filter(array_map('intval', (array) $rawIds))));
        if (empty($orderedIds)) {
            return response()->json(['ok' => false, 'message' => 'Danh sách thứ tự rỗng.'], 422);
        }

        $slotGroup = trim((string) $request->input('slot_group', ''));
        $isHeroGroup = ($slotGroup === 'hero_main');

        $updatedIds = $this->applyOrderedBannerPositions($orderedIds, $isHeroGroup);
        PromoBannerResolver::flushCache();

        return response()->json([
            'ok'          => true,
            'message'     => 'Đã lưu vị trí mới (' . count($updatedIds) . ' banner)!',
            'ordered_ids' => $updatedIds,
        ]);
    }

    /**
     * Cập nhật tuần tự sort_order (1..N) và chuẩn hóa priority đồng nhất để thứ tự kéo thả luôn thắng.
     *
     * @param  array  $orderedIds
     * @param  bool   $isHeroGroup
     * @return array
     */
    protected function applyOrderedBannerPositions(array $orderedIds, $isHeroGroup = true)
    {
        $models = PromoBanner::whereIn('id', $orderedIds)->get()->keyBy('id');
        $updated = [];

        DB::transaction(function () use ($orderedIds, $models, $isHeroGroup, &$updated) {
            $pos = 1;
            foreach ($orderedIds as $bid) {
                $item = $models->get((int) $bid);
                if (!$item) {
                    continue;
                }
                $item->sort_order = $pos;
                if ($isHeroGroup || $item->slot_key === 'hero_main') {
                    $item->priority = 100;
                } else {
                    $item->priority = max(10, 1000 - (($pos - 1) * 10));
                }
                $item->save();
                $updated[] = (int) $item->id;
                $pos++;
            }
        });

        return $updated;
    }

    /**
     * Xoá Banner Slot và dọn ảnh đính kèm nếu lưu trên local.
     */
    public function destroyPromoBanner($id)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền xoá Banner.');
        }

        $banner = PromoBanner::findOrFail($id);
        $title = $banner->title;
        $imageService = app(\App\Services\ImageUploadService::class);
        foreach (['image_desktop', 'image_mobile', 'image_en', 'image_en_mobile'] as $col) {
            if (!empty($banner->$col)) {
                $imageService->deleteIfLocal($banner->$col);
            }
        }
        $banner->delete();

        PromoBannerResolver::flushCache();

        return redirect()->back()->with('success', 'Đã xoá Banner Slot "' . $title . '".');
    }

    /**
     * Xoá riêng ảnh phụ (Mobile / EN / EN Mobile) của Banner Slot.
     */
    public function deletePromoBannerImage($id, $field)
    {
        if (!Auth::user() || !Auth::user()->isAdminOrSuper()) {
            return redirect(route('admin.index.index'))->with('error', 'Bạn không có quyền xoá ảnh.');
        }

        $allowedFields = ['image_mobile', 'image_en', 'image_en_mobile'];
        if (!in_array($field, $allowedFields, true)) {
            return redirect()->back()->with('error', 'Trường ảnh không hợp lệ.');
        }

        $banner = PromoBanner::findOrFail($id);
        if (!empty($banner->$field)) {
            app(\App\Services\ImageUploadService::class)->deleteIfLocal($banner->$field);
            $banner->$field = null;
            $banner->save();
            PromoBannerResolver::flushCache();
        }

        return redirect()->back()->with('success', 'Đã xoá ảnh phụ của "' . $banner->title . '".');
    }

    protected function validatePromoRequest(Request $request, $isCreate = false)
    {
        $rules = [
            'title'                => 'required|string|max:255',
            'alt_text'             => 'nullable|string|max:255',
            'alt_text_en'          => 'nullable|string|max:255',
            'badge_text'           => 'nullable|string|max:80',
            'badge_text_en'        => 'nullable|string|max:80',
            'link_url'             => 'nullable|string|max:500',
            'link_url_en'          => 'nullable|string|max:500',
            'slot_key'             => 'required|string|max:50',
            'priority'             => 'nullable|integer|min:0|max:9999',
            'sort_order'           => 'nullable|integer|min:0|max:9999',
            'image_desktop_file'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
            'image_mobile_file'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
            'image_en_file'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
            'image_en_mobile_file' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp,svg|max:5120',
        ];
        if ($isCreate && !$request->hasFile('image_desktop_file')) {
            $rules['image_desktop_url'] = 'required|string|max:500';
        }
        $request->validate($rules, [
            'title.required'             => 'Vui lòng nhập tên / tiêu đề Banner.',
            'image_desktop_url.required' => 'Vui lòng upload ảnh Desktop hoặc nhập đường dẫn ảnh.',
        ]);
    }

    protected function resolveUploadedOrPath($file, $urlInput, $prefix, $maxKb, $imageService, $profile = 'banner')
    {
        if ($file && $file->isValid()) {
            return (string) $imageService->storeUploaded($file, 'promo-banners', [
                'profile'            => $profile,
                'prefix'             => $prefix,
                'no_compress'        => true,
                'with_upload_prefix' => true,
            ]);
        }

        return $this->normalizeRelativeSiteUrl($urlInput);
    }

    /**
     * Chuẩn hóa đường dẫn nội bộ về dạng tương đối (/...), bỏ domain laptopre.vn / winshop.vn nếu bị dán kèm.
     */
    protected function normalizeRelativeSiteUrl($raw)
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('#^https?://(?:www\.)?(?:laptopre\.vn|winshop\.vn)(/.*)?$#i', $val, $m)) {
            return !empty($m[1]) ? $m[1] : '/';
        }
        return $val;
    }

    protected function sanitizeSlotKey($raw)
    {
        $valid = array_keys(PromoBannerResolver::slotOptions());
        $clean = trim((string) $raw);
        return in_array($clean, $valid, true) ? $clean : 'category_top';
    }

    protected function sanitizeLayoutMode($raw)
    {
        $valid = ['auto', 'slider', 'stack'];
        $clean = trim((string) $raw);
        return in_array($clean, $valid, true) ? $clean : 'auto';
    }

    protected function sanitizeScopes($rawScopes)
    {
        $allowed = array_keys(PromoBannerResolver::scopeOptions());
        $clean = [];
        foreach ((array) $rawScopes as $scope) {
            $s = trim((string) $scope);
            if ($s !== '' && in_array($s, $allowed, true)) {
                $clean[] = $s;
            }
        }
        return array_values(array_unique($clean));
    }

    protected function parseDateTime($raw)
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }
        try {
            return Carbon::parse($val);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
