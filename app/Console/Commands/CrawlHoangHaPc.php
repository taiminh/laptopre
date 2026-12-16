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
use Exception;
use DOMDocument;
use DOMXPath;

class CrawlHoangHaPc extends Command
{
    protected $signature = 'crawl:hoanghapc';

    protected $description = 'Tự động lấy URL, cào dữ liệu, chuẩn hóa TH/THPC và tải toàn bộ hình ảnh trong slide';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $urls = Url::where('active', 0)->limit(3)->get();

        if ($urls->isEmpty()) {
            $this->info("Tuyệt vời! Không còn link nào cần xử lý.");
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
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Bỏ qua check SSL để tránh lỗi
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

                // Lấy tên sản phẩm và chuẩn hóa
                $nameNodes = $xpath->query('//h1');
                $name = $nameNodes->length > 0 ? trim($nameNodes->item(0)->nodeValue) : '';
                if (empty($name)) {
                    throw new Exception("Không tìm thấy tên sản phẩm (Không có thẻ h1).");
                }
                $name = str_replace(['HHPC', 'HH'], ['THPC', 'TH'], $name);
                $productSlug = Str::slug($name);

                // Lấy giá
                $priceNodes = $xpath->query('//p[contains(@class, "pd-price")]');
                $priceText = $priceNodes->length > 0 ? $priceNodes->item(0)->nodeValue : '0';
                $pricePromotion = (float) preg_replace('/[^0-9]/', '', $priceText);
                $priceOriginal = round(($pricePromotion * 1.05) / 100000) * 100000;

                // Lấy thông số ngắn
                $shortSpecsNodes = $xpath->query('//div[contains(@class, "pd-summary-group")]//div[contains(@class, "item-circle")]/p');
                $shortParamHtml = '';
                if ($shortSpecsNodes->length > 0) {
                    foreach ($shortSpecsNodes as $node) {
                        $text = trim($node->nodeValue);
                        $parts = explode(':', $text, 2);
                        if (count($parts) == 2) {
                            $shortParamHtml .= '<p><strong>' . trim($parts[0]) . ':</strong> ' . trim($parts[1]) . '</p>';
                        } else {
                            $shortParamHtml .= '<p>' . $text . '</p>';
                        }
                    }
                }

                // Lấy thông số dài (bảng) và bóc thẻ a
                $tableNodes = $xpath->query('//div[contains(@class, "pd-spec-group")]//table');
                $longParamHtml = '';
                if ($tableNodes->length > 0) {
                    $longParamHtml = $dom->saveHTML($tableNodes->item(0));
                    $longParamHtml = preg_replace('/<a\b[^>]*>(.*?)<\/a>/is', '$1', $longParamHtml);
                    $longParamHtml = str_replace('<table>', '<table style="border-collapse: collapse; width: 100%;" border="1">', $longParamHtml);
                }

                // Bảo hành
                $guarantee = '12'; 
                if (preg_match('/Bảo hành:\s*(\d+)/i', $html, $matches)) {
                    $guarantee = $matches[1];
                }

                // --- 3. BÓC TÁCH LINK HÌNH ẢNH TRONG SLIDE SWIPER ---
                $imageUrls = [];
                // Quét toàn bộ thẻ <a> có href nằm trong slide ảnh
                $galleryNodes = $xpath->query('//div[contains(@class, "pd-gallery-list")]//div[contains(@class, "swiper-slide")]//a/@href');
                
                if ($galleryNodes->length > 0) {
                    foreach ($galleryNodes as $node) {
                        $url = trim($node->nodeValue);
                        if (!empty($url)) {
                            $imageUrls[] = $url;
                        }
                    }
                } else {
                    // Dự phòng 1: Thử lấy src của thẻ img bên trong swiper-slide nếu không có thẻ a
                    $galleryImgNodes = $xpath->query('//div[contains(@class, "pd-gallery-list")]//div[contains(@class, "swiper-slide")]//img/@src');
                    foreach ($galleryImgNodes as $node) {
                        $url = trim($node->nodeValue);
                        if (!empty($url)) {
                            $imageUrls[] = $url;
                        }
                    }
                }

                // Dự phòng 2: Nếu slide hoàn toàn rỗng, lấy ảnh bự nhất
                if (empty($imageUrls)) {
                    $mainImgNode = $xpath->query('//div[contains(@class, "pd-image-top")]//a[contains(@class, "MagicZoom")]/@href');
                    if ($mainImgNode->length > 0) {
                        $imageUrls[] = trim($mainImgNode->item(0)->nodeValue);
                    }
                }

                // Lọc bỏ ảnh trùng
                $imageUrls = array_unique(array_filter($imageUrls));
                libxml_clear_errors();

                // --- 4. LƯU THÔNG TIN DATABASE ---
                $product = Product::updateOrCreate(
                    ['slug' => $productSlug],
                    [
                        'name' => $name,
                        'header' => $name,
                        'sku' => $productSlug,
                        'keyword' => $name,
                        'type' => 'may-ban',
                        'min_price' => $pricePromotion,
                        'max_price' => $priceOriginal,
                        'point_review' => 0,
                        'count_review' => 0,
                        'event' => 'CAO CẤP - GIÁ SỐC',
                        'active' => '0',
                        'status' => '0',
                        'guarantee' => $guarantee,
                    ]
                );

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
                        'short_param' => $shortParamHtml,
                        'long_param' => $longParamHtml,
                        'beauty_param' => null,
                        'noibat_param' => null,
                        'content' => null,
                        'description' => null,
                        'active' => '0'
                    ]
                );

                // --- 5. TẢI ẢNH VÀ LƯU COLOR PICTURE ---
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

                    // Tên file: slug(products)-(số thứ tự).đuôi file
                    $filename = $productSlug . '-' . $positionIndex . '.' . $ext;
                    $dbValuePath = 'images/' . $filename;
                    $localSavePath = $uploadDir . '/' . $filename;

                    // Tải ảnh (Bắt buộc dùng SSL_VERIFYPEER = false để tải từ HTTPS CDN)
                    $chImg = curl_init($imgUrl);
                    curl_setopt($chImg, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chImg, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($chImg, CURLOPT_SSL_VERIFYPEER, false); 
                    curl_setopt($chImg, CURLOPT_TIMEOUT, 15);
                    curl_setopt($chImg, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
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

                // Cập nhật ảnh đại diện đầu tiên vào bảng products
                if ($firstImagePath) {
                    $product->update(['picture' => $firstImagePath]);
                }

                // --- 6. THÊM GIFT, PROMOTION VÀ POLICY ---
                $giftIds = [23, 24, 25, 26, 27];
                foreach ($giftIds as $giftId) {
                    GiftProduct::firstOrCreate(['product_id' => $product->id, 'gift_id' => $giftId]);
                }

                $promotionIds = [24, 25, 33, 35];
                foreach ($promotionIds as $promoId) {
                    PromotionProduct::firstOrCreate(['product_id' => $product->id, 'promotion_id' => $promoId]);
                }

                $policyIds = [13, 24, 34, 36, 51, 63];
                foreach ($policyIds as $policyId) {
                    PolicyProduct::firstOrCreate(['product_id' => $product->id, 'policy_id' => $policyId]);
                }

                // --- 7. COMMIT & KẾT THÚC ---
                DB::commit();
                $urlRecord->update(['active' => 1]);
                $this->info("=> XONG: Lưu thành công! Đã tải " . ($positionIndex - 1) . " ảnh vào thư mục public/upload/images/");

            } catch (Exception $e) {
                DB::rollBack();
                $urlRecord->update(['active' => 2]);
                $this->error("=> THẤT BẠI: " . $e->getMessage());
            }
        }

        $this->info("Đã chạy xong lứa URLs.");
    }
}