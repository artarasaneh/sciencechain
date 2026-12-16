{{--
    ویجت «منو» (mega-menu؛ «Menu»ی تودرتوی المنتور) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (۲۰۲۶-۱۲-۰۹، قانون ۴.۷).
    هر «مورد» = یک کانتینر پنل در $widget['children'] که محتوای کشویی همان مورد است و با همان renderContainer() سایت
    ساخته می‌شود؛ عنوان/پیوند/آیکون/«محتوای کشویی»/شناسه‌ی CSS روی children[i].nestedItem. منطق و برچسب‌ها:
    Support\MegaMenuWidget؛ CSS پایه: public/css/artmentor/mega-menu.css؛ رفتار: public/js/artmentor/mega-menu.js.

    دسترس‌پذیری (الگوی «Disclosure Navigation Menu» در WAI-ARIA APG، با کد خودمان؛ نه role=menu): <nav> با نام
    «Menu Name»، هر مورد کشویی یک <button aria-expanded aria-controls> دارد (بی‌پیوند ⇒ خودِ عنوان دکمه است، با پیوند ⇒
    دکمه‌ی جدای نشانگر کنار لینک)، Esc می‌بندد و فوکوس را به همان دکمه برمی‌گرداند. دکمه‌ی منو در حالت کرکره‌ای هم همین‌طور.

    حالت کرکره‌ای («طرح بندی مورد: کرکره‌ای» همیشه، یا زیر «نقطه انفصال»): قاعده‌هایش این‌جا (نه در CSS پایه) چون مرز هر
    نمونه مال خودش است. «منو کشویی» تب استایل فقط همین حالت را رنگ می‌کند.
--}}
@php
    use Modules\ArtMentor\Support\MegaMenuWidget as MM;
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c  = is_array($content ?? null) ? $content : [];
    $st = is_array($c['mmStyle'] ?? null) ? $c['mmStyle'] : [];
    $panes = array_values(array_filter($widget['children'] ?? [], fn ($p) => is_array($p) && ($p['type'] ?? 'container') !== 'widget'));
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid = 'pb-mm-' . $wid;
    $S   = '#' . $uid;

    $width   = MM::pick($c['contentWidth'] ?? null, ['full', 'fit'], 'full');
    $layout  = MM::pick($c['itemLayout'] ?? null, ['horizontal', 'dropdown'], 'horizontal');
    $openOn  = MM::pick($c['openOn'] ?? null, ['hover', 'click'], 'hover');
    $anim    = MM::pick($c['animation'] ?? null, ['none', 'fadeIn'], 'none');
    $bpKey   = MM::pick($c['breakpoint'] ?? null, ['none', 'mobile', 'tablet'], 'tablet');
    $menuName = trim((string) ($c['menuName'] ?? ''));
    $indIcon  = NW::icon($c['indicatorIcon'] ?? 'fa-solid fa-chevron-down');
    $indIconA = NW::icon($c['indicatorIconActive'] ?? 'fa-solid fa-chevron-up');
    $tgIcon   = NW::icon($c['toggleIcon'] ?? 'fa-solid fa-bars') ?: NW::icon('fa-solid fa-bars');
    $tgIconA  = NW::icon($c['toggleIconActive'] ?? 'fa-solid fa-xmark') ?: NW::icon('fa-solid fa-xmark');
    $divider  = !empty($st['divider']);

    // ── CSS اختصاصی همین نمونه — سه دسته (دسکتاپ/تبلت/موبایل)؛ فیلدهای ریسپانسیو key / key_tablet / key_mobile ──
    $bp  = [[], [], []];
    $L   = $S . ' > .pb-mm__list';
    $I   = $L . ' > .pb-mm__item';
    $T   = $I . ' > .pb-mm__title';
    $BOX = $I . ' > .pb-mm__dd > .pb-mm__dd-box';
    $TG  = $S . ' > .pb-mm__toggle';
    $col = fn ($k) => NW::color($st[$k] ?? null);
    $sx  = ['' => 0, '_tablet' => 1, '_mobile' => 2];

    // «موقعیت مورد» (ریسپانسیو)
    foreach ($sx as $s => $i) {
        $pos = $c['itemPosition' . $s] ?? ($i === 0 ? 'start' : null);
        if (! in_array($pos, ['start', 'center', 'end', 'stretch'], true)) continue;
        $bp[$i][] = [$L, ['justify-content:' . ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'flex-start'][$pos]]];
        $bp[$i][] = [$I, ['flex:' . ($pos === 'stretch' ? '1 1 auto' : '0 1 auto')]];
    }
    // «اسکرول افقی» (ریسپانسیو): نوار یک‌خطی با اسکرول ⇒ محتوای کشویی fixed (runtime)
    foreach ($sx as $s => $i) {
        $sc = $c['scroll' . $s] ?? null;
        if ($sc === 'on') $bp[$i][] = [$L, ['flex-wrap:nowrap', 'overflow-x:auto', 'overflow-y:hidden', 'scrollbar-width:thin']];
        elseif ($sc === 'off' && $i > 0) $bp[$i][] = [$L, ['flex-wrap:wrap', 'overflow:visible']];
    }
    NW::sizeRule($bp, $L, 'gap:%s', $st, 'itemGap');
    NW::sizeRule($bp, $I . ' > .pb-mm__dd', 'padding-top:%s', $st, 'contentDistance');

    // «موارد منو»: تایپوگرافی + سه حالت
    [$tyD, $tyT, $tyM] = NW::typography($st['itemTypo'] ?? []);
    if ($tyD) $bp[0][] = [$T, $tyD];
    if ($tyT) $bp[1][] = [$T, $tyT];
    if ($tyM) $bp[2][] = [$T, $tyM];
    $stateSel = [
        ''       => [$T],
        'Hover'  => [$T . ':hover'],
        'Active' => [$I . '.is-open > .pb-mm__title', $I . '.is-current > .pb-mm__title'],
    ];
    foreach ($stateSel as $k => $sels) {
        $sel = implode(',', $sels);
        $d = [];
        if ($v = $col('itemColor' . $k)) $d[] = 'color:' . $v;
        if ($v = MM::textShadowCss($st['itemTShadow' . $k] ?? null)) $d[] = $v;
        $d = array_merge($d, MM::bgCss($st['itemBg' . $k] ?? null));
        if ($v = MM::shadowCss($st['itemShadow' . $k] ?? null)) $d[] = $v;
        [$b0, $b1, $b2] = MM::borderCss($st['itemBorder' . $k] ?? null);
        $bp[0][] = [$sel, array_merge($d, $b0)];
        if ($b1) $bp[1][] = [$sel, $b1];
        if ($b2) $bp[2][] = [$sel, $b2];
    }
    $dur = is_numeric($st['itemTransition'] ?? null) ? max(0, (int) $st['itemTransition']) : 300;
    $bp[0][] = [$T, ['transition-duration:' . $dur . 'ms']];
    NW::boxRule($bp, $T, 'border-radius:%s', $st, 'itemRadius');
    NW::boxRule($bp, $T, 'padding:%s', $st, 'itemPadding');

    // تقسیم کننده
    if ($divider) {
        $dStyle = MM::pick($st['dividerStyle'] ?? null, ['solid', 'double', 'dotted', 'dashed'], 'solid');
        $dW = NW::size($st['dividerWidth'] ?? null) ?? '1px';
        $bp[0][] = [$L . ' > .pb-mm__sep::before', ['border-inline-start:' . $dW . ' ' . $dStyle . ' ' . ($col('dividerColor') ?? '#d1d5db')]];
        NW::sizeRule($bp, $L . ' > .pb-mm__sep::before', 'height:%s', $st, 'dividerHeight');
    }

    // «آیکون»
    foreach ($sx as $s => $i) {
        $ip = $st['iconPosition' . $s] ?? null;
        if (in_array($ip, ['start', 'top', 'end', 'bottom'], true)) {
            $bp[$i][] = [$T . ' .pb-mm__link', ['flex-direction:' . ['start' => 'row', 'top' => 'column', 'end' => 'row-reverse', 'bottom' => 'column-reverse'][$ip]]];
        }
    }
    NW::sizeRule($bp, $T . ' .pb-mm__icon', 'font-size:%s', $st, 'iconSize');
    NW::sizeRule($bp, $T . ' .pb-mm__link', 'gap:%s', $st, 'iconGap');
    if ($v = $col('iconColor')) $bp[0][] = [$T . ' .pb-mm__icon', ['color:' . $v]];
    if ($v = $col('iconColorHover')) $bp[0][] = [$T . ':hover .pb-mm__icon', ['color:' . $v]];
    if ($v = $col('iconColorActive')) $bp[0][] = [$I . '.is-open > .pb-mm__title .pb-mm__icon,' . $I . '.is-current > .pb-mm__title .pb-mm__icon', ['color:' . $v]];

    // «نشانگر کشویی»
    NW::sizeRule($bp, $T . ' .pb-mm__ind-icon', 'font-size:%s', $st, 'indSize');
    foreach ($sx as $s => $i) {
        $r = $st['indRotate' . $s] ?? null;
        if (is_array($r) && is_numeric($r['value'] ?? null)) $bp[$i][] = [$T . ' .pb-mm__ind-icon', ['transform:rotate(' . (float) $r['value'] . 'deg)']];
    }
    NW::sizeRule($bp, $T, 'gap:%s', $st, 'indGap');
    if ($v = $col('indColor')) $bp[0][] = [$T . ' .pb-mm__ind', ['color:' . $v]];
    if ($v = $col('indColorHover')) $bp[0][] = [$T . ':hover .pb-mm__ind', ['color:' . $v]];
    if ($v = $col('indColorActive')) $bp[0][] = [$I . '.is-open > .pb-mm__title .pb-mm__ind,' . $I . '.is-current > .pb-mm__title .pb-mm__ind', ['color:' . $v]];

    // «تنظیم منو» (دکمه‌ی منو): ترازبندی (ریسپانسیو) + جای فهرست «متناسب با محتوا» زیر دکمه
    foreach ($sx as $s => $i) {
        $ta = $c['toggleAlign' . $s] ?? ($i === 0 ? 'center' : null);
        if (! in_array($ta, ['start', 'center', 'end'], true)) continue;
        $bp[$i][] = [$TG, ['align-self:' . ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'][$ta]]];
        $bp[$i][] = [$S, ['--pb-mm-ms:' . ($ta === 'start' ? '0px' : 'auto'), '--pb-mm-me:' . ($ta === 'end' ? '0px' : 'auto')]];
    }
    NW::sizeRule($bp, $TG . ' > .pb-mm__toggle-icon', 'font-size:%s', $st, 'toggleSize');
    $tgSel = ['' => $TG, 'Hover' => $TG . ':hover', 'Active' => $S . '.is-expanded > .pb-mm__toggle'];
    foreach ($tgSel as $k => $sel) {
        $d = [];
        if ($v = $col('toggleColor' . $k)) $d[] = 'color:' . $v;
        $d = array_merge($d, MM::bgCss($st['toggleBg' . $k] ?? null));
        if ($v = MM::shadowCss($st['toggleShadow' . $k] ?? null)) $d[] = $v;
        [$b0, $b1, $b2] = MM::borderCss($st['toggleBorder' . $k] ?? null);
        $bp[0][] = [$sel, array_merge($d, $b0)];
        if ($b1) $bp[1][] = [$sel, $b1];
        if ($b2) $bp[2][] = [$sel, $b2];
    }
    NW::boxRule($bp, $TG, 'border-radius:%s', $st, 'toggleRadius');
    NW::boxRule($bp, $TG, 'padding:%s', $st, 'togglePadding');
    NW::sizeRule($bp, $S, '--pb-mm-tg-dist:%s', $st, 'toggleDistance');

    // «محتوا» (کادر محتوای کشویی)
    if (array_key_exists('contentBg', $st)) {
        $d = MM::bgCss($st['contentBg']);
        $bp[0][] = [$BOX, $d ?: ['background-color:transparent']];
    }
    [$b0, $b1, $b2] = MM::borderCss($st['contentBorder'] ?? null);
    $bp[0][] = [$BOX, $b0];
    if ($b1) $bp[1][] = [$BOX, $b1];
    if ($b2) $bp[2][] = [$BOX, $b2];
    if (array_key_exists('contentShadow', $st)) $bp[0][] = [$BOX, [MM::shadowCss($st['contentShadow']) ?: 'box-shadow:none']];
    NW::boxRule($bp, $BOX, 'border-radius:%s', $st, 'contentRadius');
    NW::boxRule($bp, $BOX, 'padding:%s', $st, 'contentPadding');

    $scopedCss = NW::emitResponsive($bp);

    // ── حالت کرکره‌ای: دکمه‌ی منو + فهرست عمودی زیر آن (همیشه، یا زیر نقطه‌ی انفصال) ──
    $DS = $S . '.pb-mm';
    $DL = $DS . ' > .pb-mm__list';
    $DI = $DL . ' > .pb-mm__item';
    $DT = $DI . ' > .pb-mm__title';
    $dd = [];
    $dd[] = [$DS . ' > .pb-mm__toggle', ['display:inline-flex']];
    $dd[] = [$DL, ['display:none', 'position:absolute', 'top:100%', 'z-index:60', 'flex-direction:column', 'flex-wrap:nowrap', 'align-items:stretch',
        'justify-content:flex-start', 'overflow:visible', 'gap:0', 'margin-top:var(--pb-mm-tg-dist,0px)', 'background-color:#fff']];
    $dd[] = $width === 'fit'
        ? [$DL, ['left:0', 'right:0', 'width:max-content', 'min-width:min(260px,100vw)', 'max-width:100vw', 'margin-inline-start:var(--pb-mm-ms,auto)', 'margin-inline-end:var(--pb-mm-me,auto)']]
        : [$DL, ['left:0', 'right:0']];
    $dd[] = [$DS . '.is-expanded > .pb-mm__list', ['display:flex']];
    $dd[] = [$DL . ' > .pb-mm__sep', ['display:none']];
    $dd[] = [$DI, ['position:static', 'flex:0 0 auto']];
    $dd[] = [$DT, ['justify-content:space-between']];
    $dd[] = [$DI . ' > .pb-mm__dd', ['position:static', 'padding-top:0', 'width:auto', 'max-width:none', 'animation:none']];
    // «منو کشویی» ‹ «موارد منو» (نرمال / فعال)
    $ddState = ['' => $DT, 'Active' => $DI . '.is-open > .pb-mm__title,' . $DI . '.is-current > .pb-mm__title'];
    foreach ($ddState as $k => $sel) {
        $d = [];
        if ($v = $col('ddItemColor' . $k)) $d[] = 'color:' . $v;
        $d = array_merge($d, MM::bgCss($st['ddItemBg' . $k] ?? ($k === '' ? ['type' => 'classic', 'color' => '#ffffff'] : null)));
        if ($v = MM::shadowCss($st['ddItemShadow' . $k] ?? null)) $d[] = $v;
        $dd[] = [$sel, $d];
    }
    // «جعبه کشویی»
    [$b0, , ] = MM::borderCss($st['ddBoxBorder'] ?? null);
    $dd[] = [$DL, $b0];
    if (array_key_exists('ddBoxShadow', $st)) $dd[] = [$DL, [MM::shadowCss($st['ddBoxShadow']) ?: 'box-shadow:none']];
    else $dd[] = [$DL, ['box-shadow:0 12px 32px 0 rgba(15,23,42,.12)']];
    $ddCss = NW::emit($dd);
    // گوشه‌ی جعبه‌ی کشویی ریسپانسیو و فقط در همین حالت
    $ddR = [[], [], []];
    NW::boxRule($ddR, $DL, 'border-radius:%s', $st, 'ddBoxRadius');
    [$bb0, $bb1, $bb2] = MM::borderCss($st['ddBoxBorder'] ?? null);
    if ($bb1) $ddR[1][] = [$DL, $bb1];
    if ($bb2) $ddR[2][] = [$DL, $bb2];
    $ddCss .= NW::emit($ddR[0]);
    $ddTail = '';
    if ($t = NW::emit($ddR[1])) $ddTail .= '@media (max-width:' . NW::tabletMax() . 'px){' . $t . '}';
    if ($t = NW::emit($ddR[2])) $ddTail .= '@media (max-width:' . NW::mobileMax() . 'px){' . $t . '}';

    if ($layout === 'dropdown') {
        $scopedCss .= $ddCss . $ddTail;
    } elseif ($bpKey !== 'none') {
        $max = $bpKey === 'tablet' ? NW::tabletMax() : NW::mobileMax();
        $scopedCss .= '@media (max-width:' . $max . 'px){' . $ddCss . '}' . $ddTail;
    }

    $navLabel = $menuName !== '' ? $menuName : 'منو';
    $tgHover  = MM::hoverClass($c['toggleHoverAnimation'] ?? '');
    $itemHover = MM::hoverClass($st['itemHoverAnimation'] ?? '');
@endphp
<style>{!! $scopedCss !!}</style>
<nav class="pb-mm pb-mm--{{ $width }}{{ $anim === 'fadeIn' ? ' pb-mm--fade' : '' }}" id="{{ $uid }}" data-pb-mm data-wid="{{ $widget['id'] ?? '' }}"
     data-open-on="{{ $openOn }}" data-width="{{ $width }}" aria-label="{{ $navLabel }}">
    <button type="button" class="pb-mm__toggle{{ $tgHover }}" aria-expanded="false" aria-controls="{{ $uid }}-list" aria-label="{{ $navLabel }}">
        <span class="pb-mm__toggle-icon pb-mm__toggle-icon--open" aria-hidden="true">{!! $tgIcon !!}</span>
        <span class="pb-mm__toggle-icon pb-mm__toggle-icon--close" aria-hidden="true">{!! $tgIconA !!}</span>
    </button>
    <ul class="pb-mm__list" id="{{ $uid }}-list">
        @foreach ($panes as $i => $pane)
            @php
                $it    = is_array($pane['nestedItem'] ?? null) ? $pane['nestedItem'] : [];
                $title = trim((string) ($it['title'] ?? ''));
                $title = $title !== '' ? $title : 'مورد #' . NW::fa($i + 1);
                $url   = MM::safeUrl($it['url'] ?? '');
                $hasDd = !empty($it['dropdown']);
                $ddId  = $uid . '-dd-' . $i;
                $cssId = MM::cssId($it['cssId'] ?? '');
                $icon  = NW::icon($it['icon'] ?? '');
                $rel   = array_filter([($it['target'] ?? '') === '_blank' ? 'noopener' : '', !empty($it['nofollow']) ? 'nofollow' : '']);
                $inner = ($icon !== '' ? '<span class="pb-mm__icon">' . $icon . '</span>' : '') . '<span class="pb-mm__text">' . e($title) . '</span>';
                $ind   = $indIcon !== ''
                    ? '<span class="pb-mm__ind-icon pb-mm__ind-icon--closed' . ($indIconA !== '' ? ' has-active' : '') . '">' . $indIcon . '</span>'
                      . ($indIconA !== '' ? '<span class="pb-mm__ind-icon pb-mm__ind-icon--active">' . $indIconA . '</span>' : '')
                    : '';
            @endphp
            @if ($divider && $i > 0)
                <li class="pb-mm__sep" role="presentation" aria-hidden="true"></li>
            @endif
            <li class="pb-mm__item{{ $hasDd ? ' has-dd' : '' }}"@if ($cssId !== '') id="{{ $cssId }}"@endif data-index="{{ $i }}">
                <div class="pb-mm__title{{ $itemHover }}">
                    @if ($url !== '')
                        <a class="pb-mm__link" href="{{ $url }}"@if (($it['target'] ?? '') === '_blank') target="_blank"@endif @if ($rel) rel="{{ implode(' ', $rel) }}"@endif>{!! $inner !!}</a>
                        @if ($hasDd)
                            <button type="button" class="pb-mm__ind pb-mm__trigger" aria-expanded="false" aria-controls="{{ $ddId }}" aria-label="{{ $title }} — زیرمنو">{!! $ind ?: '<span class="pb-mm__ind-icon">' . NW::icon('fa-solid fa-chevron-down') . '</span>' !!}</button>
                        @endif
                    @elseif ($hasDd)
                        <button type="button" class="pb-mm__link pb-mm__trigger" aria-expanded="false" aria-controls="{{ $ddId }}">{!! $inner !!}@if ($ind !== '')<span class="pb-mm__ind" aria-hidden="true">{!! $ind !!}</span>@endif</button>
                    @else
                        <span class="pb-mm__link">{!! $inner !!}</span>
                    @endif
                </div>
                @if ($hasDd)
                    <div class="pb-mm__dd" id="{{ $ddId }}">
                        <div class="pb-mm__dd-box">{!! renderContainer($pane, $depth + 1, [], null, $loopRecord) !!}</div>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
{!! MM::assets() !!}
