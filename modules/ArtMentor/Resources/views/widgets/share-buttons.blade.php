{{--
    ویجت «دکمه‌های اشتراک‌گذاری» (share-buttons) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ ۲۰۲۶-۱۲-۰۹).
    منطق و فهرست شبکه‌ها: Modules\ArtMentor\Support\ShareButtons. CSS پایه: public/css/artmentor/share-buttons.css؛
    رفتار (پنجره‌ی اشتراک، کپی لینک، چاپ، اشتراک با گوشی): public/js/artmentor/share-buttons.js. پیش‌فرض‌ها: js/widgets/share-buttons.js

    ساختار: .pb-share (کلاس‌های پوسته/شکل/نمایش) > a|button.pb-share__btn > .pb-share__icon + .pb-share__label
    هر کنترل استایل پنل ⇒ یک متغیر CSS روی همان نمونه (#pb-sb-{id})، با @media واقعی برای تبلت/موبایل.
--}}
@include('artmentor::widgets._product-helpers')
@php

    $c  = is_array($content ?? null) ? $content : [];
    $st = is_array($c['sbStyle'] ?? null) ? $c['sbStyle'] : [];
    $uid = pbProductWid($widget ?? [], 'pb-sb-');
    $sel = '#' . $uid;

    $view  = in_array($c['view'] ?? '', \Modules\ArtMentor\Support\ShareButtons::VIEWS, true) ? $c['view'] : 'icon-text';
    if ($view === 'icon-text' && ($c['showLabel'] ?? true) === false) {
        $view = 'icon'; // «برچسب: مخفی» ⇒ فقط آیکون
    }
    $skin  = in_array($c['skin'] ?? '', \Modules\ArtMentor\Support\ShareButtons::SKINS, true) ? $c['skin'] : 'gradient';
    $shape = in_array($c['shape'] ?? '', \Modules\ArtMentor\Support\ShareButtons::SHAPES, true) ? $c['shape'] : 'square';

    $target = \Modules\ArtMentor\Support\ShareButtons::target($c, $loopRecord ?? null);
    $items = [];
    foreach ((array) ($c['items'] ?? []) as $it) {
        $net = is_array($it) ? (string) ($it['network'] ?? '') : '';
        if (! isset(\Modules\ArtMentor\Support\ShareButtons::NETWORKS[$net])) {
            continue;
        }
        $custom = trim((string) ($it['label'] ?? ''));
        $items[] = [
            'net'   => $net,
            'icon'  => \Modules\ArtMentor\Support\ShareButtons::NETWORKS[$net][1],
            'color' => \Modules\ArtMentor\Support\ShareButtons::NETWORKS[$net][2],
            'text'  => $custom !== '' ? $custom : \Modules\ArtMentor\Support\ShareButtons::label($net),
            'aria'  => $custom !== '' || in_array($net, \Modules\ArtMentor\Support\ShareButtons::ACTIONS, true) ? ($custom !== '' ? $custom : \Modules\ArtMentor\Support\ShareButtons::label($net)) : 'اشتراک‌گذاری در ' . \Modules\ArtMentor\Support\ShareButtons::label($net),
            'href'  => \Modules\ArtMentor\Support\ShareButtons::href($net, $target),
        ];
    }

    // ── قواعد هر نمونه: [دسکتاپ، تبلت، موبایل] ──
    $bp = [[], [], []];
    // ستون‌ها: 0 = خودکار (کنار هم با عرض محتوا)، ۱ تا ۶ = شبکه‌ی هم‌عرض؛ '' در تبلت/موبایل = ارث
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
        $col = (string) ($c['columns' . $sfx] ?? ($i === 0 ? '0' : ''));
        if ($col === '' || ! ctype_digit($col)) {
            continue;
        }
        $n = min(6, (int) $col);
        $bp[$i][] = [$sel, $n === 0 ? ['display:flex'] : ['display:grid', 'grid-template-columns:repeat(' . $n . ',minmax(0,1fr))']];
    }
    // تراز (فقط در حالت خودکار معنا دارد): کشیده ⇒ دکمه‌ها ردیف را پر می‌کنند
    foreach (pbProductAlign($c) as $i => $al) {
        if ($al === '') {
            continue;
        }
        $bp[$i][] = [$sel, ['justify-content:' . ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'stretch'][$al]]];
        $bp[$i][] = [$sel . ' .pb-share__btn', ['flex:' . ($al === 'justify' ? '1 1 auto' : '0 1 auto')]];
    }
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, 'column-gap:%s', $st, 'columnGap');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, 'row-gap:%s', $st, 'rowGap');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-share-icon:%s', $st, 'iconSize');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-share-h:%s', $st, 'buttonHeight');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-share-pad:%s', $st, 'textPadding');
    \Modules\ArtMentor\Support\NestedWidgets::sizeRule($bp, $sel, '--pb-share-bw:%s', $st, 'borderWidth');
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
        $scale = $st['buttonSize' . $sfx] ?? null;
        if (is_numeric($scale) && (float) $scale > 0) {
            $bp[$i][] = [$sel, ['--pb-share-fs:' . round(14 * min(3, (float) $scale), 2) . 'px']];
        }
    }
    if (($st['colorSource'] ?? 'official') === 'custom') {
        $vars = [];
        foreach (['primaryColor' => '--sb-p', 'secondaryColor' => '--sb-s', 'primaryColorHover' => '--sb-ph', 'secondaryColorHover' => '--sb-sh'] as $k => $var) {
            if ($v = pbProductColor($st[$k] ?? null)) {
                $vars[] = $var . ':' . $v;
            }
        }
        if ($vars) {
            $bp[0][] = [$sel . ' .pb-share__btn', $vars];
        }
    }
    pbProductTypoRules($bp, $sel . ' .pb-share__label', $st['typography'] ?? null);
@endphp
{!! \Modules\ArtMentor\Support\ShareButtons::assets() !!}
{!! pbProductStyle($bp) !!}
<div class="pb-share pb-share--skin-{{ $skin }} pb-share--shape-{{ $shape }} pb-share--view-{{ $view }}" id="{{ $uid }}" data-pb-share-url="{{ $target['url'] }}" data-pb-share-title="{{ $target['title'] }}">
@foreach ($items as $it)
    @if ($it['href'] !== null)
    <a class="pb-share__btn pb-share__btn--{{ $it['net'] }}" href="{{ $it['href'] }}" target="_blank" rel="noopener noreferrer nofollow" data-pb-share="{{ $it['net'] }}" aria-label="{{ $it['aria'] }}" title="{{ $it['text'] }}" style="--pb-share-brand:{{ $it['color'] }}">
    @else
    <button type="button" class="pb-share__btn pb-share__btn--{{ $it['net'] }}" data-pb-share="{{ $it['net'] }}" aria-label="{{ $it['aria'] }}" title="{{ $it['text'] }}" style="--pb-share-brand:{{ $it['color'] }}">
    @endif
        @if ($view !== 'text')<span class="pb-share__icon"><i class="{{ $it['icon'] }}" aria-hidden="true"></i></span>@endif
        @if ($view !== 'icon')<span class="pb-share__label">{{ $it['text'] }}</span>@endif
    {!! $it['href'] !== null ? '</a>' : '</button>' !!}
@endforeach
</div>
