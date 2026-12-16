<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Kiểm tra chất lượng các file XML gửi Google Merchant Center / TikTok Catalog / Google Product Ratings.
 * Render trực tiếp từ controller (đúng dữ liệu Google tải về), phân tích từng item theo quy chuẩn Merchant.
 */
class MerchantFeedAuditService
{
    const REPORT_FILE = 'app/merchant-feed-audit.json';

    public function feeds()
    {
        return [
            'merchant'      => ['file' => 'merchant.xml', 'method' => 'merchant', 'label' => 'Laptop mới chính hãng (1.000 item đầu)', 'platform' => 'google', 'expect_category' => '328'],
            'merchantB'     => ['file' => 'merchant-01.xml', 'method' => 'merchantB', 'label' => 'Laptop mới chính hãng (từ item 1.001)', 'platform' => 'google', 'expect_category' => '328'],
            'merchantPC'    => ['file' => 'merchant-pc.xml', 'method' => 'merchantPC', 'label' => 'Máy bàn (PC)', 'platform' => 'google', 'expect_category' => '325'],
            'merchantCu'    => ['file' => 'merchant-cu.xml', 'method' => 'merchantCu', 'label' => 'Laptop cũ', 'platform' => 'google', 'expect_category' => '328'],
            'merchantNk'    => ['file' => 'merchant-nk.xml', 'method' => 'merchantNk', 'label' => 'Laptop nhập khẩu / khác', 'platform' => 'google', 'expect_category' => '328'],
            'merchantAll'   => ['file' => 'merchant-all.xml', 'method' => 'merchantAll', 'label' => 'Phụ kiện, linh kiện, màn hình...', 'platform' => 'google', 'expect_category' => 'not:328'],
            'merchantTiktokLaptop' => ['file' => 'merchant-tiktok-laptop.xml', 'method' => 'merchantTiktokLaptop', 'label' => 'TikTok Catalog – Laptop mới', 'platform' => 'tiktok', 'expect_category' => null],
            'reviewMerchant' => ['file' => 'review_merchant.xml', 'method' => 'reviewMerchant', 'label' => 'Google Product Ratings (đánh giá sản phẩm)', 'platform' => 'reviews', 'expect_category' => null],
        ];
    }

    public function rules()
    {
        return [
            // Lỗi khiến sản phẩm bị Google từ chối
            'id_missing'          => ['critical', 'Thiếu g:id', 'g:id đang lấy từ "Mã sản phẩm" (masanpham) của cấu hình — cấu hình chưa có mã sẽ bị từ chối. Nhập mã SP cho cấu hình hoặc đổi g:id sang ID cấu hình (lưu ý: đổi ID sẽ làm mất lịch sử quảng cáo).'],
            'id_duplicate'        => ['critical', 'g:id trùng trong cùng feed', 'Nhiều cấu hình dùng chung 1 mã SP → Google chỉ nhận 1 item. Mỗi cấu hình cần mã SP riêng (vd thêm hậu tố màu/RAM).'],
            'id_too_long'         => ['critical', 'g:id dài quá 50 ký tự', 'Rút gọn mã SP (masanpham) dưới 50 ký tự.'],
            'title_missing'       => ['critical', 'Thiếu tiêu đề', 'Nhập tên cấu hình.'],
            'link_invalid'        => ['critical', 'Link sản phẩm không hợp lệ', 'Link phải là URL tuyệt đối https://.'],
            'image_missing'       => ['critical', 'Thiếu ảnh chính (image_link)', 'Upload ảnh đại diện cho sản phẩm.'],
            'image_file_missing'  => ['critical', 'Ảnh chính không tồn tại trên server (404)', 'Upload lại ảnh đại diện — Google sẽ từ chối item do ảnh lỗi.'],
            'price_invalid'       => ['critical', 'Giá không hợp lệ hoặc bằng 0', 'Nhập giá bán > 0 cho cấu hình (định dạng "12990000 VND").'],
            'sale_ge_price'       => ['critical', 'Giá khuyến mãi ≥ giá gốc', 'sale_price phải nhỏ hơn price.'],
            'price_mismatch'      => ['critical', 'Giá trong feed KHÁC giá hiển thị trên website', 'Google so giá feed với trang đích & Schema JSON-LD; lệch giá sẽ bị từ chối. Kiểm tra good_price (0: full giá, 1: áp dụng 1 promotion + 1 no_gift).'],
            'availability_invalid'=> ['critical', 'Giá trị availability không hợp lệ', 'Chỉ dùng in_stock, out_of_stock, preorder, backorder.'],
            'availability_date_missing' => ['critical', 'preorder/backorder thiếu availability_date', 'Bổ sung ngày có hàng.'],
            'brand_missing'       => ['critical', 'Thiếu thương hiệu (brand) cho hàng mới', 'Gắn bộ lọc "Hãng sản xuất" cho sản phẩm.'],
            'condition_invalid'   => ['critical', 'condition không hợp lệ', 'Chỉ dùng new, used, refurbished.'],
            // Cảnh báo
            'id_cross_feed'       => ['warning', 'g:id xuất hiện ở nhiều feed', 'Cùng 1 ID trong 2 nguồn dữ liệu sẽ ghi đè lẫn nhau. Mỗi sản phẩm chỉ nên nằm trong 1 feed.'],
            'title_long'          => ['warning', 'Tiêu đề dài hơn 150 ký tự', 'Google cắt tiêu đề > 150 ký tự. Rút gọn tên cấu hình.'],
            'title_promo'         => ['warning', 'Tiêu đề chứa từ khuyến mãi (Tặng/Giảm/Sale/%...)', 'Chính sách Google cấm chữ khuyến mãi trong tiêu đề. Đưa ưu đãi vào thuộc tính promotion hoặc mô tả.'],
            'desc_missing'        => ['warning', 'Thiếu mô tả', 'Bổ sung "Mô tả SEO" cho sản phẩm (dùng công cụ tạo mô tả tự động).'],
            'desc_short'          => ['warning', 'Mô tả quá ngắn (< 50 ký tự)', 'Mô tả nên 150–5.000 ký tự, nêu cấu hình & đặc điểm.'],
            'desc_long'           => ['warning', 'Mô tả dài hơn 5.000 ký tự', 'Rút gọn mô tả.'],
            'link_http'           => ['warning', 'Link dùng http thay vì https', 'Đặt APP_URL=https://laptopre.vn.'],
            'image_placeholder'   => ['warning', 'Ảnh chính là ảnh mặc định / placeholder', 'Upload ảnh thật của sản phẩm.'],
            'additional_too_many' => ['warning', 'Quá 10 ảnh phụ', 'Tối đa 10 additional_image_link.'],
            'identifier_missing'  => ['warning', 'Thiếu mã định danh (GTIN/MPN)', 'Hàng chính hãng nên có g:mpn (part number, vd 83HD005JVN) hoặc g:gtin; nếu không có thì khai báo g:identifier_exists = no.'],
            'brand_slug'          => ['warning', 'Brand đang là slug (vd "laptop-dell", "hang-san-xuat")', 'merchant-all.xml in $brand->slug_value thay vì tên hãng; nhiều sản phẩm còn bị gắn nhầm nhóm cha "hang-san-xuat". Đổi template sang $brand->value và gắn đúng hãng con.'],
            'category_mismatch'   => ['warning', 'google_product_category không đúng loại hàng', 'Phụ kiện/linh kiện đang khai báo 328 (Laptops). Dùng danh mục đúng: 222 (Phụ kiện máy tính), 285 (Linh kiện), 397 (Màn hình)...'],
            'preorder_misuse'     => ['warning', 'Trạng thái "Vui lòng gọi" bị khai là preorder', 'preorder chỉ dùng cho hàng chưa phát hành. Hàng "liên hệ" nên khai out_of_stock hoặc backorder kèm ngày thực tế.'],
            'sale_date_rolling'   => ['warning', 'Ngày khuyến mãi tự trượt theo ngày tải feed', 'sale_price_effective_date luôn là hôm nay ±30 ngày → khuyến mãi "vĩnh viễn", dễ bị Google đánh giá là giá ảo. Dùng ngày CTKM thật hoặc bỏ thuộc tính.'],
            'custom_label_long'   => ['warning', 'custom_label dài hơn 100 ký tự', 'Rút gọn nhãn tuỳ chỉnh (vd keyword sản phẩm đang bị đưa vào custom_label_1).'],
            'fake_quantity'       => ['warning', 'g:quantity là số ngẫu nhiên', 'Feed đang in rand(5,10) — dữ liệu tồn kho giả. Gỡ thẻ hoặc dùng sl_inventory thật.'],
            // Gợi ý
            'nonstandard_attr'    => ['info', 'Thuộc tính không thuộc chuẩn Google (g:item_id)', 'Google bỏ qua g:item_id; có thể giữ để đối soát nội bộ.'],
            'brand_oem'           => ['info', 'Brand = "OEM"', 'Nếu sản phẩm có hãng thật, gắn bộ lọc Hãng sản xuất để tăng tỉ lệ hiển thị.'],
            'no_additional_image' => ['info', 'Không có ảnh phụ', 'Thêm 3–6 ảnh gallery giúp tăng CTR Shopping.'],
            'no_product_type'     => ['info', 'Thiếu product_type', 'Thêm g:product_type (vd "Laptop > Dell > Latitude") để chia nhóm chiến dịch.'],
            // Đánh giá sản phẩm
            'review_fake'         => ['critical', 'Đánh giá do hệ thống tự sinh đang gửi lên Google', 'Lệnh review:generate-daily tạo đánh giá với tên & nội dung ngẫu nhiên. Gửi đánh giá không phải của khách thật vi phạm chính sách Product Ratings → Google có thể khoá chương trình/tài khoản. Cần loại các đánh giá này khỏi feed và dừng lệnh tự sinh.'],
            'review_empty'        => ['warning', 'Đánh giá thiếu nội dung', 'Ẩn hoặc bổ sung nội dung đánh giá.'],
            'review_double_escape'=> ['warning', 'Nội dung bị mã hoá 2 lần (&amp;amp; / &amp;quot;)', 'Template dùng htmlspecialchars bên trong CDATA. Bỏ htmlspecialchars khi đã bọc CDATA.'],
            'review_no_identifier'=> ['warning', 'Đánh giá không có MPN/SKU/GTIN', 'Google khó ghép đánh giá với sản phẩm Shopping. Nhập mã SP cho cấu hình.'],
        ];
    }

    /* =========================================================================
     * CHẠY KIỂM TRA TẤT CẢ FEED
     * ========================================================================= */
    public function run()
    {
        @set_time_limit(900);
        @ini_set('memory_limit', '1536M');
        $started = microtime(true);

        $configMap = $this->configMap();
        $ctrl = app(\App\Http\Controllers\Laptop\IndexController::class);
        $rules = $this->rules();
        $feedsReport = [];
        $idFeeds = [];

        foreach ($this->feeds() as $key => $feed) {
            $t0 = microtime(true);
            $xml = '';
            $error = null;
            try {
                $resp = $ctrl->{$feed['method']}();
                $xml = method_exists($resp, 'getContent') ? (string) $resp->getContent() : (string) $resp;
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
            $genSec = round(microtime(true) - $t0, 2);

            $rep = [
                'key' => $key, 'file' => $feed['file'], 'label' => $feed['label'], 'platform' => $feed['platform'],
                'url' => url('/' . $feed['file']), 'gen_seconds' => $genSec, 'bytes' => strlen($xml),
                'items' => 0, 'items_critical' => 0, 'items_warning' => 0, 'score' => 0,
                'feed_issues' => [], 'rule_counts' => [], 'lists' => [],
            ];

            if ($error) {
                $rep['feed_issues'][] = ['critical', 'Lỗi khi tạo feed: ' . $error];
                $feedsReport[$key] = $rep;
                continue;
            }

            libxml_use_internal_errors(true);
            $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_COMPACT | LIBXML_PARSEHUGE);
            if ($doc === false) {
                $errs = array_slice(array_map(function ($e) { return 'Dòng ' . $e->line . ': ' . trim($e->message); }, libxml_get_errors()), 0, 5);
                libxml_clear_errors();
                $rep['feed_issues'][] = ['critical', 'XML không hợp lệ — Google không đọc được file. ' . implode(' | ', $errs)];
                $feedsReport[$key] = $rep;
                continue;
            }
            libxml_clear_errors();

            if ($feed['platform'] === 'reviews') {
                $this->auditReviews($doc, $xml, $rep, $rules);
            } else {
                $this->auditProducts($doc, $feed, $rep, $rules, $configMap, $idFeeds);
            }

            if ($genSec > 30) {
                $rep['feed_issues'][] = ['warning', 'Feed mất ' . $genSec . 's để tạo — Google có thể hết thời gian chờ khi tải. Nên tạo sẵn file tĩnh bằng cron.'];
            }
            $feedsReport[$key] = $rep;
        }

        // Kiểm tra ID trùng giữa các feed (Google coi là cùng sản phẩm từ 2 nguồn)
        foreach ($idFeeds as $id => $keys) {
            $keys = array_unique($keys);
            if (count($keys) > 1) {
                foreach ($keys as $k) {
                    $this->pushItem($feedsReport[$k], 'id_cross_feed', ['id' => $id, 'title' => 'g:id ' . $id, 'detail' => 'Có trong: ' . implode(', ', array_map(function ($x) { return $this->feeds()[$x]['file']; }, $keys)), 'edit_url' => null, 'view_url' => null], $rules);
                }
            }
        }

        // Kiểm tra tĩnh trong code controller
        $this->staticCodeChecks($feedsReport);

        foreach ($feedsReport as $k => &$rep) {
            $total = max(1, $rep['items']);
            $score = 100 * (1 - $rep['items_critical'] / $total) - min(25, 25 * $rep['items_warning'] / $total);
            foreach ($rep['feed_issues'] as $fi) {
                $score -= $fi[0] === 'critical' ? 15 : ($fi[0] === 'warning' ? 5 : 1);
            }
            $rep['score'] = $rep['items'] > 0 || $rep['platform'] === 'reviews' ? (int) max(0, min(100, round($score))) : ($rep['key'] === 'merchantB' ? null : 0);
            arsort($rep['rule_counts']);
        }
        unset($rep);

        $report = [
            'checked_at' => now()->toDateTimeString(),
            'duration'   => round(microtime(true) - $started, 1),
            'feeds'      => $feedsReport,
            'overall'    => (int) round(collect($feedsReport)->whereNotNull('score')->avg('score')),
        ];
        @file_put_contents(storage_path(self::REPORT_FILE), json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $report;
    }

    public function load()
    {
        $f = storage_path(self::REPORT_FILE);
        if (!is_file($f)) return null;
        $d = json_decode((string) file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }

    /* =========================================================================
     * KIỂM TRA FEED SẢN PHẨM
     * ========================================================================= */
    protected function auditProducts($doc, array $feed, array &$rep, array $rules, array $configMap, array &$idFeeds)
    {
        $items = $doc->channel->item ?? [];
        $seen = [];
        $isTiktok = $feed['platform'] === 'tiktok';
        $validAvail = $isTiktok
            ? ['in stock', 'out of stock', 'preorder', 'available for order', 'discontinued']
            : ['in_stock', 'out_of_stock', 'preorder', 'backorder'];
        $now = time();

        foreach ($items as $item) {
            $rep['items']++;
            $g = $item->children('http://base.google.com/ns/1.0');
            $val = function ($name) use ($g, $item) {
                $v = isset($g->$name) ? (string) $g->$name : '';
                if ($v === '' && isset($item->$name)) $v = (string) $item->$name;
                return trim($v);
            };

            $id = $val('id');
            $title = $val('title');
            $desc = $val('description');
            $link = $val('link');
            $image = $val('image_link');
            $price = $val('price');
            $sale = $val('sale_price');
            $avail = $val('availability');
            $brand = $val('brand');
            $condition = $val('condition');
            $category = $val('google_product_category');

            // Đối chiếu cấu hình trên website theo slug trong link
            $slug = basename((string) parse_url($link, PHP_URL_PATH));
            $cfg = $configMap[$slug] ?? null;
            $editUrl = $cfg ? route('admin.config.edit', $cfg['id']) : null;
            $base = ['id' => $id ?: '(trống)', 'title' => $title ?: '(không tiêu đề)', 'edit_url' => $editUrl, 'view_url' => $link ?: null];
            $hit = [];
            $flag = function ($rule, $detail) use (&$hit, &$rep, $base, $rules) {
                $hit[$rule] = true;
                $this->pushItem($rep, $rule, array_merge($base, ['detail' => $detail]), $rules);
            };

            // ID
            if ($id === '') {
                $flag('id_missing', 'Cấu hình chưa có mã sản phẩm');
            } else {
                if (mb_strlen($id) > 50) $flag('id_too_long', mb_strlen($id) . ' ký tự');
                if (isset($seen[$id])) {
                    $flag('id_duplicate', 'Trùng với item: ' . $seen[$id]);
                } else {
                    $seen[$id] = $title;
                }
                if ($feed['platform'] === 'google') {
                    $idFeeds[$id][] = $rep['key'];
                }
            }

            // Tiêu đề
            if ($title === '') $flag('title_missing', '');
            else {
                if (mb_strlen($title) > 150) $flag('title_long', mb_strlen($title) . ' ký tự');
                if (preg_match('/\b(tặng|giảm giá|giảm|khuyến mãi|khuyến mại|sale|free|miễn phí|rẻ nhất|quà tặng|hot deal|deal)\b|\b\d{1,2}\s?%\s*(off|giảm)|giảm\s*\d{1,2}\s?%/iu', $title)) $flag('title_promo', $title);
            }

            // Mô tả
            $dl = mb_strlen($desc);
            if ($dl === 0) $flag('desc_missing', 'Mô tả trống');
            elseif ($dl < 50) $flag('desc_short', $dl . ' ký tự: ' . $desc);
            elseif ($dl > 5000) $flag('desc_long', $dl . ' ký tự');

            // Link
            if (!preg_match('#^https?://#i', $link)) $flag('link_invalid', $link ?: '(trống)');
            elseif (stripos($link, 'http://') === 0) $flag('link_http', $link);

            // Ảnh
            if ($image === '' || preg_match('#/upload/?$#', $image)) {
                $flag('image_missing', $image ?: '(trống)');
            } else {
                $localPath = $this->localUploadPath($image);
                if ($localPath && !is_file($localPath)) $flag('image_file_missing', $image);
                if (preg_match('/(no-image|default\.(jpg|png)|placeholder)/i', $image)) $flag('image_placeholder', $image);
            }
            $addCount = isset($g->additional_image_link) ? count($g->additional_image_link) : 0;
            if ($isTiktok && $addCount === 1) {
                $addCount = count(array_filter(explode(',', (string) $g->additional_image_link)));
            }
            if ($addCount > 10) $flag('additional_too_many', $addCount . ' ảnh phụ');
            if ($addCount === 0) $flag('no_additional_image', '');

            // Giá
            $pNum = $this->parsePrice($price);
            $sNum = $sale !== '' ? $this->parsePrice($sale) : null;
            if ($pNum === null || $pNum <= 0) {
                $flag('price_invalid', $price ?: '(trống)');
            } elseif ($sNum !== null && $sNum >= $pNum) {
                $flag('sale_ge_price', 'price ' . number_format($pNum) . ' / sale ' . number_format($sNum));
            }
            if ($cfg && $pNum) {
                $site = $cfg['effective_price'] > 0
                    ? (int) $cfg['effective_price']
                    : (int) ($cfg['price_promotion'] > 0 ? $cfg['price_promotion'] : $cfg['price']);
                $feedEffective = (int) ($sNum !== null && $sNum > 0 ? $sNum : $pNum);
                if ($site > 0 && abs($feedEffective - $site) > 1000) {
                    $flag('price_mismatch', 'Feed: ' . number_format($feedEffective, 0, ',', '.') . 'đ — Website: ' . number_format($site, 0, ',', '.') . 'đ (lệch ' . number_format($site - $feedEffective, 0, ',', '.') . 'đ)');
                }
            }
            $eff = $val('sale_price_effective_date');
            if ($eff !== '' && strpos($eff, '/') !== false) {
                list($st, $en) = array_pad(explode('/', $eff), 2, '');
                $sT = strtotime($st); $eT = strtotime($en);
                if ($sT && $eT && abs(($now - $sT) - 30 * 86400) < 2 * 86400 && abs(($eT - $now) - 30 * 86400) < 2 * 86400) {
                    $flag('sale_date_rolling', $eff);
                }
            }

            // Tình trạng hàng
            $availNorm = $isTiktok ? strtolower($avail) : strtolower($avail);
            if (!in_array($availNorm, $validAvail, true)) $flag('availability_invalid', $avail ?: '(trống)');
            if (!$isTiktok && in_array($availNorm, ['preorder', 'backorder'], true) && $val('availability_date') === '') {
                $flag('availability_date_missing', $avail);
            }
            if ($availNorm === 'preorder' && $cfg && (int) $cfg['status'] === 3) {
                $flag('preorder_misuse', 'Sản phẩm đang ở trạng thái "Vui lòng gọi"');
            }

            // Thương hiệu & định danh
            $cond = strtolower($condition ?: 'new');
            if (!in_array($cond, ['new', 'used', 'refurbished'], true)) $flag('condition_invalid', $condition);
            if ($brand === '' && $cond === 'new') $flag('brand_missing', 'Chưa gắn Hãng sản xuất');
            elseif ($brand !== '') {
                if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)+$/', $brand)) $flag('brand_slug', $brand);
                if (strtoupper($brand) === 'OEM') $flag('brand_oem', '');
            }
            if ($val('gtin') === '' && $val('mpn') === '' && strtolower($val('identifier_exists')) !== 'no' && strtolower($val('identifier_exists')) !== 'false') {
                $flag('identifier_missing', 'Không có g:gtin / g:mpn / g:identifier_exists');
            }

            // Danh mục
            $exp = $feed['expect_category'];
            if ($exp && $category !== '') {
                if (strpos($exp, 'not:') === 0 && $category === substr($exp, 4)) {
                    $flag('category_mismatch', 'Đang khai ' . $category . ' (Laptops) cho: ' . mb_substr($title, 0, 60));
                } elseif (strpos($exp, 'not:') !== 0 && $category !== $exp) {
                    $flag('category_mismatch', 'Đang khai ' . $category . ', mong đợi ' . $exp);
                }
            }
            if ($val('product_type') === '') $flag('no_product_type', '');

            // Thuộc tính lạ / dữ liệu giả
            if (isset($g->quantity)) $flag('fake_quantity', 'quantity = ' . (string) $g->quantity);
            if (isset($g->item_id)) $flag('nonstandard_attr', 'g:item_id = ' . (string) $g->item_id);
            for ($i = 0; $i <= 4; $i++) {
                $cl = $val('custom_label_' . $i);
                if (mb_strlen($cl) > 100) $flag('custom_label_long', 'custom_label_' . $i . ': ' . mb_strlen($cl) . ' ký tự');
            }

            $hasCritical = false; $hasWarning = false;
            foreach (array_keys($hit) as $r) {
                if ($rules[$r][0] === 'critical') $hasCritical = true;
                if ($rules[$r][0] === 'warning') $hasWarning = true;
            }
            if ($hasCritical) $rep['items_critical']++;
            elseif ($hasWarning) $rep['items_warning']++;
        }

        if ($rep['items'] === 0) {
            if ($rep['key'] === 'merchantB') {
                $rep['feed_issues'][] = ['info', 'Feed rỗng vì merchant.xml chưa vượt 1.000 sản phẩm — bình thường. Nếu đã khai báo trong Merchant Center thì Google sẽ báo "feed trống", có thể tạm tắt nguồn này.'];
            } else {
                $rep['feed_issues'][] = ['critical', 'Feed không có sản phẩm nào.'];
            }
        }
        if (stripos((string) ($doc->channel->link ?? ''), 'http://') === 0) {
            $rep['feed_issues'][] = ['info', 'Thẻ <link> của channel dùng http://www.laptopre.vn — nên dùng https://laptopre.vn.'];
        }
    }

    /* =========================================================================
     * KIỂM TRA FEED ĐÁNH GIÁ SẢN PHẨM
     * ========================================================================= */
    protected function auditReviews($doc, $xml, array &$rep, array $rules)
    {
        $reviews = $doc->reviews->review ?? [];
        $ids = [];
        foreach ($reviews as $r) {
            $ids[] = (int) $r->review_id;
        }
        $fakeIds = [];
        if ($ids) {
            foreach (array_chunk($ids, 2000) as $chunk) {
                $rows = DB::table('reviews')->whereIn('id', $chunk)
                    ->where('picture', 'review/no-image.png')
                    ->whereNull('phone')->whereNull('email')
                    ->pluck('id')->all();
                foreach ($rows as $id) $fakeIds[$id] = true;
            }
        }

        foreach ($reviews as $r) {
            $rep['items']++;
            $rid = (int) $r->review_id;
            $content = trim((string) $r->content);
            $productUrl = trim((string) ($r->products->product->product_url ?? ''));
            $base = ['id' => $rid, 'title' => trim((string) ($r->products->product->product_name ?? '')), 'edit_url' => route('admin.review.index'), 'view_url' => $productUrl ?: null];
            $crit = false; $warn = false;

            if (isset($fakeIds[$rid])) {
                $this->pushItem($rep, 'review_fake', array_merge($base, ['detail' => trim((string) $r->reviewer->name) . ': ' . mb_substr($content, 0, 120)]), $rules);
                $crit = true;
            }
            if ($content === '') {
                $this->pushItem($rep, 'review_empty', array_merge($base, ['detail' => '']), $rules);
                $warn = true;
            } elseif (preg_match('/&(amp|quot|lt|gt|#0?39);/', $content)) {
                $this->pushItem($rep, 'review_double_escape', array_merge($base, ['detail' => mb_substr($content, 0, 140)]), $rules);
                $warn = true;
            }
            $pids = $r->products->product->product_ids ?? null;
            $hasId = $pids && (isset($pids->mpns) || isset($pids->skus) || isset($pids->gtins));
            if (!$hasId) {
                $this->pushItem($rep, 'review_no_identifier', array_merge($base, ['detail' => '']), $rules);
                $warn = true;
            }
            if ($crit) $rep['items_critical']++;
            elseif ($warn) $rep['items_warning']++;
        }

        $fav = public_path('favicon.ico');
        if (!is_file($fav) || filesize($fav) === 0) {
            $rep['feed_issues'][] = ['warning', 'publisher/favicon trỏ tới favicon.ico rỗng (0 byte).'];
        }
        if (count($fakeIds) > 0) {
            $rep['feed_issues'][] = ['critical', number_format(count($fakeIds)) . ' đánh giá trong feed có dấu hiệu tự sinh (ảnh "review/no-image.png", không SĐT/email) — đúng mẫu của lệnh review:generate-daily.'];
        }
    }

    /* =========================================================================
     * KIỂM TRA TĨNH TRONG CODE
     * ========================================================================= */
    protected function staticCodeChecks(array &$feedsReport)
    {
        $path = app_path('Http/Controllers/Laptop/IndexController.php');
        $code = is_file($path) ? (string) file_get_contents($path) : '';
        foreach (['merchant' => 'merchant', 'merchantB' => 'merchantB'] as $key => $method) {
            if (!isset($feedsReport[$key])) continue;
            if (preg_match('/function\s+' . $method . '\s*\(\)\s*\{(.*?)\n\s{4}\}/s', $code, $mm)) {
                if (stripos($mm[1], 'orderBy') === false && (stripos($mm[1], 'limit(') !== false || stripos($mm[1], 'skip(') !== false)) {
                    $feedsReport[$key]['feed_issues'][] = ['critical', 'Feed chia 1.000 item đầu / phần còn lại bằng limit/skip nhưng KHÔNG có orderBy → thứ tự DB thay đổi khiến sản phẩm nhảy qua lại giữa merchant.xml và merchant-01.xml (bị xoá rồi thêm lại, mất lịch sử). Thêm ->orderBy(\'id\') cho cả 2 hàm.'];
                }
            }
        }
        $view = resource_path('views/laptop/index/merchant.blade.php');
        $vcode = is_file($view) ? (string) file_get_contents($view) : '';
        if (strpos($vcode, 'hssv_price') !== false && strpos($vcode, '300000') !== false) {
            foreach (['merchant', 'merchantB'] as $key) {
                if (isset($feedsReport[$key])) {
                    $feedsReport[$key]['feed_issues'][] = ['critical', 'Template merchant.blade.php dùng $config->hssv_price (cột thật tên là price_hssv) nên luôn = 0, và luôn trừ cố định 300.000đ vào sale_price cho MỌI laptop → giá Shopping thấp hơn giá trên website.'];
                }
            }
        }
    }

    /* =========================================================================
     * TIỆN ÍCH
     * ========================================================================= */
    protected function pushItem(array &$rep, $rule, array $item, array $rules)
    {
        $rep['rule_counts'][$rule] = ($rep['rule_counts'][$rule] ?? 0) + 1;
        if (!isset($rep['lists'][$rule])) $rep['lists'][$rule] = [];
        if (count($rep['lists'][$rule]) < 2000) {
            $item['title'] = mb_substr((string) $item['title'], 0, 200);
            $item['detail'] = mb_substr((string) ($item['detail'] ?? ''), 0, 300);
            $rep['lists'][$rule][] = $item;
        }
    }

    protected function parsePrice($s)
    {
        if (!preg_match('/^\s*([\d.,]+)\s*([A-Z]{3})?\s*$/', (string) $s, $m)) return null;
        $num = $m[1];
        if (preg_match('/^\d+\.\d{2}$/', $num)) return (float) $num; // 12990000.00
        return (float) str_replace([',', '.'], '', $num);
    }

    protected function localUploadPath($url)
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (strpos($path, '/upload/') !== 0) return null;
        return public_path(rawurldecode(ltrim($path, '/')));
    }

    protected function configMap()
    {
        $targetedPromos = \App\Support\MerchantPricing::configTargetedPromotions();
        $noGiftAmount   = \App\Support\MerchantPricing::defaultNoGiftAmount();
        $map = [];

        \App\Model\Config::with(['color.product.promotion', 'color.product.gift'])
            ->orderBy('id')
            ->chunk(1000, function ($rows) use (&$map, $targetedPromos, $noGiftAmount) {
                foreach ($rows as $c) {
                    $prod = ($c->color && $c->color->product) ? $c->color->product : null;
                    if (!$prod) {
                        continue;
                    }
                    $pricing = \App\Support\MerchantPricing::calculate($c, $prod, $targetedPromos, $noGiftAmount);
                    $map[$c->slug] = [
                        'id'              => $c->id,
                        'price'           => (float) $c->price,
                        'price_promotion' => (float) $c->price_promotion,
                        'effective_price' => (float) $pricing['effective'],
                        'good_price'      => (int) ($c->good_price ?? 1),
                        'status'          => (int) $prod->status,
                        'product_id'      => $prod->id,
                    ];
                }
            });
        return $map;
    }
}
