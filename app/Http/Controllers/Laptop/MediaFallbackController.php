<?php

namespace App\Http\Controllers\Laptop;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MediaFallbackController extends Controller
{
    /**
     * Phục hồi linh hoạt các tệp ảnh bị thiếu hoặc đã đổi đuôi (.png/.jpg -> .webp) trong public/upload/.
     * Nginx/Apache phục vụ trực tiếp mọi file tồn tại qua RewriteCond !-f; controller này chỉ chạy khi 404.
     */
    public function serve($path)
    {
        $raw = urldecode((string) $path);
        $rel = ltrim(str_replace('\\', '/', $raw), '/');

        if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, "\0") !== false) {
            abort(404);
        }

        // Chặn mọi truy cập tới tệp thực thi hoặc cấu hình
        if (preg_match('/\.(php\d*|phtml|phar|env|htaccess|sql|sh|cgi|pl|py|rb|log|ini|conf|json|xml|txt)$/i', $rel)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'ico'];
        $hasValidExt = in_array($ext, $allowedExt, true);
        // Hỗ trợ tên file cũ bị thiếu dấu chấm trước đuôi ảnh (vd: image-01690606085jpg)
        $hasLegacySuffix = !$hasValidExt && (bool) preg_match('/(jpe?g|png|webp|gif)$/i', $rel);

        if (!$hasValidExt && !$hasLegacySuffix) {
            abort(404);
        }

        $uploadRoot = str_replace('\\', '/', public_path('upload'));
        $cacheKey = 'media_fb_v2_' . sha1($rel);
        $foundRel = null;
        try {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '' && is_file($uploadRoot . '/' . $cached)) {
                $foundRel = $cached;
            }
        } catch (\Throwable $e) {
            $cached = null;
        }

        if ($foundRel === null) {
            $foundRel = $this->resolveExistingRelativePath($rel, $uploadRoot);
            if ($foundRel !== null && is_file($uploadRoot . '/' . $foundRel)) {
                try {
                    Cache::put($cacheKey, $foundRel, 21600);
                } catch (\Throwable $e) {
                }
            }
        }

        if ($foundRel === null) {
            abort(404);
        }

        $targetAbs = $uploadRoot . '/' . $foundRel;
        if (!is_file($targetAbs)) {
            abort(404);
        }

        if ($foundRel !== $rel) {
            $encodedSegments = array_map('rawurlencode', explode('/', $foundRel));
            return redirect('/upload/' . implode('/', $encodedSegments), 301)
                ->header('Cache-Control', 'public, max-age=86400');
        }

        return response()->file($targetAbs, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /**
     * Tìm đường dẫn ảnh thực tế tồn tại trên ổ đĩa tương ứng với đường dẫn cũ bị 404.
     */
    protected function resolveExistingRelativePath($rel, $uploadRoot)
    {
        // 1. Chính xác tệp gốc (vd: Laravel serve hoặc URL encoded)
        if (is_file($uploadRoot . '/' . $rel)) {
            return $rel;
        }

        // 2. Cùng thư mục, thử các đuôi ảnh phổ biến (xử lý .png/.jpg đã đổi sang .webp hoặc tên file thiếu dấu chấm)
        if ($match = $this->findByStem($uploadRoot, $rel)) {
            return $match;
        }

        // 2b. Tìm trong các thư mục đánh số sharded ({folder}/{1..N}/...) hoặc ngược lại
        if ($match = $this->findInShardedBuckets($uploadRoot, $rel)) {
            return $match;
        }

        // 3. Tra bảng media_optimize_logs (cached 1h) xem cron tối ưu đã đổi tên/đuôi file sang đường dẫn nào
        $logTarget = $this->lookupOptimizedLogPath($rel);
        if ($logTarget !== null) {
            if (is_file($uploadRoot . '/' . $logTarget)) {
                return $logTarget;
            }
            if ($match = $this->findByStem($uploadRoot, $logTarget)) {
                return $match;
            }
            if ($match = $this->findInShardedBuckets($uploadRoot, $logTarget)) {
                return $match;
            }
        }

        // 4. Kiểm tra thư mục bản sao thumbnail public/upload/resize/{rel}
        if (strpos($rel, 'resize/') !== 0) {
            $resizeRel = 'resize/' . $rel;
            if (is_file($uploadRoot . '/' . $resizeRel)) {
                return $resizeRel;
            }
            if ($match = $this->findByStem($uploadRoot, $resizeRel)) {
                return $match;
            }
            if ($match = $this->findInShardedBuckets($uploadRoot . '/resize', $rel)) {
                return 'resize/' . $match;
            }
        }

        // 5. Đường dẫn placeholder no-image.png (cả product/category/review)
        if (strtolower(basename($rel)) === 'no-image.png') {
            foreach (['picture/no-image.png', 'category/no-image.png', 'review/no-image.png'] as $ph) {
                if (is_file($uploadRoot . '/' . $ph)) {
                    return $ph;
                }
            }
        }

        return null;
    }

    protected function findInShardedBuckets($searchRoot, $rel)
    {
        $baseFolder = '';
        $currentBucket = null;
        $fileName = '';

        if (preg_match('#^([^/]+)/([0-9]+)/([^/]+)$#', $rel, $m)) {
            $baseFolder = $m[1];
            $currentBucket = $m[2];
            $fileName = $m[3];
        } elseif (preg_match('#^([^/]+)/([^/]+)$#', $rel, $m)) {
            $baseFolder = $m[1];
            $fileName = $m[2];
        } else {
            return null;
        }

        if ($baseFolder === '' || $fileName === '' || !is_dir($searchRoot . '/' . $baseFolder)) {
            return null;
        }

        // Nếu đường dẫn đang trỏ vào bucket số, kiểm tra ngược lại thư mục gốc phẳng trước
        if ($currentBucket !== null) {
            $flatRel = $baseFolder . '/' . $fileName;
            if (is_file($searchRoot . '/' . $flatRel)) {
                return $flatRel;
            }
            if ($match = $this->findByStem($searchRoot, $flatRel)) {
                return $match;
            }
        }

        $dirs = @glob($searchRoot . '/' . $baseFolder . '/*', GLOB_ONLYDIR) ?: [];
        $buckets = [];
        foreach ($dirs as $d) {
            $bn = basename($d);
            if (ctype_digit($bn) && $bn !== $currentBucket) {
                $buckets[] = (int) $bn;
            }
        }
        rsort($buckets, SORT_NUMERIC);

        foreach ($buckets as $b) {
            $candRel = $baseFolder . '/' . $b . '/' . $fileName;
            if (is_file($searchRoot . '/' . $candRel)) {
                return $candRel;
            }
            if ($match = $this->findByStem($searchRoot, $candRel)) {
                return $match;
            }
        }

        return null;
    }

    protected function findByStem($uploadRoot, $rel)
    {
        $dir = dirname($rel);
        $base = basename($rel);
        $dirPrefix = ($dir !== '.' && $dir !== '') ? ($dir . '/') : '';

        // Cắt đuôi chuẩn (.jpg, .png...) hoặc đuôi dính liền thiếu dấu chấm (image-01690606085jpg)
        $stem = preg_replace('/\.(jpe?g|png|webp|gif|svg|ico)$/i', '', $base);
        if ($stem === $base) {
            $stem = preg_replace('/(jpe?g|png|webp|gif)$/i', '', $base);
        }

        if ($stem === '') {
            return null;
        }

        foreach (['webp', 'jpg', 'jpeg', 'png', 'gif'] as $candidateExt) {
            $cand = $dirPrefix . $stem . '.' . $candidateExt;
            if (is_file($uploadRoot . '/' . $cand)) {
                return $cand;
            }
        }

        // Trường hợp tệp lưu không dấu chấm trong ổ đĩa
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $noDotExt) {
            $cand = $dirPrefix . $stem . $noDotExt;
            if (is_file($uploadRoot . '/' . $cand)) {
                return $cand;
            }
        }

        return null;
    }

    protected function lookupOptimizedLogPath($rel)
    {
        try {
            $cacheKey = 'media_fallback_' . sha1($rel);
            return Cache::remember($cacheKey, 3600, function () use ($rel) {
                if (!Schema::hasTable('media_optimize_logs')) {
                    return '';
                }
                $newPath = DB::table('media_optimize_logs')
                    ->where('old_path_hash', sha1($rel))
                    ->whereNotNull('new_path')
                    ->where('new_path', '!=', '')
                    ->whereIn('status', ['optimized', 'stable'])
                    ->orderBy('id', 'desc')
                    ->value('new_path');
                return $newPath ? ltrim((string) $newPath, '/') : '';
            }) ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
