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
    // 🐛 «منوی بزرگ‌شونده» بدون هیچ «منوی داخلی» ⇒ دکمه‌ای که فقط یک کادر خالی باز می‌کرد؛ حالا تا مورد نداره رندر نمی‌شه (۲۰۲۶-۱۰-۱۶)
    $bsMnExpandOn = $bsMnExpand && $bsMnInner !== [];
    $bsMnExpandBtn = '<button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand aria-label="منو" aria-expanded="false" aria-controls="bsMobNavInner"><span class="bs-mn-icon bs-mn-expand-icon"><i class="' . e($bsMnExpandIcon) . '" style="font-size:' . $bsMnExpandSize . 'px"></i></span></button>';
@endphp
<nav id="bsMobNav" class="bs-mn d-lg-none {{ $bsMnActiveShape ? 'bs-mn-shape' : '' }}" @if(! $bsMnOn) hidden @endif>{!! \App\Support\MobileStickyNav::open() !!}
    @foreach($bsMnItems as $bsMnI => $bsMnIt)
        @if($bsMnExpandOn && $bsMnI + 1 === $bsMnExpandPos)
            {!! $bsMnExpandBtn !!}
        @endif
        @php
            $bsMnLink = trim((string) ($bsMnIt['link'] ?? ''));
            $bsMnLinkPath = '/' . ltrim((string) (parse_url($bsMnLink, PHP_URL_PATH) ?? ''), '/');
            $bsMnActive = $bsMnLink !== '' && rtrim($bsMnLinkPath, '/') === rtrim($bsMnPath, '/');
            $bsMnTitle = trim((string) ($bsMnIt['title'] ?? ''));
        @endphp
        {{-- 🐛 لینک فقط‌آیکون (عنوان آیتم‌ها: غیرفعال) نام دسترس‌پذیر نداشت ⇒ aria-label از «عنوان» (۲۰۲۶-۱۰-۱۶) --}}
        {{-- 🐛 آیتم بی‌لینک: بدون href (رفتاری نداره) — مثل «شبکه‌های اجتماعی» (تصمیم کاربر)؛ قبلاً href="#" صفحه رو بالا می‌برد --}}
        <a @if($bsMnLink !== '') href="{{ $bsMnLink }}" @endif @if($bsMnLink !== '' && ! empty($bsMnIt['newTab'])) target="_blank" rel="noopener" @endif @if($bsMnTitleMode === 'disabled' && $bsMnTitle !== '') aria-label="{{ $bsMnTitle }}" @endif class="bs-mn-link {{ $bsMnActive ? 'is-active' : '' }}">
            <span class="bs-mn-icon">@if(($bsMnIt['type'] ?? 'icon') === 'image' && ! empty($bsMnIt['image']))<img src="{{ $bsMnIt['image'] }}" alt="" style="height:1.4em">@else<i class="{{ $bsMnIt['icon'] ?? 'fa-solid fa-house' }}"></i>@endif</span>
            @if($bsMnTitleMode !== 'disabled' && trim((string) ($bsMnIt['title'] ?? '')) !== '')<span class="bs-mn-title bs-mn-{{ $bsMnTitleMode }}">{{ $bsMnIt['title'] }}</span>@endif
        </a>
    @endforeach
    @if($bsMnExpandOn && $bsMnExpandPos > count($bsMnItems))
        {!! $bsMnExpandBtn !!}
    @endif
    <div class="bs-mn-inner" id="bsMobNavInner" hidden>{!! \App\Support\MobileStickyNav::innerOpen() !!}
        @foreach($bsMnInner as $bsMnInI)
            <a @if(trim((string) ($bsMnInI['link'] ?? '')) !== '') href="{{ trim((string) $bsMnInI['link']) }}" @endif>{{ $bsMnInI['title'] ?? '' }}</a>
        @endforeach
    {!! \App\Support\MobileStickyNav::close() !!}</div>
{!! \App\Support\MobileStickyNav::close() !!}</nav>
{{-- «سرعت و عملکرد ‹ ناوبری ثابت موبایل»: ساخت محتوای template (موبایل فوراً، دسکتاپ هرگز) --}}
@if($bsMnOn && \App\Support\MobileStickyNav::delayEnabled())
    @include('frontend.partials._mobile_nav_assets')
@endif
