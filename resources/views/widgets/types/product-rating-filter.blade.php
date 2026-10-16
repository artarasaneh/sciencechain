@php
    // برای type=product-rating-filter هیچ content-JSON ای نیست (طبق
    // عکس ۱۵۸ مرجع کاربر، عیناً «اطلاعات») — فقط عنوان + لینک‌های واقعی
    // از App\Support\WidgetProductRatingFilter (RULES.md ۴.۵: فقط
    // سطوحی که واقعاً محصول دارن).
    $tiers = \App\Support\WidgetProductRatingFilter::build();
    $hasShowRoute = \Illuminate\Support\Facades\Route::has('shop.index');
    $activeTier = $tiers->firstWhere('active', true);

    $pbcClasses = ['site-footer__widget', 'footer-product-rating-filter'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-rating-filter">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($tiers->isNotEmpty())
        {{-- مارک‌آپ/کلاس‌ها عیناً همون فهرست لینک «دسته‌های محصولات»
             (footer-links__*)؛ آیکون ستاره fa-solid/fa-regular fa-star
             عیناً همون قراردادِ از‌قبل‌موجودِ نمایش rating_avg توی تم
             bootstrap-classic (shop/show.blade.php). --}}
        <ul class="footer-links__list" data-widget-content>
            @foreach($tiers as $tier)
                <li class="footer-links__item">
                    <a href="{{ $tier['url'] }}" class="footer-links__link{{ $tier['active'] ? ' fw-bold text-primary' : '' }}">
                        @for($s = 1; $s <= 5; $s++)<i class="fa-{{ $s <= $tier['rating'] ? 'solid' : 'regular' }} fa-star"></i>@endfor
                        <span>و بالاتر ({{ $tier['count'] }})</span>
                    </a>
                </li>
            @endforeach
            @if($activeTier)
                <li class="footer-links__item">
                    <a href="{{ $hasShowRoute ? route('shop.index', request()->except('min_rating', 'page')) : '#' }}" class="footer-links__link">پاک کردن فیلتر امتیاز</a>
                </li>
            @endif
        </ul>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
