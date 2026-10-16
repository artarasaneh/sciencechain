@php
    // type=product-recent-reviews — content-JSON (فقط count، پیش‌فرض ۱۰ طبق عکس ۱۶۱)؛
    // فهرست واقعی از App\Support\WidgetRecentReviews (RULES.md ۴.۵: فقط نظرهای
    // تأییدشده روی محصول منتشرشده).
    $rrc = json_decode($widget->content ?? '{}', true) ?: [];
    $reviews = \App\Support\WidgetRecentReviews::build(['count' => $rrc['count'] ?? 10]);

    $pbcClasses = ['site-footer__widget', 'footer-product-recent-reviews'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-recent-reviews">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($reviews->isNotEmpty())
        {{-- ردیف عیناً «محصولات بر اساس لیست امتیاز» (bsc-mc-* + ستاره‌های کارت محصول
             فروشگاه)؛ به‌جای قیمت، «توسط {نویسنده}» عیناً ویجت ووکامرس. --}}
        <div class="bsc-mc-list" data-widget-content>
            @foreach($reviews as $review)
                <div class="bsc-mc-item d-flex align-items-center gap-2 py-2">
                    <img class="bsc-mc-img" src="{{ $review['image'] }}" alt="{{ $review['title'] }}">
                    <div class="bsc-mc-body">
                        <a class="bsc-mc-title d-block text-truncate text-decoration-none" href="{{ $review['url'] }}">{{ $review['title'] }}</a>
                        <div class="small" title="{{ $review['rating'] }}">
                            @for($s = 1; $s <= 5; $s++)<i class="fa-{{ $s <= $review['rating'] ? 'solid' : 'regular' }} fa-star"></i>@endfor
                        </div>
                        @if($review['author'])
                            <div class="small text-muted">توسط {{ $review['author'] }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
