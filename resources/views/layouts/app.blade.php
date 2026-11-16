<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- مُهر زمان امضاشده‌ی ضد اسپم برای فرم‌هایی که مارک‌آپشان در Blade نیست
         (خبرنامه، فرم‌های آرت‌منتور) و با JS ارسال می‌شوند — App\Support\SpamGuard --}}
    <meta name="spam-ts" content="{{ \App\Support\SpamGuard::timestamp() }}">
    <title>@yield('title', site_name())</title>
    @stack('head')
    <link rel="icon" type="image/png" href="{{ theme_asset('images/favicon.png') }}">
    {{-- Vazirmatn self-hosted از npm (resources/js/frontend.js) — CDN فونت ممنوع (قبلاً fonts.googleapis.com؛ رفع ۲۰۲۶-۱۰-۱۶) --}}
    <link rel="stylesheet" href="{{ theme_asset('vendor/bootstrap/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/owl-carousel/assets/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/photoswipe/photoswipe.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/photoswipe/default-skin/default-skin.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/style.rtl.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/theme-color-overrides.css') }}">
    @php
        // نگاشت کلید حالت هدر (classic-1..5، از پنل سفارشی‌سازی) به پسوند
        // واقعی فایل CSS همان واریانت — همه‌ی این ۵ فایل از قبل در قالب
        // موجودند (فقط تا امروز فقط variant-one هاردکد لود می‌شد).
        $headerCssWord = [
            'classic-1' => 'one', 'classic-2' => 'two', 'classic-3' => 'three',
            'classic-4' => 'four', 'classic-5' => 'five',
        ][\App\Models\Setting::get('theme_header_variant', 'classic-1')] ?? 'one';
    @endphp
    <link rel="stylesheet" href="{{ theme_asset('css/style.header-classic-variant-' . $headerCssWord . '.rtl.css') }}" media="(min-width: 1200px)">
    <link rel="stylesheet" href="{{ theme_asset('css/theme-color-overrides-header-' . $headerCssWord . '.css') }}" media="(min-width: 1200px)">
    <link rel="stylesheet" href="{{ theme_asset('css/style.mobile-header-variant-one.rtl.css') }}" media="(max-width: 1199px)">
    <link rel="stylesheet" href="{{ theme_asset('css/theme-color-overrides-mobile-header.css') }}" media="(max-width: 1199px)">
    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])
    @php
        // رنگ اصلی/دوم قابل‌تنظیم از پنل «سفارشی‌سازی قالب» (admin/themes/customize)
        // — نسخه‌ی روشن/تیره‌ترشان با همان نسبتی محاسبه می‌شود که در طراحی
        // اصلی تم بین #e52727/#cb1818 و #333333/#4d4d4d وجود داشت.
        $tcPrimary   = \App\Models\Setting::get('theme_primary_color', '#e52727');
        $tcSecondary = \App\Models\Setting::get('theme_secondary_color', '#333333');
        $tcPrimaryDark    = \App\Support\ThemeColor::darken($tcPrimary);
        $tcSecondaryLight = \App\Support\ThemeColor::lighten($tcSecondary);
    @endphp
    <style>
        :root {
            --tc-primary: {{ $tcPrimary }};
            --tc-primary-dark: {{ $tcPrimaryDark }};
            --tc-secondary: {{ $tcSecondary }};
            --tc-secondary-light: {{ $tcSecondaryLight }};
        }
        body { font-family: 'Vazirmatn', sans-serif; }
        @yield('extra-styles')
    </style>
    @stack('styles')
</head>
<body>
<div class="site">

    <x-theme.header />

    {{-- محتوای صفحه --}}
    <div class="site__body">
        @yield('content')
    </div>

    @include('frontend.partials._footer')
{{-- _footer بسته‌شدن </div><!-- site/end --> + مودال‌ها + JS + </body></html> را انجام می‌دهد --}}
