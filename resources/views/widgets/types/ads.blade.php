@php
    // برای type=ads، `content` دقیقاً همون الگوی type=about/social است —
    // یک رشته‌ی JSON که فیلدهای ساختاریافته‌ی این نوع (لوگو/لینک/تبلیغات
    // دلخواه) رو نگه می‌داره.
    $ads = json_decode($widget->content ?? '{}', true) ?: [];
    $logo = $ads['logo'] ?? '';
    $link = $ads['link'] ?? '';
    $adsContent = $ads['adsContent'] ?? '';

    $pbcClasses = ['site-footer__widget', 'footer-ads'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    {{-- «لینک» روی کل بلوک تبلیغ (لوگو+محتوای دلخواه) اثر می‌ذاره —
         تفسیر منطقی از یک فیلد لینک عمومی برای یک ویجت بنر تبلیغاتی،
         نه یک حدس کورکورانه. وقتی لینکی تنظیم نشده، خودِ لینک غیرفعاله
         (کلیک‌پذیر نیست) تا رفتار جعلی به کاربر نشون داده نشه. --}}
    <a href="{{ $link ?: '#' }}" class="pbc-ads-body" data-widget-ads-link
       @if(! $link) style="pointer-events:none;cursor:default;display:block" @else style="display:block" @endif>
        <img src="{{ $logo }}" alt="{{ $widget->title }}" class="pbc-ads-logo" data-widget-ads-logo
             style="max-width:100%@if(! $logo);display:none @endif">
        <div class="pbc-ads-content" data-widget-ads-content @if(! $adsContent) style="display:none" @endif>{!! $adsContent !!}</div>
    </a>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
