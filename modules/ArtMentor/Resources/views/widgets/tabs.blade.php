{{--
    ویجت «زبانه‌ها» (tabs؛ نام = ترجمه‌ی رسمی فارسی المنتور) — نسخه‌ی تودرتو (۲۰۲۶-۱۲-۰۸)، رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷).
    هر تب یک کانتینر واقعی است ($widget['children'][i]) که با همان renderContainer() سایت ساخته می‌شود ⇒
    هر ویجت/کانتینری داخل تب می‌رود و کانواس دقیقاً همین HTML را نشان می‌دهد.
    عنوان/آیکون هر تب: children[i].nestedItem. نقشه‌ی کامل فایل‌ها: Support\NestedWidgets.

    دسترس‌پذیری (الگوی Tabs در WAI-ARIA APG، با کد خودمان): role=tablist/tab/tabpanel، aria-selected،
    aria-controls/labelledby، tabindex چرخشی (فقط تب فعال در ترتیب Tab)، کلیدهای جهت (راست‌به‌چپ:
    چپ = بعدی)، Home/End، فعال‌سازی خودکار با فوکوس. runtime: public/js/artmentor/nested.js.

    زیر «نقطه‌ی شکست» (پیش‌فرض موبایل) تب‌ها آکاردئونی می‌شوند: نوار و پنل‌ها display:contents و هر عنوان با
    order درست بالای پنل خودش می‌نشیند — همان دکمه‌ها، بدون تکرار مارک‌آپ.
--}}
@php
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c     = is_array($content ?? null) ? $content : [];
    $ts    = is_array($c['tabsStyle'] ?? null) ? $c['tabsStyle'] : [];
    $panes = array_values(array_filter($widget['children'] ?? [], fn ($p) => is_array($p) && ($p['type'] ?? 'container') !== 'widget'));
    $count = count($panes);
    $wid   = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid   = 'pb-ntabs-' . $wid;
    $sel   = '#' . $uid;

    $active   = $count ? max(0, min($count - 1, (int) ($c['activeTab'] ?? 0))) : 0;
    $position = in_array($c['position'] ?? 'top', ['top', 'bottom', 'start', 'end'], true) ? ($c['position'] ?? 'top') : 'top';
    $vertical = $position === 'start' || $position === 'end';
    $justify  = in_array($c['justify'] ?? 'start', ['start', 'center', 'end', 'stretch'], true) ? ($c['justify'] ?? 'start') : 'start';
    $tAlign   = in_array($c['titleAlign'] ?? 'center', ['start', 'center', 'end'], true) ? ($c['titleAlign'] ?? 'center') : 'center';
    $scroll   = !empty($c['scroll']);
    $bpKey    = in_array($c['breakpoint'] ?? 'mobile', ['mobile', 'tablet', 'none'], true) ? ($c['breakpoint'] ?? 'mobile') : 'mobile';
    $iconPos  = in_array($c['iconPosition'] ?? 'start', ['start', 'end', 'top'], true) ? ($c['iconPosition'] ?? 'start') : 'start';

    // ── CSS اختصاصی همین نمونه (فیلدهای اندازه‌ای ریسپانسیو: key / key_tablet / key_mobile) ──
    $bp   = [[], [], []];
    $col  = fn ($k, $d = null) => NW::color($ts[$k] ?? $d);
    $navS = $sel . ' > .pb-ntabs__nav';
    $tabS = $sel . ' > .pb-ntabs__nav > .pb-ntabs__tab';
    $panS = $sel . ' > .pb-ntabs__panels > .pb-ntabs__panel';
    $navJustify = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'flex-start'][$justify];
    $bp[0][] = [$navS, ['justify-content:' . $navJustify]];
    NW::sizeRule($bp, $navS, 'gap:%s', $ts, 'gap', ['value' => 4, 'unit' => 'px']);
    if ($vertical) NW::sizeRule($bp, $navS, 'flex:0 0 %s;max-width:%s', $c, 'navWidth', ['value' => 25, 'unit' => '%']);
    NW::sizeRule($bp, $sel, 'gap:%s', $ts, 'distance');

    $tab = [];
    $tab[] = 'justify-content:' . ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'][$tAlign];
    $tab[] = 'text-align:' . $tAlign;
    if ($v = $col('titleBg', '#f1f5f9')) $tab[] = 'background-color:' . $v;
    if ($v = $col('titleColor', '#374151')) $tab[] = 'color:' . $v;
    $tbw = NW::size($ts['titleBorderWidth'] ?? null);
    if ($tbw !== null && (float) $tbw > 0) {
        $tab[] = 'border:' . $tbw . ' solid ' . ($col('titleBorderColor') ?? '#e5e7eb');
    }
    [$typoD, $typoT, $typoM] = NW::typography($ts['titleTypography'] ?? ['fontSize' => ['value' => 13, 'unit' => 'px']]);
    $bp[0][] = [$tabS, array_merge($tab, $typoD)];
    if ($typoT) $bp[1][] = [$tabS, $typoT];
    if ($typoM) $bp[2][] = [$tabS, $typoM];
    NW::boxRule($bp, $tabS, 'padding:%s', $ts, 'titlePadding', ['top' => 8, 'right' => 16, 'bottom' => 8, 'left' => 16, 'unit' => 'px']);
    NW::boxRule($bp, $tabS, 'border-radius:%s', $ts, 'titleRadius', ['top' => 8, 'right' => 8, 'bottom' => 0, 'left' => 0, 'unit' => 'px']);
    NW::sizeRule($bp, $tabS, 'gap:%s', $ts, 'iconGap', ['value' => 8, 'unit' => 'px']);
    $hover = [];
    if ($v = $col('titleBgHover')) $hover[] = 'background-color:' . $v;
    if ($v = $col('titleColorHover')) $hover[] = 'color:' . $v;
    if ($tbw !== null && (float) $tbw > 0 && ($v = $col('titleBorderColorHover'))) $hover[] = 'border-color:' . $v;
    if ($hover) $bp[0][] = [$tabS . ':not(.is-active):hover', $hover];
    $act = [];
    if ($v = $col('titleBgActive', '#1967d2')) $act[] = 'background-color:' . $v;
    if ($v = $col('titleColorActive', '#ffffff')) $act[] = 'color:' . $v;
    if ($tbw !== null && (float) $tbw > 0 && ($v = $col('titleBorderColorActive'))) $act[] = 'border-color:' . $v;
    // وزن عنوان فعال (فقط داده‌ی تبدیل‌شده از تب‌بندی قدیمی: ۷۰۰ در برابر ۵۰۰)
    if (preg_match('/^[1-9]00$/', (string) ($ts['titleWeightActive'] ?? ''))) $act[] = 'font-weight:' . $ts['titleWeightActive'];
    $bp[0][] = [$tabS . '.is-active', $act];

    // آیکون
    NW::sizeRule($bp, $tabS . ' > .pb-ntabs__icon', 'font-size:%s', $ts, 'iconSize', ['value' => 14, 'unit' => 'px']);
    if ($v = $col('iconColor')) $bp[0][] = [$tabS . ' > .pb-ntabs__icon', ['color:' . $v]];
    if ($v = $col('iconColorHover')) $bp[0][] = [$tabS . ':not(.is-active):hover > .pb-ntabs__icon', ['color:' . $v]];
    if ($v = $col('iconColorActive')) $bp[0][] = [$tabS . '.is-active > .pb-ntabs__icon', ['color:' . $v]];

    // جعبه‌ی محتوا
    $box = [];
    if ($v = $col('contentBg', '#ffffff')) $box[] = 'background-color:' . $v;
    $cbw = NW::size($ts['contentBorderWidth'] ?? ['value' => 1, 'unit' => 'px']);
    if ($cbw !== null && (float) $cbw > 0) {
        $box[] = 'border:' . $cbw . ' solid ' . ($col('contentBorderColor') ?? $col('titleBgActive', '#1967d2') ?? '#e5e7eb');
    }
    $bp[0][] = [$panS, $box];
    NW::boxRule($bp, $panS, 'border-radius:%s', $ts, 'contentRadius', ['top' => 8, 'right' => 0, 'bottom' => 8, 'left' => 8, 'unit' => 'px']);
    NW::boxRule($bp, $panS, 'padding:%s', $ts, 'contentPadding', ['top' => 14, 'right' => 14, 'bottom' => 14, 'left' => 14, 'unit' => 'px']);

    $scopedCss = NW::emitResponsive($bp);

    // زیر نقطه‌ی شکست: آکاردئونی (عنوان بالای پنل خودش، تمام‌عرض)
    if ($bpKey !== 'none') {
        $max = $bpKey === 'tablet' ? NW::tabletMax() : NW::mobileMax();
        // فاصله‌ی عنوان‌ها (gap نوار که حالا display:contents است) به خودِ ویجت منتقل می‌شود
        $stackGap = NW::size($ts['gap'] ?? ['value' => 4, 'unit' => 'px']) ?? '0px';
        $scopedCss .= '@media (max-width:' . $max . 'px){'
            . $sel . '{flex-direction:column;gap:' . $stackGap . '}'
            . $sel . ' > .pb-ntabs__nav,' . $sel . ' > .pb-ntabs__panels{display:contents}'
            . $sel . ' > .pb-ntabs__nav > .pb-ntabs__tab{width:100%;flex:0 0 auto}'
            . '}';
    }
@endphp
<style>{!! $scopedCss !!}</style>
<div class="pb-ntabs pb-ntabs--{{ $position }}{{ $justify === 'stretch' ? ' pb-ntabs--stretch' : '' }}{{ $scroll ? ' pb-ntabs--scroll' : '' }} pb-ntabs--icon-{{ $iconPos }}"
     id="{{ $uid }}" data-pb-ntabs data-wid="{{ $widget['id'] ?? '' }}" data-active="{{ $active }}">
    <div class="pb-ntabs__nav" role="tablist" aria-orientation="{{ $vertical ? 'vertical' : 'horizontal' }}">
        @foreach ($panes as $i => $pane)
            @php
                $item  = is_array($pane['nestedItem'] ?? null) ? $pane['nestedItem'] : [];
                $title = NW::itemTitle($pane, 'زبانه', $i);
                $on = $i === $active;
            @endphp
            <button type="button" class="pb-ntabs__tab{{ $on ? ' is-active' : '' }}" role="tab"
                    id="{{ $uid }}-tab-{{ $i }}" aria-controls="{{ $uid }}-panel-{{ $i }}"
                    aria-selected="{{ $on ? 'true' : 'false' }}" tabindex="{{ $on ? '0' : '-1' }}"
                    data-index="{{ $i }}" style="order:{{ $i * 2 }}">{!! NW::icon($item['icon'] ?? '', 'pb-ntabs__icon') !!}<span class="pb-ntabs__title">{{ $title }}</span></button>
        @endforeach
    </div>
    <div class="pb-ntabs__panels">
        @foreach ($panes as $i => $pane)
            @php($on = $i === $active)
            <div class="pb-ntabs__panel{{ $on ? ' is-active' : '' }}" role="tabpanel" id="{{ $uid }}-panel-{{ $i }}"
                 aria-labelledby="{{ $uid }}-tab-{{ $i }}" tabindex="0" style="order:{{ $i * 2 + 1 }}"@unless ($on) hidden @endunless>
                {!! renderContainer($pane, $depth + 1, [], null, $loopRecord) !!}
            </div>
        @endforeach
    </div>
</div>
