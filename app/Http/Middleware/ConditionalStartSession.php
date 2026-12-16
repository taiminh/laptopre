<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

/**
 * Chặn triệt để tình trạng đẻ hàng chục nghìn file/row session rác từ bot, crawler,
 * file XML (sitemap / google merchant / tiktok) và 404 static fallback,
 * trong khi vẫn giữ session đầy đủ cho khách hàng thật, giỏ hàng, đăng nhập và Admin.
 */
class ConditionalStartSession extends StartSession
{
    /**
     * Pattern nhận diện bot/crawler/scraper phổ biến (không khớp trình duyệt thật).
     */
    const BOT_UA_REGEX = '/bot|crawl|spider|slurp|googleother|adsbot|google-inspectiontool|lighthouse|bingpreview|bytespider|ahrefs|semrush|mj12|dotbot|petalbot|applebot|facebookexternalhit|facebot|twitterbot|linkedinbot|whatsapp|telegrambot|gptbot|chatgpt-user|claudebot|perplexity|oai-searchbot|yandex|baidu|sogou|yisouspider|360spider|haosouspider|sosospider|shenma|toutiaospider|exabot|headlesschrome|phantomjs|playwright|puppeteer|selenium|curl\/|wget\/|python-requests|python-urllib|go-http-client|scrapy|axios\/|node-fetch|uptimerobot|pingdom|gtmetrix|pagespeed/i';

    /**
     * Đuôi file tĩnh nếu request 404 đi qua fallback route của Laravel.
     */
    const STATIC_EXT_REGEX = '/\.(xml|txt|map|ico|png|jpe?g|webp|gif|svg|css|js|woff2?|ttf|eot|json|pdf)$/i';

    public function getSession(Request $request)
    {
        if ($this->shouldBeStateless($request)) {
            $request->attributes->set('_th_stateless_session', true);

            return tap($this->manager->driver('array'), function ($session) {
                $session->setId(null);
            });
        }

        return parent::getSession($request);
    }

    protected function handleStatefulRequest(Request $request, $session, Closure $next)
    {
        if ($request->attributes->get('_th_stateless_session', false)) {
            $request->setLaravelSession(
                $this->startSession($request, $session)
            );

            return $next($request);
        }

        return parent::handleStatefulRequest($request, $session, $next);
    }

    protected function shouldBeStateless(Request $request): bool
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return false;
        }

        $path = ltrim($request->getPathInfo(), '/');
        $lowerPath = strtolower($path);

        // Các route bắt buộc giữ session (Admin, tài khoản, giỏ hàng, đăng nhập OAuth)
        if (
            preg_match('#^(admin|tai-khoan|gio-hang|login|dang-xuat|dat-hang|tra-gop|laravel-filemanager|api)(/|$)#', $lowerPath) ||
            preg_match('#^[a-z]{2}/(tai-khoan|gio-hang|dang-xuat|dat-hang|tra-gop)(/|$)#', $lowerPath)
        ) {
            return false;
        }

        // 1. Mọi feed XML / sitemap / robots / file tĩnh 404 rơi vào Laravel đều không cần lưu session
        if (
            $lowerPath === 'robots.txt' ||
            preg_match('#^(merchant|review_merchant|sitemap|.*-sitemap)#i', $lowerPath) ||
            preg_match(self::STATIC_EXT_REGEX, $lowerPath)
        ) {
            return true;
        }

        // 2. Nếu client đã có cookie session hợp lệ thì luôn chạy stateful bình thường
        $cookieName = (string) config('session.cookie');
        if ($cookieName !== '' && $request->cookies->has($cookieName)) {
            return false;
        }

        // 3. Nếu là crawler/bot gửi GET/HEAD không kèm cookie -> dùng RAM array session tạm thời
        $ua = trim((string) $request->userAgent());
        if ($ua === '' || preg_match(self::BOT_UA_REGEX, $ua)) {
            return true;
        }

        return false;
    }
}
