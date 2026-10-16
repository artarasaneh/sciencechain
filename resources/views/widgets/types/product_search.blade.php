@php
    // برای type=product_search، `content` فقط شامل عنوان است — دقیقاً مثل
    // ویجت «جستجو» (type=search)، فقط به‌جای جستجوی پست‌ها روی جستجوی واقعی
    // محصولات می‌زنه: همون route('shop.index', ['q' => ...]) که
    // Modules\Shop\Http\Controllers\Front\ShopController از قبل پشتیبانی
    // می‌کنه (جستجو در title/short_description/sku، با مرتب‌سازی relevance
    // — ر.ک. ShopController::index()). کلاس‌ها عیناً همون
    // .widget-search__*ی ویجت «جستجو»، نه مارک‌آپ جدید.
    $pbcClasses = ['site-footer__widget', 'footer-product-search'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product_search">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <form action="{{ route('shop.index') }}" method="GET" class="widget-search__form" data-widget-content>
        <input class="widget-search__input" type="search" name="q"
               value="{{ request('q') }}" placeholder="جستجوی محصول...">
        <button type="submit" class="widget-search__button">
            <svg width="20" height="20">
                <path d="M19.2,17.8c0,0-0.2,0.5-0.5,0.8c-0.4,0.4-0.9,0.6-0.9,0.6s-0.9,0.7-2.8-1.6c-1.1-1.4-2.2-2.8-3.1-3.9C10.9,14.5,9.5,15,8,15
c-3.9,0-7-3.1-7-7s3.1-7,7-7s7,3.1,7,7c0,1.5-0.5,2.9-1.3,4c1.1,0.8,2.5,2,4,3.1C20,16.8,19.2,17.8,19.2,17.8z M8,3C5.2,3,3,5.2,3,8
c0,2.8,2.2,5,5,5c2.8,0,5-2.2,5-5C13,5.2,10.8,3,8,3z" />
            </svg>
        </button>
        <div class="widget-search__field"></div>
    </form>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
