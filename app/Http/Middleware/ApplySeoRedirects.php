<?php

namespace App\Http\Middleware;

use App\Services\SeoFixService;
use Closure;

/**
 * Áp dụng bảng "Chuyển hướng 301" (redirects) ra ngoài website.
 * Trước đây bảng này chỉ lưu trong Admin nhưng không có tác dụng ngoài frontend.
 */
class ApplySeoRedirects
{
    public function handle($request, Closure $next)
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true) || $request->is('admin*') || $request->ajax()) {
            return $next($request);
        }

        try {
            if (!SeoFixService::setting('apply_redirects', true)) {
                return $next($request);
            }
            $map = SeoFixService::redirectMap();
            if (!empty($map)) {
                $path = SeoFixService::normalizePath($request->getPathInfo());
                if (isset($map[$path])) {
                    $to = $map[$path];
                    $toPath = SeoFixService::normalizePath($to);
                    if ($toPath !== $path) {
                        $target = preg_match('#^https?://#i', $to) ? $to : url($to);
                        $qs = $request->getQueryString();
                        if ($qs && strpos($target, '?') === false) {
                            $target .= '?' . $qs;
                        }
                        return redirect()->to($target, 301);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Không để lỗi chuyển hướng ảnh hưởng website
        }

        return $next($request);
    }
}
