{{--
    ویجت «پنل کناری» (off-canvas) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ گام ۶ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹).
    محتوای پنل یک کانتینر واقعی است ($widget['children'][0]) که با همان renderContainer() سایت ساخته می‌شود.
    نقشه‌ی کامل فایل‌ها و منشأ برچسب‌ها: Support\OffCanvas.

    مارک‌آپ همان قلاب‌های پاپ‌آپ را دارد ([data-pb-popup] + .pb-popup__backdrop/__dialog/__body) ⇒ runtime
    public/js/artmentor/popup.js (باز/بسته، Esc، کلیک بیرون، قفل اسکرول، تله‌ی فوکوس، رفتن به انتهای <body>) و
    ابزار کانواس (canvas-frame.js) همان‌اند؛ چیدمان و keyframeهای ورود/خروج: public/css/artmentor/off-canvas.css.
    دکمه‌ی بستن ندارد (مثل المنتور): بستن با کلیک روی پوشش، Esc، یا لینک ‎#نام‎ (تغییر وضعیت) / ‎#close-popup‎ داخلش.

    CSS اختصاصی هر نمونه با #pb-popup-{شناسه‌ی ویجت} (کادر باز بیرون از wrapper است)؛ فیلدهای ریسپانسیو
    key / key_tablet / key_mobile (جای افقی/عمودی، عرض، ارتفاع، انیمیشن ورود/خروج).
--}}
@php
    use Modules\ArtMentor\Support\NestedWidgets as NW;
    use Modules\ArtMentor\Support\OffCanvas as OC;
    use Modules\ArtMentor\Support\Popup as PP;

    $c    = is_array($content ?? null) ? $content : [];
    $os   = is_array($c['ocStyle'] ?? null) ? $c['ocStyle'] : [];
    $ws   = is_array($widget['style'] ?? null) ? $widget['style'] : [];
    $pane = null;
    foreach (($widget['children'] ?? []) as $p) {
        if (is_array($p) && ($p['type'] ?? 'container') !== 'widget') { $pane = $p; break; }
    }
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid = 'pb-popup-' . $wid;
    $sel = '#' . $uid;
    $dlg = $sel . ' > .pb-popup__dialog';

    $name = OC::name($c['ocName'] ?? '', $wid);
    $tag  = PP::pick($c['htmlTag'] ?? 'div', OC::TAGS, 'div');

    // ── CSS اختصاصی همین نمونه ── هر نقطه‌ی شکست از مقدار نقطه‌ی بزرگ‌تر ارث می‌برد (همان getResponsiveField
    // ویرایشگر) و مقدار مؤثرش را صریح می‌نویسد تا قانون نقطه‌ی بزرگ‌تر (مثلاً «متناسب با محتوا»ی تبلت) به کوچک‌تر نچسبد.
    $bp  = [[], [], []];
    $h = 'right'; $v = 'top'; $hm = 'custom'; $hv = null; $in = ''; $out = ''; $dur = OC::DEFAULT_DURATION;
    $anyAnim = false;
    foreach (['', '_tablet', '_mobile'] as $i => $s) {
        $set = fn ($k) => $i === 0 || (array_key_exists($k . $s, $c) && $c[$k . $s] !== null && $c[$k . $s] !== '');
        if ($set('hPos')) $h = PP::pick($c['hPos' . $s] ?? 'right', OC::H_POSITIONS, 'right');
        if ($set('vPos')) $v = PP::pick($c['vPos' . $s] ?? 'top', OC::V_POSITIONS, 'top');
        if ($set('heightMode')) $hm = PP::pick($c['heightMode' . $s] ?? 'custom', OC::HEIGHT_MODES, 'custom');
        if (($size = NW::size($c['height' . $s] ?? null)) !== null) $hv = $size;
        // انیمیشن: '' («پیش‌فرض») هم یک انتخاب صریح است؛ فقط کلید غایب/null ارث می‌برد
        if ($i === 0 || (array_key_exists('entrance' . $s, $c) && $c['entrance' . $s] !== null)) $in = (string) ($c['entrance' . $s] ?? '');
        if ($i === 0 || (array_key_exists('exit' . $s, $c) && $c['exit' . $s] !== null)) $out = (string) ($c['exit' . $s] ?? '');
        // «مدت زمان انیمیشن» (ثانیه، ریسپانسیو؛ پیش‌فرض المنتور ۱.۵)
        if (($d = OC::seconds($c['duration' . $s] ?? null)) !== null) $dur = $d;
        $kIn  = OC::entrance($in);
        $kOut = OC::exit($out, $kIn);
        $animHere = $kIn !== 'none' || $kOut !== 'none';
        if ($animHere) $anyAnim = true;

        // «ارتفاع دلخواه» خالی ⇒ ۱۰۰vh (پیش‌فرض المنتور)
        $bp[$i][] = [$dlg, [OC::margin($h, $v), 'height:' . ($hm === 'fit' ? 'auto' : ($hv ?? '100vh'))]];
        // پوشش هم‌پای پنل محو/ظاهر می‌شود؛ بی‌انیمیشن ⇒ فوری (مثل المنتور)
        $bp[$i][] = [$sel, ['--pb-oc-in:' . $kIn, '--pb-oc-out:' . $kOut, '--pb-oc-dur:' . $dur . 'ms', '--pb-pop-dur:' . ($animHere ? $dur : 0) . 'ms']];
    }
    NW::sizeRule($bp, $dlg, 'width:%s', $c, 'width', ['value' => 400, 'unit' => 'px']);

    // «پوشش»: تصویرش ریسپانسیو (src_tablet / src_mobile)
    $bp[0][] = [$sel . ' > .pb-popup__backdrop', OC::overlayCss($os)];
    foreach (['_tablet' => 1, '_mobile' => 2] as $sx => $i) {
        if ($img = OC::overlayImageCss($os, $sx)) $bp[$i][] = [$sel . ' > .pb-popup__backdrop', $img];
    }

    // «پیش زمینه» (= پس‌زمینه/حاشیه/سایه‌ی مشترک تب استایل) روی خودِ پنل؛ عرض حاشیه و حاشیه گرد ریسپانسیو — هاور: pbBuildCustomCss
    foreach (OC::panelCss($ws) as $i => $decls) {
        if ($decls) $bp[$i][] = [$dlg, $decls];
    }

    $scopedCss = NW::emitResponsive($bp);
    $layers = PP::layers($widget);
@endphp
{!! OC::assets() !!}
<style>{!! $scopedCss !!}</style>
<div class="pb-popup pb-offcanvas" id="{{ $uid }}" data-pb-popup="{{ $name }}" data-pb-offcanvas data-wid="{{ $widget['id'] ?? '' }}" data-mode="" data-toggle="1"
     data-overlay-close="{{ empty($c['preventOverlayClose']) ? '1' : '0' }}"
     data-esc="{{ empty($c['preventEscClose']) ? '1' : '0' }}"
     data-lock="{{ empty($c['disableScroll']) ? '0' : '1' }}"
     data-duration="{{ $anyAnim ? 1 : 0 }}" hidden>
    <div class="pb-popup__backdrop" aria-hidden="true"></div>
    <{{ $tag }} class="pb-popup__dialog" role="dialog" aria-modal="true" aria-label="پنل کناری" tabindex="-1">
        {!! $layers !!}
        <div class="pb-popup__body">
            @if ($pane)
                {!! renderContainer($pane, $depth + 1, [], null, $loopRecord) !!}
            @endif
        </div>
    </{{ $tag }}>
</div>
