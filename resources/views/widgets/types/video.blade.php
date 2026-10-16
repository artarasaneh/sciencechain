@php
    // برای type=video، `content` دقیقاً همون الگوی content-JSON است —
    // فقط یک فیلد (`video`، آدرس واقعیِ فایل آپلودشده با پیکر رسانه؛
    // RULES.md ۴.۵: بدون فایل ویدیویی هیچی رندر نمی‌شه، نه placeholder جعلی).
    $vc = json_decode($widget->content ?? '{}', true) ?: [];
    $video = $vc['video'] ?? '';

    $pbcClasses = ['site-footer__widget', 'footer-video'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="video">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($video)
        <video src="{{ $video }}" controls class="pbc-widget-video" data-widget-content style="width:100%"></video>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
