@php
    $rawPath = trim((string) request()->path(), '/');
    $cleanPath = preg_replace('#^(en|vi)(/|$)#i', '', $rawPath);
    $cleanPath = trim((string) $cleanPath, '/');

    $isBuildPc = ($cleanPath === 'dai-tiec-build-pc');
    $isParts   = (strpos($cleanPath, 'linh-kien-') === 0);
    $isPrinter = (strpos($cleanPath, 'thiet-bi-van-phong-may-in') === 0);
    $isMonitor = (strpos($cleanPath, 'man-hinh') === 0);
    $isPc      = ($cleanPath === 'may-ban' || strpos($cleanPath, 'may-ban-') === 0);
    $isLaptop  = !$isParts && ($cleanPath === 'laptop' || strpos($cleanPath, 'laptop-') === 0);
@endphp
<div class="quick-category-nav border-box-radius">
    <ul class="q-cat-list">
        <li>
            <a href="{{ locale_url('/laptop-moi') }}" class="q-cat-item {{ $isLaptop ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-laptop"></i></span>
                <span class="q-text">Laptop</span>
            </a>
        </li>

        <li class="q-separator"></li>

        <li>
            <a href="{{ locale_url('/may-ban') }}" class="q-cat-item {{ $isPc ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-desktop"></i></span>
                <span class="q-text">PC</span>
            </a>
        </li>

        <li class="q-separator"></li>

        <li>
            <a href="{{ locale_url('/man-hinh-may-tinh') }}" class="q-cat-item {{ $isMonitor ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-tv"></i></span>
                <span class="q-text">{{ ui('home.cat_monitors', 'Màn hình') }}</span>
            </a>
        </li>

        <li class="q-separator"></li>

        <li>
            <a href="{{ locale_url('/linh-kien-laptop') }}" class="q-cat-item {{ $isParts ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-microchip"></i></span>
                <span class="q-text">{{ ui('home.cat_computer_parts', 'Linh kiện máy tính') }}</span>
            </a>
        </li>

        <li class="q-separator"></li>

        <li>
            <a href="{{ locale_url('/thiet-bi-van-phong-may-in') }}" class="q-cat-item {{ $isPrinter ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-print"></i></span>
                <span class="q-text">{{ ui('home.cat_printers', 'Máy in') }}</span>
            </a>
        </li>

        <li class="q-separator"></li>

        <li>
            <a href="{{ locale_url('/dai-tiec-build-pc') }}" class="q-cat-item {{ $isBuildPc ? 'active' : '' }}">
                <span class="q-icon"><i class="fas fa-tools"></i></span>
                <span class="q-text">Build PC</span>
            </a>
        </li>
    </ul>
</div>
