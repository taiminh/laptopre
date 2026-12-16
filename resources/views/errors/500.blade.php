@extends('templates.laptop.master')
@section('content')
    <div>
        <p class="text-center m-5">Đang cập nhật nội dung</p>
    </div>
@stop

@section('header')
    
    <title>Laptop rẻ - Laptop rẻ Đà Nẵng</title>
    <meta name="keywords" content="Laptop rẻ" />
    <meta name="news_keywords" content="Laptop rẻ" />
    <meta name="description" content="Laptop rẻ Đà Nẵng"/>
    <meta property="og:title" content="Laptop rẻ - Laptop rẻ Đà Nẵng" />
    <meta property="og:description" content="Laptop rẻ Đà Nẵng" />
    <meta property="og:image" content= "/templates/laptopre/assets/images/BannerHieuS.png" />
    <meta property="og:url" itemprop="url" content="{{ url()->current() }}">
    <meta property="og:type" content="website" />
    <meta itemprop="name" content="Laptop rẻ" />
    <meta itemprop="description" content="Laptop rẻ Đà Nẵng" />
    <meta itemprop="image" content= "" />
    <!-- Og Image -->
    <meta property="og:image:secure_url" content="/templates/laptopre/assets/images/BannerHieuS.png" />
    <meta property="og:image:type" content="image/png" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="627" />
    <meta property="og:image:alt" content="Laptop rẻ" />

    <link href='https://fonts.googleapis.com/css?family=Roboto' rel='stylesheet'>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="{{ min_asset('css/base.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.2/css/all.min.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/slick-carousel/1.6.0/slick.js"></script>
    <script>
        /*Script functionality*/
        $(document).ready(function() {

            //GLOBALS
            var nav_menu = $('.nav-menu');
            var nav_menu_wrap = $('.nav-menu-wrap');
            var nav_menu_background = $('.nav-menu-background');

            //toggle the active states
            function toggle_menu() {
                nav_menu_wrap.toggleClass('active');
                nav_menu_background.toggleClass('active');
            }

            //toggling activate state when interacting with elements
            $('.nav-menu-toggle, .nav-menu-background, .nav-menu .close').on('click', function() {
                toggle_menu();
            });

            //sets the height of the menu to be the same height as the body
            function set_menu_height() {
                var body_height = $('body').height();
                nav_menu.height(body_height);
            }
            set_menu_height();

            //if we change orientation or resize, reculate menu
            $(window).resize(function() {
                set_menu_height();
            })

            //INDENTING
            //go through the menu and add indenting 
            function add_menu_depth() {

                var menus = $('.menu');
                //set depth width to be 5% of the nav menu
                var pad_depth = (nav_menu.outerWidth() / 20);

                //if we have menus
                if (menus.length != 0) {
                    $.each(menus, function() {
                        var depth_count = $(this).parents('.menu').length + 1;
                        var child_elements = $(this).find('li > a');

                        $.each(child_elements, function() {
                            $(this).css('padding-left', depth_count * pad_depth);
                        });
                    })
                }
            }
            add_menu_depth();
        });

    </script>
@stop