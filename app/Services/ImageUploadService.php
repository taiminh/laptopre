<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * ImageUploadService (Laravel 7 / PHP 7.4+ / 8.0+ compatible)
 *
 * Trung tâm xử lý lưu trữ, chia thư mục (sharding) và tối ưu hình ảnh cho LaptopRe:
 * 1. Tự động tách thư mục theo bucket số: public/upload/{folder}/{1..N}/{filename}
 *    (mặc định tối đa 500 tệp/thư mục — cấu hình được qua MEDIA_MAX_FILES_PER_FOLDER).
 * 2. Ảnh slide sản phẩm (profile = 'slide') -> .webp tối đa 1280px, giữ nét <= 200KB (không nén lại ảnh <= 100KB).
 * 3. Ảnh đại diện sản phẩm (profile = 'avatar') -> .webp tối đa 900px, <= 180KB + bản thumbnail resize 700px (<= 110KB).
 * 4. Banner / logo hãng / bài viết / danh mục -> tối đa 1920px (banner) / 1200px (logo/photo), giữ nguyên ảnh <= 100KB & tự sao lưu trước khi ghi đè.
 */
class ImageUploadService
{
    const DEFAULT_MAX_PER_FOLDER = 500;
    const DEFAULT_MAX_KB = 250;
    const SAFE_SKIP_SMALL_KB = 100;

    /**
     * Các file placeholder dùng chung, tuyệt đối không xóa hoặc ghi đè/tách sai.
     */
    protected static $protectedBasenames = [
        'no-image.png',
        'no-image.jpg',
        'default.png',
        'default.jpg',
        'icon-policy.png',
    ];

    /**
     * Đường dẫn gốc thư mục public/upload (chuẩn forward slash).
     */
    public function uploadRoot()
    {
        return rtrim(str_replace('\\', '/', public_path('upload')), '/');
    }

    /**
     * Kiểm tra file có nằm trong danh sách ảnh mặc định dùng chung không.
     */
    public function isProtectedPlaceholder($path)
    {
        $base = strtolower(basename((string) $path));
        return in_array($base, self::$protectedBasenames, true);
    }

    /**
     * Chuẩn hóa đường dẫn DB (bóc /upload/ hoặc upload/ ở đầu nếu có).
     */
    public function normalizeRelativePath($dbPath)
    {
        $p = trim(str_replace('\\', '/', (string) $dbPath));
        $p = ltrim($p, '/');
        if (strpos($p, 'public/upload/') === 0) {
            $p = substr($p, strlen('public/upload/'));
        } elseif (strpos($p, 'upload/') === 0) {
            $p = substr($p, strlen('upload/'));
        }
        return ltrim($p, '/');
    }

    /**
     * Kiểm tra một đường dẫn đã được chia vào thư mục con dạng số hay chưa
     * Ví dụ: "picture/1/abc.jpg" => true; "picture/abc.jpg" => false.
     */
    public function isShardedPath($relativePath)
    {
        $clean = $this->normalizeRelativePath($relativePath);
        return (bool) preg_match('#^[^/]+/[0-9]+/[^/]+$#', $clean);
    }

    /**
     * Tìm hoặc tạo thư mục con dạng số tiếp theo còn chỗ trong public/upload/{$baseFolder}/
     * Ví dụ: public/upload/picture/1, public/upload/picture/2, ..., public/upload/picture/100
     *
     * @param string $baseFolder    Tên thư mục gốc (vd: 'picture', 'category', 'blog', 'flashsale')
     * @param int|null $maxPerFolder Số ảnh tối đa trong mỗi thư mục con
     * @param bool $createDir       Có tạo thư mục vật lý ngay không
     * @return string               Đường dẫn tương đối dạng "picture/1"
     */
    public function resolveNextShardFolder($baseFolder, $maxPerFolder = null, $createDir = true)
    {
        $baseFolder = trim(str_replace('\\', '/', (string) $baseFolder), '/');
        $limit = $maxPerFolder ? (int) $maxPerFolder : (int) env('MEDIA_MAX_FILES_PER_FOLDER', self::DEFAULT_MAX_PER_FOLDER);
        if ($limit < 10) {
            $limit = self::DEFAULT_MAX_PER_FOLDER;
        }

        $baseAbs = $this->uploadRoot() . '/' . $baseFolder;
        if ($createDir && !is_dir($baseAbs)) {
            @mkdir($baseAbs, 0755, true);
        }

        $buckets = [];
        if (is_dir($baseAbs)) {
            $entries = @scandir($baseAbs);
            if (is_array($entries)) {
                foreach ($entries as $entry) {
                    if (ctype_digit($entry) && (int) $entry > 0 && is_dir($baseAbs . '/' . $entry)) {
                        $buckets[] = (int) $entry;
                    }
                }
            }
        }

        sort($buckets, SORT_NUMERIC);

        $chosen = 1;
        if (!empty($buckets)) {
            // Tìm thư mục số lớn nhất hiện có; nếu chưa đầy thì dùng tiếp, nếu đầy thì tăng +1
            $last = end($buckets);
            $count = $this->countFilesInDir($baseAbs . '/' . $last);
            $chosen = ($count < $limit) ? $last : ($last + 1);
        }

        $targetAbs = $baseAbs . '/' . $chosen;
        if ($createDir && !is_dir($targetAbs)) {
            @mkdir($targetAbs, 0755, true);
        }

        return $baseFolder . '/' . $chosen;
    }

    /**
     * Đếm số tệp trực tiếp trong một thư mục (nhanh, không đệ quy).
     */
    public function countFilesInDir($absDir)
    {
        if (!is_dir($absDir)) {
            return 0;
        }
        $count = 0;
        $handle = @opendir($absDir);
        if ($handle === false) {
            return 0;
        }
        while (($entry = readdir($handle)) !== false) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (is_file($absDir . '/' . $entry)) {
                $count++;
            }
        }
        closedir($handle);
        return $count;
    }

    /**
     * Lưu ảnh upload mới từ Admin Controller:
     * - Validate đuôi & MIME cơ bản
     * - Chia thư mục tự động (picture/1/..., category/1/..., flashsale/1/...)
     * - Chuyển đổi định dạng đúng profile (slide, avatar, banner, logo, photo -> webp, giữ nền trong suốt)
     * - Nén dung lượng tối ưu theo profile (hoặc max_kb truyền vào)
     *
     * @return string Đường dẫn tương đối lưu vào DB (vd: "picture/1/picture-1796099561-a1b2.webp")
     */
    public function storeUploaded(UploadedFile $file, $baseFolder, array $options = [])
    {
        $profile      = $options['profile'] ?? 'photo'; // slide | avatar | banner | logo | photo
        $prefix       = $options['prefix'] ?? $baseFolder;
        $defaultMaxKb = (int) env('MEDIA_MAX_KB', self::DEFAULT_MAX_KB);
        $maxKb        = isset($options['max_kb']) ? (int) $options['max_kb'] : $this->resolveMaxKb($profile, $defaultMaxKb);
        $maxPerFolder = $options['per_folder'] ?? null;
        $withUploadPrefix = !empty($options['with_upload_prefix']);

        $shardRelDir = $this->resolveNextShardFolder($baseFolder, $maxPerFolder, true);
        $shardAbsDir = $this->uploadRoot() . '/' . $shardRelDir;

        $origExt = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        if ($origExt === 'jpeg') {
            $origExt = 'jpg';
        }
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $prefix) ?: 'img';
        $uniqueName = $safePrefix . '-' . time() . '-' . Str::lower(Str::random(5));

        // Giữ nguyên SVG (vector logo/icon) hoặc khi bật cờ no_compress (giữ nguyên 100% bytes gốc cho Banner đầu trang)
        if ($origExt === 'svg' || !empty($options['no_compress'])) {
            $safeExt = in_array($origExt, ['svg', 'jpg', 'png', 'webp', 'gif'], true) ? $origExt : 'jpg';
            $finalName = $uniqueName . '.' . $safeExt;
            $file->move($shardAbsDir, $finalName);
            $rel = $shardRelDir . '/' . $finalName;
            return $withUploadPrefix ? '/upload/' . $rel : $rel;
        }

        // Lưu tạm tệp gốc vào thư mục đích để xử lý tối ưu
        $tmpName = $uniqueName . '.orig.' . $origExt;
        $file->move($shardAbsDir, $tmpName);
        $tmpAbs = $shardAbsDir . '/' . $tmpName;

        $result = $this->optimizeFileOnDisk($tmpAbs, [
            'profile'           => $profile,
            'max_kb'            => $maxKb,
            'target_dir'        => $shardAbsDir,
            'target_stem'       => $uniqueName,
            'delete_source'     => true,
            'max_width'         => $options['max_width'] ?? null,
            'skip_under_kb'     => $options['skip_under_kb'] ?? null,
            'preserve_under_kb' => $options['preserve_under_kb'] ?? null,
        ]);

        if (!empty($result['ok']) && !empty($result['abs_path']) && is_file($result['abs_path'])) {
            $finalBase = basename($result['abs_path']);
            $rel = $shardRelDir . '/' . $finalBase;
            return $withUploadPrefix ? '/upload/' . $rel : $rel;
        }

        // Fallback an toàn nếu máy local chưa bật extension GD/Imagick
        $fallbackExt = in_array($origExt, ['jpg', 'png', 'webp', 'gif'], true) ? $origExt : 'jpg';
        $fallbackName = $uniqueName . '.' . $fallbackExt;
        $fallbackAbs = $shardAbsDir . '/' . $fallbackName;
        if (is_file($tmpAbs)) {
            @rename($tmpAbs, $fallbackAbs);
        }
        $rel = $shardRelDir . '/' . $fallbackName;
        return $withUploadPrefix ? '/upload/' . $rel : $rel;
    }

    /**
     * Tạo bản thumbnail resize cho ảnh đại diện sản phẩm (public/upload/resize/{$relativePath})
     * Đọc trực tiếp từ ổ đĩa local (không gọi HTTP về laptopre.vn).
     */
    public function createProductThumbnail($relativePath, $maxWidth = 700, $maxKb = 110)
    {
        $cleanRel = $this->normalizeRelativePath($relativePath);
        $srcAbs = $this->uploadRoot() . '/' . $cleanRel;
        if (!is_file($srcAbs)) {
            return false;
        }

        $dstAbs = $this->uploadRoot() . '/resize/' . $cleanRel;
        $dstDir = dirname($dstAbs);
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0755, true);
        }

        $srcSize  = (int) @filesize($srcAbs);
        $imgInfo  = @getimagesize($srcAbs);
        $srcWidth = ($imgInfo && !empty($imgInfo[0])) ? (int) $imgInfo[0] : 0;

        // Nếu ảnh gốc đã <= ngưỡng KB & không quá rộng, copy nguyên bản thay vì nén lại làm mờ ảnh
        if ($srcSize > 0 && $srcSize <= max(50, (int) $maxKb) * 1024 && ($srcWidth === 0 || $srcWidth <= max(400, (int) $maxWidth))) {
            @copy($srcAbs, $dstAbs);
            return is_file($dstAbs);
        }

        $stem = pathinfo($dstAbs, PATHINFO_FILENAME);
        $ext  = strtolower(pathinfo($dstAbs, PATHINFO_EXTENSION)) ?: 'jpg';

        $res = $this->optimizeFileOnDisk($srcAbs, [
            'profile'       => 'avatar',
            'force_ext'     => $ext,
            'max_kb'        => max(60, (int) $maxKb),
            'max_width'     => max(400, (int) $maxWidth),
            'min_width'     => min(520, max(360, (int) $maxWidth)),
            'min_quality'   => 80,
            'skip_under_kb' => 0,
            'target_dir'    => $dstDir,
            'target_stem'   => $stem,
            'delete_source' => false,
            'backup_source' => false,
        ]);

        $writtenAbs = !empty($res['abs_path']) ? str_replace('\\', '/', (string) $res['abs_path']) : '';
        if (!empty($res['ok']) && $writtenAbs !== '' && is_file($writtenAbs) && $writtenAbs !== $dstAbs) {
            if (!@rename($writtenAbs, $dstAbs)) {
                if (@copy($writtenAbs, $dstAbs)) {
                    @unlink($writtenAbs);
                }
            }
        }

        if (empty($res['ok'])) {
            $dstSize = is_file($dstAbs) ? (int) @filesize($dstAbs) : 0;
            if (!is_file($dstAbs) || ($dstSize < 25600 && $srcSize > $dstSize * 1.5)) {
                @copy($srcAbs, $dstAbs);
            }
        }

        return is_file($dstAbs);
    }

    /**
     * Xóa an toàn tệp ảnh cũ trong public/upload/ (hỗ trợ cả đường dẫn có/không có /upload/).
     */
    public function deleteIfLocal($dbPath, $alsoDeleteResize = false)
    {
        if (empty($dbPath) || $this->isProtectedPlaceholder($dbPath)) {
            return false;
        }

        $clean = $this->normalizeRelativePath($dbPath);
        if ($clean === '' || strpos($clean, '..') !== false) {
            return false;
        }

        $root = $this->uploadRoot();
        $abs  = $root . '/' . $clean;
        $deleted = false;
        if (is_file($abs)) {
            $deleted = @unlink($abs);
        }

        if ($alsoDeleteResize) {
            $resizeAbs = $root . '/resize/' . $clean;
            if (is_file($resizeAbs)) {
                @unlink($resizeAbs);
            }
        }

        return $deleted;
    }

    /**
     * Nén & chuyển đổi định dạng một tệp ảnh hiện có trên ổ đĩa (dùng cho cả upload mới và Cron Job).
     *
     * @return array ['ok' => bool, 'changed' => bool, 'abs_path' => string, 'old_size' => int, 'new_size' => int, 'reason' => string]
     */
    public function optimizeFileOnDisk($sourceAbsPath, array $options = [])
    {
        $sourceAbsPath = str_replace('\\', '/', (string) $sourceAbsPath);
        if (!is_file($sourceAbsPath)) {
            return ['ok' => false, 'changed' => false, 'reason' => 'file_not_found'];
        }

        $oldSize  = (int) @filesize($sourceAbsPath);
        $profile  = $options['profile'] ?? 'photo';
        $maxKb    = isset($options['max_kb']) ? (int) $options['max_kb'] : $this->resolveMaxKb($profile, self::DEFAULT_MAX_KB);
        $maxBytes = max(50, $maxKb) * 1024;
        $dryRun   = !empty($options['dry_run']);
        $skipUnderKb = array_key_exists('skip_under_kb', $options)
            ? max(0, (int) $options['skip_under_kb'])
            : self::SAFE_SKIP_SMALL_KB;

        // Đọc thông tin ảnh thực tế (không phụ thuộc đuôi file bị thiếu dấu chấm như image-01795148644png)
        $imgInfo = @getimagesize($sourceAbsPath);
        if (!$imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'not_a_valid_image'];
        }

        $srcWidth  = (int) $imgInfo[0];
        $srcHeight = (int) $imgInfo[1];
        $mime      = strtolower((string) ($imgInfo['mime'] ?? ''));

        // Bỏ qua GIF động để không làm hỏng animation
        if ($mime === 'image/gif' && $this->isAnimatedGif($sourceAbsPath)) {
            return ['ok' => true, 'changed' => false, 'abs_path' => $sourceAbsPath, 'old_size' => $oldSize, 'new_size' => $oldSize, 'reason' => 'animated_gif_skipped'];
        }

        // Xác định định dạng đích theo nghiệp vụ
        $targetExt = $this->decideTargetExtension($profile, $mime, $srcWidth, $srcHeight, $oldSize, $sourceAbsPath, $options);
        $maxWidth  = $this->resolveMaxWidth($profile, $options['max_width'] ?? null);

        $currentExt = strtolower(pathinfo($sourceAbsPath, PATHINFO_EXTENSION));
        if ($currentExt === 'jpeg') {
            $currentExt = 'jpg';
        }

        $targetDir  = isset($options['target_dir']) ? rtrim(str_replace('\\', '/', $options['target_dir']), '/') : dirname($sourceAbsPath);
        $targetStem = isset($options['target_stem']) ? $options['target_stem'] : $this->cleanFilenameStem($sourceAbsPath);
        $targetAbs  = $targetDir . '/' . $targetStem . '.' . $targetExt;
        $isTempOrig = (substr(pathinfo($sourceAbsPath, PATHINFO_FILENAME), -5) === '.orig');

        // Bảo vệ chất lượng: ảnh đã <= ngưỡng KB an toàn thì giữ nguyên bản gốc 100% (tránh nén/convert lại làm giảm chất lượng ảnh)
        $preserveUnderKb = isset($options['preserve_under_kb']) ? max(0, (int) $options['preserve_under_kb']) : 0;
        if ($profile === 'hero_banner') {
            $skipUnderKb = max($skipUnderKb, 650);
            $preserveUnderKb = max($preserveUnderKb, 250);
        } elseif ($profile === 'banner') {
            $skipUnderKb = max($skipUnderKb, 200);
            $preserveUnderKb = max($preserveUnderKb, 200);
        }
        $underPreserveFloor = ($preserveUnderKb > 0 && $oldSize > 0 && $oldSize <= ($preserveUnderKb * 1024));
        $underSkipFloor = ($skipUnderKb > 0 && $oldSize > 0 && $oldSize <= ($skipUnderKb * 1024) && $srcWidth <= $maxWidth);
        if ($underPreserveFloor || $underSkipFloor) {
            if ($isTempOrig) {
                $preserveExt = in_array($currentExt, ['jpg', 'png', 'webp', 'gif'], true) ? $currentExt : $targetExt;
                $preserveAbs = $targetDir . '/' . $targetStem . '.' . $preserveExt;
                if (!$dryRun && $sourceAbsPath !== $preserveAbs) {
                    if (!is_dir($targetDir)) {
                        @mkdir($targetDir, 0755, true);
                    }
                    if (@rename($sourceAbsPath, $preserveAbs) || (@copy($sourceAbsPath, $preserveAbs) && @unlink($sourceAbsPath))) {
                        return [
                            'ok'         => true,
                            'changed'    => true,
                            'abs_path'   => $preserveAbs,
                            'old_size'   => $oldSize,
                            'new_size'   => (int) @filesize($preserveAbs),
                            'target_ext' => $preserveExt,
                            'reason'     => 'preserved_small_original',
                        ];
                    }
                }
            } elseif (empty($options['force_ext']) || $currentExt === $targetExt) {
                return [
                    'ok'       => true,
                    'changed'  => false,
                    'abs_path' => $sourceAbsPath,
                    'old_size' => $oldSize,
                    'new_size' => $oldSize,
                    'reason'   => 'already_crisp_under_floor',
                ];
            }
        }

        $needsFormatChange = ($currentExt !== $targetExt) || ($sourceAbsPath !== $targetAbs);
        $needsCompress     = ($oldSize > $maxBytes) || ($srcWidth > $maxWidth);

        if (!$needsFormatChange && !$needsCompress) {
            return [
                'ok'       => true,
                'changed'  => false,
                'abs_path' => $sourceAbsPath,
                'old_size' => $oldSize,
                'new_size' => $oldSize,
                'reason'   => 'already_optimized',
            ];
        }

        if ($dryRun) {
            return [
                'ok'         => true,
                'changed'    => true,
                'abs_path'   => $targetAbs,
                'old_size'   => $oldSize,
                'new_size'   => min($oldSize, $maxBytes),
                'target_ext' => $targetExt,
                'reason'     => 'dry_run_would_optimize',
            ];
        }

        if (!$this->canProcessImages($targetExt)) {
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'gd_or_webp_unavailable'];
        }

        $srcRes = $this->loadGdImage($sourceAbsPath, $mime);
        if (!$srcRes) {
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'gd_load_failed'];
        }

        // Chuẩn hóa xoay EXIF cho ảnh JPEG chụp từ điện thoại
        if ($mime === 'image/jpeg') {
            $srcRes = $this->fixJpegOrientation($srcRes, $sourceAbsPath);
            $srcWidth  = imagesx($srcRes);
            $srcHeight = imagesy($srcRes);
        }

        // Tự động sao lưu tệp gốc vào storage/app/media-backups trước khi ghi đè hoặc xóa nguồn
        $shouldBackup = array_key_exists('backup_source', $options)
            ? (bool) $options['backup_source']
            : (!$isTempOrig && in_array($profile, ['hero_banner', 'banner', 'logo', 'slide', 'photo'], true));
        if ($shouldBackup) {
            $this->backupUploadFile($sourceAbsPath);
        }

        // Encode lặp chất lượng cao (không hạ dưới min_quality hoặc thu nhỏ banner quá mức)
        $encoded = $this->encodeUnderMaxBytes($srcRes, $targetExt, $maxBytes, $maxWidth, [
            'min_width'   => $options['min_width'] ?? $this->resolveMinWidth($profile, $srcWidth, $maxWidth),
            'min_quality' => $options['min_quality'] ?? ($profile === 'hero_banner' ? 90 : 78),
        ]);
        imagedestroy($srcRes);

        if ($encoded === null || strlen($encoded) === 0) {
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'encode_failed'];
        }

        if (!$needsFormatChange && strlen($encoded) >= $oldSize) {
            return ['ok' => true, 'changed' => false, 'abs_path' => $sourceAbsPath, 'old_size' => $oldSize, 'new_size' => $oldSize, 'reason' => 'no_gain'];
        }

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        // Ghi tệp nguyên tử (.tmp -> rename) để không bao giờ tạo ảnh hỏng giữa chừng
        $tmpOut = $targetAbs . '.opt.tmp';
        if (@file_put_contents($tmpOut, $encoded) === false || !is_file($tmpOut) || filesize($tmpOut) === 0) {
            @unlink($tmpOut);
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'write_failed'];
        }

        if (!@rename($tmpOut, $targetAbs)) {
            @unlink($tmpOut);
            return ['ok' => false, 'changed' => false, 'old_size' => $oldSize, 'reason' => 'rename_failed'];
        }

        $deleteSource = array_key_exists('delete_source', $options) ? (bool) $options['delete_source'] : false;
        if ($deleteSource && $sourceAbsPath !== $targetAbs && is_file($sourceAbsPath)) {
            @unlink($sourceAbsPath);
        }

        $newSize = (int) @filesize($targetAbs);
        return [
            'ok'         => true,
            'changed'    => true,
            'abs_path'   => $targetAbs,
            'old_size'   => $oldSize,
            'new_size'   => $newSize,
            'target_ext' => $targetExt,
            'reason'     => 'optimized',
        ];
    }

    /**
     * Quyết định đuôi tệp đích:
     * - slide / avatar / banner / logo / photo => WebP (giữ kênh trong suốt alpha cho logo/PNG, fallback JPG/PNG nếu GD thiếu WebP)
     */
    protected function decideTargetExtension($profile, $mime, $width, $height, $sizeBytes, $absPath, array $options = [])
    {
        if (!empty($options['force_ext'])) {
            return strtolower($options['force_ext']) === 'jpeg' ? 'jpg' : strtolower($options['force_ext']);
        }

        $canWebp = function_exists('imagewebp') || !empty($options['dry_run']);
        if ($canWebp) {
            return 'webp';
        }

        if ($profile === 'logo' && $mime === 'image/png') {
            return 'png';
        }

        return 'jpg';
    }

    public function resolveMaxKb($profile, $defaultMaxKb = self::DEFAULT_MAX_KB)
    {
        $base = max(100, (int) $defaultMaxKb);
        switch ($profile) {
            case 'logo':
                return max(100, min($base, 150));
            case 'avatar':
                return max(110, min($base, 180));
            case 'slide':
                return max(120, min($base, 200));
            case 'hero_banner':
                return max(800, $base);
            case 'banner':
                return max(150, min($base, 250));
            default:
                return $base;
        }
    }

    protected function resolveMaxWidth($profile, $customMaxWidth = null)
    {
        if ($customMaxWidth && (int) $customMaxWidth > 0) {
            return (int) $customMaxWidth;
        }
        switch ($profile) {
            case 'hero_banner':
                return 2560;
            case 'banner':
                return 1920;
            case 'slide':
                return 1280;
            case 'avatar':
                return 900;
            case 'logo':
                return 1200;
            default:
                return 1200;
        }
    }

    protected function resolveMinWidth($profile, $srcWidth, $maxWidth)
    {
        $natural = min((int) $srcWidth, (int) $maxWidth);
        if ($natural <= 0) {
            return 600;
        }
        switch ($profile) {
            case 'hero_banner':
                return min($natural, 1440);
            case 'banner':
                return min($natural, max(960, (int) round($natural * 0.70)));
            case 'logo':
            case 'slide':
            case 'photo':
                return min($natural, max(800, (int) round($natural * 0.70)));
            case 'avatar':
                return min($natural, max(560, (int) round($natural * 0.65)));
            default:
                return min($natural, 640);
        }
    }

    public function backupUploadFile($sourceAbsPath)
    {
        $src = str_replace('\\', '/', (string) $sourceAbsPath);
        $root = $this->uploadRoot();
        if (!is_file($src) || strpos($src, $root . '/') !== 0) {
            return null;
        }
        $rel = ltrim(substr($src, strlen($root)), '/');
        if ($rel === '' || strpos($rel, 'resize/') === 0 || strpos($rel, '.orig.') !== false) {
            return null;
        }
        $backupRoot = rtrim(str_replace('\\', '/', storage_path('app/media-backups')), '/');
        $dst = $backupRoot . '/' . $rel;
        if (is_file($dst)) {
            return $dst;
        }
        $dir = dirname($dst);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (@copy($src, $dst)) {
            return $dst;
        }
        return null;
    }

    /**
     * Sửa trường hợp tên file cũ bị thiếu dấu chấm trước đuôi (vd: image-01795148644png -> image-01795148644)
     */
    protected function cleanFilenameStem($absPath)
    {
        $ext = pathinfo($absPath, PATHINFO_EXTENSION);
        $stem = pathinfo($absPath, PATHINFO_FILENAME);
        if ($ext === '') {
            $stem = preg_replace('/(png|jpg|jpeg|webp|gif)$/i', '', $stem);
        }
        return $stem ?: ('img-' . time());
    }

    public function canProcessImages($targetExt = 'jpg')
    {
        if (!extension_loaded('gd')) {
            return false;
        }
        if ($targetExt === 'webp' && !function_exists('imagewebp')) {
            return false;
        }
        return function_exists('imagejpeg') && function_exists('imagepng');
    }

    protected function loadGdImage($absPath, $mime)
    {
        $img = false;
        switch ($mime) {
            case 'image/jpeg':
            case 'image/jpg':
                $img = @imagecreatefromjpeg($absPath);
                break;
            case 'image/png':
                $img = @imagecreatefrompng($absPath);
                break;
            case 'image/webp':
                $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absPath) : false;
                break;
            case 'image/gif':
                $img = @imagecreatefromgif($absPath);
                break;
            default:
                $data = @file_get_contents($absPath);
                $img = $data ? @imagecreatefromstring($data) : false;
                break;
        }

        // Chuyển ảnh palette (PNG-8 / GIF) sang truecolor & giữ kênh alpha để xuất WebP chuẩn màu
        if ($img && function_exists('imagepalettetotruecolor') && !imageistruecolor($img)) {
            @imagepalettetotruecolor($img);
        }
        if ($img) {
            @imagealphablending($img, true);
            @imagesavealpha($img, true);
        }
        return $img;
    }

    protected function fixJpegOrientation($img, $absPath)
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($absPath);
        if (empty($exif['Orientation'])) {
            return $img;
        }
        switch ((int) $exif['Orientation']) {
            case 3:
                return imagerotate($img, 180, 0);
            case 6:
                return imagerotate($img, -90, 0);
            case 8:
                return imagerotate($img, 90, 0);
            default:
                return $img;
        }
    }

    /**
     * Nén chất lượng cao (không hạ dưới ngưỡng vỡ ảnh) + giữ nguyên bề ngang đủ nét.
     */
    protected function encodeUnderMaxBytes($srcRes, $targetExt, $maxBytes, $maxWidth, array $encodeOpts = [])
    {
        $w = imagesx($srcRes);
        $h = imagesy($srcRes);

        $curW = $w;
        $curH = $h;
        if ($w > $maxWidth) {
            $ratio = $maxWidth / $w;
            $curW = (int) round($w * $ratio);
            $curH = max(1, (int) round($h * $ratio));
        }

        $minQuality = max(72, min(92, (int) ($encodeOpts['min_quality'] ?? 78)));
        $floorWidth = isset($encodeOpts['min_width'])
            ? min($curW, max(1, (int) $encodeOpts['min_width']))
            : min($curW, 640);

        $bestBinary = null;

        for ($scalePass = 0; $scalePass < 3; $scalePass++) {
            $canvas = $this->createResizedCanvas($srcRes, $curW, $curH, $targetExt);
            if (!$canvas) {
                break;
            }

            if ($targetExt === 'png') {
                $bin = $this->encodeGdToString($canvas, 'png', 6);
                imagedestroy($canvas);
                if ($bin !== null) {
                    $bestBinary = $bin;
                    if (strlen($bin) <= $maxBytes || ($scalePass === 0 && strlen($bin) <= max($maxBytes, 184320))) {
                        return $bin;
                    }
                }
            } else {
                $rawQualities = ($minQuality >= 90)
                    ? [95, 92, 90]
                    : (($scalePass === 0) ? [92, 88, 84, 80, 78] : [86, 82, 78]);
                $qualities = array_values(array_filter($rawQualities, function ($q) use ($minQuality) {
                    return $q >= $minQuality;
                }));
                if (empty($qualities)) {
                    $qualities = [$minQuality];
                }
                foreach ($qualities as $q) {
                    $bin = $this->encodeGdToString($canvas, $targetExt, $q);
                    if ($bin !== null) {
                        $bestBinary = $bin;
                        if (strlen($bin) <= $maxBytes) {
                            imagedestroy($canvas);
                            return $bin;
                        }
                    }
                }
                imagedestroy($canvas);
            }

            // Chỉ thu nhẹ chiều rộng nếu vẫn lớn hơn ngưỡng mà chưa chạm floorWidth
            if ($curW <= $floorWidth) {
                break;
            }
            $curW = max($floorWidth, (int) round($curW * 0.85));
            $curH = max(1, (int) round($h * ($curW / $w)));
        }

        return $bestBinary;
    }

    protected function createResizedCanvas($srcRes, $dstW, $dstH, $targetExt)
    {
        $srcW = imagesx($srcRes);
        $srcH = imagesy($srcRes);
        $canvas = imagecreatetruecolor($dstW, $dstH);
        if (!$canvas) {
            return false;
        }

        if ($targetExt === 'jpg') {
            // Đổ nền trắng sạch trước khi chuyển PNG có alpha sang JPG
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $white);
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        }

        imagecopyresampled($canvas, $srcRes, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        return $canvas;
    }

    protected function encodeGdToString($canvas, $targetExt, $quality)
    {
        ob_start();
        $ok = false;
        if ($targetExt === 'webp' && function_exists('imagewebp')) {
            $ok = @imagewebp($canvas, null, $quality);
        } elseif ($targetExt === 'png') {
            $ok = @imagepng($canvas, null, min(9, max(0, (int) $quality)));
        } else {
            @imageinterlace($canvas, true); // Progressive JPEG giúp load nhanh trên web
            $ok = @imagejpeg($canvas, null, $quality);
        }
        $data = ob_get_clean();
        return ($ok && is_string($data) && strlen($data) > 0) ? $data : null;
    }

    /**
     * Kiểm tra nhanh PNG có chứa kênh trong suốt (alpha / tRNS) hay không.
     */
    protected function pngHasTransparency($absPath)
    {
        $fh = @fopen($absPath, 'rb');
        if (!$fh) {
            return false;
        }
        $head = fread($fh, 32);
        fclose($fh);
        if (strlen($head) < 26) {
            return false;
        }
        // Byte thứ 25 trong PNG IHDR là color type: 4 (grayscale+alpha) hoặc 6 (RGBA)
        $colorType = ord($head[25]);
        if ($colorType === 4 || $colorType === 6) {
            return true;
        }
        // Color type 3 (indexed palette) có thể chứa chunk tRNS
        if ($colorType === 3) {
            $content = @file_get_contents($absPath, false, null, 0, 4096);
            return $content !== false && strpos($content, 'tRNS') !== false;
        }
        return false;
    }

    protected function isAnimatedGif($absPath)
    {
        $fh = @fopen($absPath, 'rb');
        if (!$fh) {
            return false;
        }
        $count = 0;
        while (!feof($fh) && $count < 2) {
            $chunk = fread($fh, 1024 * 64);
            $count += preg_match_all('#\x00\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $chunk, $m);
        }
        fclose($fh);
        return $count > 1;
    }
}
