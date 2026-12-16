{{--
    ویجت «پاپ‌آپ» (popup) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ گام ۵ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹).
    محتوای پاپ‌آپ یک کانتینر واقعی است ($widget['children'][0]) که با همان renderContainer() سایت ساخته می‌شود ⇒ هر
    ویجت/کانتینری داخلش می‌رود و کانواس دقیقاً همین HTML را نشان می‌دهد. نقشه‌ی کامل فایل‌ها: Support\Popup.

    در جریان صفحه هیچ جایی نمی‌گیرد (wrapper ویجت position:absolute و بی‌اندازه است — pbRenderWidget)؛ کادر با
    [hidden] پنهان است و runtime (public/js/artmentor/popup.js) هنگام باز شدن آن را به انتهای <body> می‌برد تا هیچ
    transform/z-index جدی آن را نبُرد یا زیر سربرگ چسبان نیندازد، و بعد از بستن سر جایش برمی‌گرداند.

    دسترس‌پذیری: role=dialog + aria-modal، فوکوس داخل کادر می‌چرخد، Esc/کلیک بیرون (قابل خاموش‌کردن)، فوکوس بعد
    از بستن به دکمه‌ی بازکننده برمی‌گردد، دکمه‌ی بستن aria-label «بستن» دارد.

    CSS اختصاصی هر نمونه با #pb-popup-{شناسه‌ی ویجت} (نه [data-container-id]) — کادر باز بیرون از wrapper است.
--}}
@php
    use Modules\ArtMentor\Support\NestedWidgets as NW;
    use Modules\ArtMentor\Support\Popup as PP;

    $c    = is_array($content ?? null) ? $content : [];
    $ps   = is_array($c['popupStyle'] ?? null) ? $c['popupStyle'] : [];
    $ws   = is_array($widget['style'] ?? null) ? $widget['style'] : [];
    $pane = null;
    foreach (($widget['children'] ?? []) as $p) {
        if (is_array($p) && ($p['type'] ?? 'container') !== 'widget') { $pane = $p; break; }
    }
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid = 'pb-popup-' . $wid;
    $sel = '#' . $uid;
    $dlg = $sel . ' > .pb-popup__dialog';
    $cls = $dlg . ' > .pb-popup__close';

    $pid      = PP::popupId($c['popupId'] ?? '', $wid);
    $mode     = PP::pick($c['mode'] ?? '', PP::MODES, '');
    // تریگرهای زمان/اسکرول/ترک صفحه مستقل از «حالت نمایش» (مثل پنل XTRA)
    $delay    = PP::number($c['delay'] ?? null, 3600);
    $scroll   = PP::number($c['scroll'] ?? null, 100);
    $exit     = !empty($c['exitIntent']);
    $icon     = array_key_exists('closeIcon', $c) ? (string) ($c['closeIcon'] ?? '') : PP::DEFAULT_CLOSE_ICON;
    $position = PP::pick($ps['position'] ?? 'center', PP::POSITIONS, 'center');
    $anim     = PP::pick($ps['animation'] ?? 'zoom', PP::ANIMATIONS, 'zoom');
    $dur      = (int) (PP::number($ps['duration'] ?? 300, 3000) ?? 300);
    $closePos = PP::pick($ps['closePosition'] ?? 'in-left', PP::CLOSE_POSITIONS, 'in-left');
    $hMode    = PP::pick($ps['heightMode'] ?? 'auto', ['auto', 'full', 'custom'], 'auto');

    // ── CSS اختصاصی همین نمونه (فیلدهای اندازه‌ای ریسپانسیو: key / key_tablet / key_mobile) ──
    $bp  = [[], [], []];
    $col = fn ($k) => NW::color($ps[$k] ?? null);
    $root = [];
    // «روکش صفحه» (لایه‌ی تیره‌ی پشت کادر): کلید غایب ⇒ پیش‌فرض ۶۰٪ سیاه؛ رنگ خالیِ انتخاب کاربر ⇒ بی‌رنگ (نه پیش‌فرض CSS)
    $backdrop = array_key_exists('backdrop', $ps) ? (NW::color($ps['backdrop']) ?? 'transparent') : 'rgba(0,0,0,0.6)';
    $root[] = '--pb-pop-backdrop:' . $backdrop;
    if (($blur = NW::size($ps['blur'] ?? null)) !== null && (float) $blur > 0) $root[] = '--pb-pop-blur:' . $blur;
    $root[] = '--pb-pop-dur:' . $dur . 'ms';
    $bp[0][] = [$sel, $root];
    NW::sizeRule($bp, $sel, '--pb-pop-edge:%s', $ps, 'edge', ['value' => 20, 'unit' => 'px']);

    // کادر: عرض/ارتفاع/فاصله‌ی داخلی
    NW::sizeRule($bp, $dlg, 'width:%s', $ps, 'width', ['value' => 600, 'unit' => 'px']);
    if ($hMode === 'full') {
        $bp[0][] = [$dlg, ['height:100%']];
    } elseif ($hMode === 'custom') {
        NW::sizeRule($bp, $dlg, 'height:%s', $ps, 'height', ['value' => 400, 'unit' => 'px']);
    }
    NW::boxRule($bp, $dlg . ' > .pb-popup__body', 'padding:%s', $ps, 'padding', ['top' => 30, 'right' => 30, 'bottom' => 30, 'left' => 30, 'unit' => 'px']);

    // پس‌زمینه/حاشیه/سایه‌ی مشترک تب استایل روی خودِ کادر (RULES.md ۳.۵) — هاورشان: pbBuildCustomCss
    $box = [];
    if (($v = PP::backgroundCss(is_array($ws['background'] ?? null) ? $ws['background'] : [])) !== '') $box[] = $v;
    [$bBorder, $bRadius, $bShadow] = PP::borderCss($ws);
    foreach ([$bBorder, $bRadius, $bShadow] as $v) if ($v !== '') $box[] = $v;
    if ($box) $bp[0][] = [$dlg, $box];

    // دکمه‌ی بستن
    NW::sizeRule($bp, $sel, '--pb-pop-close-size:%s', $ps, 'closeSize', ['value' => 36, 'unit' => 'px']);
    NW::sizeRule($bp, $sel, '--pb-pop-close-icon:%s', $ps, 'closeIconSize', ['value' => 16, 'unit' => 'px']);
    NW::sizeRule($bp, $sel, '--pb-pop-close-top:%s', $ps, 'closeTop', ['value' => 12, 'unit' => 'px']);
    NW::sizeRule($bp, $sel, '--pb-pop-close-side:%s', $ps, 'closeSide', ['value' => 12, 'unit' => 'px']);
    if (($v = NW::size($ps['closeRadius'] ?? null)) !== null) $bp[0][] = [$cls, ['border-radius:' . $v]];
    $cn = [];
    if ($v = $col('closeColor')) $cn[] = 'color:' . $v;
    if ($v = $col('closeBg')) $cn[] = 'background-color:' . $v;
    if ($cn) $bp[0][] = [$cls, $cn];
    $ch = [];
    if ($v = $col('closeColorHover')) $ch[] = 'color:' . $v;
    if ($v = $col('closeBgHover')) $ch[] = 'background-color:' . $v;
    if ($ch) $bp[0][] = [$cls . ':hover,' . $cls . ':focus-visible', $ch];

    $scopedCss = NW::emitResponsive($bp);
    $layers = PP::layers($widget);
    $closeHtml = $icon !== '' ? NW::icon($icon) : '';
@endphp
{!! PP::assets() !!}
<style>{!! $scopedCss !!}</style>
<div class="pb-popup pb-popup--pos-{{ $position }} pb-popup--anim-{{ $anim }} pb-popup--close-{{ $closePos }}"
     id="{{ $uid }}" data-pb-popup="{{ $pid }}" data-wid="{{ $widget['id'] ?? '' }}" data-mode="{{ $mode }}"
     @if ($delay !== null) data-delay="{{ $delay }}" @endif
     @if ($scroll !== null) data-scroll="{{ $scroll }}" @endif
     @if ($exit) data-exit="1" @endif
     data-overlay-close="{{ ($c['overlayClose'] ?? true) !== false ? '1' : '0' }}"
     data-esc="{{ ($c['escClose'] ?? true) !== false ? '1' : '0' }}"
     data-lock="{{ ($c['scrollLock'] ?? true) !== false ? '1' : '0' }}"
     data-duration="{{ $anim === 'none' ? 0 : $dur }}" hidden>
    <div class="pb-popup__backdrop" aria-hidden="true"></div>
    <div class="pb-popup__dialog" role="dialog" aria-modal="true" aria-label="پاپ‌آپ" tabindex="-1">
        {!! $layers !!}
        @if ($closeHtml !== '')
            <button type="button" class="pb-popup__close" aria-label="بستن" title="بستن">{!! $closeHtml !!}</button>
        @endif
        <div class="pb-popup__body">
            @if ($pane)
                {!! renderContainer($pane, $depth + 1, [], null, $loopRecord) !!}
            @endif
        </div>
    </div>
</div>
