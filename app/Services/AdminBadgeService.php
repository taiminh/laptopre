<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Thống kê nhanh số lượng tác vụ cần xử lý trên thanh sidebar Admin.
 * Cache 60 giây và tự làm mới khi Admin thao tác duyệt/sửa/quét/nén.
 */
class AdminBadgeService
{
    const CACHE_KEY = 'admin_sidebar_badges_v1';

    public static function clearCache()
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
        }
    }

    public function counts(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            $ordersNew = 0;
            try {
                if (Schema::hasTable('store_orders')) {
                    $ordersNew = (int) DB::table('store_orders')->where('status', 0)->count();
                }
            } catch (\Throwable $e) {
            }

            $b2bNew = 0;
            try {
                if (Schema::hasTable('b2b_contacts')) {
                    $b2bNew = (int) DB::table('b2b_contacts')->where('status', 'new')->count();
                }
            } catch (\Throwable $e) {
            }

            $reviewsPending = 0;
            try {
                if (Schema::hasTable('reviews')) {
                    $reviewsPending = (int) DB::table('reviews')->where('active', 0)->count();
                }
            } catch (\Throwable $e) {
            }

            $i18nPending = 0;
            try {
                if (Schema::hasTable('translation_jobs')) {
                    $i18nPending = (int) DB::table('translation_jobs')
                        ->whereIn('status', ['pending', 'failed'])
                        ->count();
                }
            } catch (\Throwable $e) {
            }

            $mediaIssues = 0;
            try {
                if (Schema::hasTable('media_optimize_logs')) {
                    $issueRows = DB::table('media_optimize_logs')
                        ->select('old_path_hash', 'status')
                        ->where('created_at', '>=', now()->subDays(7))
                        ->whereIn('status', ['failed', 'missing', 'optimized'])
                        ->orderBy('id', 'asc')
                        ->get();
                    $latestByHash = [];
                    foreach ($issueRows as $ir) {
                        $latestByHash[$ir->old_path_hash] = $ir->status;
                    }
                    foreach ($latestByHash as $st) {
                        if ($st === 'failed' || $st === 'missing') {
                            $mediaIssues++;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            $missingAvatars = 0;
            $siteAuditIssues = 0;
            try {
                /** @var SiteAuditService $audit */
                $audit = app(SiteAuditService::class);
                $imgReport = $audit->loadImageReport();
                $missingAvatars = (int) ($imgReport['checks']['img.product_avatar_missing']['count'] ?? 0);
                if ($imgReport && !empty($imgReport['checks'])) {
                    foreach ($imgReport['checks'] as $ck => $cv) {
                        $cnt = (int) ($cv['count'] ?? 0);
                        if ($cnt > 0 && in_array($ck, ['img.product_avatar_missing', 'img.product_avatar_heavy', 'img.banner_heavy'], true)) {
                            $siteAuditIssues += $cnt;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            // Đếm nhanh các lỗi SEO quan trọng trong DB để nhắc việc Admin
            try {
                $missingProdDesc = (int) DB::table('products')
                    ->where('active', 1)
                    ->where(function ($q) {
                        $q->whereNull('description')->orWhere('description', '');
                    })->count();
                $missingCatSeo = (int) DB::table('categories')
                    ->where('active', 1)
                    ->where(function ($q) {
                        $q->whereNull('title_seo')->orWhere('title_seo', '')
                          ->orWhereNull('description_seo')->orWhere('description_seo', '');
                    })->count();
                $missingBlogMeta = (int) DB::table('blogs')
                    ->where('active', 1)
                    ->where(function ($q) {
                        $q->whereNull('header')->orWhere('header', '')
                          ->orWhereNull('description')->orWhere('description', '');
                    })->count();
                $siteAuditIssues += $missingProdDesc + $missingCatSeo + $missingBlogMeta;
            } catch (\Throwable $e) {
            }

            if ($missingAvatars > 0) {
                $mediaIssues += $missingAvatars;
            }

            $salesTotal = $ordersNew + $b2bNew + $reviewsPending;
            $systemTotal = $siteAuditIssues + $mediaIssues;

            return [
                'orders_new'        => $ordersNew,
                'b2b_new'           => $b2bNew,
                'reviews_pending'   => $reviewsPending,
                'sales_total'       => $salesTotal,
                'i18n_pending'      => $i18nPending,
                'media_issues'      => $mediaIssues,
                'site_audit_issues' => $siteAuditIssues,
                'system_total'      => $systemTotal,
            ];
        });
    }
}
