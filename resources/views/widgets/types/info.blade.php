@php
    // برای type=info هیچ فیلد محتوایی‌ای جز عنوان نیست (طبق عکس ۱۴۸ مرجع
    // کاربر) — یک ابزارک کاملاً تیتر-محور، بدون content JSON.
    $pbcClasses = ['site-footer__widget', 'footer-info'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="info">
    <h5 class="footer-contacts__title pbc-widget-title" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</h5>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
