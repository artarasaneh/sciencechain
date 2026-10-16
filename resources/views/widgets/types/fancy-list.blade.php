@php
    // برای type=fancy-list، `content` دقیقاً همون الگوی type=about/ads/
    // hours است — یک رشته‌ی JSON که فیلدهای ساختاریافته‌ی این نوع (عنوان،
    // توضیحات، آیکون پیشفرض، شناور، آرایه‌ی آیتم‌ها) رو نگه می‌داره.
    $fl = json_decode($widget->content ?? '{}', true) ?: [];
    $description = $fl['description'] ?? '';
    $defaultIcon = $fl['defaultIcon'] ?? '';
    $hoverEffect = $fl['hoverEffect'] ?? 'none';
    $items = $fl['items'] ?? [];

    $pbcClasses = ['site-footer__widget', 'footer-fancy-list'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    // هر ۴ هدف طرح («کانتینر»ِ اختصاصیِ هر ردیف، «عنوان»، «زیرنویس»،
    // «آیکون‌ها») روی همون کلاس‌های واقعی مارک‌آپ زیر اثر می‌ذارن —
    // دقیقاً همون الگوی ساعات‌کاری، یک کلوژر مشترک برای جلوگیری از
    // تکرار.
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $styleCss = function (string $key, string $selectorSuffix) use ($styles, $widget) {
        if (empty($styles[$key])) return '';
        return bs_global_style_css($styles[$key], '[data-widget-id="' . $widget->id . '"] ' . $selectorSuffix);
    };
    $itemBoxCss = $styleCss('itemBox', '.pbc-fancy-list-item');
    $itemTitleCss = $styleCss('itemTitle', '.pbc-fancy-list-title');
    $itemSubtitleCss = $styleCss('itemSubtitle', '.pbc-fancy-list-subtitle');
    $iconsCss = $styleCss('icons', '.pbc-fancy-list-icon i');
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="fancy-list">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($description)
            <p class="pbc-fancy-list-description">{{ $description }}</p>
        @endif
        @if(! empty($items))
            <ul class="pbc-fancy-list">
                @foreach($items as $item)
                    @php
                        $icon = $item['icon'] ?? '';
                        $icon = $icon !== '' ? $icon : $defaultIcon;
                        $link = $item['link'] ?? '';
                        $tag = $link !== '' ? 'a' : 'div';
                    @endphp
                    <li class="pbc-fancy-list-item @if($hoverEffect !== 'none') pbc-fl-hover-{{ $hoverEffect }} @endif">
                        <{{ $tag }} class="pbc-fancy-list-link"
                            @if($link !== '') href="{{ $link }}" @if(! empty($item['linkNewTab'])) target="_blank" rel="noopener" @endif @endif>
                            @if($icon !== '')
                                <span class="pbc-fancy-list-icon"><i class="{{ $icon }}"></i></span>
                            @endif
                            <span class="pbc-fancy-list-text">
                                @if(! empty($item['title']))
                                    <span class="pbc-fancy-list-title">{{ $item['title'] }}</span>
                                @endif
                                @if(! empty($item['subtitle']))
                                    <span class="pbc-fancy-list-subtitle">{{ $item['subtitle'] }}</span>
                                @endif
                            </span>
                        </{{ $tag }}>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@if($itemBoxCss)
    <style>{!! $itemBoxCss !!}</style>
@endif
@if($itemTitleCss)
    <style>{!! $itemTitleCss !!}</style>
@endif
@if($itemSubtitleCss)
    <style>{!! $itemSubtitleCss !!}</style>
@endif
@if($iconsCss)
    <style>{!! $iconsCss !!}</style>
@endif
