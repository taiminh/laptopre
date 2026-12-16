<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class AdminActivityLog extends Model
{
    protected $table = 'admin_activity_logs';

    public $timestamps = false;

    protected $dates = ['created_at'];

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'user_role_label',
        'module',
        'action',
        'status',
        'status_code',
        'method',
        'route_name',
        'url',
        'target_type',
        'target_id',
        'description',
        'payload',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    public static function roleLabelForUser($user)
    {
        if (!$user) {
            return 'Chưa đăng nhập';
        }
        $role = (int) ($user->role ?? -1);
        $active = (int) ($user->active ?? 0);

        if ($role === 0) {
            return 'Super Admin';
        }
        if ($role === 3) {
            return 'Admin (Vận hành)';
        }
        if ($role === 1) {
            return 'Bán hàng / Xem đơn';
        }
        if ($role === 2) {
            return $active === 1 ? 'Biên tập / Đăng bài' : 'Nhân viên sửa giá';
        }
        return 'Nhân viên #' . $role;
    }
}
