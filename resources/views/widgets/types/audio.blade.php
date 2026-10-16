@php
    // برای type=audio، `content` دقیقاً همون الگوی content-JSON است —
    // فقط یک فیلد (`audio`، آدرس واقعیِ فایل آپلودشده با پیکر رسانه؛
    // RULES.md ۴.۵: بدون فایل صوتی هیچی رندر نمی‌شه، نه placeholder جعلی).
    $ac = json_decode($widget->content ?? '{}', true) ?: [];
    $audio = $ac['audio'] ?? '';

    $pbcClasses = ['site-footer__widget', 'footer-audio'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="audio">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($audio)
        <audio src="{{ $audio }}" controls class="pbc-widget-audio" data-widget-content style="width:100%"></audio>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
