@php
    // برای type=custom-menu، `content` دقیقاً همون الگوی content-JSON
    // است: `menu` ('' یا 'menu:{id}')، `disableDefaultStyles`، `layout`.
    $cm = json_decode($widget->content ?? '{}', true) ?: [];
    $menuValue = $cm['menu'] ?? '';
    $disableDefaultStyles = (bool) ($cm['disableDefaultStyles'] ?? false);
    $layout = $cm['layout'] ?? 'vertical';

    $menu = null;
    if (str_starts_with($menuValue, 'menu:')) {
        $menu = \App\Models\Menu::find((int) substr($menuValue, 5));
    }

    $pbcClasses = ['site-footer__widget', 'footer-custom-menu'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    $navClasses = ['pbc-cm-nav', 'pbc-cm-' . ($layout === 'horizontal' ? 'horizontal' : 'vertical')];
    if ($disableDefaultStyles) $navClasses[] = 'pbc-cm-plain';

    // «لینک‌ها» تنها هدف طرحیِ این ویجت که واقعاً یک المان معادل داره
    // (خودِ `<a>` هر آیتم)؛ «آیکون‌ها» چون هیچ عنصر آیکونی توی درخت
    // واقعیِ منو وجود نداره، فعلاً فقط ذخیره می‌شه، بدون CSS واقعی —
    // دقیقاً همون الگوی «آیکون‌های داخلی»ی «درباره ما».
    $settings = $widget->settings ?? [];
    $styles = $settings['stylesByTarget'] ?? [];
    $linksCss = ! empty($styles['menuLinks'])
        ? bs_global_style_css($styles['menuLinks'], '[data-widget-id="' . $widget->id . '"] .pbc-cm-link')
        : '';

    // رندر بازگشتیِ درخت آیتم‌های واقعیِ همون فهرست — دقیقاً همون شکل
    // داده‌ای که «فهرست‌ها» (bootstrap-customizer.js، menusBuildNodeElement)
    // تولید/ذخیره می‌کنه: {label, url, target, is_active, children}.
    $renderMenuItems = function (array $items) use (&$renderMenuItems) {
        $html = '';
        foreach ($items as $item) {
            if (($item['is_active'] ?? true) === false) continue;
            $children = $item['children'] ?? [];
            $html .= '<li class="pbc-cm-item">';
            $html .= '<a href="' . e($item['url'] ?? '#') . '" class="pbc-cm-link"'
                . (($item['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>'
                . e($item['label'] ?? '') . '</a>';
            if (! empty($children)) {
                $html .= '<ul class="pbc-cm-submenu">' . $renderMenuItems($children) . '</ul>';
            }
            $html .= '</li>';
        }
        return $html;
    };
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="custom-menu">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($menu && ! empty($menu->items))
            <nav class="{{ implode(' ', $navClasses) }}">
                <ul class="pbc-cm-list">
                    {!! $renderMenuItems($menu->items) !!}
                </ul>
            </nav>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
@if($linksCss)
    <style>{!! $linksCss !!}</style>
@endif
