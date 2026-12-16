<?php

namespace App\Console\Commands;

use App\Model\StoreCustomer;
use App\Services\ZaloAuthService;
use Illuminate\Console\Command;

class ZaloResetToken extends Command
{
    protected $signature = 'zalo:reset-token
                            {--if-expiring : Chỉ reset OA access_token nếu chưa có hoặc sắp hết hạn trong 2 giờ}
                            {--refresh-token= : Nạp refresh_token mới (từ Zalo API Explorer) vào DB và reset ngay access_token}
                            {--user= : ID khách hàng (store_customers.id) cần reset User Access Token qua refresh_token}
                            {--status : Chỉ xem trạng thái token hiện tại (ẩn chuỗi bí mật)}';

    protected $description = 'Reset hoặc kiểm tra trạng thái Zalo OA/User Access Token qua OAuth v4 refresh_token';

    public function handle(ZaloAuthService $zalo)
    {
        if ($this->option('status')) {
            $status = $zalo->getOaTokenStatus();
            $this->info('=== ZALO OA TOKEN STATUS ===');
            $this->line('App configured    : ' . ($status['app_configured'] ? 'YES' : 'NO'));
            $this->line('Has access_token  : ' . ($status['has_access_token'] ? 'YES' : 'NO'));
            $this->line('Has refresh_token : ' . ($status['has_refresh_token'] ? 'YES' : 'NO') . ' (source: ' . $status['refresh_source'] . ')');
            $this->line('Expires at        : ' . ($status['expires_at'] ?: 'N/A'));
            $this->line('Last refreshed at : ' . ($status['last_refreshed_at'] ?: 'N/A'));
            if (!empty($status['last_error'])) {
                $this->warn('Last error        : ' . $status['last_error']);
            }
            return 0;
        }

        $userId = $this->option('user');
        if ($userId !== null && $userId !== '') {
            $customer = StoreCustomer::find((int) $userId);
            if (!$customer) {
                $this->error('Không tìm thấy khách hàng #' . (int) $userId);
                return 1;
            }
            if (empty($customer->zalo_refresh_token)) {
                $this->error('Khách hàng #' . $customer->id . ' chưa có zalo_refresh_token (cần đăng nhập lại qua /login/zalo).');
                return 1;
            }
            $newUserToken = $zalo->resetCustomerUserToken($customer, true);
            if (!$newUserToken) {
                $this->error('Reset User Access Token thất bại (refresh_token có thể đã hết hạn 30 ngày hoặc đã dùng).');
                return 1;
            }
            $this->info('Reset User Access Token thành công cho khách hàng #' . $customer->id . ' (hết hạn: ' . optional($customer->zalo_token_expires_at)->toDateTimeString() . ').');
            return 0;
        }

        if (!$zalo->isConfigured()) {
            $this->error('Thiếu ZALO_APP_ID hoặc ZALO_APP_SECRET trong cấu hình.');
            return 1;
        }

        $seedRefresh = trim((string) $this->option('refresh-token'));
        if ($seedRefresh !== '') {
            $res = $zalo->seedOaRefreshToken($seedRefresh);
            if (!empty($res['ok'])) {
                $this->info('Đã nạp refresh_token mới vào DB và reset OA access_token thành công (hết hạn: ' . ($res['expires_at'] ?: 'N/A') . ').');
                return 0;
            }
            $this->error('Không reset được OA token với refresh_token đã nhập: ' . ($res['message'] ?? 'Unknown error'));
            return 1;
        }

        if ($this->option('if-expiring')) {
            $res = $zalo->resetOaAccessTokenIfExpiring(120);
            if ($res['reason'] === 'not_configured') {
                $this->line('Chưa cấu hình OA refresh_token — bỏ qua.');
                return 0;
            }
            if ($res['reason'] === 'still_valid') {
                $this->line('OA access_token còn hạn đến ' . ($res['expires_at'] ?: 'N/A') . ' — không cần reset.');
                return 0;
            }
            if (!empty($res['refreshed'])) {
                $this->info('Đã tự động reset OA access_token thành công (hết hạn mới: ' . ($res['expires_at'] ?: 'N/A') . ').');
                return 0;
            }
            $this->error('Tự động reset OA access_token thất bại: ' . ($res['reason'] ?? 'Unknown error'));
            return 1;
        }

        $token = $zalo->getOaAccessToken(true, false);
        if (!$token) {
            $status = $zalo->getOaTokenStatus();
            $this->error('Reset OA access_token thất bại: ' . ($status['last_error'] ?: 'Thiếu hoặc sai refresh_token (hãy lấy mới từ Zalo API Explorer / /admin/zalo/oa-connect).'));
            return 1;
        }

        $status = $zalo->getOaTokenStatus();
        $this->info('Reset OA access_token & xoay vòng refresh_token thành công! Hết hạn mới: ' . ($status['expires_at'] ?: 'N/A'));
        return 0;
    }
}
