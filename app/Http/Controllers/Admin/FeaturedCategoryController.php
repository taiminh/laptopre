<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImageUploadService;
use App\Support\FeaturedCategoryStore;
use Illuminate\Http\Request;

class FeaturedCategoryController extends Controller
{
    /**
     * Giao diện quản lý 10 Danh mục nổi bật ngoài Trang chủ.
     */
    public function index()
    {
        $items = FeaturedCategoryStore::allRaw();
        $defaults = FeaturedCategoryStore::defaults();
        $defaultImageMap = [];
        foreach ($defaults as $def) {
            $defaultImageMap[$def['key']] = $def['image'];
        }

        return view('admin.category.featured', compact('items', 'defaultImageMap'));
    }

    /**
     * Lưu toàn bộ danh sách (upload icon/ảnh mới, URL ngoài, tên VI/EN, đường dẫn, thứ tự).
     */
    public function save(Request $request)
    {
        $rows = $request->input('items', []);
        if (!is_array($rows) || empty($rows)) {
            return redirect()->back()->with('error', 'Không có dữ liệu danh mục nổi bật để cập nhật.');
        }

        $defaults = FeaturedCategoryStore::defaults();
        $defaultMap = [];
        foreach ($defaults as $def) {
            $defaultMap[$def['key']] = $def;
        }

        $uploader = app(ImageUploadService::class);
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];
        $cleanItems = [];

        foreach ($rows as $idx => $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = trim((string) ($row['key'] ?? ('item-' . ($idx + 1))));
            $def = isset($defaultMap[$key]) ? $defaultMap[$key] : [
                'key'        => $key,
                'title_vi'   => 'Danh mục',
                'title_en'   => 'Category',
                'url'        => '/',
                'image'      => '/templates/laptopre/assets/images/featured/laptop-moi.svg',
                'sort_order' => ((int) $idx) + 1,
                'active'     => true,
            ];

            $titleVi = trim((string) ($row['title_vi'] ?? ''));
            $titleEn = trim((string) ($row['title_en'] ?? ''));
            if ($titleVi === '') {
                $titleVi = $def['title_vi'];
            }
            if ($titleEn === '') {
                $titleEn = $titleVi;
            }

            $image = FeaturedCategoryStore::normalizeImageUrl($row['image'] ?? '', $def['image']);

            // Nếu người dùng bấm khôi phục icon mặc định của ô này
            if (!empty($row['use_default_icon']) && isset($defaultMap[$key])) {
                $image = $defaultMap[$key]['image'];
            }

            // Nếu có upload file icon / ảnh mới cho ô này
            if ($request->hasFile('item_files.' . $idx)) {
                $file = $request->file('item_files.' . $idx);
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
                    if (!in_array($ext, $allowedExt, true)) {
                        return redirect()->back()->with('error', 'Tệp ảnh của mục "' . $titleVi . '" phải là SVG, PNG, JPG, WebP hoặc GIF.');
                    }
                    $storedPath = $uploader->storeUploaded($file, 'category', [
                        'profile'            => 'logo',
                        'prefix'             => 'feat-' . preg_replace('/[^a-z0-9_-]/i', '', $key),
                        'with_upload_prefix' => true,
                    ]);
                    if ($storedPath) {
                        $image = $storedPath;
                    }
                }
            }

            $cleanItems[] = [
                'key'        => $key,
                'title_vi'   => $titleVi,
                'title_en'   => $titleEn,
                'url'        => FeaturedCategoryStore::normalizeTargetUrl($row['url'] ?? '', $def['url']),
                'image'      => $image,
                'sort_order' => max(1, (int) ($row['sort_order'] ?? ($idx + 1))),
                'active'     => !empty($row['active']),
            ];
        }

        if (empty($cleanItems)) {
            return redirect()->back()->with('error', 'Danh sách danh mục không hợp lệ.');
        }

        FeaturedCategoryStore::saveItems($cleanItems);

        return redirect()->route('admin.featured_categories.index')
            ->with('success', 'Đã lưu ' . count($cleanItems) . ' danh mục nổi bật Trang chủ và làm mới bộ nhớ đệm!');
    }

    /**
     * Khôi phục lại 10 danh mục mặc định với bộ icon chuẩn.
     */
    public function reset()
    {
        FeaturedCategoryStore::resetToDefaults();

        return redirect()->route('admin.featured_categories.index')
            ->with('success', 'Đã khôi phục 10 danh mục nổi bật mặc định (với 3 icon Laptop riêng biệt).');
    }
}
