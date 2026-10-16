@php
    // برای type=custom-menu-list، `content` دقیقاً همون الگوی type=about/
    // ads/hours/fancy-list است — یک رشته‌ی JSON که فیلدهای ساختاریافته‌ی
    // این نوع (آیکون پیشفرض، ستون‌ها، ۲ سوییچ سطح-ویجت، آرایه‌ی آیتم‌ها)
    // رو نگه می‌داره.
    $cml = json_decode($widget->content ?? '{}', true) ?: [];
    $defaultIcon = $cml['defaultIcon'] ?? '';
    $columns = $cml['columns'] ?? '1';
    $mobileTwoColProducts = (bool) ($cml['mobileTwoColProducts'] ?? false);
    $newTab = (bool) ($cml['newTab'] ?? false);
    $items = $cml['items'] ?? [];

    $pbcClasses = ['site-footer__widget', 'footer-custom-menu-list'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
    if ($mobileTwoColProducts) $pbcClasses[] = 'pbc-cml-mobile-2col-products';

    $listClasses = ['pbc-cml-list'];
    if ($columns !== '1') $listClasses[] = 'pbc-cml-cols-' . $columns;

    // «آیکون‌ها» تنها هدف طرحِ این ویجت (subKey مشترک با «درباره ما»/
    // «لیست شیک»، چون کلید ذخیره‌سازی واقعی همیشه با id ویجت ترکیب
    // می‌شه، تداخلی نیست).
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $iconsCss = ! empty($styles['icons'])
        ? bs_global_style_css($styles['icons'], '[data-widget-id="' . $widget->id . '"] .pbc-cml-icon i')
        : '';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="custom-menu-list">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if(! empty($items))
            <ul class="{{ implode(' ', $listClasses) }}">
                @foreach($items as $item)
                    @php
                        $icon = $item['icon'] ?? '';
                        $icon = $icon !== '' ? $icon : $defaultIcon;
                        $link = $item['link'] ?? '';
                        $tag = $link !== '' ? 'a' : 'div';
                    @endphp
                    <li class="pbc-cml-item">
                        <{{ $tag }} class="pbc-cml-link"
                            @if($link !== '') href="{{ $link }}" @if($newTab) target="_blank" rel="noopener" @endif @endif>
                            @if($icon !== '')
                                <span class="pbc-cml-icon"><i class="{{ $icon }}"></i></span>
                            @endif
                            @if(! empty($item['title']))
                                <span class="pbc-cml-title">{{ $item['title'] }}</span>
                            @endif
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
@if($iconsCss)
    <style>{!! $iconsCss !!}</style>
@endif
