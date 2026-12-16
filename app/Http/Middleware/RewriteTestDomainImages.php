<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * [TEST SITE ONLY - REMOVE BEFORE LIVE]
 * Khi chạy trên domain test (winshop.vn), tự động chuyển đường dẫn ảnh chưa có
 * sẵn trên host test (/upload/..., /storage/..., và các file /templates/laptopre/assets/images/...
 * không tồn tại trên disk host test) sang https://laptopre.vn/...
 * Còn những ảnh đã có sẵn trong gói deploy trên host test (featured/, brands/, banners/, mob-menu/, ...)
 * được giữ nguyên đường dẫn cục bộ để không bị 404 khi gọi chéo về laptopre.vn.
 */
class RewriteTestDomainImages
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $host = strtolower((string) $request->getHost());
        $isTestHost = in_array($host, ['winshop.vn', 'www.winshop.vn'], true)
            || substr($host, -11) === '.winshop.vn';

        if (!$isTestHost || !method_exists($response, 'getContent') || !method_exists($response, 'setContent')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if (
            $contentType !== ''
            && strpos($contentType, 'text/html') === false
            && strpos($contentType, 'application/json') === false
            && strpos($contentType, 'text/plain') === false
        ) {
            return $response;
        }

        $content = $response->getContent();
        if (!is_string($content) || $content === '') {
            return $response;
        }

        $shouldRewritePath = static function ($relPath) {
            $clean = ltrim(str_replace('\\/', '/', (string) $relPath), '/');
            $clean = preg_replace('/[?#].*$/', '', $clean);
            if (strpos($clean, 'public/') === 0) {
                $clean = substr($clean, 7);
            }
            if (
                strpos($clean, 'templates/laptopre/assets/images/') === 0
                || strpos($clean, 'upload/') === 0
                || strpos($clean, 'storage/') === 0
            ) {
                $abs = public_path(rawurldecode($clean));
                if (is_file($abs)) {
                    return false;
                }
            }
            return true;
        };

        $pathTail = '[^\s"\'\\\\<>\)]*';
        $dirPattern = 'upload|storage|public\/upload|public\/storage|templates\/laptopre\/assets\/images';
        $dirEscaped = 'upload|storage|public\\\\\/upload|public\\\\\/storage|templates\\\\\/laptopre\\\\\/assets\\\\\/images';

        // 1. Chuyển URL tuyệt đối winshop.vn sang laptopre.vn (HTML & JSON)
        $updated = preg_replace_callback(
            '#https?://(?:www\.)?winshop\.vn(/(?:' . $dirPattern . ')/' . $pathTail . ')#i',
            static function ($m) use ($shouldRewritePath) {
                return $shouldRewritePath($m[1]) ? ('https://laptopre.vn' . $m[1]) : $m[0];
            },
            $content
        );
        if (is_string($updated)) {
            $content = $updated;
        }

        $updated = preg_replace_callback(
            '#https?:\\\\/\\\\/(?:www\.)?winshop\.vn(\\\\/(?:' . $dirEscaped . ')\\\\/' . $pathTail . ')#i',
            static function ($m) use ($shouldRewritePath) {
                return $shouldRewritePath($m[1]) ? ('https:\\/\\/laptopre.vn' . $m[1]) : $m[0];
            },
            $content
        );
        if (is_string($updated)) {
            $content = $updated;
        }

        // 2. Chuyển đường dẫn ảnh tương đối bắt đầu bằng dấu phân cách (src="/upload/...", url(/upload/...), srcset)
        $updated = preg_replace_callback(
            '#(^|["\'\(\s=,])(/(?:' . $dirPattern . ')/' . $pathTail . ')#i',
            static function ($m) use ($shouldRewritePath) {
                return $shouldRewritePath($m[2]) ? ($m[1] . 'https://laptopre.vn' . $m[2]) : $m[0];
            },
            $content
        );
        if (is_string($updated)) {
            $content = $updated;
        }

        $updated = preg_replace_callback(
            '#(["\'])(\\\\/(?:' . $dirEscaped . ')\\\\/' . $pathTail . ')#i',
            static function ($m) use ($shouldRewritePath) {
                return $shouldRewritePath($m[2]) ? ($m[1] . 'https:\\/\\/laptopre.vn' . $m[2]) : $m[0];
            },
            $content
        );
        if (is_string($updated)) {
            $content = $updated;
        }

        $response->setContent($content);
        $response->headers->remove('Content-Length');
        return $response;
    }
}
