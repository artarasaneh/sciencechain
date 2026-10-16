@php
    // برای type=about، `content` دقیقاً همون الگوی type=social است — یک
    // رشته‌ی JSON که کل فیلدهای ساختاریافته‌ی این نوع رو نگه می‌داره،
    // نه یک محتوای متنی ساده مثل text/html.
    $about = json_decode($widget->content ?? '{}', true) ?: [];
    $location = $about['location'] ?? 'right';
    $logo = $about['logo'] ?? '';
    $logoSize = $about['logoSize']['value'] ?? null;
    $contentText = $about['content'] ?? '';
    $buttonText = $about['buttonText'] ?? '';
    $buttonLink = $about['buttonLink'] ?? '';
    $icons = $about['icons'] ?? [];
    $inlineTitle = (bool) ($about['inlineTitle'] ?? false);

    $pbcClasses = ['site-footer__widget', 'footer-about'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    $align = ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end'][$location] ?? 'flex-end';
    $textAlign = $location === 'center' ? 'center' : ($location === 'left' ? 'left' : 'right');

    // طبق تصریح مستقیم کاربر: «آیکون‌ها» روی خودِ گلیف آیکون هر آیتم اثر
    // می‌ذاره، «عنوان اجتماعی» روی متن عنوانِ کنار هر آیکون (وقتی
    // inlineTitle فعاله). «آیکون‌های داخلی» فعلاً همچنان selector:null
    // می‌مونه — با اینکه کاربر توضیح داد «آیکون‌هایی که داخل این ویجت
    // استفاده می‌شن و کاری به آیکون‌های اصلی ندارن»، هیچ عنصر آیکونیِ
    // دیگه‌ای (غیر از همین ریپیتر) توی این ویجت وجود نداره؛ به‌جای
    // حدسِ سومِ احتمالاً غلط، صادقانه به‌عنوان امور ناتمام گزارش می‌شه.
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $logoCss = ! empty($styles['logo'])
        ? bs_global_style_css($styles['logo'], '[data-widget-id="' . $widget->id . '"] .pbc-about-logo img')
        : '';
    $contentCss = ! empty($styles['content'])
        ? bs_global_style_css($styles['content'], '[data-widget-id="' . $widget->id . '"] .pbc-about-content')
        : '';
    $buttonCss = ! empty($styles['button'])
        ? bs_global_style_css($styles['button'], '[data-widget-id="' . $widget->id . '"] .pbc-about-button')
        : '';
    $iconsCss = ! empty($styles['icons'])
        ? bs_global_style_css($styles['icons'], '[data-widget-id="' . $widget->id . '"] .pbc-about-icon-item i')
        : '';
    $socialTitleCss = ! empty($styles['socialTitle'])
        ? bs_global_style_css($styles['socialTitle'], '[data-widget-id="' . $widget->id . '"] .pbc-about-icon-title')
        : '';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="about"
     style="display:flex;flex-direction:column;align-items:{{ $align }};text-align:{{ $textAlign }}">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    @if($logo)
        <div class="pbc-about-logo" style="margin-bottom:10px">
            <img src="{{ $logo }}" alt="{{ $widget->title }}" @if($logoSize) style="width:{{ $logoSize }}px" @endif>
        </div>
    @endif

    <div data-widget-content>
        @if($contentText)
            <p class="pbc-about-content">{{ $contentText }}</p>
        @endif

        @if($buttonText)
            <a href="{{ $buttonLink ?: '#' }}" class="pbc-about-button">{{ $buttonText }}</a>
        @endif

        @if(! empty($icons))
            <ul class="pbc-about-icons social-links__list">
                @foreach($icons as $ic)
                    <li class="social-links__item pbc-about-icon-item">
                        <a href="{{ $ic['link'] ?? '#' }}">
                            <i class="{{ $ic['icon'] ?? '' }}"></i>
                            @if($inlineTitle && ! empty($ic['title']))
                                <span class="pbc-about-icon-title">{{ $ic['title'] }}</span>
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
@if($logoCss)
    <style>{!! $logoCss !!}</style>
@endif
@if($contentCss)
    <style>{!! $contentCss !!}</style>
@endif
@if($buttonCss)
    <style>{!! $buttonCss !!}</style>
@endif
@if($iconsCss)
    <style>{!! $iconsCss !!}</style>
@endif
@if($socialTitleCss)
    <style>{!! $socialTitleCss !!}</style>
@endif
