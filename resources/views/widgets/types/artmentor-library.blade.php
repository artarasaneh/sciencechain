@php
    // type=artmentor-library — content-JSON: pattern ('' یا 'page:{id}')؛ رندر با همون موتور
    // مشترک همه‌ی دراپ‌داون‌های «الگوی دلخواه» (App\Support\PatternPage): برگه‌ی آرت‌منتوری
    // با CSS واکنشگرا + runtime، بدون رندرر موازی. RULES.md ۴.۵: «— منوی بازشو —» (هیچ الگویی)
    // یا برگه‌ی حذف‌شده/منتشرنشده ⇒ هیچ محتوایی.
    $aml = json_decode($widget->content ?? '{}', true) ?: [];
    $amlHtml = \App\Support\PatternPage::fromValue((string) ($aml['pattern'] ?? ''));

    $pbcClasses = ['site-footer__widget', 'footer-artmentor-library'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="artmentor-library">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($amlHtml !== '')
        <div data-widget-content>{!! $amlHtml !!}</div>
    @endif
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
