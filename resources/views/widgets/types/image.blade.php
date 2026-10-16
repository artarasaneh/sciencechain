@php
    // برای type=image، `content` دقیقاً همون الگوی content-JSON است —
    // فقط یک فیلد (`image`، آدرس واقعیِ فایل آپلودشده با پیکر رسانه؛
    // RULES.md ۴.۵: بدون تصویر هیچی رندر نمی‌شه، نه placeholder جعلی).
    $ic = json_decode($widget->content ?? '{}', true) ?: [];
    $image = $ic['image'] ?? '';

    $pbcClasses = ['site-footer__widget', 'footer-image'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="image">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($image)
        <img src="{{ $image }}" alt="{{ $widget->title }}" class="pbc-widget-image" data-widget-content style="max-width:100%">
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
