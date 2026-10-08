{{--
    «سربرگ ‹ ثابت (ناوبری موبایل)» — نوار ثابت پایین صفحه‌ی موبایل (زیر lg).
    آینه‌ی JS: frontend/partials/_header_mobile_nav_preview.blade.php — هر دو باید هم‌زمان تغییر کنند.
    مقادیر: App\Support\HeaderMobileNav (طبق قانون ۴.۱۰ RULES.md). فهرست همه‌ی فایل‌های این بخش: بالای
    resources/views/admin/themes/bootstrap-customizer/header-mobile-nav.blade.php
--}}
@php
    $bsMnOn = \App\Support\HeaderMobileNav::enabled();
    $bsMnItems = \App\Support\HeaderMobileNav::items();
    $bsMnTitleMode = \App\Support\HeaderMobileNav::titleMode();
    $bsMnActiveShape = \App\Support\HeaderMobileNav::activeShape();
    $bsMnExpand = \App\Support\HeaderMobileNav::expandEnabled();
    $bsMnExpandIcon = \App\Support\HeaderMobileNav::expandIcon();
    $bsMnExpandPos = \App\Support\HeaderMobileNav::expandPosition();
    $bsMnExpandSize = \App\Support\HeaderMobileNav::expandSize();
    $bsMnInner = \App\Support\HeaderMobileNav::innerMenus();
    $bsMnPath = '/' . ltrim(request()->path(), '/');
@endphp
<nav id="bsMobNav" class="bs-mn d-lg-none {{ $bsMnActiveShape ? 'bs-mn-shape' : '' }}" @if(! $bsMnOn) hidden @endif>{!! \App\Support\MobileStickyNav::open() !!}
    @foreach($bsMnItems as $bsMnI => $bsMnIt)
        @if($bsMnExpand && $bsMnI + 1 === $bsMnExpandPos)
            <button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand><span class="bs-mn-icon bs-mn-expand-icon"><i class="{{ $bsMnExpandIcon }}" style="font-size:{{ $bsMnExpandSize }}px"></i></span></button>
        @endif
        @php
            $bsMnLink = trim((string) ($bsMnIt['link'] ?? ''));
            $bsMnLinkPath = '/' . ltrim((string) (parse_url($bsMnLink, PHP_URL_PATH) ?? ''), '/');
            $bsMnActive = $bsMnLink !== '' && rtrim($bsMnLinkPath, '/') === rtrim($bsMnPath, '/');
        @endphp
        <a href="{{ $bsMnLink !== '' ? $bsMnLink : '#' }}" @if(! empty($bsMnIt['newTab'])) target="_blank" rel="noopener" @endif class="bs-mn-link {{ $bsMnActive ? 'is-active' : '' }}">
            <span class="bs-mn-icon">@if(($bsMnIt['type'] ?? 'icon') === 'image' && ! empty($bsMnIt['image']))<img src="{{ $bsMnIt['image'] }}" alt="" style="height:1.4em">@else<i class="{{ $bsMnIt['icon'] ?? 'fa-solid fa-house' }}"></i>@endif</span>
            @if($bsMnTitleMode !== 'disabled' && trim((string) ($bsMnIt['title'] ?? '')) !== '')<span class="bs-mn-title bs-mn-{{ $bsMnTitleMode }}">{{ $bsMnIt['title'] }}</span>@endif
        </a>
    @endforeach
    @if($bsMnExpand && $bsMnExpandPos > count($bsMnItems))
        <button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand><span class="bs-mn-icon bs-mn-expand-icon"><i class="{{ $bsMnExpandIcon }}" style="font-size:{{ $bsMnExpandSize }}px"></i></span></button>
    @endif
    <div class="bs-mn-inner" hidden>{!! \App\Support\MobileStickyNav::innerOpen() !!}
        @foreach($bsMnInner as $bsMnInI)
            <a href="{{ ($bsMnInI['link'] ?? '') !== '' ? $bsMnInI['link'] : '#' }}">{{ $bsMnInI['title'] ?? '' }}</a>
        @endforeach
    {!! \App\Support\MobileStickyNav::close() !!}</div>
{!! \App\Support\MobileStickyNav::close() !!}</nav>
{{-- «سرعت و عملکرد ‹ ناوبری ثابت موبایل»: ساخت محتوای template (موبایل فوراً، دسکتاپ هرگز) --}}
@if($bsMnOn && \App\Support\MobileStickyNav::delayEnabled())
    @include('frontend.partials._mobile_nav_assets')
@endif
