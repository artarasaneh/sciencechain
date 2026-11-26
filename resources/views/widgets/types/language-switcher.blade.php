@php
    // ویجت «سوییچر زبان» — فقط وقتی ماژول چندزبانگی فعال و بیش از یک زبان ساخته شده باشد.
    // خودِ لیست زبان‌ها و لینک‌هایش در `translation::switcher` ساخته می‌شود (منبع واحد، همان
    // پارشالی که کامپوننت <x-language-switcher /> هم از آن استفاده می‌کند).
    // content (اختیاری، از /admin/widgets): مقدار `dropdown` ⇒ حالت کشویی، وگرنه ردیفی.
    $pbcClasses = ['site-footer__widget', 'footer-language-switcher'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
    $lswStyle = trim((string) ($widget->content ?? '')) === 'dropdown' ? 'dropdown' : 'inline';
@endphp
@if(module_active('translation') && view()->exists('translation::switcher'))
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="language-switcher">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @include('translation::switcher', ['style' => $lswStyle])
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@endif
