@php
    // برای type=search، `content` فقط شامل عنوان است — دقیقاً مثل ویجت
    // Search خودِ وردپرس (هیچ تنظیمی جز عنوان نداره). فرم جستجوی واقعی:
    // همون route('search') + پارامتر q که سیستم جستجوی واقعی سایت
    // (App\Http\Controllers\Front\SearchController) از قبل پشتیبانی
    // می‌کنه؛ کلاس‌ها عیناً همون‌هایی که سایدبار وبلاگ
    // (resources/views/frontend/posts/index.blade.php) استفاده می‌کنه،
    // نه مارک‌آپ جدید — تا CSS تِم موجود بدون نیاز به استایل اضافه اعمال بشه.
    $pbcClasses = ['site-footer__widget', 'footer-search'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="search">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <form action="{{ route('search') }}" method="GET" class="widget-search__form" data-widget-content>
        <input class="widget-search__input" type="search" name="q"
               value="{{ request('q') }}" placeholder="جستجو...">
        <button type="submit" class="widget-search__button">
            <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.5 1a7.5 7.5 0 0 1 5.96 12.05l4.25 4.24-1.42 1.42-4.24-4.25A7.5 7.5 0 1 1 8.5 1zm0 2a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z"/></svg>
        </button>
        <div class="widget-search__field"></div>
    </form>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
