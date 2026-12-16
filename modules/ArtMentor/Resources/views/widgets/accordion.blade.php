{{--
    ویجت «آکاردئون» (accordion) — نسخه‌ی تودرتو (۲۰۲۶-۱۲-۰۸)، رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷).
    هر آیتم یک کانتینر واقعی ($widget['children'][i]) با همان renderContainer() سایت؛ عنوان: nestedItem.title.

    مارک‌آپ بومی <details>/<summary>: بدون JS هم باز/بسته می‌شود، صفحه‌کلید (Enter/Space) و صفحه‌خوان
    (expanded/collapsed) را خودِ مرورگر می‌دهد. runtime (public/js/artmentor/nested.js) فقط انیمیشن ارتفاع،
    «حداکثر آیتم باز = یک» و کلیدهای بالا/پایین/Home/End بین عنوان‌ها را اضافه می‌کند.
    «اسکیمای سؤالات متداول»: JSON-LD از نوع FAQPage با متن ساده‌ی همان پنل‌های رندرشده.
--}}
@php
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c     = is_array($content ?? null) ? $content : [];
    $as    = is_array($c['accStyle'] ?? null) ? $c['accStyle'] : [];
    $panes = array_values(array_filter($widget['children'] ?? [], fn ($p) => is_array($p) && ($p['type'] ?? 'container') !== 'widget'));
    $wid   = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid   = 'pb-nacc-' . $wid;
    $sel   = '#' . $uid;

    $firstOpen = ($c['defaultState'] ?? 'first') !== 'collapsed';
    $maxOne    = ($c['maxExpanded'] ?? 'one') !== 'multiple';
    $duration  = max(0, min(3000, (int) ($c['duration'] ?? 400)));
    $titleTag  = preg_match('/^(h[1-6]|div|span|p)$/', (string) ($c['titleTag'] ?? '')) ? $c['titleTag'] : 'div';
    // داخل <summary> فقط متن درون‌خطی یا تیتر مجاز است ⇒ div/p به‌صورت span (بلوکی با CSS) نوشته می‌شوند
    $titleTagOut = in_array($titleTag, ['div', 'p'], true) ? 'span' : $titleTag;
    $iconOpen  = NW::icon($c['iconOpen'] ?? 'fa-solid fa-minus', 'pb-nacc__icon-opened');
    $iconClose = NW::icon($c['iconClosed'] ?? 'fa-solid fa-plus', 'pb-nacc__icon-closed');
    $iconPos   = ($c['iconPosition'] ?? 'end') === 'start' ? 'start' : 'end';
    $faq       = !empty($c['faqSchema']);

    $gap    = NW::size($as['itemGap'] ?? null);
    $joined = $gap === null || (float) $gap <= 0;
    $col    = fn ($k, $d = null) => NW::color($as[$k] ?? $d);

    // ── CSS اختصاصی همین نمونه (فیلدهای اندازه‌ای ریسپانسیو: key / key_tablet / key_mobile) ──
    $bp = [[], [], []];
    $itemS = $sel . ' > .pb-nacc__item';
    $headS = $itemS . ' > .pb-nacc__header';
    $panS  = $itemS . ' > .pb-nacc__panel';
    $bw = NW::size($as['borderWidth'] ?? ['value' => 1, 'unit' => 'px']);
    $hasBorder = $bw !== null && (float) $bw > 0;
    $bColor = $col('borderColor', '#e5e7eb') ?? '#e5e7eb';
    $radiusDefault = ['top' => 8, 'right' => 8, 'bottom' => 8, 'left' => 8, 'unit' => 'px'];
    // «پیوسته» (فاصله‌ی آیتم‌ها صفر): یک قاب دور همه و خط جداکننده بین آیتم‌ها — ظاهر آکاردئون قدیمی.
    // «جدا»: هر آیتم قاب و انحنای خودش را دارد.
    if ($joined) {
        $wrap = ['overflow:hidden'];
        if ($hasBorder) $wrap[] = 'border:' . $bw . ' solid ' . $bColor;
        $bp[0][] = [$sel, $wrap];
        NW::boxRule($bp, $sel, 'border-radius:%s', $as, 'radius', $radiusDefault);
        if ($hasBorder) $bp[0][] = [$itemS . ' + .pb-nacc__item', ['border-top:' . $bw . ' solid ' . $bColor]];
    } else {
        $bp[0][] = [$sel, ['gap:' . $gap]];
        $item = ['overflow:hidden'];
        if ($hasBorder) $item[] = 'border:' . $bw . ' solid ' . $bColor;
        $bp[0][] = [$itemS, $item];
        NW::boxRule($bp, $itemS, 'border-radius:%s', $as, 'radius', $radiusDefault);
    }
    if ($hasBorder && ($v = $col('borderColorActive'))) {
        $bp[0][] = $joined
            ? [$itemS . '[open] + .pb-nacc__item', ['border-top-color:' . $v]]
            : [$itemS . '[open]', ['border-color:' . $v]];
    }

    $head = [];
    if ($v = $col('headerBg', '#f8fafc')) $head[] = 'background-color:' . $v;
    if ($v = $col('headerColor', '#1e293b')) $head[] = 'color:' . $v;
    [$typoD, $typoT, $typoM] = NW::typography($as['titleTypography'] ?? ['fontSize' => ['value' => 14, 'unit' => 'px'], 'fontWeight' => 600]);
    $bp[0][] = [$headS, array_merge($head, $typoD)];
    if ($typoT) $bp[1][] = [$headS, $typoT];
    if ($typoM) $bp[2][] = [$headS, $typoM];
    NW::boxRule($bp, $headS, 'padding:%s', $as, 'headerPadding', ['top' => 12, 'right' => 16, 'bottom' => 12, 'left' => 16, 'unit' => 'px']);
    NW::sizeRule($bp, $headS, 'gap:%s', $as, 'iconGap', ['value' => 10, 'unit' => 'px']);
    $hover = [];
    if ($v = $col('headerBgHover')) $hover[] = 'background-color:' . $v;
    if ($v = $col('headerColorHover')) $hover[] = 'color:' . $v;
    if ($hover) $bp[0][] = [$headS . ':hover', $hover];
    $act = [];
    if ($v = $col('headerBgActive')) $act[] = 'background-color:' . $v;
    if ($v = $col('headerColorActive')) $act[] = 'color:' . $v;
    if ($act) $bp[0][] = [$itemS . '[open] > .pb-nacc__header', $act];

    NW::sizeRule($bp, $headS . ' > .pb-nacc__icon', 'font-size:%s', $as, 'iconSize', ['value' => 12, 'unit' => 'px']);
    if ($v = $col('iconColor', '#6b7280')) $bp[0][] = [$headS . ' > .pb-nacc__icon', ['color:' . $v]];
    if ($v = $col('iconColorActive')) $bp[0][] = [$itemS . '[open] > .pb-nacc__header > .pb-nacc__icon', ['color:' . $v]];

    if ($v = $col('contentBg', '#ffffff')) $bp[0][] = [$panS, ['background-color:' . $v]];
    NW::boxRule($bp, $panS, 'padding:%s', $as, 'contentPadding', ['top' => 12, 'right' => 16, 'bottom' => 12, 'left' => 16, 'unit' => 'px']);
    NW::sizeRule($bp, $panS, 'margin-top:%s', $as, 'distance');

    $scopedCss = NW::emitResponsive($bp);
    $rendered = [];
@endphp
<style>{!! $scopedCss !!}</style>
<div class="pb-nacc pb-nacc--icon-{{ $iconPos }}" id="{{ $uid }}" data-pb-nacc data-wid="{{ $widget['id'] ?? '' }}"
     data-max="{{ $maxOne ? 'one' : 'multiple' }}" data-duration="{{ $duration }}">
    @foreach ($panes as $i => $pane)
        @php
            $item  = is_array($pane['nestedItem'] ?? null) ? $pane['nestedItem'] : [];
            $title = NW::itemTitle($pane, 'آیتم', $i);
            $open  = $firstOpen && $i === 0;
            $rendered[$i] = renderContainer($pane, $depth + 1, [], null, $loopRecord);
        @endphp
        <details class="pb-nacc__item" data-index="{{ $i }}"@if ($open) open @endif>
            <summary class="pb-nacc__header" id="{{ $uid }}-h-{{ $i }}" aria-controls="{{ $uid }}-p-{{ $i }}">
                <{{ $titleTagOut }} class="pb-nacc__title">{!! NW::icon($item['icon'] ?? '', 'pb-nacc__title-icon') !!}<span>{{ $title }}</span></{{ $titleTagOut }}>
                @if ($iconOpen !== '' || $iconClose !== '')
                    <span class="pb-nacc__icon" aria-hidden="true">{!! $iconClose !!}{!! $iconOpen !!}</span>
                @endif
            </summary>
            <div class="pb-nacc__panel" id="{{ $uid }}-p-{{ $i }}"@if (count($panes) <= 6) role="region"@endif aria-labelledby="{{ $uid }}-h-{{ $i }}">
                {!! $rendered[$i] !!}
            </div>
        </details>
    @endforeach
</div>
@if ($faq && $panes)
    @php
        $faqItems = [];
        foreach ($panes as $i => $pane) {
            $q = trim((string) (is_array($pane['nestedItem'] ?? null) ? ($pane['nestedItem']['title'] ?? '') : ''));
            $a = NW::plainText($rendered[$i] ?? '');
            if ($q !== '' && $a !== '') {
                $faqItems[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
            }
        }
    @endphp
    @if ($faqItems)
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqItems], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
@endif
