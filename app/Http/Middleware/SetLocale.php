<?php

namespace App\Http\Middleware;

use App\Services\LanguageService;
use Closure;

class SetLocale
{
    /**
     * Tự động phát hiện và thiết lập ngôn ngữ hiện tại cho request:
     * 1. Tiền tố URL (/{locale}/...) khớp với bảng languages đang active
     * 2. Route đặc biệt tiếng Anh có sẵn (/b2b-corporate-sales)
     * 3. Query param ?lang=en (tương thích ngược)
     * 4. Mặc định luôn là tiếng Việt ('vi') để bảo toàn 100% URL & SEO Việt Nam.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $defaultLocale = LanguageService::defaultCode();
        $nonDefaultLocales = LanguageService::nonDefaultActiveCodes();

        // Không can thiệp vào khu vực Admin / API / Filemanager
        if ($request->is('admin') || $request->is('admin/*') || $request->is('api/*') || $request->is('laravel-filemanager*')) {
            app()->setLocale($defaultLocale);
            return $next($request);
        }

        $locale = $defaultLocale;
        $firstSegment = (string) $request->segment(1);

        if ($request->route() && $request->route()->hasParameter('locale')) {
            $routeLocale = (string) $request->route()->parameter('locale');
            if (in_array($routeLocale, $nonDefaultLocales, true)) {
                $locale = $routeLocale;
            }
            // Gỡ tham số {locale} để không làm lệch tham số các hàm Controller hiện có
            $request->route()->forgetParameter('locale');
        } elseif ($firstSegment !== '' && in_array($firstSegment, $nonDefaultLocales, true)) {
            $locale = $firstSegment;
        } elseif ($request->is('b2b-corporate-sales')) {
            $locale = in_array('en', $nonDefaultLocales, true) ? 'en' : $defaultLocale;
        } elseif ($request->query('lang') && LanguageService::isSupported($request->query('lang'))) {
            $locale = (string) $request->query('lang');
        }

        app()->setLocale($locale);
        session(['app_locale' => $locale]);

        $response = $next($request);

        if (
            $locale !== $defaultLocale
            && method_exists($response, 'getContent')
            && method_exists($response, 'setContent')
            && (!method_exists($response, 'getStatusCode') || ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300))
        ) {
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            $content = $response->getContent();
            $isHtmlResponse = ($contentType !== '' && strpos($contentType, 'text/html') !== false)
                || ($contentType === '' && is_string($content) && strpos(ltrim($content), '<') === 0);

            if ($isHtmlResponse && is_string($content) && $content !== '' && function_exists('localize_html_links')) {
                $bodyPos = stripos($content, '<body');
                if ($bodyPos !== false) {
                    $headPart = substr($content, 0, $bodyPos);
                    $bodyPart = substr($content, $bodyPos);
                    $localizedBody = localize_html_links($bodyPart, $locale);
                    if (is_string($localizedBody) && $localizedBody !== $bodyPart) {
                        $response->setContent($headPart . $localizedBody);
                        $response->headers->remove('Content-Length');
                    }
                } else {
                    $localized = localize_html_links($content, $locale);
                    if (is_string($localized) && $localized !== $content) {
                        $response->setContent($localized);
                        $response->headers->remove('Content-Length');
                    }
                }
            }
        }

        return $response;
    }
}
