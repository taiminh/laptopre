<?php

/*
 * Helper nạp CSS/JS đã nén (minify) tự động.
 * - File gốc vẫn sửa bình thường trong public/templates/laptopre/assets/...
 * - Lần đầu (hoặc khi file gốc thay đổi) hệ thống tự tạo bản nén tại assets/min/...
 * - Nếu không ghi được file nén → trả về file gốc (website không bao giờ bị vỡ).
 */

if (!function_exists('min_asset')) {
    /**
     * @param string $relative Đường dẫn tính từ public/templates/laptopre/assets (vd: 'css/base.css')
     * @return string URL có ?v=mtime để phá cache khi file gốc đổi
     */
    function min_asset($relative)
    {
        static $memo = [];
        $relative = ltrim(str_replace('\\', '/', (string) $relative), '/');
        if (isset($memo[$relative])) {
            return $memo[$relative];
        }

        $assetBase = 'templates/laptopre/assets/';
        $src = public_path($assetBase . $relative);
        if (!is_file($src)) {
            return $memo[$relative] = '/' . $assetBase . $relative;
        }
        $mtime = (int) @filemtime($src);
        $srcSize = (int) @filesize($src);
        $ver = $mtime . '-' . $srcSize;
        $original = '/' . $assetBase . $relative . '?v=' . $ver;

        $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if ($ext !== 'css') {
            return $memo[$relative] = $original;
        }

        $minRel = 'min/' . preg_replace('/\.css$/i', '.min.css', $relative);
        $dst = public_path($assetBase . $minRel);
        $sig = '/*th:' . $ver . '*/';
        try {
            $needsBuild = !is_file($dst) || (int) @filemtime($dst) < $mtime;
            if (!$needsBuild) {
                $head = (string) @file_get_contents($dst, false, null, 0, strlen($sig));
                if ($head !== $sig) {
                    $needsBuild = true;
                }
            }
            if ($needsBuild) {
                $css = (string) @file_get_contents($src);
                if ($css === '') {
                    return $memo[$relative] = $original;
                }
                $out = $sig . min_asset_css($css, '/' . $assetBase . trim(dirname($relative), './') . '/');
                $dir = dirname($dst);
                if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                    return $memo[$relative] = $original;
                }
                if (@file_put_contents($dst, $out, LOCK_EX) === false) {
                    return $memo[$relative] = $original;
                }
                @touch($dst, $mtime);
            }
        } catch (\Throwable $e) {
            return $memo[$relative] = $original;
        }
        return $memo[$relative] = '/' . $assetBase . $minRel . '?v=' . $ver;
    }
}

if (!function_exists('min_asset_css')) {
    /**
     * Nén CSS an toàn: bỏ comment, khoảng trắng thừa; giữ nguyên chuỗi trong "..." / '...'
     * và đường dẫn url() tương đối được viết lại tuyệt đối để file nén ở thư mục khác vẫn đúng.
     */
    function min_asset_css($css, $baseUrl = null)
    {
        // Viết lại url() tương đối thành tuyệt đối (file nén nằm ở thư mục khác)
        if ($baseUrl) {
            $css = preg_replace_callback('/url\(\s*([\'"]?)([^\'")]+)\1\s*\)/i', function ($m) use ($baseUrl) {
                $u = trim($m[2]);
                if ($u === '' || preg_match('#^(?:[a-z]+:|/|\#)#i', $u)) {
                    return $m[0];
                }
                return 'url(' . $m[1] . $baseUrl . $u . $m[1] . ')';
            }, $css);
        }

        // Xử lý comment /* ... */ và chuỗi "..." / '...' trong CÙNG 1 lượt duyệt trái→phải
        // để dấu nháy đơn (') bên trong comment (vd: Thanh Hương's) KHÔNG bao giờ mở chuỗi giả làm xóa sạch CSS.
        $strings = [];
        $css = preg_replace_callback('#/\*.*?\*/|"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'#s', function ($m) use (&$strings) {
            if (strpos($m[0], '/*') === 0) {
                return '';
            }
            $strings[] = $m[0];
            return '___STR' . (count($strings) - 1) . '___';
        }, $css);

        $css = preg_replace('/\s+/', ' ', $css);                 // gộp khoảng trắng
        $css = preg_replace('/\s*([{};,>])\s*/', '$1', $css);    // quanh { } ; , >
        $css = preg_replace('/:\s+/', ':', $css);                // sau dấu :
        $css = str_replace(';}', '}', $css);
        $css = trim($css);

        $css = preg_replace_callback('/___STR(\d+)___/', function ($m) use ($strings) {
            return $strings[(int) $m[1]];
        }, $css);
        return $css;
    }
}

// Polyfill hàm chuỗi PHP 8.0 dự phòng khi server chạy PHP 7.2 với vendor cũ (không thể composer update)
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        return $needle === '' || strpos((string) $haystack, (string) $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle = (string) $needle;
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        $haystack = (string) $haystack;
        $needle = (string) $needle;
        if ($needle === '') {
            return true;
        }
        $len = strlen($needle);
        return strlen($haystack) >= $len && substr($haystack, -$len) === $needle;
    }
}

if (!function_exists('th_normalize_brand_img_url')) {
    /**
     * Chuẩn hóa đường dẫn ảnh danh mục/logo từ DB (bỏ qua placeholder no-image.png và icon FontAwesome).
     */
    function th_normalize_brand_img_url($path)
    {
        $path = trim((string) $path);
        if ($path === '' || strpos($path, 'fa-') !== false || stripos($path, 'no-image') !== false || strpos($path, '<') !== false) {
            return null;
        }
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            return $path;
        }
        $normalized = (strpos($path, '/') === 0) ? $path : ('/upload/' . ltrim($path, '/'));
        if (strpos($normalized, '/upload/') === 0 || strpos($normalized, '/templates/') === 0 || strpos($normalized, '/storage/') === 0) {
            $abs = public_path(rawurldecode(ltrim($normalized, '/')));
            if (!is_file($abs)) {
                return null;
            }
        }
        return $normalized;
    }
}

if (!function_exists('th_brand_logo_registry')) {
    /**
     * Tái sử dụng toàn bộ logo hãng từ danh mục ($all_brands / categories), bảng parameters
     * và thư mục brand SVGs thiết kế riêng (cached 1h).
     */
    function th_brand_logo_registry($allBrands = null)
    {
        static $inMemoryMap = null;
        if ($inMemoryMap !== null) {
            return $inMemoryMap;
        }

        $buildMap = function () use ($allBrands) {
            $map = [];

            $register = function ($key, $imgPath, $overwrite = false) use (&$map) {
                $url = th_normalize_brand_img_url($imgPath);
                $k = strtolower(trim((string) $key));
                if ($k !== '' && $url !== null && ($overwrite || empty($map[$k]))) {
                    $map[$k] = $url;
                }
            };

            // 1. Ưu tiên tuyệt đối bộ logo hãng chính thức bản địa trong brand-logos/ (hoạt động ổn định mọi host/test domain)
            $brandLogoDir = public_path('templates/laptopre/assets/images/brand-logos');
            if (is_dir($brandLogoDir)) {
                $logoFiles = @glob($brandLogoDir . '/*.{svg,png,webp,jpg}', GLOB_BRACE);
                if (is_array($logoFiles)) {
                    foreach ($logoFiles as $logoAbs) {
                        $slugName = strtolower(pathinfo($logoAbs, PATHINFO_FILENAME));
                        $extName = strtolower(pathinfo($logoAbs, PATHINFO_EXTENSION));
                        if ($slugName !== '' && empty($map[$slugName])) {
                            $map[$slugName] = '/templates/laptopre/assets/images/brand-logos/' . $slugName . '.' . $extName;
                        }
                    }
                }
            }
            if (!empty($map['microsoft'])) {
                $map['microsoft-surface'] = $map['microsoft'];
                $map['microsoft surface'] = $map['microsoft'];
                $map['surface'] = $map['microsoft'];
            }
            if (!empty($map['lg'])) {
                $map['lg-gram'] = $map['lg'];
                $map['lg gram'] = $map['lg'];
            }
            if (!empty($map['apple']) && !empty($map['macbook'])) {
                $map['apple-ipad'] = $map['apple'];
            }

            // 2. Bổ sung từ $all_brands (categories parent_id = 7) và icon bảng parameters nếu brand-logos/ chưa có
            $brands = $allBrands;
            if (!$brands) {
                try {
                    $brands = \App\Model\Category::where('parent_id', 7)
                        ->orderBy('ordinarily', 'asc')
                        ->get(['name', 'slug', 'image_logo', 'image_cate']);
                } catch (\Throwable $e) {
                    $brands = collect();
                }
            }
            foreach ($brands as $b) {
                $src = $b->image_logo ?: ($b->image_cate ?? '');
                $register($b->slug ?? '', $src);
                $register($b->name ?? '', $src);
            }

            // 3. Bổ sung logo hãng từ bảng parameters (Màn hình, Phụ kiện, Điện thoại...)
            try {
                $params = \Illuminate\Support\Facades\DB::table('parameters')
                    ->whereNotNull('icon')
                    ->where('icon', '!=', '')
                    ->where('icon', 'not like', '%fa-%')
                    ->get(['value', 'slug_value', 'icon']);
                foreach ($params as $p) {
                    $sv = strtolower(trim((string) ($p->slug_value ?? '')));
                    $register($sv, $p->icon);
                    $register($p->value ?? '', $p->icon);
                    foreach (['man-hinh-', 'laptop-', 'may-tinh-bang-', 'phu-kien-'] as $pfx) {
                        if (strpos($sv, $pfx) === 0) {
                            $register(substr($sv, strlen($pfx)), $p->icon);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Giữ an toàn khi DB chưa khởi tạo
            }

            // Đồng bộ alias phổ biến về cùng key logo chuẩn
            $aliases = [
                'lg'               => 'lg-gram',
                'lg-gram'          => 'lg',
                'surface'          => 'microsoft',
                'microsoft-surface'=> 'microsoft',
                'apple'            => 'macbook',
                'macbook'          => 'apple',
                'ipad'             => 'apple',
                'thinkpad'         => 'lenovo',
                'rog'              => 'asus',
                'tuf'              => 'asus',
                'aorus'            => 'gigabyte',
                'phillips'         => 'philips',
                'feuvision'        => 'dahua',
                'dahua-feuvision'  => 'dahua',
                'tplink'           => 'tp-link',
                'tp link'          => 'tp-link',
                'dlink'            => 'd-link',
                'd link'           => 'd-link',
                'edra'             => 'e-dra',
                'e dra'            => 'e-dra',
                'coolermaster'     => 'cooler-master',
                'cooler master'    => 'cooler-master',
                'goldenfield'      => 'golden-field',
                'golden field'     => 'golden-field',
                'western digital'  => 'wd',
                'western'          => 'wd',
                'g.skill'          => 'gskill',
                'g skill'          => 'gskill',
                'fuji xerox'       => 'xerox',
                'ubiquiti'         => 'unifi',
                'hewlett packard'  => 'hp',
            ];
            foreach ($aliases as $alias => $target) {
                if (empty($map[$alias]) && !empty($map[$target])) {
                    $map[$alias] = $map[$target];
                }
            }

            return $map;
        };

        try {
            $inMemoryMap = \Illuminate\Support\Facades\Cache::remember('i18n:brand_logo_registry_v5', 3600, $buildMap);
        } catch (\Throwable $e) {
            $inMemoryMap = $buildMap();
        }

        return $inMemoryMap;
    }
}

if (!function_exists('th_mobile_pc_cutout_map')) {
    /**
     * Bộ 21 ảnh PNG tách nền riêng cho PC đồng bộ, PC lắp ráp, PC All-in-One và Server (Google Drive).
     */
    function th_mobile_pc_cutout_map()
    {
        return [
            'all[-_\s]*in[-_\s]*one.*dell'             => '/templates/laptopre/assets/images/mob-menu/pc/01-pc-all-in-one-dell.png',
            'all[-_\s]*in[-_\s]*one.*\bhp\b'           => '/templates/laptopre/assets/images/mob-menu/pc/02-pc-all-in-one-hp.png',
            'all[-_\s]*in[-_\s]*one.*lenovo'           => '/templates/laptopre/assets/images/mob-menu/pc/03-pc-all-in-one-lenovo.png',
            'all[-_\s]*in[-_\s]*one.*acer'             => '/templates/laptopre/assets/images/mob-menu/pc/04-pc-all-in-one-acer.png',
            'all[-_\s]*in[-_\s]*one.*asus'             => '/templates/laptopre/assets/images/mob-menu/pc/05-pc-all-in-one-asus.png',
            '(?:server|may\s*chu).*\bhp\b'             => '/templates/laptopre/assets/images/mob-menu/pc/06-server-hp.png',
            '(?:server|may\s*chu).*fujitsu'            => '/templates/laptopre/assets/images/mob-menu/pc/07-server-fujitsu.png',
            '(?:server|may\s*chu).*supermicro'         => '/templates/laptopre/assets/images/mob-menu/pc/08-server-supermicro.png',
            '(?:server|may\s*chu).*dell'               => '/templates/laptopre/assets/images/mob-menu/pc/09-server-dell.png',
            '(?:mini\s*pc|\bnuc\b|sieu\s*nho)'         => '/templates/laptopre/assets/images/mob-menu/pc/03-pc-sieu-nho-nuc.png',
            'pc.*dell'                                 => '/templates/laptopre/assets/images/mob-menu/pc/01-pc-hang-dell.png',
            'pc.*\bhp\b'                               => '/templates/laptopre/assets/images/mob-menu/pc/02-pc-hang-hp.png',
            'pc.*lenovo'                               => '/templates/laptopre/assets/images/mob-menu/pc/04-pc-hang-lenovo.png',
            'pc.*acer'                                 => '/templates/laptopre/assets/images/mob-menu/pc/05-pc-hang-acer.png',
            'pc.*asus'                                 => '/templates/laptopre/assets/images/mob-menu/pc/06-pc-hang-asus.png',
            'pc.*\bmsi\b'                              => '/templates/laptopre/assets/images/mob-menu/pc/07-pc-hang-msi.png',
            'pc.*gigabyte'                             => '/templates/laptopre/assets/images/mob-menu/pc/08-pc-hang-gigabyte.png',
            'pc.*(?:hoc\s*tap|van\s*phong)'            => '/templates/laptopre/assets/images/mob-menu/pc/09-pc-hoc-tap-van-phong.png',
            'pc.*\bgaming\b'                           => '/templates/laptopre/assets/images/mob-menu/pc/11-pc-gaming.png',
            'pc.*(?:thiet\s*ke|do\s*hoa)'              => '/templates/laptopre/assets/images/mob-menu/pc/10-pc-thiet-ke-do-hoa.png',
            'pc.*(?:san\s*xuat|video)'                 => '/templates/laptopre/assets/images/mob-menu/pc/12-pc-san-xuat-video.png',
        ];
    }
}

if (!function_exists('th_mobile_specific_icon_map')) {
    /**
     * Map từ khóa chuyên biệt sang bộ icon PNG tách nền PC/AIO/Server và file icon/ảnh có sẵn.
     */
    function th_mobile_specific_icon_map()
    {
        return array_merge(th_mobile_pc_cutout_map(), [
            // Apple MacBook series
            'macbook\s*pro\s*16'                       => '/templates/laptopre/assets/images/icon_laptop/AppleMacbook/Apple%20Macbook%20Pro%2016.jpg',
            'macbook\s*pro(?:\s*13|\s*14)?'            => '/templates/laptopre/assets/images/icon_laptop/AppleMacbook/Apple%20Macbook%20Pro%2013.jpg',
            'macbook\s*air'                            => '/templates/laptopre/assets/images/icon_laptop/AppleMacbook/Apple%20Macbook%20Air.jpg',
            // Dell series
            'alienware'                                => '/templates/laptopre/assets/images/icon_laptop/Dell/Dell%20Alienware.jpg',
            '\bxps\b'                                  => '/templates/laptopre/assets/images/icon_laptop/Dell/Del%20XPS.jpg',
            'latitude'                                 => '/templates/laptopre/assets/images/icon_laptop/Dell/Dell%20Latitude.jpg',
            'inspiron'                                 => '/templates/laptopre/assets/images/icon_laptop/Dell/Dell%20inspiron.jpg',
            'precision'                                => '/templates/laptopre/assets/images/icon_laptop/Dell/Dell%20Precision.jpg',
            'vostro'                                   => '/templates/laptopre/assets/images/icon_laptop/Dell/Dell%20Vostro.jpg',
            // Lenovo / ThinkPad series
            'x1\s*nano'                                => '/templates/laptopre/assets/images/icon_laptop/Lenovo/Thinkpad%20X1%20Nano.jpg',
            'x1\s*carbon'                              => '/templates/laptopre/assets/images/icon_laptop/Lenovo/ThinkPad%20X1%20Carbon%20Series.jpg',
            'thinkpad\s*e\b|thinkpad\s*e\s*series'     => '/templates/laptopre/assets/images/icon_laptop/Lenovo/Lenovo%20ThinkPad%20E%20Series.jpg',
            'thinkpad\s*p\b|thinkpad\s*p\s*series'     => '/templates/laptopre/assets/images/icon_laptop/Lenovo/ThinkPad%20P%20Series.jpg',
            'thinkpad\s*t\b|thinkpad\s*t\s*series'     => '/templates/laptopre/assets/images/icon_laptop/Lenovo/ThinkPad%20T%20Series.jpg',
            'thinkpad\s*x\b|thinkpad\s*x\s*series'     => '/templates/laptopre/assets/images/icon_laptop/Lenovo/ThinkPad%20X%20Series.jpg',
            '\byoga\b'                                 => '/templates/laptopre/assets/images/icon_laptop/Lenovo/ThinkPad%20Yoga%20Series.jpg',
            'thinkbook'                                => '/templates/laptopre/assets/images/icon_laptop/Lenovo/Lenovo%20ThinkBook.jpg',
            'ideapad'                                  => '/templates/laptopre/assets/images/icon_laptop/Lenovo/Lenovo%20IdeaPad.jpg',
            '\blegion\b'                               => '/templates/laptopre/assets/images/icon_laptop/Lenovo/Lenovo%20LEGION.jpg',
            // HP series
            'zbook'                                    => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Zbook%20Workstation.jpg',
            'gaming\s*pavilion|victus'                 => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Gaming%20Pavilion.jpg',
            'pavilion'                                 => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Pavilion.jpg',
            'probook'                                  => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Probook.jpg',
            'spectre'                                  => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Spectre.jpg',
            '\benvy\b'                                 => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20Envy.jpg',
            '\bomen\b'                                 => '/templates/laptopre/assets/images/icon_laptop/HP/HP%20OMEN.jpg',
            // Asus series
            'zenbook\s*flip'                           => '/templates/laptopre/assets/images/icon_laptop/Asus/Zenbook%20Flip%20Series.jpg',
            'zenbook'                                  => '/templates/laptopre/assets/images/icon_laptop/Asus/Zenbook%20Series.jpg',
            'vivobook'                                 => '/templates/laptopre/assets/images/icon_laptop/Asus/VivoBook%20Series.jpg',
            'strix\s*scar'                             => '/templates/laptopre/assets/images/icon_laptop/Asus/Asus%20Strix%20Scar.jpg',
            'rog\s*strix|strix\s*g\b'                  => '/templates/laptopre/assets/images/icon_laptop/Asus/ROG%20Strix%20G%20Series.jpg',
            '\btuf\b'                                  => '/templates/laptopre/assets/images/icon_laptop/Asus/TUF%20Gaming%20Series.jpg',
            'expertbook'                               => '/templates/laptopre/assets/images/icon_laptop/Asus/Asus%20ExpertBook.jpg',
            // Acer series
            'aspire'                                   => '/templates/laptopre/assets/images/icon_laptop/Acer/Acer%20Aspire.jpg',
            'concept\s*d'                              => '/templates/laptopre/assets/images/icon_laptop/Acer/Acer%20Concept%20D.jpg',
            '\bnitro\b'                                => '/templates/laptopre/assets/images/icon_laptop/Acer/Acer%20Nitro.jpg',
            'predator'                                 => '/templates/laptopre/assets/images/icon_laptop/Acer/Acer%20Predator.jpg',
            '\bswift\b'                                => '/templates/laptopre/assets/images/icon_laptop/Acer/Acer%20Swift.jpg',
            // MSI series
            '\bbravo\b'                                => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20Bravo%20Series.jpg',
            '\bcreator\b'                              => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20Creator%20Series.jpg',
            '\bmsi\s*ge\b|\bge\s*series\b'             => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20GE%20Series.jpg',
            '\bmsi\s*gf\b|\bgf\s*series\b|\bthin\b'    => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20GF%20Series.jpg',
            '\bmsi\s*gl\b|\bgl\s*series\b'             => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20GL%20Series.jpg',
            '\bmsi\s*gs\b|\bgs\s*series\b|\bstealth\b' => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20GS%20Series.jpg',
            '\bmodern\b'                               => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20Modern%20Series.jpg',
            'prestige'                                 => '/templates/laptopre/assets/images/icon_laptop/MSI/MSI%20Prestige%20Series.jpg',
            // Surface series
            'surface\s*prox|pro\s*x\b'                 => '/templates/laptopre/assets/images/icon_laptop/Surface/Surface%20ProX.jpg',
            'surface\s*pro'                            => '/templates/laptopre/assets/images/icon_laptop/Surface/Surface%20Pro.jpg',
            'surface\s*laptop'                         => '/templates/laptopre/assets/images/icon_laptop/Surface/Surface%20Laptop.jpg',
            'surface\s*book'                           => '/templates/laptopre/assets/images/icon_laptop/Surface/Surface%20Book.jpg',
            'surface\s*go'                             => '/templates/laptopre/assets/images/icon_laptop/Surface/Surface%20Go.jpg',
            // PC lắp ráp / chuyên dụng không gắn logo hãng
            'pc\s*workstation|may\s*tram'              => '/templates/laptopre/assets/images/Icon/pc/pc-workstation.jpg',
            'pc\s*lap\s*rap'                           => '/templates/laptopre/assets/images/Icon/pc/pc-lap-rap.jpg',
            // Linh kiện PC
            '\bcpu\b|bo\s*xu\s*ly'                     => '/templates/laptopre/assets/images/Icon/linhkienpc/bo-xu-ly-cpu.jpg',
            'mainboard|bo\s*mach\s*chu'                => '/templates/laptopre/assets/images/Icon/linhkienpc/Mainboard.jpg',
            '\bvga\b|card\s*man\s*hinh|card\s*do\s*hoa'=> '/templates/laptopre/assets/images/Icon/linhkienpc/VGA.jpg',
            '\bpsu\b|nguon\s*may'                      => '/templates/laptopre/assets/images/Icon/linhkienpc/nguon-may-tinh-PSU.jpg',
            'case\s*may\s*tinh|vo\s*case|vo\s*may'     => '/templates/laptopre/assets/images/Icon/linhkienpc/case-may-tinh.jpg',
            'tan\s*nhiet|fan\s*case'                   => '/templates/laptopre/assets/images/Icon/linhkienpc/tan-nhiet.jpg',
            'ram\s*desktop|ram\s*pc|ram\s*may\s*ban'   => '/templates/laptopre/assets/images/Icon/linhkienpc/Ram-desktop.jpg',
            // Linh kiện Laptop
            'man\s*hinh\s*laptop|man\s*laptop'         => '/templates/laptopre/assets/images/Icon/linhkienlaptop/man-laptop.jpg',
            'pin\s*laptop|battery|\bups\b|luu\s*dien'  => '/templates/laptopre/assets/images/Icon/linhkienlaptop/pin-laptop-UPS.jpg',
            'sac\s*laptop|adapter|ban\s*phim\s*laptop|ram\s*laptop' => '/templates/laptopre/assets/images/Icon/linhkienlaptop/z2895079690475_ab5749e7105f86ebd19b89dfa1d82581.jpg',
            // Thiết bị mạng
            'hub|switch|bo\s*chia\s*mang'              => '/templates/laptopre/assets/images/Icon/thietbimang/bo-chia-mang-HUB-SWITCH.jpg',
            '4g|nhan\s*song|usb\s*wifi|card\s*mang'    => '/templates/laptopre/assets/images/Icon/thietbimang/bo-nhan-song-wifi-4g.jpg',
            'kich\s*song|repeater|mesh'                => '/templates/laptopre/assets/images/Icon/thietbimang/kich-song-wiffi.jpg',
            'cap\s*mang|day\s*mang'                    => '/templates/laptopre/assets/images/Icon/thietbimang/cap-mang.jpg',
            'tu\s*mang|tu\s*rack'                      => '/templates/laptopre/assets/images/Icon/thietbimang/tu-mang-tu-rack.jpg',
            'phat\s*wifi|router|\bwifi\b'              => '/templates/laptopre/assets/images/Icon/thietbimang/bo-phat-wwifi.jpg',
            // Thiết bị văn phòng / máy in
            'may\s*in\s*hoa\s*don|in\s*bill'           => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in-hoa-don.jpg',
            'may\s*in\s*kim'                           => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in-kim.jpg',
            'may\s*in\s*laser'                         => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in-laser.jpg',
            'may\s*in\s*phun'                          => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in-phun.jpg',
            'tem\s*nhan|ma\s*vach'                     => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in-tem-nhan.jpg',
            'may\s*scan|quet\s*anh'                    => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-scan.jpg',
            // Phụ kiện
            'chuot\s*may\s*tinh|chuot\s*khong\s*day|chuot\s*gaming|\bchuot\b' => '/templates/laptopre/assets/images/chuot.jpg',
        ]);
    }
}

if (!function_exists('th_mobile_broad_icon_map')) {
    /**
     * Map icon danh mục chung (chỉ dùng khi tile không khớp với logo hãng riêng).
     */
    function th_mobile_broad_icon_map()
    {
        return [
            'all\s*in\s*one|\baio\b'                   => '/templates/laptopre/assets/images/Icon/pc/pc-all-in-one.jpg',
            'pc\s*dong\s*bo|\bnuc\b|sieu\s*nho'        => '/templates/laptopre/assets/images/Icon/pc/pc-dong-bo.jpg',
            'server|may\s*chu'                         => '/templates/laptopre/assets/images/Icon/pc/may-chu-sever.jpg',
            'may\s*in'                                 => '/templates/laptopre/assets/images/Icon/thietbivanphong/may-in.jpg',
        ];
    }
}

if (!function_exists('th_category_sample_thumb_map')) {
    /**
     * Tái sử dụng ảnh đại diện sản phẩm đang bán theo từng category_id và parameter slug (cached 1h).
     */
    function th_category_sample_thumb_map()
    {
        static $inMemoryThumbs = null;
        if ($inMemoryThumbs !== null) {
            return $inMemoryThumbs;
        }

        $buildThumbs = function () {
            $map = [];
            try {
                $catRows = \Illuminate\Support\Facades\DB::table('category_product as cp')
                    ->join('products as p', 'p.id', '=', 'cp.product_id')
                    ->where('p.active', 1)
                    ->whereNotNull('p.picture')
                    ->where('p.picture', '!=', '')
                    ->where('p.picture', 'not like', '%no-image%')
                    ->orderBy('p.status', 'desc')
                    ->orderBy('p.condition', 'desc')
                    ->select('cp.category_id', 'p.picture')
                    ->get();

                foreach ($catRows as $row) {
                    $key = 'cat:' . (int) $row->category_id;
                    $url = th_normalize_brand_img_url($row->picture);
                    if ($url !== null) {
                        $map[$key][] = $url;
                    }
                }

                $paramRows = \Illuminate\Support\Facades\DB::table('parameter_product as pp')
                    ->join('parameters as pr', 'pr.id', '=', 'pp.parameter_id')
                    ->join('products as p', 'p.id', '=', 'pp.product_id')
                    ->where('p.active', 1)
                    ->whereNotNull('pr.slug_value')
                    ->where('pr.slug_value', '!=', '')
                    ->whereNotNull('p.picture')
                    ->where('p.picture', '!=', '')
                    ->where('p.picture', 'not like', '%no-image%')
                    ->orderBy('p.status', 'desc')
                    ->orderBy('p.condition', 'desc')
                    ->select('pr.slug_value', 'p.picture')
                    ->get();

                foreach ($paramRows as $row) {
                    $slugVal = strtolower(trim((string) $row->slug_value));
                    $url = th_normalize_brand_img_url($row->picture);
                    if ($slugVal !== '' && $url !== null) {
                        $key = 'param:' . $slugVal;
                        if (empty($map[$key]) || count($map[$key]) < 8) {
                            $map[$key][] = $url;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Giữ an toàn khi DB chưa khởi tạo
            }
            return $map;
        };

        try {
            $inMemoryThumbs = \Illuminate\Support\Facades\Cache::remember('mobile_cat_sample_thumbs_v2', 3600, $buildThumbs);
        } catch (\Throwable $e) {
            $inMemoryThumbs = $buildThumbs();
        }

        return $inMemoryThumbs;
    }
}

if (!function_exists('th_mobile_laptop_series_icon_map')) {
    /**
     * Ảnh riêng từng dòng Laptop (Dell XPS, Latitude, ThinkPad, ZenBook...) tách biệt khỏi PC.
     */
    function th_mobile_laptop_series_icon_map()
    {
        return array_filter(th_mobile_specific_icon_map(), function ($path) {
            return strpos((string) $path, '/icon_laptop/') !== false;
        });
    }
}

if (!function_exists('th_match_brand_logo')) {
    /**
     * Khớp từ khóa thương hiệu theo thứ tự dài -> ngắn để tránh nhầm chữ ngắn (ví dụ lg, hp, wd).
     */
    function th_match_brand_logo($haystackAscii, array $brandMap)
    {
        $brandKeywords = [
            'cooler master', 'cooler-master', 'coolermaster',
            'golden field', 'golden-field', 'goldenfield',
            'microsoft surface', 'western digital', 'fuji xerox',
            'tp-link', 'tp link', 'tplink',
            'd-link', 'd link', 'dlink',
            'e-dra', 'e dra', 'edra',
            'feuvision', 'viewsonic', 'kingston', 'gigabyte', 'logitech', 'hikvision',
            'deepcool', 'xigmatek', 'seagate', 'sandisk', 'patriot', 'crucial', 'corsair',
            'totolink', 'mikrotik', 'mercusys', 'synology', 'honeywell', 'microlab',
            'fujitsu', 'skyworth', 'plustek', 'xprinter', 'brother', 'draytek', 'linksys',
            'microsoft', 'thinkpad', 'alienware', 'samsung', 'lenovo', 'macbook',
            'philips', 'phillips', 'g.skill', 'g skill', 'gskill', 'coocaa', 'masstel',
            'huawei', 'realme', 'belkin', 'acbel', 'canon', 'epson', 'ricoh', 'xerox',
            'cisco', 'aruba', 'unifi', 'ubiquiti', 'tenda', 'razer', 'rapoo', 'zkteco',
            'lexar', 'jetek', 'galax', 'intel', 'apple', 'dahua', 'aorus', 'asus', 'acer',
            'dell', 'sama', 'hprt', 'msi', 'amd', 'aoc', 'hp', 'lg', 'wd',
        ];
        foreach ($brandKeywords as $kw) {
            if (!empty($brandMap[$kw]) && preg_match('/(?:^|\b)' . preg_quote($kw, '/') . '(?:\b|$)/i', $haystackAscii)) {
                return $brandMap[$kw];
            }
        }
        return null;
    }
}

if (!function_exists('th_mobile_tile_visual')) {
    /**
     * Trả về ảnh/logo hãng, icon tĩnh, ảnh sản phẩm đại diện hoặc icon FontAwesome cho tile menu.
     * Khi $preferBrand = true (Megamenu Desktop), ưu tiên logo hãng riêng cho từng item thương hiệu
     * thay vì dùng 1 ảnh thiết bị giống nhau cho cả hàng.
     */
    function th_mobile_tile_visual($item, $rootCategory = null, $allBrands = null, $preferBrand = false)
    {
        $rawName = strtolower(trim((string) ($item->name ?? '')));
        $trName = method_exists($item, 'tr') ? strtolower(trim((string) $item->tr('name'))) : '';
        $rawSlug = strtolower(trim((string) ($item->slug ?? '')));
        $cleanSlugWords = str_replace(['-', '_', '/', '|', '(', ')', '?', '=', '&'], ' ', $rawSlug);
        $haystackRaw = $rawName . ' | ' . $trName . ' | ' . $cleanSlugWords;
        $haystackAscii = strtolower(\Illuminate\Support\Str::ascii($haystackRaw));
        $haystack = $haystackRaw . ' | ' . $haystackAscii;

        $fallbackIcon = '<i class="fas fa-tag"></i>';
        $contextualIcons = [
            'gaming|choi game'                        => '<i class="fas fa-gamepad"></i>',
            'thiet ke|adobe|proart|creator|do hoa|vga|card' => '<i class="fas fa-palette"></i>',
            'video|live|stream|san xuat'              => '<i class="fas fa-video"></i>',
            'hoc sinh|sinh vien|hoc tap'              => '<i class="fas fa-graduation-cap"></i>',
            'van phong|doanh nhan|doanh nghiep|ke toan|ban hang|business|office' => '<i class="fas fa-briefcase"></i>',
            'lap trinh|may ao|content'                => '<i class="fas fa-code"></i>',
            'fan\s*case|quat'                         => '<i class="fas fa-fan"></i>',
            'tan\s*nhiet\s*nuoc|aio|liquid|water|block' => '<i class="fas fa-tint"></i>',
            'tan\s*nhiet\s*khi|khi\s*cpu'             => '<i class="fas fa-wind"></i>',
            'mod\s*thung|do\s*thung|custom'           => '<i class="fas fa-tools"></i>',
            'tan\s*nhiet|cooling'                     => '<i class="fas fa-snowflake"></i>',
            'workstation|cpu|xu ly|chip'              => '<i class="fas fa-microchip"></i>',
            'server|may chu|rack|supermicro'          => '<i class="fas fa-server"></i>',
            'all in one|man hinh|inch|oled|qled|ips'  => '<i class="fas fa-tv"></i>',
            'nuc|mini|small|case|vo may'              => '<i class="fas fa-cube"></i>',
            'wifi|mang|hub|switch|router|cap|usb'     => '<i class="fas fa-network-wired"></i>',
            'pin|battery|ups|luu dien|nguon|psu'      => '<i class="fas fa-battery-three-quarters"></i>',
            'sac|bolt|sieu toc'                       => '<i class="fas fa-bolt"></i>',
            'ram|bo nho'                              => '<i class="fas fa-memory"></i>',
            'ssd|o cung|dung luong|gb'                => '<i class="fas fa-hdd"></i>',
            'may in|photocopy|muc|scan|fax|tem nhan'  => '<i class="fas fa-print"></i>',
            'trieu|tra gop|gia|2 in 1|ban phim'       => '<i class="fas fa-tags"></i>',
            'bao hanh|dich vu|chinh sach'             => '<i class="fas fa-shield-alt"></i>',
        ];
        $matchedCtxIcon = null;
        foreach ($contextualIcons as $pattern => $icoHtml) {
            if (preg_match('/(?:^|\s)(?:' . $pattern . ')(?:\s|$)/iu', $haystackAscii)) {
                $matchedCtxIcon = $icoHtml;
                break;
            }
        }
        $fallbackIcon = $matchedCtxIcon ?: ($rootCategory && !empty($rootCategory->icon) ? $rootCategory->icon : '<i class="fas fa-th-large"></i>');

        // 0. Cho phép chủ web ghi đè icon/ảnh riêng qua config/menu_icons.php
        $overrideKey = ltrim($rawSlug, '/');
        if ($overrideKey !== '') {
            $customOverride = trim((string) config('menu_icons.overrides.' . $overrideKey, ''));
            if ($customOverride !== '') {
                if (strpos($customOverride, '<') !== false || strpos($customOverride, 'fa-') !== false) {
                    $icoTag = strpos($customOverride, '<') !== false ? $customOverride : '<i class="' . e($customOverride) . '"></i>';
                    return ['type' => 'icon', 'src' => null, 'is_brand' => false, 'icon_html' => $icoTag];
                }
                return ['type' => 'img', 'src' => $customOverride, 'is_brand' => false, 'icon_html' => $fallbackIcon];
            }
        }

        $brandMap = th_brand_logo_registry($allBrands);

        // Chỉ áp dụng 21 ảnh tách nền PC/AIO/Server cho danh mục Máy bàn / PC; riêng tile "PC Hãng <Brand>" ưu tiên logo hãng chuẩn nếu $preferBrand = true
        $rootSlugLower = $rootCategory ? strtolower(ltrim((string) ($rootCategory->slug ?? ''), '/')) : '';
        $isPcScope = ($rootSlugLower === 'may-ban')
            || (bool) preg_match('/^(?:may-ban|pc-hang|pc-all-in-one|pc-dong-bo|mini-pc|server)/', ltrim($rawSlug, '/'));

        $isSpecificPcHardware = (bool) preg_match('/\b(?:all[-\s]*in[-\s]*one|aio|server|may\s*chu|mini\s*pc|nuc|sieu\s*nho|workstation|may\s*tram|lap\s*rap|gaming|thiet\s*ke|do\s*hoa|van\s*phong|hoc\s*tap|san\s*xuat)\b/iu', $haystackAscii);

        if ($isPcScope && (!$preferBrand || $isSpecificPcHardware)) {
            foreach (th_mobile_pc_cutout_map() as $pcPattern => $pcIconUrl) {
                if (preg_match('/' . $pcPattern . '/iu', $haystackAscii)) {
                    $validPcUrl = th_normalize_brand_img_url($pcIconUrl);
                    if ($validPcUrl !== null) {
                        return ['type' => 'img', 'src' => $validPcUrl, 'is_brand' => false, 'icon_html' => $fallbackIcon];
                    }
                }
            }
        }

        // 0b. Khi $preferBrand = true (Mega-menu Desktop & Mobile Drawer), ưu tiên series laptop hoặc logo hãng chuẩn trước menu-thumbs/{id}.webp
        if ($preferBrand) {
            foreach (th_mobile_laptop_series_icon_map() as $pattern => $iconUrl) {
                if (preg_match('/' . $pattern . '/iu', $haystackAscii)) {
                    $validUrl = th_normalize_brand_img_url($iconUrl);
                    if ($validUrl !== null) {
                        return ['type' => 'img', 'src' => $validUrl, 'is_brand' => false, 'icon_html' => $fallbackIcon];
                    }
                }
            }
            $matchedBrandEarly = th_match_brand_logo($haystackAscii, $brandMap);
            if ($matchedBrandEarly !== null) {
                $isExplicitBrandTile = !empty($item->image_logo)
                    || (bool) preg_match('/^(?:laptop|pc|macbook|man-hinh|microsoft|surface|lenovo|asus|dell|hp|acer|msi|apple|lg|gigabyte)/i', ltrim($rawSlug, '/'));
                if ($isExplicitBrandTile) {
                    return ['type' => 'img', 'src' => $matchedBrandEarly, 'is_brand' => true, 'icon_html' => $fallbackIcon];
                }
            }
        }

        // 0c. Ảnh sản phẩm đại diện duy nhất theo category ID (không trùng lặp giữa các danh mục con cùng cấp)
        if (!empty($item->id)) {
            $curatedThumbRel = '/templates/laptopre/assets/images/menu-thumbs/' . (int) $item->id . '.webp';
            if (is_file(public_path(ltrim($curatedThumbRel, '/')))) {
                return ['type' => 'img', 'src' => $curatedThumbRel, 'is_brand' => false, 'icon_html' => $fallbackIcon];
            }
        }

        // 2. Trong Megamenu ($preferBrand = true): fallback logo hãng nếu chưa khớp ở 0b
        if ($preferBrand) {
            $matchedBrand = th_match_brand_logo($haystackAscii, $brandMap);
            if ($matchedBrand !== null) {
                return ['type' => 'img', 'src' => $matchedBrand, 'is_brand' => true, 'icon_html' => $fallbackIcon];
            }
        }

        $logoUrl = th_normalize_brand_img_url($item->image_logo ?? '');
        if ($logoUrl !== null) {
            return ['type' => 'img', 'src' => $logoUrl, 'is_brand' => true, 'icon_html' => $fallbackIcon];
        }

        // 3. Ảnh danh mục (image_cate) nếu là ảnh thật
        $cateUrl = th_normalize_brand_img_url($item->image_cate ?? '');
        if ($cateUrl !== null) {
            return ['type' => 'img', 'src' => $cateUrl, 'is_brand' => false, 'icon_html' => $fallbackIcon];
        }

        // 4. Icon tĩnh đặc thù (loại trừ PC cutouts nếu không thuộc PC scope)
        $specificMap = th_mobile_specific_icon_map();
        if (!$isPcScope) {
            $pcKeys = array_keys(th_mobile_pc_cutout_map());
            $specificMap = array_diff_key($specificMap, array_flip($pcKeys));
        }
        foreach ($specificMap as $pattern => $iconUrl) {
            if (preg_match('/' . $pattern . '/iu', $haystackAscii)) {
                $validUrl = th_normalize_brand_img_url($iconUrl);
                if ($validUrl !== null) {
                    return ['type' => 'img', 'src' => $validUrl, 'is_brand' => false, 'icon_html' => $fallbackIcon];
                }
            }
        }

        // 5. Fallback nhận diện logo hãng nếu chưa chạy ở bước 2
        if (!$preferBrand) {
            $matchedBrand = th_match_brand_logo($haystackAscii, $brandMap);
            if ($matchedBrand !== null) {
                return ['type' => 'img', 'src' => $matchedBrand, 'is_brand' => true, 'icon_html' => $fallbackIcon];
            }
        }

        // 5b. Icon tĩnh nhóm PC / Máy in chung nếu không có logo hãng riêng
        foreach (th_mobile_broad_icon_map() as $pattern => $iconUrl) {
            if (!$isPcScope && strpos((string) $iconUrl, '/Icon/pc/') !== false) {
                continue;
            }
            if (preg_match('/' . $pattern . '/iu', $haystackAscii)) {
                $validUrl = th_normalize_brand_img_url($iconUrl);
                if ($validUrl !== null) {
                    return ['type' => 'img', 'src' => $validUrl, 'is_brand' => false, 'icon_html' => $fallbackIcon];
                }
            }
        }

        // 6. Tái sử dụng ảnh sản phẩm thật theo category_id hoặc slug parameter (tránh gắn nhầm lên link chính sách/khoảng giá)
        $isNonProductLink = (bool) preg_match('/(?:trieu|tra-gop|chinh-sach|bao-hanh|doanh-nghiep|back-to-school|gioi-thieu|lien-he|tin-tuc)/i', $haystackAscii);
        if (!$isNonProductLink) {
            $sampleMap = th_category_sample_thumb_map();
            $catKey = !empty($item->id) ? ('cat:' . (int) $item->id) : '';
            if ($catKey !== '' && !empty($sampleMap[$catKey])) {
                $pool = $sampleMap[$catKey];
                $pick = $pool[abs(crc32((string) ($item->id . $rawSlug))) % count($pool)];
                return ['type' => 'img', 'src' => $pick, 'is_brand' => false, 'icon_html' => $fallbackIcon];
            }

            // Trích slug parameter từ query (?nhu-cau=gaming) hoặc cuối slug (/man-hinh-may-tinh-cong -> cong)
            $paramCandidates = [];
            if (strpos($rawSlug, '=') !== false) {
                $parts = explode('=', $rawSlug);
                $paramCandidates[] = trim(end($parts));
            }
            $pathOnly = strtok($rawSlug, '?');
            $trimmedPath = trim((string) $pathOnly, '/');
            if ($trimmedPath !== '') {
                $paramCandidates[] = $trimmedPath;
                if ($rootCategory && !empty($rootCategory->slug)) {
                    $rootPrefix = trim(strtolower((string) $rootCategory->slug), '/') . '-';
                    if (strpos($trimmedPath, $rootPrefix) === 0) {
                        $paramCandidates[] = substr($trimmedPath, strlen($rootPrefix));
                    }
                }
            }
            foreach ($paramCandidates as $cand) {
                if ($cand !== '' && !empty($sampleMap['param:' . $cand])) {
                    $pool = $sampleMap['param:' . $cand];
                    $pick = $pool[abs(crc32((string) ($item->id . $rawSlug))) % count($pool)];
                    return ['type' => 'img', 'src' => $pick, 'is_brand' => false, 'icon_html' => $fallbackIcon];
                }
            }
        }

        return ['type' => 'icon', 'src' => null, 'is_brand' => false, 'icon_html' => $fallbackIcon];
    }
}

if (!function_exists('th_brand_chip_logo')) {
    /**
     * Resolve local brand logo URL safely for category/brand filter chips
     * (prefers verified /templates/laptopre/assets/images/brand-logos/*.png before /upload/).
     */
    function th_brand_chip_logo($brand, $allBrands = null)
    {
        if (!$brand) {
            return null;
        }
        $registry = th_brand_logo_registry($allBrands);
        $candidates = [
            strtolower(trim((string) ($brand->slug ?? ''))),
            strtolower(trim((string) ($brand->slug_value ?? ''))),
            strtolower(trim((string) ($brand->name ?? ''))),
            strtolower(trim((string) ($brand->value ?? ''))),
        ];
        // 1. Ưu tiên tuyệt đối ảnh chuẩn trong brand-logos/ trước (tránh bị slug dài như lg-gram, microsoft-surface trỏ nhầm sang /upload/)
        foreach ($candidates as $k) {
            if ($k === '') continue;
            if (!empty($registry[$k]) && strpos($registry[$k], '/brand-logos/') !== false) {
                return $registry[$k];
            }
            $stripped = preg_replace('/^(?:laptop|man-hinh|phu-kien|pc|hang|ram|ssd|usb|o-cung|may-in)-/', '', $k);
            if ($stripped !== '' && !empty($registry[$stripped]) && strpos($registry[$stripped], '/brand-logos/') !== false) {
                return $registry[$stripped];
            }
        }
        if (function_exists('th_match_brand_logo')) {
            $cleanHaystack = strtolower(trim(str_replace(['-', '_', '/', '(', ')'], ' ', \Illuminate\Support\Str::ascii(implode(' ', $candidates)))));
            $matchedBrandLogo = th_match_brand_logo($cleanHaystack, $registry);
            if ($matchedBrandLogo && strpos($matchedBrandLogo, '/brand-logos/') !== false) {
                return $matchedBrandLogo;
            }
        }
        // 2. Fallback sang /upload/ nếu brand-logos/ chưa có logo
        foreach ($candidates as $k) {
            if ($k !== '') {
                if (!empty($registry[$k])) {
                    return $registry[$k];
                }
                $stripped = preg_replace('/^(?:laptop|man-hinh|phu-kien|pc|hang)-/', '', $k);
                if ($stripped !== '' && !empty($registry[$stripped])) {
                    return $registry[$stripped];
                }
            }
        }
        $rawImg = $brand->image_logo ?? ($brand->icon ?? '');
        return th_normalize_brand_img_url($rawImg);
    }
}
