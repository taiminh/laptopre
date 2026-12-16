<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class B2bContact extends Model
{
    // Chỉ định tên bảng (nếu không đặt theo chuẩn số nhiều của Laravel)
    protected $table = 'b2b_contacts';

    // Các trường được phép insert
    protected $fillable = [
        'customer_id',
        'gender',
        'name',
        'phone',
        'company',
        'masothue',
        'email',
        'note',
        'products_json',
        'status'
    ];

    // Ép kiểu tự động cột products_json từ string JSON sang Mảng (Array) khi truy vấn
    protected $casts = [
        'products_json' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo('App\Model\StoreCustomer', 'customer_id');
    }

    /**
     * Chỉ cho phép khách hàng chỉnh sửa yêu cầu báo giá B2B trong vòng 24 giờ kể từ lúc gửi.
     */
    public function canBeEditedByCustomer(): bool
    {
        if (!$this->created_at) {
            return false;
        }
        return $this->created_at->copy()->addHours(24)->isFuture();
    }

    /**
     * Văn bản đếm thời gian còn lại để chỉnh sửa (trong vòng 24 giờ).
     */
    public function editDeadlineText(bool $isEn = false): string
    {
        if (!$this->canBeEditedByCustomer()) {
            return '';
        }
        $deadline = $this->created_at->copy()->addHours(24);
        $mins = max(1, (int) now()->diffInMinutes($deadline, false));
        $h = (int) floor($mins / 60);
        $m = $mins % 60;

        if ($isEn) {
            return $h > 0
                ? ($h . 'h ' . $m . 'm left to edit')
                : ($m . 'm left to edit');
        }
        return $h > 0
            ? ('Còn ' . $h . ' giờ ' . $m . ' phút để chỉnh sửa')
            : ('Còn ' . $m . ' phút để chỉnh sửa');
    }

    /**
     * Giải mã an toàn products_json kể cả khi DB lưu dạng JSON string lồng 1 hoặc 2 lớp.
     */
    public function getParsedProductsAttribute(): array
    {
        $raw = $this->products_json;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            $raw = $decoded;
        }
        return is_array($raw) ? array_values($raw) : [];
    }

    public function statusMeta(bool $isEn = false): array
    {
        if (strtolower(trim((string) $this->status)) === 'contacted') {
            return [
                'label'     => $isEn ? 'Contacted' : 'Đã liên hệ',
                'tag_class' => 'th-tag--green',
            ];
        }
        return [
            'label'     => $isEn ? 'Pending' : 'Chờ phản hồi',
            'tag_class' => 'th-tag--amber',
        ];
    }
}