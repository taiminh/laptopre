<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\UserVoucher;
use App\Model\Voucher;
use App\Model\VoucherUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $q       = trim((string) $request->input('q', ''));
        $trigger = trim((string) $request->input('trigger', ''));
        $status  = trim((string) $request->input('status', ''));

        $query = Voucher::query()->orderBy('id', 'desc');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', '%' . $q . '%')
                    ->orWhere('name', 'like', '%' . $q . '%');
            });
        }

        if ($trigger !== '') {
            $query->where('trigger_type', $trigger);
        }

        if ($status === 'active') {
            $query->where('is_active', 1);
        } elseif ($status === 'inactive') {
            $query->where('is_active', 0);
        }

        $vouchers = $query->paginate(20)->appends($request->query());

        $kpi = [
            'total'          => Voucher::count(),
            'active'         => Voucher::where('is_active', 1)->count(),
            'total_usages'   => VoucherUsage::count(),
            'total_discount' => (float) VoucherUsage::sum('discount_amount'),
            'wallet_granted' => UserVoucher::count(),
        ];

        $typeLabels    = Voucher::productTypeLabels(false);
        $triggerLabels = Voucher::triggerTypeLabels();

        return view('admin.vouchers.index', compact(
            'vouchers',
            'kpi',
            'q',
            'trigger',
            'status',
            'typeLabels',
            'triggerLabels'
        ));
    }

    public function create()
    {
        $voucher       = new Voucher();
        $voucher->discount_type  = 'fixed';
        $voucher->apply_scope    = 'all';
        $voucher->trigger_type   = 'manual';
        $voucher->is_public      = true;
        $voucher->is_active      = true;
        $voucher->per_user_limit = 1;
        $voucher->min_order_amount = 0;

        $typeLabels    = Voucher::productTypeLabels(false);
        $triggerLabels = Voucher::triggerTypeLabels();

        return view('admin.vouchers.form', compact('voucher', 'typeLabels', 'triggerLabels'));
    }

    public function store(Request $request)
    {
        $data = $this->validatePayload($request);
        $data['created_by'] = auth()->id();

        $voucher = Voucher::create($data);

        return redirect()->route('admin.voucher.index')
            ->with('msg', 'Đã tạo mã giảm giá ' . $voucher->code . ' thành công!');
    }

    public function edit($id)
    {
        $voucher       = Voucher::findOrFail($id);
        $typeLabels    = Voucher::productTypeLabels(false);
        $triggerLabels = Voucher::triggerTypeLabels();

        return view('admin.vouchers.form', compact('voucher', 'typeLabels', 'triggerLabels'));
    }

    public function update(Request $request, $id)
    {
        $voucher = Voucher::findOrFail($id);
        $data = $this->validatePayload($request, $voucher->id);
        $voucher->fill($data);
        $voucher->save();

        // Đồng bộ code nếu admin đổi code
        UserVoucher::where('voucher_id', $voucher->id)
            ->where('status', 'available')
            ->update([
                'code'       => $voucher->code,
                'expires_at' => $voucher->expires_at,
            ]);

        return redirect()->route('admin.voucher.index')
            ->with('msg', 'Đã cập nhật mã giảm giá ' . $voucher->code . '!');
    }

    public function toggle($id)
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->is_active = !$voucher->is_active;
        $voucher->save();

        return redirect()->back()
            ->with('msg', ($voucher->is_active ? 'Đã bật' : 'Đã tạm dừng') . ' mã giảm giá ' . $voucher->code . '.');
    }

    public function destroy($id)
    {
        $voucher = Voucher::findOrFail($id);
        $code = $voucher->code;
        DB::transaction(function () use ($voucher) {
            UserVoucher::where('voucher_id', $voucher->id)->delete();
            $voucher->delete();
        });

        return redirect()->route('admin.voucher.index')
            ->with('msg', 'Đã xóa mã giảm giá ' . $code . '.');
    }

    public function usages($id)
    {
        $voucher = Voucher::findOrFail($id);
        $usages = VoucherUsage::with('customer')
            ->where('voucher_id', $voucher->id)
            ->orderBy('id', 'desc')
            ->paginate(30);

        $walletCount = UserVoucher::where('voucher_id', $voucher->id)->count();
        $walletAvailable = UserVoucher::where('voucher_id', $voucher->id)->where('status', 'available')->count();
        $totalDiscount = (float) VoucherUsage::where('voucher_id', $voucher->id)->sum('discount_amount');

        return view('admin.vouchers.usages', compact(
            'voucher',
            'usages',
            'walletCount',
            'walletAvailable',
            'totalDiscount'
        ));
    }

    private function validatePayload(Request $request, $ignoreId = null)
    {
        $cleanCode = strtoupper(preg_replace('/\s+/', '', (string) $request->input('code', '')));
        $request->merge(['code' => $cleanCode]);

        $validTypes = array_keys(Voucher::productTypeLabels(false));

        $validated = $request->validate([
            'code'                => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('vouchers', 'code')->ignore($ignoreId)],
            'name'                => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string', 'max:1000'],
            'discount_type'       => ['required', 'in:fixed,percent'],
            'discount_value'      => ['required', 'numeric', 'min:1'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount'    => ['nullable', 'numeric', 'min:0'],
            'apply_scope'         => ['required', 'in:all,types'],
            'applicable_types'    => ['nullable', 'array'],
            'applicable_types.*'  => ['string', Rule::in($validTypes)],
            'trigger_type'        => ['required', 'in:manual,zalo_welcome,campaign'],
            'usage_limit'         => ['nullable', 'integer', 'min:1'],
            'per_user_limit'      => ['nullable', 'integer', 'min:0'],
            'starts_at'           => ['nullable', 'date'],
            'expires_at'          => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.regex'    => 'Mã giảm giá chỉ gồm chữ hoa không dấu, số, gạch ngang (-) hoặc gạch dưới (_).',
            'code.unique'   => 'Mã giảm giá này đã tồn tại.',
            'name.required' => 'Vui lòng nhập tên chương trình giảm giá.',
        ]);

        if ($validated['discount_type'] === 'percent' && (float) $validated['discount_value'] > 100) {
            $validated['discount_value'] = 100;
        }

        $applyScope = $validated['apply_scope'];
        $types = ($applyScope === 'types') ? array_values(array_unique((array) ($validated['applicable_types'] ?? []))) : null;
        if ($applyScope === 'types' && empty($types)) {
            $applyScope = 'all';
            $types = null;
        }

        return [
            'code'                => $cleanCode,
            'name'                => trim($validated['name']),
            'description'         => trim((string) ($validated['description'] ?? '')) ?: null,
            'discount_type'       => $validated['discount_type'],
            'discount_value'      => (float) $validated['discount_value'],
            'max_discount_amount' => ($validated['discount_type'] === 'percent' && !empty($validated['max_discount_amount']))
                ? (float) $validated['max_discount_amount']
                : null,
            'min_order_amount'    => max(0, (float) ($validated['min_order_amount'] ?? 0)),
            'apply_scope'         => $applyScope,
            'applicable_types'    => $types,
            'trigger_type'        => $validated['trigger_type'],
            'is_public'           => $request->has('is_public') ? 1 : 0,
            'require_login'       => ($validated['trigger_type'] === 'zalo_welcome' || $request->has('require_login')) ? 1 : 0,
            'usage_limit'         => !empty($validated['usage_limit']) ? (int) $validated['usage_limit'] : null,
            'per_user_limit'      => isset($validated['per_user_limit']) && $validated['per_user_limit'] !== '' ? (int) $validated['per_user_limit'] : 1,
            'starts_at'           => !empty($validated['starts_at']) ? $validated['starts_at'] : null,
            'expires_at'          => !empty($validated['expires_at']) ? $validated['expires_at'] : null,
            'is_active'           => $request->has('is_active') ? 1 : 0,
        ];
    }
}
