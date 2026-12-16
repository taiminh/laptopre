<?php

namespace App\Http\Middleware;

use App\Support\BotTrafficGuard;
use Closure;
use Illuminate\Http\Request;

/**
 * Middleware chặn sớm crawler/bot từ Trung Quốc & trình duyệt headless trước khi khởi tạo Session/DB.
 */
class AntiBotProtection
{
    public function handle(Request $request, Closure $next)
    {
        $verdict = BotTrafficGuard::evaluate($request);

        if (!empty($verdict['suppress_tracking'])) {
            $request->attributes->set('_th_suppress_tracking', true);
        }

        if ($verdict['action'] === 'block') {
            return $this->blockedResponse(403, 'Access Denied', 'Your request cannot be processed.');
        }

        if ($verdict['action'] === 'throttle') {
            return $this->blockedResponse(429, 'Too Many Requests', 'Please slow down and try again shortly.', 300);
        }

        return $next($request);
    }

    private function blockedResponse($status, $title, $message, $retryAfter = null)
    {
        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="robots" content="noindex, nofollow">'
            . '<title>' . (int) $status . ' ' . e($title) . '</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f8fafc;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px}.box{max-width:440px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;text-align:center}h1{font-size:20px;margin:0 0 8px}p{font-size:14px;color:#475569;margin:0}</style>'
            . '</head><body><div class="box"><h1>' . (int) $status . ' - ' . e($title) . '</h1><p>' . e($message) . '</p></div></body></html>';

        $headers = [
            'Content-Type'     => 'text/html; charset=UTF-8',
            'X-Robots-Tag'     => 'noindex, nofollow',
            'Cache-Control'    => 'no-store, no-cache, must-revalidate, max-age=0',
        ];
        if ($retryAfter !== null) {
            $headers['Retry-After'] = (string) (int) $retryAfter;
        }

        return response($html, (int) $status, $headers);
    }
}
