@php
    // برای type=social، `content` دقیقاً همون الگوی type=about/ads/hours
    // است — یک رشته‌ی JSON. نسخه‌ی قدیمی این نوع یک آرایه‌ی خامِ
    // {url,label,icon} بود؛ هیچ ویجت واقعی از این نوع وجود نداشت، پس
    // این تغییرِ شکل بدون نیاز به migration دیتای قدیمی امن بود.
    $social = json_decode($widget->content ?? '{}', true) ?: [];
    $icons = collect($social['icons'] ?? [])->filter(fn ($i) => ! empty($i['link'] ?? null))->values();
    $location = $social['location'] ?? 'right';
    $inlineTitle = (bool) ($social['inlineTitle'] ?? false);

    $pbcClasses = ['site-footer__widget', 'footer-social'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    $align = ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$location] ?? 'flex-end';

    // ۴ هدف طرح: «کانتینر» (این ویجت، نه جعبه‌ی بیرونیِ سراسری) روی
    // خودِ لیست آیکون‌ها اثر می‌ذاره؛ «آیکون‌های داخلی» طبق همون تصمیم
    // مستندشده برای «درباره ما» فعلاً selector:null می‌مونه — هیچ
    // عنصر آیکونیِ دیگه‌ای (غیر از همین ریپیتر) توی این ویجت نیست که
    // این توضیح رو بشه بهش نگاشت کرد؛ به‌جای حدس، صادقانه گزارش می‌شه.
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $styleCss = function (string $key, ?string $selectorSuffix) use ($styles, $widget) {
        if (empty($styles[$key]) || $selectorSuffix === null) return '';
        return bs_global_style_css($styles[$key], '[data-widget-id="' . $widget->id . '"] ' . $selectorSuffix);
    };
    $innerContainerCss = $styleCss('innerContainer', '.pbc-social-inner');
    $iconsCss = $styleCss('icons', '.pbc-social-icon');
    $innerIconsCss = $styleCss('innerIcons', null);
    $inlineTitleCss = $styleCss('inlineTitle', '.pbc-social-icon-title');
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="social"
     style="display:flex;flex-direction:column;align-items:{{ $align }}">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div class="pbc-social-inner" data-widget-content>
        @if($icons->isNotEmpty())
            <ul class="pbc-social-list">
                @foreach($icons as $item)
                    <li class="pbc-social-item">
                        <a href="{{ $item['link'] }}" @if(! empty($item['linkNewTab'])) target="_blank" rel="noopener" @endif class="pbc-social-link">
                            @if(! empty($item['icon']))
                                <i class="pbc-social-icon {{ $item['icon'] }}"></i>
                            @endif
                            @if($inlineTitle && ! empty($item['title']))
                                <span class="pbc-social-icon-title">{{ $item['title'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@if($innerContainerCss)
    <style>{!! $innerContainerCss !!}</style>
@endif
@if($iconsCss)
    <style>{!! $iconsCss !!}</style>
@endif
@if($innerIconsCss)
    <style>{!! $innerIconsCss !!}</style>
@endif
@if($inlineTitleCss)
    <style>{!! $inlineTitleCss !!}</style>
@endif
