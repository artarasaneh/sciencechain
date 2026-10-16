@php
    // برای type=page-content، `content` دقیقاً همون قرارداد
    // `header_pattern_select`ی «سربرگ ‹ الگوی دلخواه» است: یا رشته‌ی
    // 'default' (چیزی انتخاب نشده) یا 'page:{id}'.
    $pc = json_decode($widget->content ?? '{}', true) ?: [];
    $pageValue = $pc['page'] ?? 'default';
    $page = null;
    if (str_starts_with($pageValue, 'page:')) {
        $page = \App\Models\Page::find((int) substr($pageValue, 5));
    }

    $pbcClasses = ['site-footer__widget', 'footer-page-content'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="page-content">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($page)
            @if(is_null($page->config))
                {{-- برگه‌ی متنی ساده — دقیقاً همون رندر بدون‌escape که
                     frontend/page/show.blade.php هم برای همین ستون
                     استفاده می‌کنه. --}}
                <div class="pbc-page-content-body">{!! $page->content !!}</div>
            @endif
            {{-- ⚠️ برگه‌ی ساخته‌شده با آرت‌منتور (`config` غیرخالی):
                 رندر واقعی محتوای builder این‌جا پیاده نشده — دقیقاً
                 همون محدودیت مستندشده‌ی «سربرگ ‹ الگوی دلخواه»
                 («رندر کردن واقعیِ محتوای اون صفحه‌ی آرت‌منتور... یک
                 کار جدا و بزرگ‌تره»). فعلاً برای این حالت چیزی رندر
                 نمی‌شه، نه یک خروجی جعلی. --}}
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
