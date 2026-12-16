<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Model\Config;

class makeThongso extends Command
{
    protected $signature = 'command:thongso';
    protected $description = 'Generate HTML specs using Gemini';

    public function handle()
    {
        $this->info("🚀 Start generating specs...");


        try {
            $products = Config::whereNull('beauty_param')
            ->whereHas('color.product', function ($q) {
                $q->whereIn('type', ['man-hinh-may-tinh', 'laptop', 'may-ban', 'thiet-bi-van-phong', 'phu-kien']);
            })->orderBy('id', 'desc')->limit(3)
                ->get();

            foreach ($products as $product) {
                $this->info("⏳ Processing: " . $product->name);

                $html = $this->genSpecs($product->color->product->type, $product->name, $product->long_param);

                if ($html && strpos($html, 'accordion') !== false) {
                    $product->beauty_param = $html;
                    $product->save();

                    $this->info("✅ Done");
                } else {
                    $this->error("❌ Failed");
                }
            }

        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        Cache::forget('make_thongso_lock');

        return 0;
    }

    private function genSpecs($type, $name, $tableHtml)
    {
        if($type == 'man-hinh-may-tinh'){
            $prompt = $this->buildPromptScreen($name, $tableHtml);
        }elseif($type == 'thiet-bi-van-phong'){
            $prompt = $this->buildPromptTB($name, $tableHtml);
        }elseif($type == 'phu-kien'){
            $prompt = $this->buildAccessoryPrompt($name, $tableHtml);
        }else{
            $prompt = $this->buildPrompt($name, $tableHtml);
        }

        $res = $this->callGemini($prompt);

        if (!$res) return null;

        // clean markdown nếu có
        $res = str_replace(["```html", "```"], "", $res);

        return trim($res);
    }

    private function callGemini($prompt)
    {
        try {
            $apiKey = env('GEMINI_API_KEY');

            $res = Http::timeout(60)->post(
                "https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash-lite:generateContent?key=" . $apiKey,
                [
                    "contents" => [
                        [
                            "parts" => [
                                ["text" => $prompt]
                            ]
                        ]
                    ]
                ]
            );

            if (!$res->successful()) {
                $this->error("Gemini API error: " . $res->body());
                return null;
            }

            return $res['candidates'][0]['content']['parts'][0]['text'] ?? null;

        } catch (\Exception $e) {
            $this->error("Exception: " . $e->getMessage());
            return null;
        }
    }

    private function buildPrompt($name, $tableHtml)
    {
        return <<<PROMPT
Bạn là hệ thống convert thông số laptop, PC thành HTML chuẩn.


NHIỆM VỤ:
- Convert dữ liệu INPUT thành HTML accordion giống mẫu, kết hợp với việc tìm kiếm thông tin trên mạng về sản phẩm {$name} để lấy được nội dung đầy đủ để hạn chế việc thiếu dữ liệu.
- KHÔNG được thay đổi cấu trúc HTML
- KHÔNG được thêm text ngoài HTML
- KHÔNG dùng markdown ```html

QUY TẮC:
1. HTML phải GIỐNG 100% format
2. Chỉ thay đổi nội dung bên trong
3. Cố gắng tìm kiếm dữ liệu để hoàn thành được mẫu. 
4. Cố gắng tính số TOPs và NPU để hoàn thành được html.
5. Không được bỏ section nào
6. Riêng phần màn hình nếu nó là máy tính bàn và không có màn hình rời hãy bỏ cả <div class="accordion-item"> của màn hình đi.

=====================
QUY TẮC AI (RẤT QUAN TRỌNG):

1. Intel Core Ultra / Ryzen AI:
   → có NPU
   → có thể ghi TOPS nếu có dữ liệu thật hoặc có thể phán đoán dựa theo các chuyên gia và các trang uy tín.

2. Apple Silicon (M, A series):
   → ghi:
      NPU: Apple Neural Engine
      TOPS: ~35–40 TOPS (nếu là A17/A18)
   → nếu không chắc: Loại bỏ hoàn toàn khối NPU và TOPS nếu không có dữ liệu hoặc không có thông tin

3. NVIDIA RTX:
   → KHÔNG có NPU
   → bỏ luôn phần NPU và TOPS đi không cần ghi không hỗ trợ hoặc không áp dụng

4. CPU Intel/AMD đời cũ:
   → NPU và TOPS: Mặc định không cần ghi vào.


=====================
FORMAT MỖI DÒNG:
<div class="spec-row">
    <span class="spec-label"><i class="ICON"></i> Tên:</span>
    <span class="spec-value"><span>Giá trị</span>
</div>

=====================
RULES:
1. LUÔN dùng class:
   - spec-row
   - spec-label
   - spec-value

2. KHÔNG dùng:
   - row
   - col-*
   - table

3. Không được để thiếu dữ liệu

4. Icon mapping bắt buộc phải giống template mẫu

===== TEMPLATE MẪU CHUẨN LAPTOP, PC =====
<div class="tab-panel active" id="specs">
    <div class="accordion" id="specs-accordion">

        <div class="accordion-item active">
            <div class="accordion-header">
                <span>Bộ xử lý</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-microchip"></i> Công nghệ CPU:</span>
                        <span class="spec-value">Intel Core Ultra 9 Arrow Lake - 275HX</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-th-large"></i> Số nhân:</span>
                        <span class="spec-value">24</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-stream"></i> Số luồng:</span>
                        <span class="spec-value">24</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tachometer-alt"></i> Tốc độ CPU:</span>
                        <span class="spec-value">2.70 GHz (Lên đến 5.40 GHz khi tải nặng)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-brain"></i> NPU:</span>
                        <span class="spec-value">Intel AI Boost</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-robot"></i> Hiệu năng AI (TOPS):</span>
                        <span class="spec-value">Max 13 TOPS</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Đồ họa (GPU)</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-desktop"></i> Card màn hình:</span>
                        <span class="spec-value">Card tích hợp - Intel Iris Xe Graphics</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Bộ nhớ RAM, Ổ cứng</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-memory"></i> RAM:</span>
                        <span class="spec-value">16 GB (Nguyên bản 8GB, nâng cấp thêm 8GB)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-layer-group"></i> Loại RAM:</span>
                        <span class="spec-value">DDR4 (1 khe 8 GB + 1 khe 8 GB)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tachometer-alt"></i> Tốc độ Bus RAM:</span>
                        <span class="spec-value">2666 MHz</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-arrow-alt-circle-up"></i> Hỗ trợ RAM tối đa:</span>
                        <span class="spec-value">16 GB</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-hdd"></i> Ổ cứng:</span>
                        <span class="spec-value">
                            512 GB SSD NVMe PCIe</span><br>
                            Hỗ trợ khe cắm HDD SATA (tối đa 2 TB)
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Màn hình</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-expand"></i> Kích thước màn hình:</span>
                        <span class="spec-value">15.6"</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tv"></i> Độ phân giải:</span>
                        <span class="spec-value">Full HD (1920 x 1080)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-bolt"></i> Tần số quét:</span>
                        <span class="spec-value">120Hz</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-palette"></i> Độ phủ màu:</span>
                        <span class="spec-value">45% NTSC</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-sun"></i> Công nghệ màn hình:</span>
                        <span class="spec-value">Chống chói Anti Glare<br>250 nits<br>WVA</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Cổng kết nối &amp; tính năng mở rộng</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-plug"></i> Cổng giao tiếp:</span>
                        <span class="spec-value">1 x USB 2.0<br>Jack tai nghe 3.5 mm<br>1 x USB 3.2<br>HDMI<br>USB Type-C</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-wifi"></i> Kết nối không dây:</span>
                        <span class="spec-value">Wi-Fi 6 (802.11ax)</span><br>Bluetooth 5.3</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Kích thước - Khối lượng - Pin</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-battery-full"></i> Thông tin Pin:</span>
                        <span class="spec-value">3-cell Li-ion, 41 Wh</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fab fa-windows"></i> Hệ điều hành:</span>
                        <span class="spec-value">Windows 11 Home SL + Office 2021 vĩnh viễn</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="accordion-item">
            <div class="accordion-header">
                <span>Tình trạng bảo hành</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    **Thêm bảo hành của từng phần ở đây nếu có nếu nó là sản phẩm Máy bàn lắp ráp, tuyệt đối không cần thêm bảo hành từng phần cho laptop và pc theo bộ**
                    <div class="spec-row">
                        <span class="spec-label"><i class="icon theo CPU"></i> Bảo hành CPU:</span>
                        <span class="spec-value">Tên CPU</span>
                        <span class="spec-value">Thời gian</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="icon theo MAIN"></i> Bảo hành MAIN:</span>
                        <span class="spec-value">Tên MAIN</span>
                        <span class="spec-value">Thời gian</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

===== INPUT =====
Tên máy: {$name}

Dữ liệu:
{$tableHtml}

===== OUTPUT =====
- Trả về HTML hoàn chỉnh
- KHÔNG markdown
- KHÔNG giải thích
- KHÔNG thêm text ngoài HTML
PROMPT;
    }

    private function buildPromptScreen($name, $tableHtml)
    {
        return <<<PROMPT
Bạn là hệ thống convert thông số màn hình thành HTML chuẩn.


NHIỆM VỤ:
- Convert dữ liệu INPUT thành HTML accordion giống mẫu, kết hợp với việc tìm kiếm thông tin trên mạng về sản phẩm {$name} để lấy được nội dung đầy đủ để hạn chế việc thiếu dữ liệu.
- KHÔNG được thay đổi cấu trúc HTML
- KHÔNG được thêm text ngoài HTML
- KHÔNG dùng markdown ```html

QUY TẮC:
1. HTML phải GIỐNG 100% format
2. Chỉ thay đổi nội dung bên trong
3. Cố gắng tìm kiếm dữ liệu để hoàn thành được mẫu. 


=====================
FORMAT MỖI DÒNG:
<div class="spec-row">
    <span class="spec-label"><i class="ICON"></i> Tên:</span>
    <span class="spec-value"><span>Giá trị</span>
</div>

=====================
RULES:
1. LUÔN dùng class:
   - spec-row
   - spec-label
   - spec-value

2. KHÔNG dùng:
   - row
   - col-*
   - table

3. Icon mapping bắt buộc phải giống template mẫu

===== TEMPLATE MẪU CHUẨN MÀN HÌNH =====
<div class="tab-panel" id="specs">
    <div class="accordion" id="specs-accordion">
        <div class="accordion-item active">
                    <div class="accordion-header">
                        <span>Thông tin chung</span>
                        <i class="fas fa-chevron-down ml-1"></i>
                    </div>
                    <div class="accordion-content">
                        <div class="accordion-inner">
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-laptop"></i> Tên máy:</span>
                                <span class="spec-value">Màn hình Lenovo L24D-4C</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-tag"></i> Mã sản phẩm:</span>
                                <span class="spec-value">67DCUAC6VN</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-palette"></i> Màu sắc:</span>
                                <span class="spec-value">Cloud Grey</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-info-circle"></i> Tình trạng:</span>
                                <span class="spec-value">Mới 100% chính hãng</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-shield-alt"></i> Bảo hành:</span>
                                <span class="spec-value">36 tháng</span>
                            </div>
                </div>
                    </div>
                </div>
        <div class="accordion-item">
                    <div class="accordion-header">
                        <span>Màn hình</span>
                        <i class="fas fa-chevron-down ml-1"></i>
                    </div>
                    <div class="accordion-content">
                        <div class="accordion-inner">
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-expand"></i> Kích thước màn hình:</span>
                                <span class="spec-value">23.8-inch</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-tv"></i> Độ phân giải:</span>
                                <span class="spec-value">FHD (1920x1080)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-grip-lines"></i> Tỷ lệ khung hình:</span>
                                <span class="spec-value">16:9</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-palette"></i> Công nghệ tấm nền:</span>
                                <span class="spec-value">IPS</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-lightbulb"></i> Độ sáng:</span>
                                <span class="spec-value">250 cd/m²</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-sliders-h"></i> Tần số quét:</span>
                                <span class="spec-value">144Hz</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-tachometer-alt"></i> Tốc độ phản hồi:</span>
                                <span class="spec-value">1ms (MPRT) / 4ms (Extreme Mode) (G to G) / 6ms (Normal Mode) (G to G)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-arrows-alt-h"></i> Khoảng cách điểm ảnh:</span>
                                <span class="spec-value">0.2745x0.2745 mm</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-eye"></i> Góc nhìn:</span>
                                <span class="spec-value">178° / 178°</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-signal"></i> Tỷ lệ tương phản:</span>
                                <span class="spec-value">1500:1</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-fill-drip"></i> Độ phủ màu:</span>
                                <span class="spec-value">99% sRGB (CIE 1931)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-grip-lines"></i> Bề mặt màn hình:</span>
                                <span class="spec-value">Anti-glare</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-wave-square"></i> Độ cong:</span>
                                <span class="spec-value">Không có</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-camera"></i> Camera:</span>
                                <span class="spec-value">Modular Camera Support</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-microphone"></i> Micro:</span>
                                <span class="spec-value">None</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-volume-up"></i> Loa:</span>
                                <span class="spec-value">3Wx2</span>
                            </div>
                </div>
                    </div>
                </div>
        <div class="accordion-item">
                    <div class="accordion-header">
                        <span>Kết nối và Tính năng</span>
                        <i class="fas fa-chevron-down ml-1"></i>
                    </div>
                    <div class="accordion-content">
                        <div class="accordion-inner">
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-plug"></i> Cổng kết nối:</span>
                                <span class="spec-value">1x USB-C® (USB 5Gbps / 3.2 Gen 1) with USB PD 3.0 up to 75W and DisplayPort™ 1.2 Alt Mode HBR2, USB upstream
4x USB-A (USB 5Gbps / USB 3.2 Gen 1), 1x BC1.2, USB downstream
1x HDMI® 1.4
1x audio-out (3.5mm)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-sync-alt"></i> Công nghệ đồng bộ:</span>
                                <span class="spec-value">AMD FreeSync™, VESA MediaSync</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-star"></i> Tính năng đặc biệt:</span>
                                <span class="spec-value">AMD FreeSync™
AMD FreeSync™ technology only can work with AMD Radeon™ series graphics card.
VESA MediaSync
Lenovo® Artery (Lenovo® Accessories and Display Manager) Support
Lenovo® Artery supports Windows® 10 &amp; 11, Mac OS, and Windows® On Arm (functions vary across systems).
Lenovo® Accessories and Display Manager is formerly Lenovo® Display Control Center.
Realtek® Dragon Software.
Mirrored Power Button
Natural Low Blue Light
Smart Power</span>
                            </div>
                </div>
                    </div>
                </div>
        <div class="accordion-item">
                    <div class="accordion-header">
                        <span>Kích thước - Trọng lượng</span>
                        <i class="fas fa-chevron-down ml-1"></i>
                    </div>
                    <div class="accordion-content">
                        <div class="accordion-inner">
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-file-alt"></i> Kích thước (WxDxH):</span>
                                <span class="spec-value">Lowest Position | 539.4 x 196.2 x 380.6 mm (21.24 x 7.72 x 14.98 inches)
Highest Position | 539.4 x 196.2 x 530.6 mm (21.24 x 7.72 x 20.88 inches)
Head Only | 539.4 x 41.0 x 315.2 mm (21.24 x 1.61 x 12.41 inches)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-box"></i> Kích thước đóng gói (WxDxH):</span>
                                <span class="spec-value">592.0 x 141.0 x 420.0 mm (23.31 x 5.55 x 16.55 inches)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-weight-hanging"></i> Trọng lượng:</span>
                                <span class="spec-value">Monitor With Stand | 5.1 kg (11.2 lbs)
Monitor Head Only | 3.4 kg (7.5 lbs)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-box-open"></i> Trọng lượng đóng gói:</span>
                                <span class="spec-value">7.2 kg (15.9 lbs)</span>
                            </div>
                    <div class="spec-row">
                                <span class="spec-label"><i class="fas fa-desktop"></i> Hỗ trợ hệ điều hành:</span>
                                <span class="spec-value">Support Windows® 10, Windows® 11</span>
                            </div>
                </div>
                    </div>
                </div>
    </div>
</div>

===== INPUT =====
Tên màn hình: {$name}

Dữ liệu:
{$tableHtml}

===== OUTPUT =====
- Trả về HTML hoàn chỉnh
- KHÔNG markdown
- KHÔNG giải thích
- KHÔNG thêm text ngoài HTML
PROMPT;
    }

    private function buildPromptTB($name, $tableHtml)
    {
        return <<<PROMPT
Bạn là hệ thống convert thông số các thiết bị văn phòng dạng máy in, máy scan.... thành HTML chuẩn.


NHIỆM VỤ:
- Convert dữ liệu INPUT thành HTML accordion giống mẫu, kết hợp với việc tìm kiếm thông tin trên mạng về sản phẩm {$name} để lấy được nội dung đầy đủ để hạn chế việc thiếu dữ liệu.
- KHÔNG được thay đổi cấu trúc HTML
- KHÔNG được thêm text ngoài HTML
- KHÔNG dùng markdown ```html

QUY TẮC:
1. HTML phải GIỐNG 100% format
2. Chỉ thay đổi nội dung bên trong
3. Cố gắng tìm kiếm dữ liệu để hoàn thành được mẫu. 


=====================
FORMAT MỖI DÒNG:
<div class="spec-row">
    <span class="spec-label"><i class="ICON"></i> Tên:</span>
    <span class="spec-value"><span>Giá trị</span>
</div>

=====================
RULES:
1. LUÔN dùng class:
   - spec-row
   - spec-label
   - spec-value

2. KHÔNG dùng:
   - row
   - col-*
   - table

3. Icon mapping bắt buộc phải giống template mẫu

===== TEMPLATE MẪU CHUẨN MÀN HÌNH =====
<div class="tab-panel active" id="specs">
    <div class="accordion" id="specs-accordion">

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Thông tin chung</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-barcode"></i> Mã sản phẩm:</span>
                        <span class="spec-value">6FW08A</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-info-circle"></i> Tình trạng sản phẩm:</span>
                        <span class="spec-value">Mới 100% chính hãng</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-shield-alt"></i> Thông tin bảo hành:</span>
                        <span class="spec-value">Bảo hành chính hãng HP 12 tháng</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Thông số quét</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-list-ol"></i> Loại máy:</span>
                        <span class="spec-value">Sheetfed</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-search-plus"></i> Độ phân giải quét quang học:</span>
                        <span class="spec-value">Up to 600 dpi</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-cog"></i> Độ phân giải phần cứng:</span>
                        <span class="spec-value">600 x 600 dpi</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-download"></i> Cài đặt độ phân giải đầu ra:</span>
                        <span class="spec-value">75; 150; 200; 240; 300; 400; 500; 600; 1200 ppi</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-palette"></i>Độ sâu bit:</span>
                        <span class="spec-value">24-bit (bên ngoài), 48-bit (bên trong)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tachometer-alt"></i> Tốc độ nạp tự động:</span>
                        <span class="spec-value">Lên tới 40 trang/phút / 80 hình/phút</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-box"></i> Công suất khay nạp tự động:</span>
                        <span class="spec-value">Tiêu chuẩn, 50 tờ</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-file-alt"></i> Định dạng tập tin scan:</span>
                        <span class="spec-value">Đối với văn bản và hình ảnh: PDF, PDF/A, PDF được mã hóa, JPEG, PNG, BMP, TIFF, Word, Excel, PowerPoint, Text (.txt), Rich Text (rtf) và PDF có thể tìm kiếm</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-images"></i> Loại giấy ảnh media:</span>
                        <span class="spec-value">Giấy cắt; Giấy in (Laser và mực in); Giấy đục lỗ sẵn; Séc ngân hàng; Danh thiếp; Hóa đơn vận chuyển hàng hóa; Các dạng không có carbon; Tấm nhựa đựng tài liệu dễ bị hư hỏng; Giấy in đã được dập ghim trước đây và đã được tháo ghim; Thẻ nhựa (độ dày lên tới 1,24 mm)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-arrows-alt"></i> Kích thước chụp quét (ADF), tối đa:</span>
                        <span class="spec-value">216x3100 mm</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-compress-arrows-alt"></i> Kích thước chụp quét (ADF), tối thiểu:</span>
                        <span class="spec-value">50,8 x 50,8 mm</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-lightbulb"></i> Nguồn sáng:</span>
                        <span class="spec-value">LED</span>
                    </div>
                     <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-sync-alt"></i> Cấp độ hình ảnh thang độ xám:</span>
                        <span class="spec-value">256</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Cổng kết nối và Khả năng kết nối</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-plug"></i> Kết nối:</span>
                        <span class="spec-value">Ethernet 10/100 Base-T, USB 3.0, Wi-Fi 802.11 b/g/n, Wi-Fi Direct</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Tính năng bổ sung</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tablet-alt"></i> Bảng điều khiển:</span>
                        <span class="spec-value">Bảng điều khiển với tổng cộng bốn nút ở phía bên phải của bảng cảm ứng điện trở: sleep/power, home, back, help</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-redo-alt"></i> Tùy chọn chụp quét (ADF):</span>
                        <span class="spec-value">Single-pass duplex</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-calendar-alt"></i> Chu kỳ hoạt động hàng ngày:</span>
                        <span class="spec-value">4000 trang</span>
                    </div>
                     <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-microchip"></i> Bộ nhớ:</span>
                        <span class="spec-value">512 MB</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Hệ điều hành và Tương thích</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fab fa-windows"></i> Hệ điều hành tương thích:</span>
                        <span class="spec-value">Microsoft® Windows® (10, 8.1, 7, XP: 32/64 bit, 2008 R2, 2012 R2, 2016, 2019); MacOS (Catalina 10.15, Mojave 10.14, High Sierra 10.13); Linux (Ubuntu, Fedora, Debian, RHEL, Linux Mint, Open Suse, Manjaro); Citrix ready</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Kích thước - Khối lượng - Nguồn điện</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-arrows-alt-h"></i> Kích thước tối thiểu (W x D x H):</span>
                        <span class="spec-value">300x172x154mm</span>
                    </div>
                     <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-expand-alt"></i> Kích thước tối đa (W x D x H):</span>
                        <span class="spec-value">300x410x310mm</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-weight"></i> Cân nặng:</span>
                        <span class="spec-value">2,8 kg</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-power-off"></i> Công suất:</span>
                        <span class="spec-value">5,9 Watts (sẵn sàng), 24 Watts (quét), 1,8 Watts (ngủ), 0,1 Watts (tự động tắt), 0,1 Watts (tắt)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

===== INPUT =====
Tên thiết bị: {$name}

Dữ liệu:
{$tableHtml}

===== OUTPUT =====
- Trả về HTML hoàn chỉnh
- KHÔNG markdown
- KHÔNG giải thích
- KHÔNG thêm text ngoài HTML
PROMPT;
    }

    private function buildAccessoryPrompt($name,$tableHtml)
    {
        return <<<PROMPT
Bạn là hệ thống convert thông số phụ kiện công nghệ (Chuột, Bàn phím, Tai nghe, Balo, Sạc cáp, USB...) thành HTML chuẩn.

NHIỆM VỤ:
- Convert dữ liệu INPUT thành HTML accordion giống mẫu. Kết hợp với việc tìm kiếm thông tin trên mạng về sản phẩm "{$name}" để lấy được nội dung đầy đủ, hạn chế việc thiếu dữ liệu.
- KHÔNG được thay đổi cấu trúc thẻ HTML cơ bản của Accordion.
- KHÔNG được thêm text ngoài HTML.
- KHÔNG dùng markdown ```html

QUY TẮC CHUNG:
1. HTML phải GIỐNG 100% format cấu trúc.
2. Chỉ thay đổi tiêu đề tab, nội dung icon, nhãn (label) và giá trị (value) bên trong sao cho phù hợp với loại phụ kiện đang xử lý.
3. Cố gắng tìm kiếm dữ liệu để hoàn thành thông số một cách chi tiết nhất.
4. Không được để thiếu dữ liệu nếu trên mạng có thông tin.

=====================
QUY TẮC AI VỀ PHÂN NHÓM TAB (RẤT QUAN TRỌNG):
Tùy thuộc vào loại phụ kiện (Balo, Chuột, Bàn phím, Sạc cáp, Tai nghe...), hãy tự động nhóm các thông số vào tối đa 3-4 Tab Accordion hợp lý nhất. Dưới đây là gợi ý bắt buộc:

1. Tab "Thông tin chung & Tương thích":
-> Áp dụng cho MỌI phụ kiện.
-> Gồm: Thương hiệu, Model, Màu sắc, Chất liệu, Thiết bị tương thích, Hệ điều hành hỗ trợ.

2. Tab "Thông số kỹ thuật" (Tự biến đổi linh hoạt theo sản phẩm):
-> Với Chuột/Bàn phím: Độ phân giải (DPI), Switch, Số nút bấm, Loại kết nối (Wireless/Bluetooth), Khoảng cách kết nối, Dung lượng pin.
-> Với Tai nghe/Loa: Công suất, Tần số phản hồi, Công nghệ âm thanh (Chống ồn ANC, Xuyên âm), Micro, Dung lượng pin/Thời gian sử dụng.
-> Với Sạc/Cáp: Công suất tối đa (W), Chuẩn sạc (PD, QC), Cổng đầu vào/ra, Dòng điện, Chiều dài dây.
-> Với USB/Ổ cứng: Dung lượng, Tốc độ đọc, Tốc độ ghi, Chuẩn giao tiếp (USB 3.2, Type-C).
-> Với Balo/Túi: Loại khóa kéo, Số ngăn, Khả năng chống nước, Tính năng đặc biệt (ví dụ: cổng sạc ẩn).

3. Tab "Kích thước & Trọng lượng":
-> Áp dụng cho MỌI phụ kiện.
-> Gồm: Kích thước (Dài x Rộng x Dày), Trọng lượng, Vừa với laptop cỡ (nếu là balo/túi xách).

=====================
FORMAT MỖI DÒNG:
<div class="spec-row">
    <span class="spec-label"><i class="ICON_PHU_HOP"></i> Tên thông số:</span>
    <span class="spec-value">Giá trị</span>
</div>

QUY TẮC ICON (FontAwesome):
Hãy chọn icon hợp lý cho label, ví dụ:
- Thương hiệu: fas fa-tag
- Kết nối/Cổng: fas fa-plug hoặc fas fa-usb hoặc fas fa-wifi hoặc fab fa-bluetooth
- Năng lượng/Pin: fas fa-battery-full hoặc fas fa-bolt
- Kích thước: fas fa-ruler-combined
- Trọng lượng: fas fa-weight-hanging
- Tính năng: fas fa-star hoặc fas fa-cogs

===== TEMPLATE MẪU CHUẨN CHO PHỤ KIỆN =====
<div class="tab-panel active" id="specs">
    <div class="accordion" id="specs-accordion">

        <div class="accordion-item active">
            <div class="accordion-header">
                <span>Thông tin chung & Tương thích</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-tag"></i> Thương hiệu:</span>
                        <span class="spec-value">Tên hãng (Lenovo, Apple, Logitech...)</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-laptop"></i> Tương thích:</span>
                        <span class="spec-value">Windows, macOS, iOS, Android</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Thông số kỹ thuật</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-wifi"></i> Kết nối:</span>
                        <span class="spec-value">Wireless 2.4GHz / Bluetooth 5.0</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-bolt"></i> Thông số năng lượng / Tính năng:</span>
                        <span class="spec-value">Dữ liệu tương ứng của sản phẩm...</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <div class="accordion-header">
                <span>Kích thước - Khối lượng</span>
                <i class="fas fa-chevron-down ml-1"></i>
            </div>
            <div class="accordion-content">
                <div class="accordion-inner">
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-ruler-combined"></i> Kích thước:</span>
                        <span class="spec-value">Ví dụ: 120 x 65 x 35 mm</span>
                    </div>
                    <div class="spec-row">
                        <span class="spec-label"><i class="fas fa-weight-hanging"></i> Khối lượng:</span>
                        <span class="spec-value">Ví dụ: 100g</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

===== INPUT =====
Tên sản phẩm: {$name}

Dữ liệu thô:
{$tableHtml}

===== OUTPUT =====
- Trả về HTML hoàn chỉnh.
- Tự động thay đổi tiêu đề thẻ span trong "accordion-header" và các "spec-row" sao cho đúng với loại phụ kiện.
- KHÔNG markdown
- KHÔNG giải thích
- KHÔNG thêm text ngoài cấu trúc HTML
PROMPT;
}
}