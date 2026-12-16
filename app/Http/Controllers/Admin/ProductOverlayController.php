<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\ProductPromoOverlay;
use App\Support\ProductOverlayResolver;
use Illuminate\Http\Request;

class ProductOverlayController extends Controller
{
    public function index(Request $request)
    {
        $tableReady = ProductOverlayResolver::tablesReady();
        $q = trim((string) $request->input('q', ''));
        $status = trim((string) $request->input('status', ''));

        if (!$tableReady) {
            return view('admin.product_overlays.index', [
                'tableReady' => false,
                'overlays'   => collect(),
                'kpi'        => ['total' => 0, 'running' => 0, 'total_codes' => 0, 'with_privilege' => 0],
                'q'          => $q,
                'status'     => $status,
            ]);
        }

        $query = ProductPromoOverlay::query()
            ->orderBy('priority', 'desc')
            ->orderBy('id', 'desc');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', '%' . $q . '%')
                    ->orWhere('product_codes', 'like', '%' . $q . '%')
                    ->orWhere('frame_image', 'like', '%' . $q . '%')
                    ->orWhere('badge_image', 'like', '%' . $q . '%');
            });
        }

        if ($status === 'active') {
            $query->where('is_active', 1);
        } elseif ($status === 'inactive') {
            $query->where('is_active', 0);
        }

        $overlays = $query->paginate(20)->appends($request->query());

        $all = ProductPromoOverlay::all();
        $runningCount = 0;
        $uniqueCodes = [];
        $withPrivilege = 0;
        foreach ($all as $item) {
            if ($item->isCurrentlyRunning()) {
                $runningCount++;
            }
            if ($item->hasPrivilegeBox()) {
                $withPrivilege++;
            }
            foreach ($item->parsedCodes() as $c) {
                $uniqueCodes[$c] = true;
            }
        }

        $kpi = [
            'total'          => $all->count(),
            'running'        => $runningCount,
            'total_codes'    => count($uniqueCodes),
            'with_privilege' => $withPrivilege,
        ];

        return view('admin.product_overlays.index', compact(
            'tableReady',
            'overlays',
            'kpi',
            'q',
            'status'
        ));
    }

    public function create()
    {
        $overlay = new ProductPromoOverlay();
        $overlay->is_active = true;
        $overlay->priority = 10;

        return view('admin.product_overlays.form', compact('overlay'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $data['created_by'] = auth()->id();

        $overlay = ProductPromoOverlay::create($data);
        ProductOverlayResolver::flushCache();

        return redirect()->route('admin.product_overlay.index')
            ->with('msg', 'Đã tạo chương trình "' . $overlay->name . '" (' . count($overlay->parsedCodes()) . ' mã SP) thành công!');
    }

    public function edit($id)
    {
        $overlay = ProductPromoOverlay::findOrFail($id);

        return view('admin.product_overlays.form', compact('overlay'));
    }

    public function update(Request $request, $id)
    {
        $overlay = ProductPromoOverlay::findOrFail($id);
        $data = $this->validatePayload($request);
        $overlay->fill($data);
        $overlay->save();

        ProductOverlayResolver::flushCache();

        return redirect()->route('admin.product_overlay.index')
            ->with('msg', 'Đã cập nhật chương trình "' . $overlay->name . '"!');
    }

    public function toggle($id)
    {
        $overlay = ProductPromoOverlay::findOrFail($id);
        $overlay->is_active = !$overlay->is_active;
        $overlay->save();

        ProductOverlayResolver::flushCache();

        return redirect()->route('admin.product_overlay.index')
            ->with('msg', 'Đã ' . ($overlay->is_active ? 'bật' : 'tạm tắt') . ' chương trình "' . $overlay->name . '".');
    }

    public function destroy($id)
    {
        $overlay = ProductPromoOverlay::findOrFail($id);
        $name = $overlay->name;
        $overlay->delete();

        ProductOverlayResolver::flushCache();

        return redirect()->route('admin.product_overlay.index')
            ->with('msg', 'Đã xóa chương trình "' . $name . '".');
    }

    /**
     * AJAX: Kiểm tra danh sách mã SKU admin vừa nhập khớp với những SP nào trong DB.
     */
    public function checkCodes(Request $request)
    {
        $codes = ProductPromoOverlay::parseCodeList($request->input('product_codes', ''));
        if (empty($codes)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Vui lòng nhập ít nhất 1 mã sản phẩm để kiểm tra.',
                'results' => [],
            ]);
        }

        $results = ProductOverlayResolver::previewCodesMatch($codes);
        $matchedCount = 0;
        foreach ($results as $r) {
            if (!empty($r['matched'])) {
                $matchedCount++;
            }
        }

        return response()->json([
            'ok'            => true,
            'total_codes'   => count($results),
            'matched_codes' => $matchedCount,
            'results'       => $results,
        ]);
    }

    /**
     * @param  Request  $request
     * @return array
     */
    protected function validatePayload(Request $request)
    {
        $validated = $request->validate([
            'name'                 => 'required|string|max:191',
            'frame_image'          => 'nullable|string|max:255',
            'badge_image'          => 'nullable|string|max:255',
            'product_codes'        => 'required|string',
            'privilege_title'      => 'nullable|string|max:255',
            'privilege_title_en'   => 'nullable|string|max:255',
            'privilege_content'    => 'nullable|string',
            'privilege_content_en' => 'nullable|string',
            'privilege_note'       => 'nullable|string|max:255',
            'privilege_note_en'    => 'nullable|string|max:255',
            'register_url'         => 'nullable|string|max:255',
            'detail_url'           => 'nullable|string|max:255',
            'priority'             => 'nullable|integer|min:0|max:9999',
            'start_at'             => 'nullable|date',
            'end_at'               => 'nullable|date|after_or_equal:start_at',
        ], [
            'name.required'          => 'Vui lòng nhập tên chương trình.',
            'product_codes.required' => 'Vui lòng nhập ít nhất 1 mã sản phẩm áp dụng.',
            'end_at.after_or_equal'  => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $codes = ProductPromoOverlay::parseCodeList($validated['product_codes']);
        if (empty($codes)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'product_codes' => ['Danh sách mã sản phẩm không hợp lệ. Vui lòng nhập ít nhất 1 mã SKU.'],
            ]);
        }

        $framePath = ProductPromoOverlay::normalizeAssetPath($validated['frame_image'] ?? '');
        $badgePath = ProductPromoOverlay::normalizeAssetPath($validated['badge_image'] ?? '');

        if ($framePath === '' && $badgePath === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'frame_image' => ['Vui lòng nhập ít nhất 1 đường dẫn ảnh Frame (Trang chủ/Danh mục) hoặc Badge (Trang chi tiết).'],
            ]);
        }

        $detailUrl = trim((string) ($validated['detail_url'] ?? ''));
        if ($detailUrl !== '') {
            $detailUrl = preg_replace('#^https?://(www\.)?(laptopre\.vn|winshop\.vn)#i', '', $detailUrl);
            if (!preg_match('#^https?://#i', $detailUrl) && strpos($detailUrl, '/') !== 0) {
                $detailUrl = '/' . ltrim($detailUrl, '/');
            }
        }

        return [
            'name'                 => trim($validated['name']),
            'frame_image'          => $framePath !== '' ? $framePath : null,
            'badge_image'          => $badgePath !== '' ? $badgePath : null,
            'product_codes'        => implode("\n", $codes),
            'privilege_title'      => trim((string) ($validated['privilege_title'] ?? '')) ?: null,
            'privilege_title_en'   => trim((string) ($validated['privilege_title_en'] ?? '')) ?: null,
            'privilege_content'    => trim((string) ($validated['privilege_content'] ?? '')) ?: null,
            'privilege_content_en' => trim((string) ($validated['privilege_content_en'] ?? '')) ?: null,
            'privilege_note'       => trim((string) ($validated['privilege_note'] ?? '')) ?: null,
            'privilege_note_en'    => trim((string) ($validated['privilege_note_en'] ?? '')) ?: null,
            'register_url'         => trim((string) ($validated['register_url'] ?? '')) ?: null,
            'detail_url'           => $detailUrl !== '' ? $detailUrl : null,
            'priority'             => (int) ($validated['priority'] ?? 0),
            'is_active'            => $request->boolean('is_active') ? 1 : 0,
            'start_at'             => !empty($validated['start_at']) ? str_replace('T', ' ', $validated['start_at']) : null,
            'end_at'               => !empty($validated['end_at']) ? str_replace('T', ' ', $validated['end_at']) : null,
        ];
    }
}
