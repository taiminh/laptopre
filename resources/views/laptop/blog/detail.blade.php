@extends('templates.laptop.master')
@section('content')
    <main class="main-content blog-page-wrapper">
        <div class="container p-0 blog-detail-page mb-5">
            <nav class="breadcrumb" aria-label="breadcrumb">
                <a href="{{ locale_url('/') }}">{{ ui('common.home', 'Trang chủ') }}</a>
                <span class="separator">›</span>
                <a href="{{ locale_url('/tin-tuc') }}">{{ ui('header.news', 'Tin công nghệ') }}</a>
                <span class="separator">›</span>
                <a class="unactive">{{ \Illuminate\Support\Str::limit($post->tr('title'), 65) }}</a>
            </nav>

            <div class="row blog-content-row mx-0 mt-2">
                <div class="col-lg-8 pl-0 pr-lg-3 pr-0 mb-4 mb-lg-0">
                    <div class="bg-white border-box-radius p-3 p-md-4 h-100 article-wrapper">
                        <div class="article-header mb-4 border-bottom pb-3">
                            <h1 class="article-title text-primary mb-2">{{ $post->tr('title') }}</h1>
                            <div class="article-meta text-muted">
                                <span><i class="far fa-clock"></i> {{ date('d/m/Y', strtotime($post->created_at)) }}</span>
                                <span class="mx-2">|</span>
                                <span><i class="far fa-folder-open"></i> {{ !empty($post->category) ? (method_exists($post->category, 'tr') ? $post->category->tr('name') : $post->category->name) : ui('pages.blog_promo_category', 'Tin Khuyến Mãi') }}</span>
                            </div>
                        </div>

                        <div class="article-content th-apple-prose">
                            {!! \App\Support\AppleProseNormalizer::render($post->tr('detail'), $post->tr('title')) !!}
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 pr-0 pl-lg-3 pl-0 blog-right-col">
                    <div class="bg-white border-box-radius p-3 blog-sidebar-scroll">
                        <div class="sidebar-widget">
                            <div class="section-heading mb-3">
                                <h3 class="heading-title text-danger">{{ ui('pages.blog_recent_updates', 'Tin mới cập nhật') }}</h3>
                            </div>

                            <div class="blog-list-vertical">
                                @foreach ($listPostNew as $postNew)
                                <a href="{{ locale_url(route('laptop.blog.detail', [$postNew->slug, $postNew->id], false)) }}" class="blog-list-item">
                                    <div class="blog-thumb-small">
                                        <img class="lazyload" loading="lazy" decoding="async" data-src="/upload/{{ $postNew->picture }}" alt="{{ $postNew->tr('title') }}">
                                    </div>
                                    <div class="blog-info">
                                        <h4 class="blog-title line-clamp-2">{{ $postNew->tr('title') }}</h4>
                                        <div class="feed-meta mt-1"><span class="date m-0"><i class="far fa-clock"></i> {{ date('d/m/Y', strtotime($postNew->created_at)) }}</span></div>
                                    </div>
                                </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@stop
@section('header')
    <title>{{ $post->tr('title') }}</title>
    <meta name="keywords" content="{{ $post->tr('title') }}" />
    <meta name="news_keywords" content="{{ $post->tr('title') }}" />
    <meta name="description" content="{{ trim(strip_tags($post->tr('description'))) }}"/>
    <meta property="og:title" content="{{ $post->tr('title') }}" />
    <meta property="og:description" content="{{ trim(strip_tags($post->tr('description'))) }}" />
    <meta property="og:image" content="{{ url('/upload/' . $post->picture) }}" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="article" />
    <meta property="og:image:secure_url" content="/upload/{{ $post->picture }}" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="{{ $post->tr('title') }}" />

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