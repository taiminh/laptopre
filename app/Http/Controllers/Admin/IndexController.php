<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Model\Banner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class IndexController extends Controller
{
    /**
     * Bản đồ tên tiếng Việt thân thiện cho cột products.type
     */
    private function productTypeLabels()
    {
        return [
            'laptop'             => 'Laptop',
            'may-ban'            => 'PC Máy bàn',
            'phu-kien'           => 'Phụ kiện',
            'man-hinh-may-tinh'  => 'Màn hình máy tính',
            'phan-mem'           => 'Phần mềm',
            'linh-kien-laptop'   => 'Linh kiện Laptop',
            'linh-kien-pc'       => 'Linh kiện PC',
            'ram-laptop'         => 'RAM Laptop',
            'ram-desktop'        => 'RAM Desktop',
            'ssd'                => 'Ổ cứng SSD',
            'thiet-bi-van-phong' => 'Thiết bị văn phòng',
            'hang-thanh-ly'      => 'Hàng thanh lý',
            'may-tinh-bang'      => 'Máy tính bảng',
            'thiet-bi-mang'      => 'Thiết bị mạng',
            'thiet-bi-luu-tru'   => 'Thiết bị lưu trữ',
            'dong-ho'            => 'Đồng hồ',
            'dien-thoai'         => 'Điện thoại',
        ];
    }

    /**
     * Phân tích khoảng thời gian lọc (mặc định 7 ngày qua — tuần vừa rồi)
     */
    private function resolveDateRange(Request $request)
    {
        $range = $request->get('range', '7d');
        $now = Carbon::now();

        if ($range === 'today') {
            $start = $now->copy()->startOfDay();
            $end   = $now->copy()->endOfDay();
            $label = 'Hôm nay (' . $now->format('d/m/Y') . ')';
            $days  = 1;
        } elseif ($range === '30d') {
            $start = $now->copy()->subDays(29)->startOfDay();
            $end   = $now->copy()->endOfDay();
            $label = '30 ngày qua';
            $days  = 30;
        } elseif ($range === '90d') {
            $start = $now->copy()->subDays(89)->startOfDay();
            $end   = $now->copy()->endOfDay();
            $label = '90 ngày qua';
            $days  = 90;
        } elseif ($range === 'all') {
            $minDate = DB::table('products')->min('updated_at');
            $start = $minDate ? Carbon::parse($minDate)->startOfDay() : $now->copy()->subYear()->startOfDay();
            $end   = $now->copy()->endOfDay();
            $label = 'Toàn thời gian';
            $days  = max(1, $start->diffInDays($end) + 1);
        } elseif ($range === 'custom' && $request->filled('from') && $request->filled('to')) {
            try {
                $start = Carbon::parse($request->get('from'))->startOfDay();
                $end   = Carbon::parse($request->get('to'))->endOfDay();
                if ($start->gt($end)) {
                    $tmp = $start;
                    $start = $end->copy()->startOfDay();
                    $end = $tmp->copy()->endOfDay();
                }
            } catch (\Throwable $e) {
                $start = $now->copy()->subDays(6)->startOfDay();
                $end   = $now->copy()->endOfDay();
                $range = '7d';
            }
            $label = $start->format('d/m/Y') . ' – ' . $end->format('d/m/Y');
            $days  = max(1, $start->diffInDays($end) + 1);
        } else {
            $range = '7d';
            $start = $now->copy()->subDays(6)->startOfDay();
            $end   = $now->copy()->endOfDay();
            $label = '7 ngày qua (Tuần vừa rồi)';
            $days  = 7;
        }

        // Kỳ trước liền kề để tính % tăng/giảm (không áp dụng cho "all")
        $prevStart = $start->copy()->subDays($days);
        $prevEnd   = $start->copy()->subSecond();

        return [
            'range'     => $range,
            'start'     => $start,
            'end'       => $end,
            'prevStart' => $prevStart,
            'prevEnd'   => $prevEnd,
            'days'      => $days,
            'label'     => $label,
            'fromStr'   => $start->format('Y-m-d'),
            'toStr'     => $end->format('Y-m-d'),
        ];
    }

    /**
     * Tính phần trăm biến động so với kỳ trước
     */
    private function calcDelta($current, $previous, $isAll = false)
    {
        if ($isAll) {
            return null;
        }
        if ($previous == 0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    public function index(Request $request)
    {
        $period      = $this->resolveDateRange($request);
        $start       = $period['start'];
        $end         = $period['end'];
        $prevStart   = $period['prevStart'];
        $prevEnd     = $period['prevEnd'];
        $isAll       = ($period['range'] === 'all');
        $filterType  = trim((string) $request->get('type', ''));
        $actionMode  = $request->get('action_mode', 'all'); // all | created | edited
        $typeLabels  = $this->productTypeLabels();

        // ============================================================
        // 1. KPI SẢN PHẨM & CẤU HÌNH (CÓ SO SÁNH KỲ TRƯỚC)
        // ============================================================
        $prodSummary = DB::table('products')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_count')
            ->selectRaw('SUM(CASE WHEN active != 1 OR active IS NULL THEN 1 ELSE 0 END) as inactive_count')
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as created_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? AND (created_at IS NULL OR created_at < ?) THEN 1 ELSE 0 END) as edited_only_period', [$start, $end, $start])
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_prev', [$prevStart, $prevEnd])
            ->selectRaw('SUM(CASE WHEN active = 1 AND (min_price IS NULL OR min_price <= 0) THEN 1 ELSE 0 END) as zero_price_active')
            ->selectRaw("SUM(CASE WHEN active = 1 AND (picture IS NULL OR picture = '' OR picture LIKE '%no-image%') THEN 1 ELSE 0 END) as missing_picture_active")
            ->selectRaw('SUM(CASE WHEN active = 1 AND flash_sale = 1 THEN 1 ELSE 0 END) as flash_sale_count')
            ->first();

        $configSummary = DB::table('configs')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_count')
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as created_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_prev', [$prevStart, $prevEnd])
            ->selectRaw('SUM(CASE WHEN active = 1 AND sl_inventory > 0 THEN sl_inventory ELSE 0 END) as total_stock')
            ->selectRaw('SUM(CASE WHEN active = 1 AND (sl_inventory > 0 OR inventory = 1) THEN 1 ELSE 0 END) as in_stock_configs')
            ->selectRaw('SUM(CASE WHEN active = 1 AND (sl_inventory IS NULL OR sl_inventory <= 0) AND (inventory IS NULL OR inventory = 0) THEN 1 ELSE 0 END) as out_of_stock_configs')
            ->selectRaw('SUM(CASE WHEN active = 1 AND (price_promotion IS NULL OR price_promotion <= 0) AND (price IS NULL OR price <= 0) THEN 1 ELSE 0 END) as zero_price_configs')
            ->first();

        // ============================================================
        // 2. ĐƠN HÀNG & DOANH THU (store_orders + store_customers)
        // ============================================================
        $orderSummary = DB::table('store_orders')
            ->selectRaw('COUNT(*) as total_all')
            ->selectRaw('COALESCE(SUM(final_amount), 0) as revenue_all')
            ->selectRaw('SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending_count')
            ->selectRaw('SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as processing_count')
            ->selectRaw('SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as completed_count')
            ->selectRaw('SUM(CASE WHEN status = 3 THEN 1 ELSE 0 END) as canceled_count')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as orders_period', [$start, $end])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status != 3 THEN final_amount ELSE 0 END), 0) as revenue_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as orders_prev', [$prevStart, $prevEnd])
            ->selectRaw('COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status != 3 THEN final_amount ELSE 0 END), 0) as revenue_prev', [$prevStart, $prevEnd])
            ->first();

        $customerStats = DB::table('store_customers')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as new_period', [$start, $end])
            ->first();

        // ============================================================
        // 3. LƯỢT TRUY CẬP & TƯƠNG TÁC TƯ VẤN (trackings)
        // ============================================================
        $trackingPeriod = DB::table('trackings')
            ->whereBetween('tracking_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->selectRaw('COALESCE(SUM(visitors_count), 0) as visitors')
            ->selectRaw('COALESCE(SUM(clicked_visitors_count), 0) as clicked_visitors')
            ->selectRaw('COALESCE(SUM(total_clicks), 0) as total_clicks')
            ->selectRaw('COALESCE(SUM(fb_clicks), 0) as fb_clicks')
            ->selectRaw('COALESCE(SUM(zalo_clicks), 0) as zalo_clicks')
            ->selectRaw('COALESCE(SUM(chat_clicks), 0) as chat_clicks')
            ->first();

        $trackingPrev = DB::table('trackings')
            ->whereBetween('tracking_date', [$prevStart->format('Y-m-d'), $prevEnd->format('Y-m-d')])
            ->selectRaw('COALESCE(SUM(visitors_count), 0) as visitors')
            ->selectRaw('COALESCE(SUM(total_clicks), 0) as total_clicks')
            ->first();

        // ============================================================
        // 4. VIỆC CẦN XỬ LÝ NGAY (ACTION CENTER)
        // ============================================================
        $pendingReviews = DB::table('reviews')->where('active', 0)->count();
        $totalReviews   = DB::table('reviews')->count();
        $newReviewsPeriod = DB::table('reviews')->whereBetween('created_at', [$start, $end])->count();
        $avgReviewScore = round((float) DB::table('reviews')->where('active', 1)->avg('review'), 2);

        $pendingB2b = Schema::hasTable('b2b_contacts')
            ? DB::table('b2b_contacts')->whereIn('status', ['new', '0', 'pending'])->count()
            : 0;
        $pendingComplaints = Schema::hasTable('complaints')
            ? DB::table('complaints')->where('status', 0)->count()
            : 0;

        // ============================================================
        // 5. DỮ LIỆU BIỂU ĐỒ THEO TỪNG NGÀY (CHART.JS)
        // ============================================================
        // Giới hạn tối đa 31 điểm gần nhất trên biểu đồ nếu chọn "all" hoặc > 31 ngày để đồ thị luôn sắc nét
        $chartStart = ($period['days'] > 31) ? $end->copy()->subDays(29)->startOfDay() : $start->copy();
        $chartEnd   = $end->copy();

        $prodCreatedByDay = DB::table('products')
            ->selectRaw('DATE(created_at) as d, COUNT(*) as cnt')
            ->whereBetween('created_at', [$chartStart, $chartEnd])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('cnt', 'd')
            ->toArray();

        $prodUpdatedByDay = DB::table('products')
            ->selectRaw('DATE(updated_at) as d, COUNT(*) as cnt')
            ->whereBetween('updated_at', [$chartStart, $chartEnd])
            ->groupBy(DB::raw('DATE(updated_at)'))
            ->pluck('cnt', 'd')
            ->toArray();

        $cfgUpdatedByDay = DB::table('configs')
            ->selectRaw('DATE(updated_at) as d, COUNT(*) as cnt')
            ->whereBetween('updated_at', [$chartStart, $chartEnd])
            ->groupBy(DB::raw('DATE(updated_at)'))
            ->pluck('cnt', 'd')
            ->toArray();

        $trackingByDay = DB::table('trackings')
            ->whereBetween('tracking_date', [$chartStart->format('Y-m-d'), $chartEnd->format('Y-m-d')])
            ->get()
            ->keyBy('tracking_date');

        $chartLabels        = [];
        $chartProdCreated   = [];
        $chartProdUpdated   = [];
        $chartCfgUpdated    = [];
        $chartVisitors      = [];
        $chartFbClicks      = [];
        $chartZaloClicks    = [];
        $chartChatClicks    = [];

        $cursor = $chartStart->copy();
        while ($cursor->lte($chartEnd)) {
            $dKey = $cursor->format('Y-m-d');
            $chartLabels[]      = $cursor->format('d/m');
            $chartProdCreated[] = (int) ($prodCreatedByDay[$dKey] ?? 0);
            $chartProdUpdated[] = (int) ($prodUpdatedByDay[$dKey] ?? 0);
            $chartCfgUpdated[]  = (int) ($cfgUpdatedByDay[$dKey] ?? 0);

            $trRow = $trackingByDay->get($dKey);
            $chartVisitors[]   = $trRow ? (int) $trRow->visitors_count : 0;
            $chartFbClicks[]   = $trRow ? (int) $trRow->fb_clicks : 0;
            $chartZaloClicks[] = $trRow ? (int) $trRow->zalo_clicks : 0;
            $chartChatClicks[] = $trRow ? (int) $trRow->chat_clicks : 0;

            $cursor->addDay();
        }

        // ============================================================
        // 6. THỐNG KÊ CHI TIẾT THEO TỪNG NGÀNH HÀNG (products.type)
        // ============================================================
        $byTypeRaw = DB::table('products')
            ->select('type')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_cnt')
            ->selectRaw('SUM(CASE WHEN active != 1 OR active IS NULL THEN 1 ELSE 0 END) as hidden_cnt')
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as created_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN active = 1 AND (min_price IS NULL OR min_price <= 0) THEN 1 ELSE 0 END) as zero_price')
            ->groupBy('type')
            ->orderByDesc('updated_period')
            ->orderByDesc('total')
            ->get();

        // Join configs -> colors -> products để đếm cấu hình cập nhật & tồn kho theo từng ngành hàng
        $cfgByType = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->join('products', 'products.id', '=', 'colors.product_id')
            ->select('products.type')
            ->selectRaw('COUNT(configs.id) as cfg_total')
            ->selectRaw('SUM(CASE WHEN configs.updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as cfg_updated_period', [$start, $end])
            ->selectRaw('SUM(CASE WHEN configs.active = 1 AND configs.sl_inventory > 0 THEN configs.sl_inventory ELSE 0 END) as stock_sum')
            ->groupBy('products.type')
            ->get()
            ->keyBy('type');

        $typeBreakdown = [];
        foreach ($byTypeRaw as $row) {
            $tKey = (string) ($row->type ?: 'other');
            $cfgInfo = $cfgByType->get($row->type);
            $typeBreakdown[] = [
                'type'               => $tKey,
                'label'              => $typeLabels[$tKey] ?? ucfirst(str_replace('-', ' ', $tKey)),
                'total'              => (int) $row->total,
                'active_cnt'         => (int) $row->active_cnt,
                'hidden_cnt'         => (int) $row->hidden_cnt,
                'created_period'     => (int) $row->created_period,
                'updated_period'     => (int) $row->updated_period,
                'cfg_total'          => $cfgInfo ? (int) $cfgInfo->cfg_total : 0,
                'cfg_updated_period' => $cfgInfo ? (int) $cfgInfo->cfg_updated_period : 0,
                'stock_sum'          => $cfgInfo ? (int) $cfgInfo->stock_sum : 0,
                'zero_price'         => (int) $row->zero_price,
                'update_pct'         => $row->total > 0 ? round(($row->updated_period / $row->total) * 100, 1) : 0,
            ];
        }

        // ============================================================
        // 7. NHẬT KÝ SẢN PHẨM VỪA CẬP NHẬT TRONG KỲ (50 MỚI NHẤT)
        // ============================================================
        $recentProductsQuery = DB::table('products')
            ->leftJoin('colors', 'colors.product_id', '=', 'products.id')
            ->leftJoin('configs', 'configs.color_id', '=', 'colors.id')
            ->select(
                'products.id',
                'products.name',
                'products.slug',
                'products.sku',
                'products.masanpham',
                'products.type',
                'products.picture',
                'products.active',
                'products.min_price',
                'products.created_at',
                'products.updated_at',
                DB::raw('COUNT(DISTINCT configs.id) as config_count'),
                DB::raw('COALESCE(SUM(CASE WHEN configs.active = 1 AND configs.sl_inventory > 0 THEN configs.sl_inventory ELSE 0 END), 0) as total_stock')
            )
            ->whereBetween('products.updated_at', [$start, $end]);

        if ($filterType !== '') {
            $recentProductsQuery->where('products.type', $filterType);
        }
        if ($actionMode === 'created') {
            $recentProductsQuery->whereBetween('products.created_at', [$start, $end]);
        } elseif ($actionMode === 'edited') {
            $recentProductsQuery->where(function ($q) use ($start) {
                $q->whereNull('products.created_at')
                  ->orWhere('products.created_at', '<', $start);
            });
        }

        $recentUpdatedProducts = $recentProductsQuery
            ->groupBy(
                'products.id',
                'products.name',
                'products.slug',
                'products.sku',
                'products.masanpham',
                'products.type',
                'products.picture',
                'products.active',
                'products.min_price',
                'products.created_at',
                'products.updated_at'
            )
            ->orderByDesc('products.updated_at')
            ->limit(50)
            ->get();

        // ============================================================
        // 8. NHẬT KÝ CẤU HÌNH (GIÁ / TỒN KHO) VỪA CẬP NHẬT TRONG KỲ (40 MỚI NHẤT)
        // ============================================================
        $recentConfigsQuery = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->join('products', 'products.id', '=', 'colors.product_id')
            ->select(
                'configs.id',
                'configs.name as config_name',
                'configs.masanpham',
                'configs.price',
                'configs.price_promotion',
                'configs.price_online',
                'configs.sl_inventory',
                'configs.inventory',
                'configs.active',
                'configs.updated_at',
                'products.id as product_id',
                'products.name as product_name',
                'products.type as product_type'
            )
            ->whereBetween('configs.updated_at', [$start, $end]);

        if ($filterType !== '') {
            $recentConfigsQuery->where('products.type', $filterType);
        }

        $recentUpdatedConfigs = $recentConfigsQuery
            ->orderByDesc('configs.updated_at')
            ->limit(40)
            ->get();

        // ============================================================
        // 9. ĐƠN HÀNG MỚI NHẤT & TOP SẢN PHẨM ĐẶT MUA NHIỀU NHẤT
        // ============================================================
        $recentOrders = DB::table('store_orders')
            ->leftJoin('store_customers', 'store_customers.id', '=', 'store_orders.customer_id')
            ->select(
                'store_orders.id',
                'store_orders.final_amount',
                'store_orders.status',
                'store_orders.delivery_type',
                'store_orders.payment_method',
                'store_orders.created_at',
                'store_customers.name as customer_name',
                'store_customers.phone_number as customer_phone'
            )
            ->orderByDesc('store_orders.created_at')
            ->limit(8)
            ->get();

        $topOrderedProducts = DB::table('store_order_items')
            ->select('product_id', 'product_name', DB::raw('SUM(qty) as total_qty'), DB::raw('SUM(price * qty) as total_sales'))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get();

        // ============================================================
        // 10. NỘI DUNG (BLOG, CHÍNH SÁCH, CHIẾN DỊCH, ĐA NGÔN NGỮ) & FLASH SALE
        // ============================================================
        $blogStats = DB::table('blogs')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_cnt')
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_period', [$start, $end])
            ->selectRaw('COALESCE(SUM(count), 0) as total_views')
            ->first();

        $policyStats = DB::table('policies')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN type = 'active' THEN 1 ELSE 0 END) as active_cnt")
            ->selectRaw("SUM(CASE WHEN type != 'active' OR type IS NULL THEN 1 ELSE 0 END) as hidden_cnt")
            ->selectRaw('SUM(CASE WHEN updated_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as updated_period', [$start, $end])
            ->selectRaw("SUM(CASE WHEN answer_en IS NOT NULL AND answer_en != '' THEN 1 ELSE 0 END) as translated_en")
            ->first();

        $promoStats = [
            'campaigns_active' => Schema::hasTable('campaigns') ? DB::table('campaigns')->where('is_active', 1)->count() : 0,
            'campaign_items'   => Schema::hasTable('campaign_items') ? DB::table('campaign_items')->where('is_active', 1)->count() : 0,
            'upsales_active'   => Schema::hasTable('upsales') ? DB::table('upsales')->where('is_active', 1)->count() : 0,
            'flash_active'     => Schema::hasTable('flash_sales') ? DB::table('flash_sales')->where('active', 1)->count() : 0,
        ];

        // ============================================================
        // 11. DANH SÁCH TRỰC TIẾP: SP ĐANG BÁN GIÁ 0Đ & CẤU HÌNH BẬT CHƯA CÓ GIÁ
        // ============================================================
        $zeroPriceProducts = DB::table('products')
            ->leftJoin('colors', 'colors.product_id', '=', 'products.id')
            ->leftJoin('configs', 'configs.color_id', '=', 'colors.id')
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.type',
                'products.picture',
                'products.min_price',
                'products.updated_at',
                DB::raw('COUNT(DISTINCT configs.id) as config_count'),
                DB::raw('COALESCE(MAX(configs.price_promotion), 0) as max_cfg_price')
            )
            ->where('products.active', 1)
            ->where(function ($q) {
                $q->whereNull('products.min_price')->orWhere('products.min_price', '<=', 0);
            })
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.type', 'products.picture', 'products.min_price', 'products.updated_at')
            ->orderByDesc('products.updated_at')
            ->limit(100)
            ->get();

        $zeroPriceConfigs = DB::table('configs')
            ->join('colors', 'colors.id', '=', 'configs.color_id')
            ->join('products', 'products.id', '=', 'colors.product_id')
            ->select(
                'configs.id',
                'configs.name as config_name',
                'configs.masanpham',
                'configs.price',
                'configs.price_promotion',
                'configs.sl_inventory',
                'configs.updated_at',
                'products.id as product_id',
                'products.name as product_name',
                'products.type as product_type',
                'products.active as product_active'
            )
            ->where('configs.active', 1)
            ->where(function ($q) {
                $q->whereNull('configs.price_promotion')->orWhere('configs.price_promotion', '<=', 0);
            })
            ->where(function ($q) {
                $q->whereNull('configs.price')->orWhere('configs.price', '<=', 0);
            })
            ->orderByDesc('configs.updated_at')
            ->limit(100)
            ->get();

        // ============================================================
        // 12. TRACKING FULL CSDL ĐA NGÔN NGỮ TIẾNG ANH (12 BẢNG NỘI DUNG)
        // ============================================================
        $entityDoneMap = Schema::hasTable('entity_translations')
            ? DB::table('entity_translations')
                ->where('locale', 'en')
                ->select('entity_type', DB::raw('COUNT(DISTINCT entity_id) as cnt'))
                ->groupBy('entity_type')
                ->pluck('cnt', 'entity_type')
                ->toArray()
            : [];

        $uiViTotal = Schema::hasTable('ui_translations') ? DB::table('ui_translations')->where('locale', 'vi')->count() : 0;
        $uiEnDone  = Schema::hasTable('ui_translations') ? DB::table('ui_translations')->where('locale', 'en')->whereNotNull('value')->where('value', '!=', '')->count() : 0;

        $prodActiveTotal = (int) $prodSummary->active_count;
        $prodEnDone = Schema::hasTable('product_translations')
            ? DB::table('product_translations')
                ->join('products', 'products.id', '=', 'product_translations.product_id')
                ->where('products.active', 1)
                ->where('product_translations.locale', 'en')
                ->distinct('product_translations.product_id')
                ->count('product_translations.product_id')
            : 0;

        $cfgActiveTotal = (int) $configSummary->active_count;
        $cfgEnDone = Schema::hasTable('config_translations')
            ? DB::table('config_translations')
                ->join('configs', 'configs.id', '=', 'config_translations.config_id')
                ->where('configs.active', 1)
                ->where('config_translations.locale', 'en')
                ->distinct('config_translations.config_id')
                ->count('config_translations.config_id')
            : 0;

        $catTotal = DB::table('categories')->count();
        $catEnDone = Schema::hasTable('category_translations')
            ? DB::table('category_translations')->where('locale', 'en')->distinct('category_id')->count('category_id')
            : 0;

        $blogActiveTotal = (int) $blogStats->active_cnt;
        $blogEnDone = Schema::hasTable('blog_translations')
            ? DB::table('blog_translations')
                ->join('blogs', 'blogs.id', '=', 'blog_translations.blog_id')
                ->where('blogs.active', 1)
                ->where('blog_translations.locale', 'en')
                ->distinct('blog_translations.blog_id')
                ->count('blog_translations.blog_id')
            : 0;

        $catBlogTotal = Schema::hasTable('category_blogs') ? DB::table('category_blogs')->count() : 0;
        $catBlogEnDone = (int) ($entityDoneMap['category_blog'] ?? 0);

        // Policy: đếm cả cột answer_en/question_en lẫn bảng entity_translations[policy]
        $policyActiveTotal = (int) $policyStats->active_cnt;
        $policyActiveEnDone = DB::table('policies')
            ->where('type', 'active')
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('answer_en')->where('answer_en', '!=', '');
                })->orWhereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('entity_translations')
                        ->whereColumn('entity_translations.entity_id', 'policies.id')
                        ->where('entity_translations.entity_type', 'policy')
                        ->where('entity_translations.locale', 'en');
                });
            })
            ->count();

        $policyAllTotal = (int) $policyStats->total;
        $policyAllEnDone = DB::table('policies')
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('answer_en')->where('answer_en', '!=', '');
                })->orWhereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('entity_translations')
                        ->whereColumn('entity_translations.entity_id', 'policies.id')
                        ->where('entity_translations.entity_type', 'policy')
                        ->where('entity_translations.locale', 'en');
                });
            })
            ->count();

        $catPolicyTotal = Schema::hasTable('category_policies') ? DB::table('category_policies')->count() : 0;
        $catPolicyEnDone = Schema::hasTable('category_policies')
            ? DB::table('category_policies')
                ->where(function ($q) {
                    $q->where(function ($q2) {
                        $q2->whereNotNull('name_en')->where('name_en', '!=', '');
                    })->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'category_policies.id')
                            ->where('entity_translations.entity_type', 'category_policy')
                            ->where('entity_translations.locale', 'en');
                    });
                })
                ->count()
            : 0;

        $paramTotal  = DB::table('parameters')->count();
        $paramEnDone = (int) ($entityDoneMap['parameter'] ?? 0);

        $promoTotal  = DB::table('promotions')->count();
        $promoEnDone = (int) ($entityDoneMap['promotion'] ?? 0);

        $giftTotal   = DB::table('gifts')->count();
        $giftEnDone  = (int) ($entityDoneMap['gift'] ?? 0);

        $branchTotal  = DB::table('branch_markets')->count();
        $branchEnDone = (int) ($entityDoneMap['branch_market'] ?? 0);

        $buildI18nRow = function ($label, $table, $auditKey, $total, $done, $note = '') {
            $done    = min($total, max(0, (int) $done));
            $missing = max(0, (int) $total - $done);
            $pct     = $total > 0 ? round(($done / $total) * 100, 1) : 100.0;
            return [
                'label'     => $label,
                'table'     => $table,
                'audit_key' => $auditKey,
                'total'     => (int) $total,
                'done'      => $done,
                'missing'   => $missing,
                'pct'       => $pct,
                'note'      => $note,
            ];
        };

        $i18nMatrix = [
            $buildI18nRow('Giao diện tĩnh (UI Blade)', 'ui_translations', 'untranslated_ui', $uiViTotal, $uiEnDone, 'Text nút, tiêu đề, menu'),
            $buildI18nRow('Chính sách đang bật', 'policies (active)', 'untranslated_policies_active', $policyActiveTotal, $policyActiveEnDone, 'Tổng cả ẩn: ' . $policyAllEnDone . '/' . $policyAllTotal),
            $buildI18nRow('Danh mục chính sách', 'category_policies', 'untranslated_category_policies', $catPolicyTotal, $catPolicyEnDone, 'Nhóm sidebar chính sách'),
            $buildI18nRow('Tin tức / Blog đang bật', 'blogs → blog_translations', 'untranslated_blogs', $blogActiveTotal, $blogEnDone, 'Tổng: ' . (int)$blogStats->total . ' bài'),
            $buildI18nRow('Danh mục tin tức', 'category_blogs', 'untranslated_category_blogs', $catBlogTotal, $catBlogEnDone, 'Chuyên mục blog'),
            $buildI18nRow('Danh mục sản phẩm', 'categories → category_translations', 'untranslated_categories', $catTotal, $catEnDone, 'Menu & trang danh mục'),
            $buildI18nRow('Sản phẩm đang bán', 'products → product_translations', 'untranslated_products', $prodActiveTotal, $prodEnDone, 'Tổng SP: ' . number_format((int)$prodSummary->total)),
            $buildI18nRow('Cấu hình đang bật', 'configs → config_translations', 'untranslated_configs', $cfgActiveTotal, $cfgEnDone, 'Tên/thông số biến thể'),
            $buildI18nRow('Thông số bộ lọc', 'parameters → entity_translations', 'untranslated_parameters', $paramTotal, $paramEnDone, 'CPU, RAM, SSD, Hãng...'),
            $buildI18nRow('Chương trình khuyến mãi', 'promotions → entity_translations', 'untranslated_promotions', $promoTotal, $promoEnDone, 'Ưu đãi kèm SP'),
            $buildI18nRow('Quà tặng kèm', 'gifts → entity_translations', 'untranslated_gifts', $giftTotal, $giftEnDone, 'Balo, chuột, phụ kiện'),
            $buildI18nRow('Chi nhánh cửa hàng', 'branch_markets → entity_translations', 'untranslated_branches', $branchTotal, $branchEnDone, 'Tên & địa chỉ showroom'),
        ];

        $i18nGrandTotal   = array_sum(array_column($i18nMatrix, 'total'));
        $i18nGrandDone    = array_sum(array_column($i18nMatrix, 'done'));
        $i18nGrandMissing = max(0, $i18nGrandTotal - $i18nGrandDone);
        $i18nGrandPct     = $i18nGrandTotal > 0 ? round(($i18nGrandDone / $i18nGrandTotal) * 100, 1) : 100.0;

        $cronJobStats = Schema::hasTable('translation_jobs')
            ? [
                'pending'    => DB::table('translation_jobs')->where('locale', 'en')->where('status', 'pending')->count(),
                'processing' => DB::table('translation_jobs')->where('locale', 'en')->where('status', 'processing')->count(),
                'done'       => DB::table('translation_jobs')->where('locale', 'en')->where('status', 'done')->count(),
                'failed'     => DB::table('translation_jobs')->where('locale', 'en')->where('status', 'failed')->count(),
            ]
            : ['pending' => 0, 'processing' => 0, 'done' => 0, 'failed' => 0];

        $deltas = [
            'prod_updated'   => $this->calcDelta((int) $prodSummary->updated_period, (int) $prodSummary->updated_prev, $isAll),
            'cfg_updated'    => $this->calcDelta((int) $configSummary->updated_period, (int) $configSummary->updated_prev, $isAll),
            'orders'         => $this->calcDelta((int) $orderSummary->orders_period, (int) $orderSummary->orders_prev, $isAll),
            'revenue'        => $this->calcDelta((float) $orderSummary->revenue_period, (float) $orderSummary->revenue_prev, $isAll),
            'visitors'       => $this->calcDelta((int) $trackingPeriod->visitors, (int) $trackingPrev->visitors, $isAll),
            'clicks'         => $this->calcDelta((int) $trackingPeriod->total_clicks, (int) $trackingPrev->total_clicks, $isAll),
        ];

        return view('admin.index.index', compact(
            'period',
            'filterType',
            'actionMode',
            'typeLabels',
            'prodSummary',
            'configSummary',
            'orderSummary',
            'customerStats',
            'trackingPeriod',
            'pendingReviews',
            'totalReviews',
            'newReviewsPeriod',
            'avgReviewScore',
            'pendingB2b',
            'pendingComplaints',
            'chartLabels',
            'chartProdCreated',
            'chartProdUpdated',
            'chartCfgUpdated',
            'chartVisitors',
            'chartFbClicks',
            'chartZaloClicks',
            'chartChatClicks',
            'typeBreakdown',
            'recentUpdatedProducts',
            'recentUpdatedConfigs',
            'recentOrders',
            'topOrderedProducts',
            'blogStats',
            'policyStats',
            'promoStats',
            'zeroPriceProducts',
            'zeroPriceConfigs',
            'i18nMatrix',
            'i18nGrandTotal',
            'i18nGrandDone',
            'i18nGrandMissing',
            'i18nGrandPct',
            'cronJobStats',
            'deltas'
        ));
    }

    /**
     * AJAX JSON: Trả danh sách chi tiết cho từng mục Cảnh báo sức khỏe dữ liệu & Chưa có tiếng Anh toàn CSDL
     */
    public function auditList(Request $request)
    {
        $key = (string) $request->query('key', '');
        $typeLabels = $this->productTypeLabels();
        $items = [];
        $title = '';
        $totalCount = 0;

        switch ($key) {
            case 'missing_picture_products':
                $title = 'Sản phẩm đang bán thiếu ảnh đại diện';
                $q = DB::table('products')
                    ->where('active', 1)
                    ->where(function ($sub) {
                        $sub->whereNull('picture')->orWhere('picture', '')->orWhere('picture', 'like', '%no-image%');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('updated_at')->limit(100)->get(['id', 'name', 'sku', 'type', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => ($typeLabels[$r->type] ?? $r->type) . ($r->sku ? ' • SKU: ' . $r->sku : ''),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.product.edit', $r->id),
                        'btn'   => 'Sửa SP',
                    ];
                }
                break;

            case 'out_of_stock_configs':
                $title = 'Cấu hình đang bật nhưng hết tồn kho';
                $q = DB::table('configs')
                    ->join('colors', 'colors.id', '=', 'configs.color_id')
                    ->join('products', 'products.id', '=', 'colors.product_id')
                    ->where('configs.active', 1)
                    ->where(function ($sub) {
                        $sub->whereNull('configs.sl_inventory')->orWhere('configs.sl_inventory', '<=', 0);
                    })
                    ->where(function ($sub) {
                        $sub->whereNull('configs.inventory')->orWhere('configs.inventory', 0);
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('configs.updated_at')->limit(100)->get(['configs.id', 'configs.name', 'configs.price_promotion', 'configs.updated_at', 'products.id as product_id', 'products.name as product_name', 'products.type']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'SP: ' . $r->product_name . ' • Giá KM: ' . number_format((int) $r->price_promotion, 0, ',', '.') . '₫',
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.product.edit', $r->product_id),
                        'btn'   => 'Sửa SP',
                    ];
                }
                break;

            case 'untranslated_ui':
                $title = 'Chuỗi giao diện (UI) chưa có bản dịch tiếng Anh';
                $q = DB::table('ui_translations as vi')
                    ->leftJoin('ui_translations as en', function ($j) {
                        $j->on('en.group', '=', 'vi.group')
                          ->on('en.key', '=', 'vi.key')
                          ->where('en.locale', '=', 'en');
                    })
                    ->where('vi.locale', 'vi')
                    ->where(function ($sub) {
                        $sub->whereNull('en.id')->orWhereNull('en.value')->orWhere('en.value', '');
                    });
                $totalCount = $q->count();
                foreach ($q->orderBy('vi.group')->orderBy('vi.key')->limit(100)->get(['vi.id', 'vi.group', 'vi.key', 'vi.value', 'vi.updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->group . '.' . $r->key,
                        'meta'  => 'VI: ' . \Illuminate\Support\Str::limit($r->value, 90),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.ui', ['group' => $r->group]),
                        'btn'   => 'Dịch UI',
                    ];
                }
                break;

            case 'untranslated_blogs':
                $title = 'Tin tức / Blog đang bật chưa có tiếng Anh';
                $q = DB::table('blogs')
                    ->where('active', 1)
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('blog_translations')
                            ->whereColumn('blog_translations.blog_id', 'blogs.id')
                            ->where('blog_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('updated_at')->limit(100)->get(['id', 'title', 'count', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->title,
                        'meta'  => 'Lượt xem: ' . number_format((int) $r->count),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.blog.edit', $r->id),
                        'btn'   => 'Xem bài',
                    ];
                }
                break;

            case 'untranslated_category_blogs':
                $title = 'Danh mục tin tức chưa có tiếng Anh';
                $q = DB::table('category_blogs')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'category_blogs.id')
                            ->where('entity_translations.entity_type', 'category_blog')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderBy('id')->limit(100)->get(['id', 'name', 'slug', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'Slug: ' . $r->slug,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.categoryblog.index'),
                        'btn'   => 'Quản lý',
                    ];
                }
                break;

            case 'untranslated_policies_active':
                $title = 'Chính sách (policies) chưa có tiếng Anh';
                $q = DB::table('policies')
                    ->where(function ($sub) {
                        $sub->whereNull('answer_en')->orWhere('answer_en', '');
                    })
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'policies.id')
                            ->where('entity_translations.entity_type', 'policy')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByRaw("CASE WHEN type = 'active' THEN 0 ELSE 1 END")->orderByDesc('updated_at')->limit(100)->get(['id', 'question', 'type', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->question,
                        'meta'  => 'Trạng thái: ' . ($r->type === 'active' ? 'Đang bật' : 'Đang ẩn (' . ($r->type ?: 'hide') . ')'),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.policy.edit', $r->id),
                        'btn'   => 'Sửa / Dịch',
                    ];
                }
                break;

            case 'untranslated_category_policies':
                $title = 'Danh mục chính sách chưa có tiếng Anh';
                $q = DB::table('category_policies')
                    ->where(function ($sub) {
                        $sub->whereNull('name_en')->orWhere('name_en', '');
                    });
                $totalCount = $q->count();
                foreach ($q->limit(100)->get(['id', 'name', 'slug', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'Slug: ' . $r->slug,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.policy.index'),
                        'btn'   => 'Quản lý',
                    ];
                }
                break;

            case 'untranslated_categories':
                $title = 'Danh mục sản phẩm chưa có tiếng Anh';
                $q = DB::table('categories')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('category_translations')
                            ->whereColumn('category_translations.category_id', 'categories.id')
                            ->where('category_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('updated_at')->limit(100)->get(['id', 'name', 'slug', 'type', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'Slug: /' . $r->slug . ($r->type ? ' • ' . $r->type : ''),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'category']),
                        'btn'   => 'Dịch DM',
                    ];
                }
                break;

            case 'untranslated_products':
                $title = 'Sản phẩm đang bán chưa có tiếng Anh';
                $q = DB::table('products')
                    ->where('active', 1)
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('product_translations')
                            ->whereColumn('product_translations.product_id', 'products.id')
                            ->where('product_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('updated_at')->limit(100)->get(['id', 'name', 'sku', 'type', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => ($typeLabels[$r->type] ?? $r->type) . ($r->sku ? ' • SKU: ' . $r->sku : ''),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'product']),
                        'btn'   => 'Dịch SP',
                    ];
                }
                break;

            case 'untranslated_configs':
                $title = 'Cấu hình đang bật chưa có tiếng Anh';
                $q = DB::table('configs')
                    ->join('colors', 'colors.id', '=', 'configs.color_id')
                    ->join('products', 'products.id', '=', 'colors.product_id')
                    ->where('configs.active', 1)
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('config_translations')
                            ->whereColumn('config_translations.config_id', 'configs.id')
                            ->where('config_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('configs.updated_at')->limit(100)->get(['configs.id', 'configs.name', 'configs.updated_at', 'products.name as product_name']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'SP: ' . $r->product_name,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y H:i') : '',
                        'url'   => route('admin.translation.monitor'),
                        'btn'   => 'Chạy Cron dịch',
                    ];
                }
                break;

            case 'untranslated_parameters':
                $title = 'Thông số bộ lọc (parameters) chưa có tiếng Anh';
                $q = DB::table('parameters')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'parameters.id')
                            ->where('entity_translations.entity_type', 'parameter')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderBy('name')->limit(100)->get(['id', 'name', 'value', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name . ': ' . $r->value,
                        'meta'  => 'Nhóm thông số: ' . $r->name,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'parameter']),
                        'btn'   => 'Dịch',
                    ];
                }
                break;

            case 'untranslated_promotions':
                $title = 'Chương trình khuyến mãi chưa có tiếng Anh';
                $q = DB::table('promotions')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'promotions.id')
                            ->where('entity_translations.entity_type', 'promotion')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->limit(100)->get(['id', 'name', 'description', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => \Illuminate\Support\Str::limit(strip_tags((string) $r->description), 80),
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'promotion']),
                        'btn'   => 'Dịch',
                    ];
                }
                break;

            case 'untranslated_gifts':
                $title = 'Quà tặng kèm chưa có tiếng Anh';
                $q = DB::table('gifts')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'gifts.id')
                            ->where('entity_translations.entity_type', 'gift')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->limit(100)->get(['id', 'name', 'price', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => 'Trị giá: ' . number_format((int) $r->price, 0, ',', '.') . '₫',
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'gift']),
                        'btn'   => 'Dịch',
                    ];
                }
                break;

            case 'untranslated_colors':
                $title = 'Màu sắc sản phẩm chưa có tiếng Anh';
                $q = DB::table('colors')
                    ->join('products', 'products.id', '=', 'colors.product_id')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'colors.id')
                            ->where('entity_translations.entity_type', 'color')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->orderByDesc('colors.updated_at')->limit(100)->get(['colors.id', 'colors.name', 'colors.updated_at', 'products.name as product_name']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name ?: '(Chưa đặt tên màu)',
                        'meta'  => 'SP: ' . $r->product_name,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.monitor'),
                        'btn'   => 'Chạy Cron dịch',
                    ];
                }
                break;

            case 'untranslated_branches':
                $title = 'Chi nhánh cửa hàng chưa có tiếng Anh';
                $q = DB::table('branch_markets')
                    ->whereNotExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('entity_translations')
                            ->whereColumn('entity_translations.entity_id', 'branch_markets.id')
                            ->where('entity_translations.entity_type', 'branch_market')
                            ->where('entity_translations.locale', 'en');
                    });
                $totalCount = $q->count();
                foreach ($q->limit(100)->get(['id', 'name', 'address', 'updated_at']) as $r) {
                    $items[] = [
                        'id'    => $r->id,
                        'name'  => $r->name,
                        'meta'  => (string) $r->address,
                        'time'  => $r->updated_at ? Carbon::parse($r->updated_at)->format('d/m/Y') : '',
                        'url'   => route('admin.translation.content', ['entity' => 'branch_market']),
                        'btn'   => 'Dịch',
                    ];
                }
                break;

            default:
                return response()->json(['success' => false, 'message' => 'Danh mục kiểm tra không hợp lệ.'], 400);
        }

        return response()->json([
            'success' => true,
            'title'   => $title,
            'total'   => $totalCount,
            'shown'   => count($items),
            'items'   => $items,
        ]);
    }

    /**
     * Xuất CSV (UTF-8 BOM cho Excel) danh sách sản phẩm cập nhật trong khoảng thời gian đã lọc
     */
    /**
     * Hồ sơ tài khoản Admin đang đăng nhập (mọi tài khoản đăng nhập đều tự sửa tên & mật khẩu của mình).
     */
    public function getProfile()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('auth.auth.login');
        }
        return view('admin.index.profile', compact('user'));
    }

    public function postProfile(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('auth.auth.login');
        }

        $rules = [
            'name' => 'required|string|max:120',
        ];
        if ($request->filled('password')) {
            $rules['current_password'] = 'required';
            $rules['password'] = 'required|string|min:4|confirmed';
        }

        $request->validate($rules, [
            'name.required'             => 'Vui lòng nhập họ tên hiển thị.',
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để đổi mật khẩu.',
            'password.min'              => 'Mật khẩu mới phải có ít nhất 4 ký tự.',
            'password.confirmed'        => 'Xác nhận mật khẩu mới không khớp.',
        ]);

        if ($request->filled('password')) {
            if (!Hash::check(trim((string) $request->input('current_password')), (string) $user->password)) {
                return redirect()->back()->with('error', 'Mật khẩu hiện tại không chính xác.')->withInput($request->only('name'));
            }
            $user->password = bcrypt(trim((string) $request->input('password')));
        }

        $user->name = trim((string) $request->input('name'));
        $user->save();

        return redirect()->route('admin.index.profile')->with(
            'msg',
            $request->filled('password')
                ? 'Đã đổi mật khẩu và cập nhật thông tin tài khoản thành công!'
                : 'Đã cập nhật thông tin tài khoản thành công!'
        );
    }

    public function exportUpdatedProducts(Request $request)
    {
        $period     = $this->resolveDateRange($request);
        $filterType = trim((string) $request->get('type', ''));
        $typeLabels = $this->productTypeLabels();

        $query = DB::table('products')
            ->leftJoin('colors', 'colors.product_id', '=', 'products.id')
            ->leftJoin('configs', 'configs.color_id', '=', 'colors.id')
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.type',
                'products.active',
                'products.min_price',
                'products.created_at',
                'products.updated_at',
                DB::raw('COUNT(DISTINCT configs.id) as config_count'),
                DB::raw('COALESCE(SUM(CASE WHEN configs.active = 1 AND configs.sl_inventory > 0 THEN configs.sl_inventory ELSE 0 END), 0) as total_stock')
            )
            ->whereBetween('products.updated_at', [$period['start'], $period['end']]);

        if ($filterType !== '') {
            $query->where('products.type', $filterType);
        }

        $rows = $query
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.type', 'products.active', 'products.min_price', 'products.created_at', 'products.updated_at')
            ->orderByDesc('products.updated_at')
            ->get();

        $fileName = 'bao-cao-cap-nhat-san-pham-' . $period['fromStr'] . '_den_' . $period['toStr'] . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        $callback = function () use ($rows, $typeLabels, $period) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM để Excel trên Windows mở tiếng Việt không lỗi font
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, ['ID', 'Tên sản phẩm', 'SKU', 'Ngành hàng', 'Trạng thái', 'Loại cập nhật', 'Giá thấp nhất (VND)', 'Số cấu hình', 'Tổng tồn kho', 'Ngày tạo', 'Cập nhật gần nhất']);

            foreach ($rows as $r) {
                $isNew = $r->created_at && Carbon::parse($r->created_at)->between($period['start'], $period['end']);
                fputcsv($out, [
                    $r->id,
                    $r->name,
                    $r->sku,
                    $typeLabels[$r->type] ?? $r->type,
                    (int) $r->active === 1 ? 'Đang bán' : 'Đang ẩn',
                    $isNew ? 'Thêm mới' : 'Chỉnh sửa',
                    (int) $r->min_price,
                    (int) $r->config_count,
                    (int) $r->total_stock,
                    $r->created_at,
                    $r->updated_at,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function updateDay(Request $request)
    {
        $banner = Banner::orderBy('id', 'desc')->first();
        if ($banner) {
            $banner->header_index = $request->day;
            $banner->update();
        }
        return redirect()->back()->with('msg', 'Đã cập nhật ngày đếm ngược Flash Sale!');
    }
}
