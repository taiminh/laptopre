# LaptopRe — Thanh Hương Technology Web Platform

Hệ thống thương mại điện tử bán laptop, PC, linh kiện, phần mềm bản quyền (song ngữ **Tiếng Việt / Tiếng Anh**, đa kênh Google Merchant / TikTok Catalog XML, thanh toán VNPay, quản trị SEO Audit & đồng bộ Google Sheets).

- **Framework:** Laravel `7.x` (`laravel/framework: ^7.0`)
- **PHP:** `^7.2.5` (tương thích hoàn toàn PHP `7.2` trên CloudLinux/Hosting và PHP `7.4+` trên Local/Docker)
- **Frontend:** Blade Template, Bootstrap `4.5`, jQuery `3.5`, Vanilla JS, CSS thuần qua helper `min_asset()` (không cần chạy `npm build` khi deploy)
- **Database:** MySQL `5.7+` / `8.0` (`56` migrations trong `database/migrations/`)

---

## Mục lục

1. [Yêu cầu hệ thống & PHP Extensions](#1-yêu-cầu-hệ-thống--php-extensions)
2. [Cấu trúc thư mục chính](#2-cấu-trúc-thư-mục-chính)
3. [Cài đặt & Build lại từ đầu (From Scratch)](#3-cài-đặt--build-lại-từ-đầu-from-scratch)
4. [Biến môi trường (.env) chuẩn](#4-biến-môi-trường-env-chuẩn)
5. [Cài đặt Crontab & Lịch Cron Job tự động (`Kernel.php`)](#5-cài-đặt-crontab--lịch-cron-job-tự-động-kernelphp)
6. [Tổng hợp toàn bộ Artisan Commands (36 lệnh)](#6-tổng-hợp-toàn-bộ-artisan-commands-36-lệnh)
7. [Quy trình Deploy gói ZIP (không `composer update`) & Xử lý lỗi](#7-quy-trình-deploy-gói-zip-không-composer-update--xử-lý-lỗi)

---

## 1. Yêu cầu hệ thống & PHP Extensions

- **PHP `>= 7.2.5`** với các extension:
  - Bắt buộc cho Laravel 7 & thư viện: `bcmath`, `ctype`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `curl`
  - Khuyến nghị cho tối ưu ảnh (`media:optimize-images` / `intervention/image`): **`gd` (có bật hỗ trợ WebP)**
- **Cấu hình `php.ini` khuyến nghị:**
  - `memory_limit >= 256M` (`512M` nếu import/export Excel lớn)
  - `max_execution_time >= 120`
  - `upload_max_filesize >= 20M`, `post_max_size >= 25M`
  - *Lưu ý CloudLinux / cPanel Alt-PHP 7.2:* nếu gặp warning `PHP Startup: Unable to load dynamic library 'snmp.so'`, vào **cPanel -> Select PHP Version -> Extensions -> bỏ tick `snmp`** (dự án không dùng SNMP).

---

## 2. Cấu trúc thư mục chính

| Thư mục / Tệp | Vai trò |
|---|---|
| `app/Http/Controllers/Laptop/` | Controller giao diện người dùng (trang chủ, danh mục, chi tiết, giỏ hàng, XML Merchant/TikTok, tra cứu đơn hàng) |
| `app/Http/Controllers/Admin/` | Controller quản trị Admin (sản phẩm, cấu hình, SEO Audit, Upsale, Flash Sale, Banner...) |
| `app/Http/Middleware/` | Middleware kiểm soát Session (`ConditionalStartSession`), `VerifyCsrfToken`, đa ngôn ngữ (`SetLocale`), quyền Admin, 301 SEO redirects |
| `app/Console/Commands/` | **36** Artisan Commands phục vụ Cron Job, dọn session/cache/log, dịch i18n, nén & tách ảnh, SEO Audit, Google Sheets, AI Gemini |
| `app/Console/Kernel.php` | Khai báo toàn bộ lịch chạy định kỳ (`schedule`) |
| `app/Helpers/` | `i18n.php` (đa ngôn ngữ VI/EN) và `assets.php` (`min_asset()` tự nén CSS + polyfill PHP 8 string cho PHP 7.2) |
| `app/Support/` | `ViewedProductSummary` (thu gọn session lịch sử xem), `MerchantPricing` (tính giá Merchant theo `good_price`) |
| `resources/views/templates/laptop/` | Layout chính (`master.blade.php`, `header.blade.php`, `footer.blade.php`) |
| `resources/deploy_public/` | Bản chuẩn tài nguyên tĩnh (`robots.txt`, `favicon.ico`, CSS/JS) để `php artisan site:sync-public` đồng bộ vào `public/` khi deploy gói không kèm `public/` |
| `public/templates/laptopre/assets/` | CSS, JS, ảnh giao diện gốc (`min/` là cache CSS tự sinh bởi `min_asset()`) |
| `vnpay_php/` & `scripts/` | Module thanh toán VNPay và script Python hỗ trợ báo giá / kiểm tra Excel |
| `src/` | Dữ liệu SQL backup tham khảo (`src/laptopre.sql`) |
| `BUILD_DEPLOY_GUIDE.md` | Hướng dẫn nhanh trình tự build & xử lý lỗi server |
| `.env.changes.example` | Danh sách biến `.env` cần bổ sung/cập nhật lên Staging & Production |

---

## 3. Cài đặt & Build lại từ đầu (From Scratch)

### A. Trên Local (XAMPP / Docker)

```bash
# 1. Cài dependencies PHP (chỉ khi thư mục vendor/ chưa tồn tại)
composer install

# 2. Tạo file môi trường .env & khóa ứng dụng
cp .env.example .env
php artisan key:generate

# 3. Cấu hình DB_* trong .env rồi import dữ liệu nền hoặc chạy migration
php artisan migrate

# 4. Tạo cây thư mục storage/, đồng bộ tài nguyên tĩnh & nén CSS ban đầu
php artisan site:sync-public

# 5. (Nếu dựng lại hệ thống đa ngôn ngữ VI/EN lần đầu)
php artisan i18n:init

# 6. Chạy server kiểm thử local
php -S 127.0.0.1:8000 -t public server.php
```

> **Lưu ý về Node/Mix:** `package.json` và `webpack.mix.js` chỉ là khung mặc định của Laravel 7. Giao diện chính (`templates.laptop.master`) nạp trực tiếp CSS/JS trong `public/templates/laptopre/assets/` thông qua `min_asset()`, nên **không cần** chạy `npm install` hay `npm run prod` trừ khi bạn tự sửa `resources/js/app.js` / `resources/sass/app.scss`.

> **Quy trình test form:** Thông tin test form bắt buộc: **Nguyễn Minh Tài** – **0978175506** (xem [GEMINI.md](GEMINI.md) mục 4).

### B. Trên Server (Staging / Production)

Đảm bảo DocumentRoot trỏ vào thư mục **`public/`** (hoặc dùng `.htaccess` ở gốc nếu hosting map qua root), sau đó chạy đúng thứ tự:

```bash
cd /duong-dan-project

# 1. Chuẩn bị đầy đủ thư mục & phân quyền trước khi chạy artisan
mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php

# 2. Nếu chưa có .env -> copy từ .env.example và điền thông tin DB, APP_KEY, API keys
# (Xem mục 4 bên dưới)

# 3. Nếu thư mục vendor/ đã có từ bản gốc (5004da3), KHÔNG cần chạy composer update.
# Chỉ chạy lệnh sau trên máy local PHP 7.2 nếu bạn tự cài mới hoặc thêm package:
# composer install --no-dev --optimize-autoloader

# 4. Xóa cache cũ, chạy migration & đồng bộ public assets + tạo cache nén CSS
php artisan optimize:clear
php artisan migrate --force
php artisan site:sync-public
rm -rf public/templates/laptopre/assets/min/*

# 5. Khởi tạo/biên dịch từ điển đa ngôn ngữ UI (nếu mới build DB)
php artisan i18n:compile-ui

# 6. Bật cache Production để đạt hiệu năng cao nhất
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 4. Biến môi trường (`.env`) chuẩn

Tham khảo đầy đủ trong [`.env.example`](file:///d:/work/laptopre/.env.example) và [`.env.changes.example`](file:///d:/work/laptopre/.env.changes.example). Các khóa cốt lõi cần có trên Staging/Production:

```env
APP_NAME="Thanh Huong Technology"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://laptopre.vn

# Xoay vòng log theo ngày (tối đa 14 ngày), tránh laravel.log phình hàng trăm MB
LOG_CHANNEL=daily

# Session lưu DB + Tự động dọn 3 lần/ngày (tránh tràn file sessions/)
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_RETENTION_DAYS=3
SESSION_GUEST_RETENTION_HOURS=6
SESSION_FILE_MAX_AGE_MINUTES=180
SESSION_LOTTERY_CHANCE=0
SESSION_SECURE_COOKIE=true
# (Đặt SESSION_SECURE_COOKIE=false nếu Staging chạy HTTP không SSL)

# Dịch đa ngôn ngữ tự động bằng Gemini AI
GEMINI_API_KEY=your_gemini_api_key_here
GEMINI_TRANSLATE_MODEL=gemini-2.5-flash

# Cron Job tách thư mục ảnh (1..N) & nén ảnh < 200KB
# Khuyến nghị để false lúc mới lên server để test --dry-run trước, ổn định rồi đổi sang true
MEDIA_CRON_ENABLED=false
MEDIA_MAX_FILES_PER_FOLDER=500
MEDIA_MAX_KB=200

# TikTok Conversions API (tùy chọn)
TIKTOK_PIXEL_ID=
TIKTOK_ACCESS_TOKEN=
TIKTOK_TEST_EVENT_CODE=

# Đăng nhập Zalo OAuth v4 (PKCE + /v2.0/me + tự động reset token, không gửi OTP)
# Khai báo Callback URL trên developers.zalo.me: https://ten-mien/login/zalo/callback
# KHÔNG cần lưu ZALO_OA_ACCESS_TOKEN trong .env (hệ thống tự reset & lưu DB `zalo_tokens`)
ZALO_APP_ID=
ZALO_APP_SECRET=
# Tùy chọn nếu dùng OA API/ZNS (hoặc nạp bằng: php artisan zalo:reset-token --refresh-token=...)
# ZALO_OA_REFRESH_TOKEN=
```

> **Quan trọng:** Không đọc hay commit `.env` lên Git. Sau mỗi lần chỉnh `.env` trên Production, bắt buộc chạy `php artisan config:cache` (hoặc `php artisan config:clear`) để Laravel nạp cấu hình mới.

---

## 5. Cài đặt Crontab & Lịch Cron Job tự động (`Kernel.php`)

### 5.1. Khai báo Crontab trên Server

Mở crontab (`crontab -e` qua SSH hoặc mục **Cron Jobs** trên cPanel / DirectAdmin) và khai báo **1 dòng duy nhất**:

```cron
* * * * * cd /duong-dan-project && php artisan schedule:run >> /dev/null 2>&1
```

> *Lưu ý:* Nếu đường dẫn `php` mặc định trên hosting khác phiên bản web, chỉ định rõ binary PHP (ví dụ `/usr/local/bin/php` hoặc `/opt/alt/php74/usr/bin/php` — kiểm tra bằng `which php`).

**Trường hợp Shared Hosting không cho phép chạy cron mỗi phút (`* * * * *`):** có thể tách các tác vụ thiết yếu nhất thành cron thưa trực tiếp:

```cron
15 3,11,19 * * * cd /duong-dan-project && php artisan session:prune --clean-files >> /dev/null 2>&1
25 3,15 * * * cd /duong-dan-project && php artisan storage:cleanup --cache >> /dev/null 2>&1
30 3 * * * cd /duong-dan-project && php artisan admin:prune-logs --days=14 >> /dev/null 2>&1
```

### 5.2. Bảng toàn bộ Cron Job tự động trong [`app/Console/Kernel.php`](file:///d:/work/laptopre/app/Console/Kernel.php)

| Giờ chạy (Cron) | Lệnh Artisan | Điều kiện / Lock | File Log & Tác dụng |
|---|---|---|---|
| `* * * * *` (Mỗi phút) | Closure `cron-heartbeat` | Không lock | `storage/logs/cron-heartbeat.json` — Ghi nhận `last_tick_at` & PHP version để kiểm tra Crontab sống trong Admin |
| `*/15 * * * *` (Mỗi 15 phút) | `i18n:enqueue-changes` | `withoutOverlapping(10)` | `storage/logs/i18n-cron.log` & `storage/logs/cron-scheduler.log` — Quét bản ghi VI mới/sửa đổi (qua `source_hash`) đẩy vào bảng `translation_jobs` (giữ nguyên job `failed` để tránh xóa `last_error`) |
| `*/2 * * * *` (Mỗi 2 phút) | `i18n:process-jobs --locale=en --limit=15` | `withoutOverlapping(10)` | `storage/logs/i18n-cron.log` & `storage/logs/cron-scheduler.log` — Worker dịch tối đa 15 job/lượt sang tiếng Anh qua Gemini AI (`tier 1 -> priority -> id`) |
| `15 3,11,19 * * *` (**3 lần/ngày**: 03:15, 11:15, 19:15) | `session:prune --clean-files` | `withoutOverlapping(30)` | `storage/logs/session-prune.log` — Xóa session DB khách (`> 6h`), session đăng nhập (`> 3 ngày`) và file session tồn đọng (`> 180 phút`) |
| `25 3,15 * * *` (**2 lần/ngày**: 03:25, 15:25) | `storage:cleanup --cache` | `withoutOverlapping(30)` | `storage/logs/storage-cleanup.log` — Xóa file-cache đã hết hạn, xóa daily log `> 14` ngày, cắt gọn các file `*.log` cron & `laravel.log` nếu `> 20 MB` |
| `0 2,14 * * *` (**2 lần/ngày**: 02:00, 14:00) | `zalo:reset-token --if-expiring` | `withoutOverlapping(10)` | `storage/logs/zalo-cron.log` — Chủ động reset OA `access_token` (25h) và xoay vòng `refresh_token` lưu DB `zalo_tokens` trước khi hết hạn |
| `30 2 * * *` (02:30 sáng) | `site:audit-pages --limit=150` | `withoutOverlapping(90)` | `storage/logs/site-audit-pages.log` — Quét SEO On-page & tốc độ 150 trang theo sitemap |
| `30 3 * * *` (03:30 sáng) | `admin:prune-logs --days=14` | `withoutOverlapping(15)` | `storage/logs/maintenance-cron.log` — Xóa nhật ký thao tác Admin cũ hơn 14 ngày |
| `10 4 * * *` (04:10 sáng) | `site:audit-images` | `withoutOverlapping(60)` | `storage/logs/maintenance-cron.log` — Quét dung lượng toàn bộ ảnh phục vụ báo cáo Admin SEO Audit |
| `0 5 * * *` (05:00 sáng) | `merchant:audit` | `withoutOverlapping(30)` | `storage/logs/maintenance-cron.log` — Kiểm tra hợp lệ các XML feed Google Merchant / TikTok / Review |
| `30 5 * * *` (05:30 sáng) | `site:audit-snapshot` | `withoutOverlapping(10)` | `storage/logs/maintenance-cron.log` — Lưu snapshot điểm sức khỏe tổng thể website vào DB |
| `*/5 * * * *` (Mỗi 5 phút) | `media:shard-folders --per-folder={MEDIA_MAX_FILES_PER_FOLDER} --limit=300` | Chỉ chạy khi **`MEDIA_CRON_ENABLED=true`** | `storage/logs/media-cron.log` — Chia thư mục ảnh phẳng thành `1, 2, ..., N` (tối đa 500 file/thư mục) |
| `*/5 * * * *` (Mỗi 5 phút) | `media:optimize-images --scope=all --max-kb={MEDIA_MAX_KB} --limit=100` | Chỉ chạy khi **`MEDIA_CRON_ENABLED=true`** | `storage/logs/media-cron.log` — Nén ảnh `< 200KB` (slide -> WebP, banner/avatar/PNG nặng -> JPG) |
| `20 4 * * *` (04:20 sáng) | `media:optimize-images --scope=templates --max-kb=250 --limit=50` | Chỉ chạy khi **`MEDIA_CRON_ENABLED=true`** | `storage/logs/media-cron.log` — Nén in-place ảnh tĩnh trong `public/templates/` `> 250KB` |

**Kiểm tra log Cron Job nhanh:**
- Trên Admin: vào `/admin/translations/monitor` để xem trực tiếp trạng thái `GEMINI_API_KEY`, nhịp `cron-heartbeat.json` và 2 tab log `i18n-cron.log` / `cron-scheduler.log`.
- Qua SSH: `tail -n 50 storage/logs/i18n-cron.log storage/logs/cron-scheduler.log` (hoặc chạy thử thủ công `php artisan i18n:process-jobs --locale=en --limit=5`).

---

## 6. Tổng hợp toàn bộ Artisan Commands (37 lệnh)

### 6.1. Nhóm Deploy, Session, Storage & Bảo trì hệ thống

| Lệnh & Tùy chọn | Mô tả & Cách dùng |
|---|---|
| `site:sync-public` | Tạo cây thư mục `storage/`, `bootstrap/cache/`, đồng bộ tài nguyên tĩnh từ `resources/deploy_public/` sang `public/` (có backup vào `storage/app/public-sync-backups/`), gỡ `public/index.htm` mặc định hosting và nén sẵn toàn bộ CSS (`min_asset()`). |
| `session:prune {--days=} {--guest-hours=} {--file-minutes=} {--batch=2000} {--clean-files} {--dry-run}` | Dọn bảng `sessions` theo từng lô (mặc định: xóa session đã đăng nhập `> 3 ngày`, session khách `user_id IS NULL` `> 6 giờ`, và khi có `--clean-files` sẽ xóa thêm tệp trong `storage/framework/sessions/` cũ hơn `180 phút`). |
| `storage:cleanup {--cache} {--log-max-mb=20} {--log-keep-mb=5} {--log-days=14} {--dry-run}` | Xóa daily log `laravel-YYYY-MM-DD.log` cũ hơn N ngày, cắt giữ N MB cuối của `laravel.log` và các file `*.log` cron (`i18n-cron.log`, `cron-scheduler.log`, `media-cron.log`...) nếu vượt ngưỡng dung lượng; thêm `--cache` để quét xóa chỉ các tệp file-cache đã hết hạn trong `storage/framework/cache/data/`. |
| `admin:prune-logs {--days=14}` | Xóa nhật ký đăng nhập & thao tác Admin cũ hơn N ngày trong DB. |
| `zalo:reset-token {--if-expiring} {--refresh-token=} {--user=} {--status}` | Kiểm tra (`--status`), nạp `refresh_token` mới (`--refresh-token=`), hoặc chủ động reset Zalo OA/User `access_token` và xoay vòng `refresh_token` vào DB `zalo_tokens` / `store_customers`. |

**Ví dụ kiểm tra an toàn trước khi dọn thật:**
```bash
php artisan session:prune --clean-files --dry-run
php artisan storage:cleanup --cache --dry-run
```

---

### 6.2. Nhóm Đa ngôn ngữ (i18n VI / EN)

| Lệnh & Tùy chọn | Mô tả |
|---|---|
| `i18n:init` | Khởi tạo dữ liệu nền tảng đa ngôn ngữ (VI/EN, từ điển thuật ngữ, nạp & biên dịch UI lang files). Chạy 1 lần khi dựng mới DB. |
| `i18n:scan-blade` | Quét tất cả file `.blade.php` tìm key `ui("group.key", "fallback")` hoặc `__("group.key")` còn thiếu trong `ui_translations`. |
| `i18n:compile-ui {--locale=} {--group=}` | Biên dịch bảng `ui_translations` ra tệp PHP tĩnh `resources/lang/{locale}/{group}.php` để OPcache phục vụ nhanh. |
| `i18n:enqueue-changes {--locale=} {--entity=} {--include-inactive} {--retry-failed}` | Quét dữ liệu tiếng Việt mới/sửa đổi để đưa vào hàng đợi `translation_jobs` (không xóa job `failed`/`last_error`, trừ khi truyền `--retry-failed`). `--entity` nhận: `category,parameter,color,promotion,gift,branch_market,policy,product,config,blog`. |
| `i18n:process-jobs {--locale=en} {--limit=15} {--tier=}` | Chạy worker dịch `translation_jobs` qua Gemini (`--tier=1` cho text ngắn, `--tier=2` cho HTML dài). |
| `i18n:migrate-legacy-policies` | Đồng bộ các cột tiếng Anh cũ (`*_en`) từ `policies` và `category_policies` sang bảng `entity_translations`. |
| `content:translate-policy-answers {--limit=5} {--id=} {--all-types} {--force}` | Dùng Gemini dịch `answer` -> `answer_en` trong bảng `policies`, giữ nguyên 100% CSS & ảnh. |

---

### 6.3. Nhóm Tối ưu Ảnh & Media Sharding (`public/upload/`)

> Khuyến nghị chạy `media:audit` và thêm `--dry-run` trước khi bật `MEDIA_CRON_ENABLED=true`.

| Lệnh & Tùy chọn | Mô tả |
|---|---|
| `media:audit {--max-kb=200}` | Thống kê số lượng file bị dồn phẳng trong `public/upload/`, số ảnh `> 200KB`, ảnh slide chưa chuyển WebP, PNG nặng. |
| `media:shard-folders {--table=all} {--per-folder=500} {--limit=300} {--dry-run}` | Tách thư mục ảnh lớn thành `1, 2, ..., N` thư mục con và cập nhật lại đường dẫn trong DB an toàn. `--table`: `all\|color_pictures\|products\|categories\|category_pictures\|blogs\|reviews\|settings\|others`. |
| `media:optimize-images {--scope=all} {--max-kb=200} {--limit=100} {--dry-run} {--keep-old}` | Nén ảnh dưới ngưỡng KB (`--scope`: `all\|slides\|avatars\|banners\|others\|templates`), chuyển slide sang WebP, giữ nguyên logo & PNG nhỏ. Dùng `--keep-old` khi test trên Staging. |

---

### 6.4. Nhóm SEO Audit, Merchant & Chuẩn hóa HTML

| Lệnh & Tùy chọn | Mô tả |
|---|---|
| `seo:strip-db-h1 {--enqueue}` | Chuyển toàn bộ thẻ `<h1>` lọt trong nội dung HTML của DB sang `<h2>` (dùng replace thuần, 0 tốn token AI) & đồng bộ format `policies`; thêm `--enqueue` để đẩy bản ghi thiếu EN vào hàng đợi dịch. |
| `site:audit-pages {--limit=150} {--base=} {--refresh}` | Quét SEO on-page & tốc độ từng URL theo sitemap. Khi test local có thể truyền `--base=http://127.0.0.1:8000`. |
| `site:audit-images` | Quét và ghi nhận báo cáo ảnh nặng cho trang Admin *Kiểm tra SEO & Tốc độ*. |
| `merchant:audit` | Kiểm tra chất lượng các feed XML (`/merchant.xml`, `/merchant-tiktok-laptop.xml`, `/review_merchant.xml`...) và lưu báo cáo Admin. |
| `site:audit-snapshot {--source=cron}` | Lưu điểm tổng hợp sức khỏe website vào lịch sử theo dõi. |

---

### 6.5. Nhóm AI Gemini Tạo nội dung & Thông số SEO (Chạy tay theo nhu cầu)

| Lệnh | Mô tả |
|---|---|
| `content:generate-category` | Dùng Gemini viết bài SEO HTML cho 5 danh mục laptop và chèn ảnh động từ DB |
| `content:generate-pc-config` | Dùng Gemini viết bài SEO chi tiết phân tích CPU, GPU, Main cho cấu hình PC (tối đa 5 ảnh) |
| `content:generate-software` | Dùng Gemini viết bài SEO cho sản phẩm Phần mềm bản quyền |
| `content:generate-software-specs` | Dùng Gemini tạo bảng HTML thông số (`long_param`) cho sản phẩm `type = phan-mem` bị thiếu |
| `command:noibat` | Sinh HTML đặc điểm nổi bật bằng Gemini |
| `command:thongso` | Sinh HTML bảng thông số kỹ thuật bằng Gemini |

---

### 6.6. Nhóm Đồng bộ Google Sheets, Crawl Đối thủ & Bảo hành

| Lệnh & Tùy chọn | Mô tả |
|---|---|
| `sheet:sync-inventory` | Đồng bộ số lượng tồn kho từ Google Sheet về website và gửi email báo cáo |
| `sheet:sync-products {--ram-ssd} {--balo} {--phu-kien} {--pin-sac} {--test}` | Đồng bộ dữ liệu sản phẩm phụ kiện/linh kiện từ Google Sheet về DB |
| `sheet:sync-web` | Kéo Giá & Link từ website ra Google Sheet (thêm mới theo chunk, không đè mã sản phẩm) |
| `sheet:update-price` | Cập nhật `price` & `price_promotion` từ Google Sheets (BNB và CNB) |
| `sheet:update-web` | Đẩy giá từ Google Sheet lên website & gửi email báo cáo |
| `sheet:sync-crawl {--base-url=https://laptopre.vn}` | Đồng bộ dữ liệu `/crawl-compare` sang Google Sheet (giá, biểu đồ, lịch sử giá) |
| `crawl:dealers` | Cào giá & link đối chiếu từ 9 đại lý bằng PHP DOMXPath |
| `crawl:hoanghapc` | Cào URL, chuẩn hóa mã TH/THPC và tải ảnh slide từ HoangHaPC |
| `crawl:phanmem` | Cào dữ liệu phần mềm từ An Phát, chuẩn hóa bảng & ảnh |
| `crawl:update {--test}` | Cập nhật giá và tình trạng hàng ngày cho các link đã cào |
| `warranty:sync` | Đồng bộ dữ liệu trung tâm bảo hành từ các URL trong bảng `urls` |

---

## 7. Quy trình Deploy gói ZIP (không `composer update`) & Xử lý lỗi

Xem thêm hướng dẫn chi tiết từng bước tại [BUILD_DEPLOY_GUIDE.md](file:///d:/work/laptopre/BUILD_DEPLOY_GUIDE.md).

### Tóm tắt đóng gói & cập nhật lên Server

- **`deploy-laptopre-update.zip`:** chứa mã nguồn cốt lõi (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `scripts/`, `.htaccess`, `.env.changes.example`, `BUILD_DEPLOY_GUIDE.md`, `README.md`, `artisan`, `composer.json`, `composer.lock`), **loại trừ hoàn toàn** `.env`, `.git/`, `vendor/`, `storage/`, `public/`.
- **`deploy-assets-update.zip`:** gói gọn chỉ chứa các file CSS/JS giao diện thay đổi trong `public/templates/laptopre/assets/` (an toàn tuyệt đối, không đụng `public/upload/`).

### Trình tự chạy trên Server sau khi giải nén ZIP

```bash
cd /duong-dan-project
cp .env .env.bak.$(date +%Y%m%d_%H%M)

unzip -o deploy-laptopre-update.zip
# (Nếu có deploy-assets-update.zip hoặc tự chạy site:sync-public ở dưới)
unzip -o deploy-assets-update.zip

mkdir -p storage/framework/views storage/framework/sessions storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php
rm -rf public/templates/laptopre/assets/min/*

php artisan optimize:clear
php artisan migrate --force
php artisan site:sync-public
php artisan session:prune --clean-files
php artisan storage:cleanup --cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Xử lý nhanh các sự cố thường gặp

1. **`InvalidArgumentException: Please provide a valid cache path` (`Compiler.php:36`):**
   - Xảy ra khi `storage/framework/views` chưa tồn tại hoặc `bootstrap/cache/config.php` giữ đường dẫn sai từ môi trường khác. Đã sửa fallback trong `config/view.php` & tự tạo thư mục trong `AppServiceProvider`; trước khi up code mới chỉ cần chạy `mkdir -p storage/framework/views && rm -f bootstrap/cache/config.php`.
2. **`Allowed memory size exhausted` hoặc tràn `storage/framework/sessions/`:**
   - Chuyển `.env` sang `SESSION_DRIVER=database`, `SESSION_LOTTERY_CHANCE=0`, `APP_DEBUG=false`, `LOG_CHANNEL=daily` và đảm bảo Crontab chạy `php artisan schedule:run` mỗi phút để hệ thống tự chạy `session:prune --clean-files` (3 lần/ngày) và `storage:cleanup --cache` (2 lần/ngày).
3. **Sửa CSS/JS nhưng ngoài web chưa đổi:**
   - Đảm bảo `resources/deploy_public/` đã đồng bộ hoặc chạy `php artisan site:sync-public` + `rm -rf public/templates/laptopre/assets/min/*`, sau đó hard reload (`Ctrl + F5`).
