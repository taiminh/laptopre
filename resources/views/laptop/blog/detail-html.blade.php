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
                <div class="col-lg-12 px-0 mb-4 mb-lg-0">
                    <div class="bg-white border-box-radius p-3 p-md-4 h-100 article-wrapper">
                        <h1 class="article-title text-primary mb-3" style="font-size: 24px; font-weight: 700; line-height: 1.35;">{{ $post->tr('title') }}</h1>
                        <div class="article-content th-apple-prose">
                            {!! \App\Support\AppleProseNormalizer::render($post->tr('detail'), $post->tr('title')) !!}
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