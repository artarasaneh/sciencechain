<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" type="image/png" href="{{ theme_asset('images/favicon.png') }}">
    {{-- فونت فارسی --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;700&display=swap">
    {{-- CSS --}}
    <link rel="stylesheet" href="{{ theme_asset('vendor/bootstrap/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/owl-carousel/assets/owl.carousel.min.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/photoswipe/photoswipe.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/photoswipe/default-skin/default-skin.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('vendor/select2/css/select2.min.css') }}">
    {{-- RTL styles --}}
    <link rel="stylesheet" href="{{ theme_asset('css/style.rtl.css') }}">
    <link rel="stylesheet" href="{{ theme_asset('css/style.header-classic-variant-one.rtl.css') }}" media="(min-width: 1200px)">
    <link rel="stylesheet" href="{{ theme_asset('css/style.mobile-header-variant-one.rtl.css') }}" media="(max-width: 1199px)">
    {{-- FontAwesome --}}
    <link rel="stylesheet" href="{{ theme_asset('vendor/fontawesome/css/all.min.css') }}">
    @stack('styles')
</head>

<body>
    {{-- site --}}
    <div class="site">
        @include('partials.header')

        {{-- site__body --}}
        <div class="site__body">
            @yield('content')
        </div>
        {{-- site__body / end --}}

        @include('partials.footer')
    </div>
    {{-- site / end --}}

    @include('partials.scripts')

    @stack('scripts')
</body>

</html>
