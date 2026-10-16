@php
    // type=product-top-rated — content-JSON (فقط count، پیش‌فرض ۵ طبق عکس ۱۶۰)؛
    // فهرست واقعی از App\Support\WidgetTopRatedProducts (RULES.md ۴.۵: فقط
    // محصولات دارای نظر تأییدشده).
    $trc = json_decode($widget->content ?? '{}', true) ?: [];
    $products = \App\Support\WidgetTopRatedProducts::build(['count' => $trc['count'] ?? 5]);

    $pbcClasses = ['site-footer__widget', 'footer-product-top-rated'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-top-rated">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($products->isNotEmpty())
        {{-- ردیف محصول عیناً «فهرست محصولات»/«اخیراً مشاهده‌شده» (bsc-mc-*)؛ ستاره‌ها
             عیناً مارک‌آپ امتیاز کارت محصول صفحه‌ی فروشگاه (fa-solid/fa-regular fa-star، بدون رنگ اختصاصی). --}}
        <div class="bsc-mc-list" data-widget-content>
            @foreach($products as $product)
                <div class="bsc-mc-item d-flex align-items-center gap-2 py-2">
                    <img class="bsc-mc-img" src="{{ $product['image'] }}" alt="{{ $product['title'] }}">
                    <div class="bsc-mc-body">
                        <a class="bsc-mc-title d-block text-truncate text-decoration-none" href="{{ $product['url'] }}">{{ $product['title'] }}</a>
                        <div class="small" title="{{ number_format($product['rating'], 1) }}">
                            @for($s = 1; $s <= 5; $s++)<i class="fa-{{ $s <= round($product['rating']) ? 'solid' : 'regular' }} fa-star"></i>@endfor
                        </div>
                        <div class="bsc-mc-price small text-muted">{{ $product['price'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
