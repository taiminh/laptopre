# Hướng Dẫn Trình Tự Build & Triển Khai Lên Server (Hosting / VPS)

Tài liệu này áp dụng cho bản cập nhật nhánh `song-ngu-v1` (Laravel 7.x, PHP `>= 7.2.5`) và được thiết kế để triển khai an toàn **mà không cần chạy `composer update` trên server**.

---

## 1. Xử lý các lỗi thường gặp trên Server (`winshop.vn` / Hosting PHP 7.2)

### Lỗi A: `InvalidArgumentException: Please provide a valid cache path` khi chạy `php artisan optimize:clear`
- **Nguyên nhân:** Thư mục `storage/framework/views` (hoặc `storage/framework/cache/data`, `storage/framework/sessions`) chưa tồn tại trên server sau khi up code, hoặc file `bootstrap/cache/config.php` đang cache đường dẫn cũ từ máy local nên `realpath(storage_path('framework/views'))` trả về `false` trước khi Artisan kịp clear.
- **Khắc phục đã tích hợp sẵn trong code:**
  - `config/view.php` đã thêm fallback về `storage_path('framework/views')` nếu `realpath()` trả `false`.
  - `AppServiceProvider::register()` tự kiểm tra và tạo các thư mục `storage/framework/{views,sessions,cache/data}`, `storage/logs`, `bootstrap/cache` nếu còn thiếu.
- **Nếu server vẫn dính cache cũ trước khi nhận code mới:** Chạy 2 dòng sau *trước* mọi lệnh `artisan`:
  ```bash
  mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs bootstrap/cache
  rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php
  ```

### Lỗi B: `PHP Startup: Unable to load dynamic library 'snmp.so'` (CloudLinux Alt-PHP 7.2)
- **Nguyên nhân:** Môi trường PHP 7.2 của hosting bật extension `snmp.so` nhưng thiếu thư viện hệ thống `libnetsnmp.so.45`. Website hoàn toàn **không** sử dụng SNMP; lỗi chỉ hiện thành warning phụ khi PHP CLI/Web gặp exception.
- **Cách tắt triệt để (tùy chọn):** Vào **cPanel -> Select PHP Version -> Extensions -> bỏ tick `snmp`**.

### Lỗi C: Không chạy được `composer update` trên Hosting
- `composer.json` và `composer.lock` **không thay đổi** so với bản gốc (`5004da3`) — toàn bộ thư viện trong `vendor/` hiện tại trên server đều tương thích và không cần cài gói mới.
- Các class mới tạo nằm trong thư mục `app/` (`PSR-4: "App\\": "app/"`) nên tự động autoload mà **không** cần chạy `composer update` hay `composer dump-autoload` (chỉ ngoại lệ nếu trước đó ai chạy `composer dump-autoload --classmap-authoritative`).
- Tất cả cú pháp PHP >= 7.3 (`fn()`, trailing comma trong lời gọi hàm, `str_contains()` thiếu trên `vendor` cũ) đã được dọn sạch để chạy ổn định trên **PHP 7.2**.
- *Lưu ý nếu sau này bắt buộc phải thêm gói Composer mới:* Hãy chạy `composer install --no-dev --optimize-autoloader` trên máy local/Docker dùng PHP 7.2, sau đó nén riêng thư mục `vendor/` và upload lên server thay vì chạy Composer trực tiếp trên hosting thiếu RAM.

---

## 2. Trình Tự Build & Đóng Gói Trên Máy Local

1. **Kiểm tra cú pháp PHP 7.2 & dọn cache local:**
   ```bash
   php -l app/Providers/AppServiceProvider.php
   php -l config/view.php
   php artisan view:clear
   ```
2. **Làm mới file nén CSS (`min_asset`):**
   - Mỗi khi sửa file trong `public/templates/laptopre/assets/css/`, xóa cache CSS nén local (nếu muốn kiểm tra bản sạch):
     `public/templates/laptopre/assets/min/`
3. **Đóng gói mã nguồn upload:**
   - Dùng gói **`deploy-laptopre-update.zip`** (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `scripts/`, `.htaccess`, `.env.changes.example`, `artisan`, `composer.json`, `composer.lock`).
   - Gói zip **không** chứa `.env`, `.git/`, `vendor/`, `storage/`, `public/` để tránh ghi đè dữ liệu & ảnh upload trên server.
   - Nếu lần deploy có thay đổi giao diện CSS/JS (`base.css`, `base.js`, v.v.), upload kèm riêng đúng thư mục/file thay đổi trong `public/templates/laptopre/assets/` (hoặc gói **`deploy-assets-update.zip`** nếu có), **không** upload đè `public/upload/`.

---

## 3. Trình Tự Triển Khai Trên Server (Staging -> Production)

Thực hiện đúng theo thứ tự từng bước qua SSH / Terminal tại thư mục gốc website:

### Bước 1: Backup nhanh trước khi đè code
```bash
cd /duong-dan-project
cp .env .env.bak.$(date +%Y%m%d_%H%M)
```

### Bước 2: Upload & giải nén code + assets giao diện
1. Upload `deploy-laptopre-update.zip` vào `/duong-dan-project` và giải nén ghi đè:
   ```bash
   unzip -o deploy-laptopre-update.zip
   ```
2. Upload các file CSS/JS đã chỉnh sửa vào đúng vị trí:
   - `public/templates/laptopre/assets/css/base.css`
   - `public/templates/laptopre/assets/js/base.js`
3. Xóa cache CSS nén cũ để helper `min_asset()` tự sinh lại bản `.min.css` mới ở request đầu tiên:
   ```bash
   rm -rf public/templates/laptopre/assets/min/*
   ```

### Bước 3: Chuẩn bị thư mục `storage/` & phân quyền
```bash
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php
```

### Bước 4: Cập nhật `.env` (đối chiếu với `.env.changes.example`)
Giữ nguyên `APP_KEY`, `DB_*`, `MAIL_*`, `VNPAY_*`, `ZALO_*`, `GOOGLE_*`, `TIKTOK_*`. Kiểm tra các khóa quan trọng cho Production:
```env
APP_ENV=production
APP_DEBUG=false

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_RETENTION_DAYS=3
SESSION_GUEST_RETENTION_HOURS=6
SESSION_FILE_MAX_AGE_MINUTES=180
SESSION_LOTTERY_CHANCE=0
SESSION_SECURE_COOKIE=true

LOG_CHANNEL=daily
```
*(Nếu trên Staging dùng HTTP không SSL thì tạm đặt `SESSION_SECURE_COOKIE=false`.)*

### Bước 5: Chạy Migration & Xóa/Dọn dẹp dữ liệu tồn đọng
```bash
php artisan optimize:clear
php artisan migrate --force

# Kiểm tra trước (dry-run) sau đó chạy dọn session & cache/log cũ
php artisan session:prune --clean-files --dry-run
php artisan session:prune --clean-files

php artisan storage:cleanup --cache --dry-run
php artisan storage:cleanup --cache
```
> Nếu `storage/framework/sessions/` từng tồn hàng trăm nghìn file khiến PHP quét chậm ở lần đầu tiên, dọn nhanh bằng lệnh hệ điều hành trước:
> ```bash
> find storage/framework/sessions -maxdepth 1 -type f ! -name '.gitignore' -mmin +180 -delete
> ```

### Bước 6: Tạo Cache Production
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> **Lưu ý:** Sau này mỗi lần sửa `.env`, bắt buộc phải chạy lại `php artisan config:cache` (hoặc `php artisan config:clear`) để Laravel nhận giá trị mới.

### Bước 7: Cài Crontab tự động dọn 2–3 lần/ngày
Mở crontab (`crontab -e` hoặc mục Cron Jobs trong cPanel / DirectAdmin):
- **Cách chuẩn (khuyên dùng):** Chạy Laravel Scheduler mỗi phút (hệ thống tự kích hoạt `session:prune --clean-files` vào **03:15, 11:15, 19:15** và `storage:cleanup --cache` vào **03:25, 15:25**):
  ```cron
  * * * * * cd /duong-dan-project && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Cách thay thế (nếu Hosting không cho chạy cron từng phút):**
  ```cron
  15 3,11,19 * * * cd /duong-dan-project && php artisan session:prune --clean-files >> /dev/null 2>&1
  25 3,15 * * * cd /duong-dan-project && php artisan storage:cleanup --cache >> /dev/null 2>&1
  ```

---

## 4. Checklist Kiểm Tra Sau Khi Build Lên Server

1. **Trang chủ (`/`) & Danh mục (`/laptop-moi`, `/may-ban`):** Kiểm tra Product Card hiển thị phối màu xanh dương / cam / xanh ngọc, hover mượt trên desktop, không vỡ trên mobile.
2. **Trang chi tiết sản phẩm (`/laptop/...`):** Xác nhận không lỗi PHP 7.2, phần *"Sản phẩm đã xem"* hiển thị đúng và file/row session giữ dưới 1 KB.
3. **Các feed XML (`/sitemap.xml`, `/merchant.xml`, `/merchant-tiktok-laptop.xml`):** Trả `HTTP 200`, nội dung XML hợp lệ, không sinh `Set-Cookie`.
4. **Tài khoản & Tra cứu đơn hàng (`/tai-khoan`, `/tra-cuu-don-hang`) & `/admin`:** Đăng nhập/lưu giỏ hàng/xem đơn hàng hoạt động bình thường.
5. **Các trang quản lý tiến trình cron trên admin phải chạy bình thường `/admin`:** Các trang quản lý tiến trình song ngữ, nén ảnh hoạt động bình thường.

---

## 5. Bảo Vệ Chống Crawl Trung Quốc & Làm Sạch GA4 (`AntiBotProtection`)

Hệ thống đã tích hợp sẵn **3 lớp chống bot không phụ thuộc vào chức năng chặn của Hosting**, vừa ngăn tốn băng thông vừa làm sạch số liệu phiên `1 giây / Direct` trên Google Analytics 4:

1. **Lớp Apache/LiteSpeed ([public/.htaccess](public/.htaccess) & [public/robots.txt](public/robots.txt)):**
   - Chặn ngay trước khi PHP khởi chạy các crawler Trung Quốc/scraper (`Bytespider`, `PetalBot`, `Baiduspider`, `Sogou`, `YisouSpider`, `360Spider`, `HeadlessChrome`, `Playwright`, `Puppeteer`, `python-requests`, `curl/`, `Wget/`...) và request rỗng `User-Agent`, đồng thời giữ nguyên cho `Googlebot`, `AdsBot-Google`, `Bingbot`, `Applebot`, `Zalo`, `TikTok`, `Facebook`.
2. **Lớp Laravel Middleware (`App\Http\Middleware\AntiBotProtection` + `App\Support\BotTrafficGuard`):**
   - Dùng dữ liệu nhị phân APNIC chính thức (`cn_ipv4.bin` & `cn_ipv6.bin`) để nhận diện tức thì toàn bộ dải IP Trung Quốc (`403 Forbidden`), chặn request giả danh trình duyệt thiếu `Accept-Language`, và giới hạn tốc độ tải trang HTML quá nhanh (`45 req/phút` mỗi IP hoặc `140 req/phút` mỗi `/24` -> `429 Too Many Requests`).
   - Tự động cập nhật dải IP APNIC mỗi Chủ nhật lúc 03:40 sáng qua Scheduler (`php artisan antibot:sync-cn-ips`).
   - Có thể tinh chỉnh hoặc tạm tắt nhanh qua `.env` (`ANTIBOT_ENABLED`, `ANTIBOT_BLOCK_CN`, `ANTIBOT_ALLOW_IPS=...`).
3. **Lớp JS Frontend Filter GA4/GTM (`header.blade.php` & `footer.blade.php`):**
   - Không kích hoạt `GTM-N58F22L`, `AW-1005301592`, TikTok/Meta Pixel trên trình duyệt automation (`navigator.webdriver`, `HeadlessChrome`, `__playwright`...) hoặc phiên `Direct` không có nguồn/quảng cáo (`gclid`, `fbclid`, `ttclid`, `utm_*`, `referrer`) đến từ locale/múi giờ `zh-CN` / `Asia/Shanghai`, hoặc thoát ngay trước khi có tương tác thật (`isTrusted`).

### Gợi ý cấu hình thêm Cloudflare Free WAF (Khuyến nghị mạnh nếu trỏ DNS qua Cloudflare)
Khi dùng gói **Cloudflare Free**, vào **Security -> WAF -> Custom rules -> Create rule**:
- **Rule name:** `Block China Non-Verified Bots`
- **Edit expression:**
  ```text
  (ip.geoip.country eq "CN" and not cf.client.bot)
  ```
- **Action:** `Block` (hoặc `Managed Challenge`).
- *Kết quả:* Request từ Trung Quốc bị Cloudflare chặn ngay tại Edge trước khi chạm tới server HawkHost, giảm tối đa CPU/băng thông và sạch 100% GA4.
