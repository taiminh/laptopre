<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Model\Url;
use App\Model\Product; 
use App\Model\Color;
use App\Model\Config;
use App\Model\GiftProduct;
use App\Model\PromotionProduct;
use App\Model\PolicyProduct;
use App\Model\ColorPicture;
use App\Model\ParameterProduct;
use Exception;
use DOMDocument;
use DOMXPath;

class CrawlPhanMem extends Command
{
    protected $signature = 'crawl:phanmem';

    protected $description = 'Cào dữ liệu Phần mềm từ An Phát, chuẩn hóa table và tải hình ảnh';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Lấy các URL có type là phan-mem
        $urls = Url::where('active', 0)->where('type', 'phan-mem')->limit(5)->get();

        if ($urls->isEmpty()) {
            $this->info("Tuyệt vời! Không còn link phần mềm nào cần xử lý.");
            return;
        }

        foreach ($urls as $urlRecord) {
            $this->info("--------------------------------------------------");
            $this->info("Đang cào: " . $urlRecord->link);

            DB::beginTransaction();

            try {
                // --- 1. TẢI TRANG WEB ---
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $urlRecord->link);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/114.0.0.0 Safari/537.36');
                $html = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlError = curl_error($ch);
                curl_close($ch);

                if ($httpCode !== 200 || empty($html)) {
                    throw new Exception("Lỗi tải trang (HTTP: $httpCode). Chi tiết: $curlError");
                }

                // --- 2. PHÂN TÍCH HTML ---
                libxml_use_internal_errors(true);
                $dom = new DOMDocument();
                // Ép charset UTF-8 để không lỗi font tiếng Việt
                $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
                $xpath = new DOMXPath($dom);

                // Lấy tên sản phẩm
                $nameNodes = $xpath->query('//h1[contains(@class, "js-product-name")]');
                if ($nameNodes->length == 0) {
                    $nameNodes = $xpath->query('//h1'); // Dự phòng
                }
                $name = $nameNodes->length > 0 ? trim($nameNodes->item(0)->nodeValue) : '';
                if (empty($name)) {
                    throw new Exception("Không tìm thấy tên sản phẩm (Không có thẻ h1).");
                }
                $productSlug = Str::slug($name);

                // Lấy Giá khuyến mãi (dựa vào data-price hoặc text)
                $pricePromoNodes = $xpath->query('//b[contains(@class, "js-pro-total-price")]');
                if ($pricePromoNodes->length > 0) {
                    $pricePromoAttr = $pricePromoNodes->item(0)->getAttribute('data-price');
                    if (!empty($pricePromoAttr)) {
                        $pricePromotion = (float) $pricePromoAttr;
                    } else {
                        $pricePromotion = (float) preg_replace('/[^0-9]/', '', $pricePromoNodes->item(0)->nodeValue);
                    }
                } else {
                    $pricePromotion = 0;
                }

                // Lấy Giá niêm yết (Giá cũ)
                $priceOriginalNodes = $xpath->query('//del');
                if ($priceOriginalNodes->length > 0) {
                    $priceOriginal = (float) preg_replace('/[^0-9]/', '', $priceOriginalNodes->item(0)->nodeValue);
                } else {
                    // Nếu không có giá cũ, tự động cộng thêm 10% cho đẹp
                    $priceOriginal = round(($pricePromotion * 1.10) / 100000) * 100000;
                }
                // --- LẤY MÃ SẢN PHẨM (SKU) ---
                $skuNodes = $xpath->query('//span[contains(@class, "js-product-sku")]');
                $sku = '';
                if ($skuNodes->length > 0 && trim($skuNodes->item(0)->nodeValue) !== '') {
                    $sku = trim($skuNodes->item(0)->nodeValue);
                } else {
                    // Dự phòng lấy từ class p-sku (Ví dụ: "Mã SP: PMWD0098")
                    $skuNodesFallback = $xpath->query('//span[contains(@class, "p-sku")]');
                    if ($skuNodesFallback->length > 0) {
                        $sku = trim(str_replace('Mã SP:', '', $skuNodesFallback->item(0)->nodeValue));
                    }
                }

                $sku = trim($sku);
                if (empty($sku)) {
                    $sku = $productSlug; // Fallback nếu trên web không điền mã
                }

                // --- PHÂN LOẠI PHẦN MỀM TỰ ĐỘNG ---
                $nameLower = strtolower($name);
                $parameterId = 1195; // Mặc định: 1195 (Phần mềm Khác)

                if (Str::contains($nameLower, ['virus', 'kaspersky', 'bkav', 'eset', 'norton', 'antivirus', 'security', 'mcafee', 'bitdefender'])) {
                    $parameterId = 1191; // Antivirus
                } elseif (Str::contains($nameLower, ['office', 'microsoft 365', 'visio', 'project'])) {
                    $parameterId = 1192; // Office
                } elseif (Str::contains($nameLower, ['windows', 'win 10', 'win 11', 'win home', 'win pro', 'win edu'])) {
                    $parameterId = 1193; // Window
                } elseif (Str::contains($nameLower, ['adobe', 'photoshop', 'illustrator', 'premiere', 'acrobat', 'creative cloud'])) {
                    $parameterId = 1194; // Adobe
                }

                // --- LẤY DESCRIPTION CHO SEO (Lọc sạch HTML) ---
                $descNodes = $xpath->query('//div[contains(@class, "pro-info-summary")]//span[contains(@class, "item")]');
                $descArray = [];
                if ($descNodes->length > 0) {
                    foreach ($descNodes as $node) {
                        // Dùng nodeValue sẽ tự động bỏ các thẻ html (như <i>) và chỉ lấy text
                        $text = trim($node->nodeValue);
                        if (!empty($text)) {
                            $descArray[] = $text;
                        }
                    }
                }
                // Nối các đoạn text bằng dấu xuống hàng (\n)
                $descriptionText = implode("\n", $descArray);

                // --- 3. LẤY BẢNG THÔNG SỐ VÀ CHUẨN HÓA SẠCH HTML ---
                $paramHtml = '';
                $tableNodes = $xpath->query('//div[contains(@class, "product-spec-group")]//table');
                
                if ($tableNodes->length > 0) {
                    $rawHtml = $dom->saveHTML($tableNodes->item(0));
                    
                    // Regex xóa TẤT CẢ các thuộc tính (class, style, width, border...) bên trong các thẻ HTML
                    // Biến <table border="1" width="100%"> thành <table>, <td width="177"> thành <td>...
                    $cleanHtml = preg_replace('/<([a-z][a-z0-9]*)[^>]*?(\/?)>/i', '<$1$2>', $rawHtml);
                    
                    // Xóa bỏ các thuộc tính a href thừa thãi (chỉ giữ lại text bên trong)
                    $cleanHtml = preg_replace('/<a>(.*?)<\/a>/is', '$1', $cleanHtml);
                    
                    $paramHtml = trim($cleanHtml);
                }

                // --- 4. TÌM KIẾM HÌNH ẢNH ---
                $imageUrls = [];
                
                // Lấy ảnh chính từ thẻ Meta OG
                $ogImageNodes = $xpath->query('//meta[@property="og:image"]/@content');
                if ($ogImageNodes->length > 0) {
                    $imageUrls[] = trim($ogImageNodes->item(0)->nodeValue);
                }

                // Lấy các ảnh thumbnail trong gallery và loại bỏ tiền tố size (VD: 75_, 250_) để lấy ảnh gốc bự nhất
                $galleryNodes = $xpath->query('//div[contains(@class, "image-type-container")]//img/@src');
                foreach ($galleryNodes as $node) {
                    $src = trim($node->nodeValue);
                    if (!empty($src)) {
                        // Xóa các prefix ảnh nhỏ như 75_ hoặc 250_ để trỏ về ảnh gốc
                        // VD: /media/product/75_10399_abc.jpg -> /media/product/10399_abc.jpg
                        $src = preg_replace('/\/(\d+)_/', '/', $src);
                        $imageUrls[] = $src;
                    }
                }

                // Lọc bỏ ảnh trùng
                $imageUrls = array_unique(array_filter($imageUrls));
                libxml_clear_errors();

                // --- 5. LƯU THÔNG TIN VÀO DATABASE ---
                $product = Product::updateOrCreate(
                    ['slug' => $productSlug],
                    [
                        'name' => $name,
                        'header' => $name,
                        'sku' => $sku,
                        'masanpham' => $sku,
                        'keyword' => $name,
                        'type' => 'phan-mem',
                        'description' => $descriptionText, // <--- THÊM VÀO ĐÂY ĐỂ DÙNG CHO SEO
                        'min_price' => $pricePromotion,
                        'max_price' => $priceOriginal,
                        'point_review' => 0,
                        'count_review' => 0,
                        'event' => 'PHẦN MỀM BẢN QUYỀN',
                        'active' => '0',
                        'status' => '0',
                        'guarantee' => '12', 
                    ]
                );

                // LƯU PARAMETER_ID VÀO BẢNG ParameterProduct
                ParameterProduct::firstOrCreate([
                    'product_id' => $product->id,
                    'parameter_id' => $parameterId
                ]);

                $color = Color::firstOrCreate(
                    ['product_id' => $product->id],
                    ['code' => '#000000', 'active' => '1']
                );

                Config::updateOrCreate(
                    ['color_id' => $color->id],
                    [
                        'name' => $name,
                        'slug' => $productSlug . '-config',
                        'price' => $priceOriginal,
                        'price_promotion' => $pricePromotion,
                        'masanpham' => $sku, 
                        'short_param' => $paramHtml, 
                        'long_param' => $paramHtml, 
                        'beauty_param' => null,
                        'noibat_param' => null,
                        'content' => null,
                        'active' => '0'
                    ]
                );

                // --- 6. TẢI ẢNH VÀ LƯU VÀO COLOR PICTURE ---
                $firstImagePath = null;
                $positionIndex = 1;
                $uploadDir = public_path('upload/images');

                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                foreach ($imageUrls as $imgUrl) {
                    $pureUrl = explode('?', $imgUrl)[0];
                    $ext = pathinfo($pureUrl, PATHINFO_EXTENSION);
                    if (empty($ext)) { $ext = 'jpg'; }

                    $filename = $productSlug . '-' . $positionIndex . '.' . $ext;
                    $dbValuePath = 'images/' . $filename;
                    $localSavePath = $uploadDir . '/' . $filename;

                    $chImg = curl_init($imgUrl);
                    curl_setopt($chImg, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chImg, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($chImg, CURLOPT_SSL_VERIFYPEER, false); 
                    curl_setopt($chImg, CURLOPT_TIMEOUT, 15);
                    curl_setopt($chImg, CURLOPT_USERAGENT, 'Mozilla/5.0');
                    $imgData = curl_exec($chImg);
                    $httpStatus = curl_getinfo($chImg, CURLINFO_HTTP_CODE);
                    curl_close($chImg);

                    if ($httpStatus == 200 && $imgData) {
                        file_put_contents($localSavePath, $imgData);

                        ColorPicture::updateOrCreate(
                            [
                                'color_id' => $color->id,
                                'position' => $positionIndex
                            ],
                            [
                                'url' => $dbValuePath
                            ]
                        );

                        if ($positionIndex === 1) {
                            $firstImagePath = $dbValuePath;
                        }
                        $positionIndex++;
                    }
                }

                if ($firstImagePath) {
                    $product->update(['picture' => $firstImagePath]);
                }

                $policyIds = [13, 24, 34, 36, 51, 63];
                foreach ($policyIds as $policyId) {
                    PolicyProduct::firstOrCreate(['product_id' => $product->id, 'policy_id' => $policyId]);
                }

                // --- 8. COMMIT & KẾT THÚC ---
                DB::commit();
                $urlRecord->update(['active' => 1]);
                $this->info("=> XONG: Lưu thành công phần mềm! Đã tải " . ($positionIndex - 1) . " ảnh.");

            } catch (Exception $e) {
                DB::rollBack();
                $urlRecord->update(['active' => 2]);
                $this->error("=> THẤT BẠI: " . $e->getMessage());
            }
        }

        $this->info("Đã chạy xong lứa URLs phần mềm.");
    }
}