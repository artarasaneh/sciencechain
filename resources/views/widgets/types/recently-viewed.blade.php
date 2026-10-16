@php
    // برای type=recently-viewed، content همون الگوی content-JSON است
    // (فقط count)؛ فهرست واقعی از App\Support\WidgetRecentlyViewed —
    // عیناً همون سازوکار واقعیِ «اخیراً مشاهده‌شده»ی صفحه‌ی تک‌محصول،
    // بدون ردیاب موازی (RULES.md ۴.۵).
    $rvc = json_decode($widget->content ?? '{}', true) ?: [];
    $products = \App\Support\WidgetRecentlyViewed::build([
        'count' => $rvc['count'] ?? 10,
    ]);

    $pbcClasses = ['site-footer__widget', 'footer-recently-viewed'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="recently-viewed">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($products->isNotEmpty())
        {{-- مارک‌آپ/کلاس‌های ردیف محصول عیناً همون «سبد خرید کشویی»/
             «فهرست محصولات» (bsc-mc-*، از قبل در layouts/app.blade.php
             تعریف شده، نه کلاس جدید). --}}
        <div class="bsc-mc-list" data-widget-content>
            @foreach($products as $product)
                <div class="bsc-mc-item d-flex align-items-center gap-2 py-2">
                    <img class="bsc-mc-img" src="{{ $product['image'] }}" alt="{{ $product['title'] }}">
                    <div class="bsc-mc-body">
                        <a class="bsc-mc-title d-block text-truncate text-decoration-none" href="{{ $product['url'] }}">{{ $product['title'] }}</a>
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
