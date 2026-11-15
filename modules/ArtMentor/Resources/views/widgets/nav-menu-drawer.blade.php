{{--
    ویجت «منوی ناوبری» ‹ حالت موبایل «کشوی کناری» (۲۰۲۶-۱۱-۰۸، تصمیم کاربر) — قانون ۴.۷، فایل مستقل.
    ورودی‌ها: $uid، $items (آیتم‌های منو)، $isActiveUrl (closure)، $content. از case 'nav-menu' در
    _render_functions.blade.php به‌جای پنل کشویی زیر سربرگ رندر می‌شود؛ باز/بسته‌شدن در اسکریپت همان case.
    CSS: .pb-nm-drawer در partials/widget-runtime/effects-css.blade.php
--}}
@php
    $c = $content ?? [];
    $side = ($c['drawerSide'] ?? 'right') === 'left' ? 'left' : 'right';
    $renderItems = function (array $list, int $depth = 0) use (&$renderItems, $isActiveUrl): string {
        $out = '';
        foreach ($list as $it) {
            if (array_key_exists('is_active', $it) && ! $it['is_active']) continue;
            $url = (string) ($it['url'] ?? '#');
            $on = $isActiveUrl($url);
            $kids = array_values(array_filter((array) ($it['children'] ?? []), 'is_array'));
            $out .= '<li><a class="pb-nm-drawer__link' . ($on ? ' is-active' : '') . '" href="' . e($url) . '"'
                . (($it['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '') . ($on ? ' aria-current="page"' : '') . '>'
                . e((string) ($it['label'] ?? '')) . '</a>'
                . ($kids ? '<ul class="pb-nm-drawer__sub">' . $renderItems($kids, $depth + 1) . '</ul>' : '') . '</li>';
        }
        return $out;
    };
@endphp
<div class="pb-nm-drawer pb-nm-drawer--{{ $side }}" id="{{ $uid }}_drawer" aria-hidden="true"
     style="--pb-dr-bg:{{ $c['drawerBg'] ?? '#160a04' }};--pb-dr-accent:{{ $c['drawerAccent'] ?? '#ff6a00' }};--pb-dr-link:{{ $c['drawerLinkColor'] ?? 'rgba(255,255,255,.82)' }}">
    <div class="pb-nm-drawer__backdrop" data-nm-close></div>
    <aside class="pb-nm-drawer__panel" role="dialog" aria-modal="true" aria-label="منو" tabindex="-1">
        <div class="pb-nm-drawer__head">
            @if (($c['drawerLogo'] ?? '') !== '' || ($c['drawerLogo2'] ?? '') !== '')
                <a class="pb-nm-drawer__brand" href="{{ $c['drawerLogoLink'] ?? '/' }}" aria-label="خانه">
                    {{-- ۲۰۲۶-۱۱-۱۵: ابعاد صریح — این لوگو در هر ۱۰۰۶ صفحه‌ی سایت بود و تنها
                         تصویر بدون width/height باقی‌مانده پس از رفع دور قبل (خزش کامل تأیید کرد). --}}
                    @if (($c['drawerLogo'] ?? '') !== '')<img class="pb-nm-drawer__mark" src="{{ $c['drawerLogo'] }}"{!! \App\Support\ImageAttrs::dimensions($c['drawerLogo']) !!} alt="">@endif
                    @if (($c['drawerLogo2'] ?? '') !== '')<img class="pb-nm-drawer__word" src="{{ $c['drawerLogo2'] }}" alt="">@endif
                </a>
            @else
                <span></span>
            @endif
            <button type="button" class="pb-nm-drawer__close" data-nm-close aria-label="بستن منو">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            </button>
        </div>
        <ul class="pb-nm-drawer__list">{!! $renderItems((array) $items) !!}</ul>
        @if (($c['drawerCtaText'] ?? '') !== '')
            <a class="pb-nm-drawer__cta" href="{{ $c['drawerCtaUrl'] ?? '#' }}">
                <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6.5h16v11H4z M4.5 7l7.5 6 7.5-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></svg>
                <span>{{ $c['drawerCtaText'] }}</span>
            </a>
        @endif
    </aside>
</div>
