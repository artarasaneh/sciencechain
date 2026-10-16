@php
    // برای type=product-active-filters هیچ content-JSON ای نیست (طبق عکس
    // ۱۵۸ مرجع کاربر، عیناً «فیلتر محصولات بر اساس امتیاز») — فقط عنوان +
    // فهرست واقعی فیلترهای فعال از App\Support\WidgetActiveProductFilters
    // (RULES.md ۴.۵: بدون فیلتر فعال، هیچ‌چیز رندر نمی‌شه).
    $activeFilters = \App\Support\WidgetActiveProductFilters::build();

    $pbcClasses = ['site-footer__widget', 'footer-product-active-filters'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
@if($activeFilters->isNotEmpty())
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-active-filters">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    {{-- مارک‌آپ/کلاس‌ها عیناً همون فهرست لینک «فیلتر محصولات بر اساس
         امتیاز» (footer-links__*)؛ «×» قبل از هر آیتم عیناً قرارداد ویجت
         Active Product Filters ووکامرس (لینک = برداشتن همون فیلتر). --}}
    <ul class="footer-links__list" data-widget-content>
        @foreach($activeFilters as $filter)
            <li class="footer-links__item">
                <a href="{{ $filter['url'] }}" class="footer-links__link" rel="nofollow" title="حذف فیلتر">
                    <i class="fa-solid fa-xmark"></i>
                    <span>{{ $filter['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@endif
