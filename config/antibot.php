<?php

return [
    /*
     * Bật/tắt lớp bảo vệ chống bot & crawl dữ liệu (tắt nhanh bằng ANTIBOT_ENABLED=false trong .env)
     */
    'enabled' => env('ANTIBOT_ENABLED', true),

    /*
     * Chặn truy cập từ dải IP APNIC Trung Quốc (IPv4/IPv6) & header quốc gia CN.
     * Lưu ý: Nếu sau này bật Cloudflare Free WAF, cả Cloudflare và Laravel đều bảo vệ song song.
     */
    'block_china' => env('ANTIBOT_BLOCK_CN', true),

    /*
     * Chặn crawler/AI scraper phổ biến (đặc biệt từ Trung Quốc) và công cụ scrape tự động qua User-Agent.
     */
    'block_bad_ua' => env('ANTIBOT_BLOCK_BAD_UA', true),

    /*
     * Chặn GET HTML giả danh Mozilla/5.0 nhưng không gửi Accept-Language hợp lệ.
     */
    'strict_browser_headers' => env('ANTIBOT_STRICT_HEADERS', true),

    /*
     * Giới hạn tần suất tải trang HTML quá nhanh theo IP & lớp mạng /24.
     */
    'rate_limit_enabled' => env('ANTIBOT_RATE_LIMIT', true),
    'rate_limit_per_min' => (int) env('ANTIBOT_RATE_PER_MIN', 45),
    'rate_limit_per_10m' => (int) env('ANTIBOT_RATE_PER_10M', 160),
    'subnet_limit_per_min' => (int) env('ANTIBOT_SUBNET_PER_MIN', 140),

    /*
     * Ghi log thống kê các IP/Bot bị chặn (tối đa 1 bản ghi mẫu / 5 phút / IP+lý do).
     */
    'log_blocked' => env('ANTIBOT_LOG_BLOCKED', true),

    /*
     * Danh sách IP được phép bỏ qua toàn bộ rule chặn (cách nhau bằng dấu phẩy trong .env: ANTIBOT_ALLOW_IPS=1.2.3.4,5.6.7.8)
     */
    'allow_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ANTIBOT_ALLOW_IPS', ''))))),

    /*
     * Bot tìm kiếm / quảng cáo / mạng xã hội hợp lệ (không bị giới hạn khi không đến từ IP Trung Quốc).
     */
    'good_ua_regex' => '/googlebot|adsbot-google|mediapartners-google|google-inspectiontool|googleother|apis-google|storebot-google|google-read-aloud|bingbot|msnbot|bingpreview|adidxbot|applebot|duckduckbot|slurp|facebookexternalhit|facebot|twitterbot|linkedinbot|pinterestbot|discordbot|whatsapp|telegrambot|slackbot|zalobot|zalo-crawler|uptimerobot|pingdom|gtmetrix|chrome-lighthouse|pagespeed/i',

    /*
     * Crawler Trung Quốc, scraper dữ liệu, trình duyệt headless tự động và công cụ CLI.
     */
    'bad_ua_regex' => '/bytespider|petalbot|baiduspider|sogou|yisouspider|360spider|haosouspider|sosospider|shenma|toutiaospider|yodao|easouspider|headlesschrome|phantomjs|slimerjs|playwright|puppeteer|selenium|webdriver|nightmare|scrapy|python-requests|python-urllib|aiohttp|httpx|go-http-client|apache-httpclient|okhttp|libwww-perl|curl\/|wget\/|node-fetch|undici|mj12bot|dotbot|blexbot|dataforseobot|seekport|barkrowler|mauibot|censysinspect|zgrab|masscan|sqlmap|nikto|wpscan|acunetix|nessus/i',
];
