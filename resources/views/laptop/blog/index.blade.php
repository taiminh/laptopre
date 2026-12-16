@extends('templates.laptop.master')
@section('content')
    <main class="main-content blog-page-wrapper">
        <div class="container p-0">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                @if(!empty($category))
                    <a href="{{ locale_url('/tin-tuc') }}">{{ ui('header.news', 'Tin công nghệ') }}</a>
                    <span class="separator">›</span>
                    <a class="unactive">{{ method_exists($category, 'tr') ? $category->tr('name') : $category->name }}</a>
                @else
                    <a class="unactive">{{ ui('header.news', 'Tin công nghệ') }}</a>
                @endif
            </nav>

            <div class="bg-white border-box-radius p-3 mb-4 mt-2">
                <div class="row mx-0">
                    @if(!empty($newPost))
                    <div class="col-lg-8 px-lg-2 px-0 mb-3 mb-lg-0">
                        <a href="{{ locale_url(route('laptop.blog.detail', [$newPost->slug, $newPost->id], false)) }}" class="hero-post-card hero-large">
                            <div class="post-thumb">
                                <img src="/upload/{{ $newPost->picture }}" alt="{{ $newPost->tr('title') }}" fetchpriority="high" decoding="sync">
                            </div>
                            <div class="post-overlay">
                                @if(!empty($newPost->category))
                                    <span class="post-cate">{{ method_exists($newPost->category, 'tr') ? $newPost->category->tr('name') : $newPost->category->name }}</span>
                                @endif
                                <h1 class="post-title line-clamp-3">{{ $newPost->tr('title') }}</h1>
                                <div class="post-meta">
                                    <span><i class="far fa-clock"></i> {{ date('d/m/Y', strtotime($newPost->created_at)) }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    @endif

                    <div class="col-lg-4 px-lg-2 px-0 d-flex flex-column justify-content-between">
                        @foreach ($listPostHot as $post)
                        <a href="{{ locale_url(route('laptop.blog.detail', [$post->slug, $post->id], false)) }}" class="hero-post-card hero-small {{ $loop->last ? 'mb-0' : 'mb-3' }}">
                            <div class="post-thumb">
                                <img class="lazyload" loading="lazy" decoding="async" data-src="/upload/{{ $post->picture }}" alt="{{ $post->tr('title') }}">
                            </div>
                            <div class="post-overlay">
                                <h2 class="post-title line-clamp-2">{{ $post->tr('title') }}</h2>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="row blog-content-row mx-0">
                <div class="col-lg-8 pl-0 pr-lg-3 pr-0 mb-4 mb-lg-0">
                    <div class="bg-white border-box-radius p-3">
                        <div class="section-heading mb-4">
                            <h3 class="heading-title">{{ ui('pages.blog_latest', 'Mới cập nhật') }}</h3>
                        </div>

                        <div class="main-news-feed">
                            @foreach ($listPost as $key => $post)
                            <div class="feed-item">
                                <a href="{{ locale_url(route('laptop.blog.detail', [$post->slug, $post->id], false)) }}" class="feed-thumb">
                                    <img class="lazyload" loading="lazy" decoding="async" data-src="/upload/{{ $post->picture }}" alt="{{ $post->tr('title') }}">
                                </a>
                                <div class="feed-content">
                                    @if(!empty($post->category))
                                        <span class="feed-cate text-primary">{{ method_exists($post->category, 'tr') ? $post->category->tr('name') : $post->category->name }}</span>
                                    @endif
                                    <h3 class="feed-title"><a href="{{ locale_url(route('laptop.blog.detail', [$post->slug, $post->id], false)) }}">{{ $post->tr('title') }}</a></h3>
                                    <p class="feed-excerpt line-clamp-2">{{ strip_tags($post->tr('description')) }}</p>
                                    <div class="feed-meta">
                                        <span class="author"><img src="/templates/laptopre/assets/images/user.png" alt="Thanh Hương Technology" loading="lazy">Thanh Hương</span>
                                        <span class="date"><i class="far fa-clock"></i> {{ date('d/m/Y', strtotime($post->created_at)) }}</span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <nav class="mt-4 mb-3 custom-laravel-pagination">
                            {{ $listPost->links() }}
                        </nav>
                    </div>
                </div>
                <div class="col-lg-4 pr-0 pl-lg-3 pl-0 blog-right-col">
                    <div class="bg-white border-box-radius p-3 blog-sidebar-scroll">
                        <div class="sidebar-widget mb-4">
                            <div class="section-heading mb-3">
                                <h3 class="heading-title">{{ ui('pages.blog_most_viewed', 'Xem nhiều nhất') }}</h3>
                            </div>
                            <ul class="trending-list">
                                @foreach ($listPostView as $key => $postView)
                                <li>
                                    <span class="trend-rank rank-{{ $key + 1 }}">{{ $key + 1 }}</span>
                                    <a href="{{ locale_url(route('laptop.blog.detail', [$postView->slug, $postView->id], false)) }}" class="trend-title line-clamp-2">
                                        {{ $postView->tr('title') }}
                                    </a>
                                </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="sidebar-widget">
                            <div class="section-heading mb-3">
                                <h3 class="heading-title text-danger">{{ ui('pages.blog_promo_careers', 'Khuyến mãi & Tuyển dụng') }}</h3>
                            </div>
                            @foreach ($listPostPromotion as $postPromotion)
                            <a href="{{ locale_url(route('laptop.blog.detail', [$postPromotion->slug, $postPromotion->id], false)) }}" class="promo-card mb-3">
                                <div class="promo-thumb">
                                    <img src="/upload/{{ $postPromotion->picture }}" alt="{{ $postPromotion->tr('title') }}" loading="lazy" decoding="async">
                                </div>
                                <div class="promo-info">
                                    <h4 class="promo-title line-clamp-2">{{ $postPromotion->tr('title') }}</h4>
                                </div>
                            </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@stop

@section('header')
    @php
        $blogPageTitle = !empty($category)
            ? ((method_exists($category, 'tr') ? $category->tr('name') : $category->name) . ' - Thanh Hương Technology')
            : (current_locale() === 'en' ? 'Tech News & Reviews - Thanh Huong Technology' : 'Tin công nghệ & Đánh giá Laptop - Thanh Hương Technology');
    @endphp
    <title>{{ $blogPageTitle }}</title>
    <meta name="description" content="{{ current_locale() === 'en' ? 'Latest laptop reviews, tech guides, promotions, and technology news from Thanh Huong Technology.' : 'Cập nhật tin tức công nghệ, đánh giá laptop, thủ thuật máy tính và ưu đãi mới nhất tại Thanh Hương Technology.' }}">
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/trangchu.css') }}">
    <link rel="stylesheet" href="{{ min_asset('css/blog.css') }}">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
            const wrapper = document.querySelector('.icon-sanpham .col-sm-12');
            const slider = document.querySelector('.icon-sanpham .col-sm-12 > div');
            
            if (!slider || !wrapper) return;

            // ========================================================
            // 1. TỰ ĐỘNG SINH 2 NÚT NEXT/BACK VÀ XỬ LÝ CLICK
            // ========================================================
            // Tạo nút Previous (Back)
            const prevBtn = document.createElement('button');
            prevBtn.className = 'icon-nav-btn icon-nav-prev';
            prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
            
            // Tạo nút Next
            const nextBtn = document.createElement('button');
            nextBtn.className = 'icon-nav-btn icon-nav-next';
            nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';

            // Đưa nút vào giao diện
            wrapper.appendChild(prevBtn);
            wrapper.appendChild(nextBtn);

            // Xử lý logic ẩn/hiện nút khi cuộn đến mép
            function toggleNavButtons() {
                const maxScrollLeft = slider.scrollWidth - slider.clientWidth;
                
                if (slider.scrollLeft <= 0) {
                    prevBtn.classList.add('is-hidden');
                } else {
                    prevBtn.classList.remove('is-hidden');
                }

                if (slider.scrollLeft >= maxScrollLeft - 5) { // Trừ hao 5px sai số
                    nextBtn.classList.add('is-hidden');
                } else {
                    nextBtn.classList.remove('is-hidden');
                }
            }

            // Sự kiện click chuyển slide (Mỗi lần cuộn bằng 2/3 bề ngang màn hình đang có)
            const scrollAmount = slider.clientWidth * 0.7;

            prevBtn.addEventListener('click', () => {
                slider.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
            });

            nextBtn.addEventListener('click', () => {
                slider.scrollBy({ left: scrollAmount, behavior: 'smooth' });
            });

            // Lắng nghe sự kiện cuộn để ẩn/hiện nút
            slider.addEventListener('scroll', toggleNavButtons);
            
            // Gọi lần đầu để check trạng thái nút
            toggleNavButtons();


            // ========================================================
            // 2. CHỨC NĂNG KÉO CHUỘT ĐỂ CUỘN NGANG (DRAG TO SCROLL)
            // ========================================================
            let isDown = false;
            let startX;
            let scrollLeft;
            let isDragging = false; 

            slider.addEventListener('mousedown', (e) => {
                isDown = true;
                isDragging = false;
                slider.classList.add('is-dragging');
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });

            slider.addEventListener('mouseleave', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
            });

            slider.addEventListener('mouseup', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
            });

            slider.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                
                const x = e.pageX - slider.offsetLeft;
                const walk = (x - startX); 
                
                if (Math.abs(walk) > 3) {
                    isDragging = true;
                }
                
                slider.scrollLeft = scrollLeft - (walk * 1.5); // Nhân 1.5 để kéo nhạy hơn
            });

            // Ngăn chặn click nhầm khi đang kéo
            const items = slider.querySelectorAll('.item');
            items.forEach(link => {
                link.addEventListener('click', (e) => {
                    if (isDragging) {
                        e.preventDefault(); 
                    }
                });
            });

        });
        
    </script>
@stop
@section('dynamic')
    <script>
     dataLayer.push({
        'event': 'view_other',
        'remarketing_data': {      
           'ecomm_pagetype': 'other'
        }
       });
    </script>
@endsection
