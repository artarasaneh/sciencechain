@php
    // برای type=nav-menu، `content` دقیقاً همون الگوی content-JSON
    // «منوی دلخواه» است: `menu` ('' یا 'menu:{id}'). بدون فیلد طرح/
    // غیرفعال‌کردن استایل پیش‌فرض (این ابزارک طبق عکس ۱۵۵ اصلاً نداره)
    // — همیشه چیدمان عمودی با استایل پیش‌فرض.
    $nm = json_decode($widget->content ?? '{}', true) ?: [];
    $menuValue = $nm['menu'] ?? '';

    $menu = null;
    if (str_starts_with($menuValue, 'menu:')) {
        $menu = \App\Models\Menu::find((int) substr($menuValue, 5));
    }

    $pbcClasses = ['site-footer__widget', 'footer-nav-menu'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';

    // رندر بازگشتیِ درخت آیتم‌های واقعیِ همون فهرست — عیناً همون منطق
    // «منوی دلخواه» (custom-menu.blade.php)، نه یک رندرر موازی؛ کلاس‌ها
    // هم عیناً همون `.pbc-cm-*` (تا CSS موجود بدون استایل اضافه اعمال بشه).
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
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="nav-menu">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($menu && ! empty($menu->items))
            <nav class="pbc-cm-nav pbc-cm-vertical">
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
