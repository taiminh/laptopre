<?php

/**
 * Bản đồ Icon cho Megamenu kiểu Thế Giới Di Động & Ngành hàng Header.
 * Chủ shop có thể thay đổi đường dẫn ảnh (/templates/..., /upload/...)
 * hoặc class icon FontAwesome ('fas fa-...') cho từng slug danh mục tại đây.
 */
return [
    // Ngành hàng cấp 1 trên thanh Header
    'industries' => [
        'laptop-moi'         => ['fa' => 'fas fa-laptop',         'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/laptop-moi.webp'],
        'laptop-cu'          => ['fa' => 'fas fa-tags',           'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/laptop-cu.webp'],
        'may-ban'            => ['fa' => 'fas fa-desktop',        'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/pc-may-ban.webp'],
        'man-hinh-may-tinh'  => ['fa' => 'fas fa-tv',             'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/man-hinh.webp'],
        'linh-kien-pc'       => ['fa' => 'fas fa-microchip',      'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/linh-kien-pc.webp'],
        'linh-kien-laptop'   => ['fa' => 'fas fa-memory',         'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/linh-kien-laptop.webp'],
        'phu-kien'           => ['fa' => 'fas fa-headphones-alt', 'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/phu-kien.webp'],
        'thiet-bi-van-phong' => ['fa' => 'fas fa-print',          'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/thiet-bi-van-phong.webp'],
        'thiet-bi-mang'      => ['fa' => 'fas fa-wifi',           'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/thiet-bi-mang.webp'],
        'phan-mem'           => ['fa' => 'fas fa-shield-alt',     'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/phan-mem.webp'],
        'khuyen-mai'         => ['fa' => 'fas fa-bolt',           'img' => '', 'mobile_img' => '/templates/laptopre/assets/images/featured-real/laptop-moi-nhap-khau.webp'],
    ],

    // Ghi đè icon/ảnh riêng cho bất kỳ mục con nào trong Megamenu (key = slug danh mục)
    // Ví dụ: 'laptop-asus' => '/templates/laptopre/assets/images/icons/asus.webp',
    'overrides' => [
        'laptop-asus'               => '',
        'laptop-dell'               => '',
        'laptop-hp'                 => '',
        'laptop-lenovo'             => '',
        'laptop-acer'               => '',
        'laptop-macbook'            => '',
        'laptop-msi'                => '',
        'laptop-gigabyte'           => '',
        'laptop-gaming'             => '',
        'laptop-workstation'        => '',
        'laptop-business'           => '',
        'laptop-van-phong'          => '',
    ],

    // Icon mặc định theo nhóm ngành khi chưa có ảnh riêng
    'group_fallbacks' => [
        'laptop-moi'         => 'fas fa-laptop',
        'may-ban'            => 'fas fa-desktop',
        'man-hinh-may-tinh'  => 'fas fa-tv',
        'linh-kien-pc'       => 'fas fa-microchip',
        'linh-kien-laptop'   => 'fas fa-memory',
        'phu-kien'           => 'fas fa-headphones-alt',
        'thiet-bi-van-phong' => 'fas fa-print',
        'thiet-bi-mang'      => 'fas fa-wifi',
        'phan-mem'           => 'fas fa-shield-alt',
        'may-tinh-bang'      => 'fas fa-tablet-alt',
    ],
];
