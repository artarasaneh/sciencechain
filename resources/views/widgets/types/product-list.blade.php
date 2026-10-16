@php
    // برای type=product-list، content همون الگوی content-JSON است؛
    // فهرست واقعی از App\Support\WidgetProductsList (RULES.md ۴.۵، بدون
    // رندرر موازی و بدون معیار جعلی).
    $plc = json_decode($widget->content ?? '{}', true) ?: [];
    $products = \App\Support\WidgetProductsList::build([
        'count'      => $plc['count'] ?? 5,
        'display'    => $plc['display'] ?? 'all',
        'sortBy'     => $plc['sortBy'] ?? 'date',
        'order'      => $plc['order'] ?? 'desc',
        'hideFree'   => (bool) ($plc['hideFree'] ?? false),
        'showHidden' => (bool) ($plc['showHidden'] ?? false),
    ]);

    $pbcClasses = ['site-footer__widget', 'footer-product-list'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="product-list">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($products->isNotEmpty())
        {{-- مارک‌آپ/کلاس‌های ردیف محصول (تصویر+عنوان+قیمت) عیناً همون
             «سبد خرید کشویی» (bsc-mc-*، از قبل در layouts/app.blade.php
             تعریف شده، نه کلاس جدید) — برای یکدستی بصری با تم. --}}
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
