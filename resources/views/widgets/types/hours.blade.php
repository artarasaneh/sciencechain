@php
    // برای type=hours، `content` دقیقاً همون الگوی type=about/ads است —
    // یک رشته‌ی JSON که فیلدهای ساختاریافته‌ی این نوع (توضیحات + آرایه‌ی
    // آیتم‌های ساعات کاری) رو نگه می‌داره.
    $hours = json_decode($widget->content ?? '{}', true) ?: [];
    $description = $hours['description'] ?? '';
    $lineBetween = (bool) ($hours['lineBetween'] ?? false);
    $items = $hours['items'] ?? [];

    $pbcClasses = ['site-footer__widget', 'footer-hours'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    // هر ۷ هدف طرح («کانتینر»ِ اختصاصیِ هر ردیف، «خط»، «چپ»، «راست»،
    // «نشان»، «زیرنویس»، «آیکون») روی همون کلاس‌های واقعی مارک‌آپ زیر
    // اثر می‌ذارن — یک کلوژر مشترک برای جلوگیری از تکرار ۷باره‌ی همون
    // شرط+فراخوانی bs_global_style_css().
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $styleCss = function (string $key, string $selectorSuffix) use ($styles, $widget) {
        if (empty($styles[$key])) return '';
        return bs_global_style_css($styles[$key], '[data-widget-id="' . $widget->id . '"] ' . $selectorSuffix);
    };
    $itemBoxCss = $styleCss('itemBox', '.pbc-hours-item');
    $lineCss = $styleCss('line', '.pbc-hours-line');
    $leftCss = $styleCss('left', '.pbc-hours-left');
    $rightCss = $styleCss('right', '.pbc-hours-right');
    $badgeCss = $styleCss('badge', '.pbc-hours-badge');
    $subtitleCss = $styleCss('subtitle', '.pbc-hours-subtitle');
    $iconCss = $styleCss('icon', '.pbc-hours-icon');
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="hours">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($description)
            <p class="pbc-hours-description">{{ $description }}</p>
        @endif
        @if(! empty($items))
            <ul class="pbc-hours-list">
                @foreach($items as $i => $item)
                    <li class="pbc-hours-item">
                        @if(! empty($item['icon']))
                            <span class="pbc-hours-icon"><i class="{{ $item['icon'] }}"></i></span>
                        @endif
                        <span class="pbc-hours-left">{{ $item['left'] ?? '' }}</span>
                        <span class="pbc-hours-right">{{ $item['right'] ?? '' }}</span>
                        @if(! empty($item['badgeIcon']))
                            <span class="pbc-hours-badge"><i class="{{ $item['badgeIcon'] }}"></i></span>
                        @endif
                        @if(! empty($item['subtitleIcon']))
                            <span class="pbc-hours-subtitle"><i class="{{ $item['subtitleIcon'] }}"></i></span>
                        @endif
                    </li>
                    @if($lineBetween && $i < count($items) - 1)
                        <li class="pbc-hours-divider-item" aria-hidden="true"><span class="pbc-hours-line"></span></li>
                    @endif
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
@if($lineCss)
    <style>{!! $lineCss !!}</style>
@endif
@if($leftCss)
    <style>{!! $leftCss !!}</style>
@endif
@if($rightCss)
    <style>{!! $rightCss !!}</style>
@endif
@if($badgeCss)
    <style>{!! $badgeCss !!}</style>
@endif
@if($subtitleCss)
    <style>{!! $subtitleCss !!}</style>
@endif
@if($iconCss)
    <style>{!! $iconCss !!}</style>
@endif
