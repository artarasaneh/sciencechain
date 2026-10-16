@php
    // برای type=cart، `content` فقط شامل hideWhenEmpty است. محتوای واقعی
    // سبد خرید از همون سرویس/مارک‌آپِ از قبل تست‌شده‌ی «سبد خرید کشویی»
    // نوار سربرگ/پاورقی استفاده می‌کنه (App\Support\BarMiniCart::inner —
    // آیتم‌ها + جمع + دکمه‌های «مشاهده سبد خرید»/«تسویه حساب»، یا پیام
    // «سبد خرید شما خالی است» وقتی واقعاً خالیه) — نه یک رندرر موازی/تکراری.
    $crc = json_decode($widget->content ?? '{}', true) ?: [];
    $hideWhenEmpty = (bool) ($crc['hideWhenEmpty'] ?? false);

    $cartCount = 0;
    if (function_exists('module_active') && module_active('shop')) {
        try {
            $cartCount = app(\Modules\Shop\Services\CartService::class)->getCart()->items->count();
        } catch (\Throwable $e) {
            $cartCount = 0;
        }
    }

    $shouldRender = ! ($hideWhenEmpty && $cartCount === 0);

    $pbcClasses = ['site-footer__widget', 'footer-cart'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
@if($shouldRender)
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="cart">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div class="pbc-widget-cart" data-widget-content>
        {!! \App\Support\BarMiniCart::inner() !!}
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@endif
