<?php

namespace App\Http\Middleware;

use App\Model\StoreCustomer;
use App\Services\ZaloAuthService;
use Closure;

class AutoRefreshCustomerToken
{
    /**
     * Tự động làm mới User Access Token Zalo của khách hàng bằng refresh_token
     * khi token sắp hết hạn (hiệu lực 1 giờ theo chuẩn Zalo OAuth v4).
     */
    public function handle($request, Closure $next)
    {
        $customerId = session('current_customer_id');
        if ($customerId) {
            try {
                $customer = StoreCustomer::find($customerId);
                if (
                    $customer &&
                    !empty($customer->zalo_refresh_token) &&
                    (!$customer->zalo_token_expires_at || $customer->zalo_token_expires_at->lte(now()->addMinutes(5)))
                ) {
                    app(ZaloAuthService::class)->resetCustomerUserToken($customer, false);
                }
            } catch (\Throwable $e) {
                \Log::info('AutoRefreshCustomerToken skipped: ' . $e->getMessage());
            }
        }

        return $next($request);
    }
}
