{{--
    ویجت «جستجو» (search-bar؛ Search المنتور پرو با نتایج زنده) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ گام ۶ نقشه‌ی
    راه، ویجت ۵ از ۱۱، ۲۰۲۶-۱۲-۰۹؛ ارتقای همان «نوار جستجو» به تصمیم کاربر). منطق (نگاشت داده‌ی قدیمی، توکن، کوئری،
    نتایج): Support\SearchWidget؛ CSS پایه: public/css/artmentor/search.css؛ رفتار: public/js/artmentor/search.js.

    مارک‌آپ: form[role=search] = «فیلد جستجو» (آیکون ورودی، input، دکمه‌ی «پاک کردن») + «دکمه ثبت» (ارسال با «کلید Enter»
    ⇒ بدون دکمه). نتایج زنده (data-live) در کشوی .pb-sw__results، داخل قاب فیلد («عرض کشو: فیلد جستجو») یا زیر کل ویجت
    («عرض ویجت»). همه‌ی ظاهر هر نمونه با شناسه‌ی همان نمونه (#pb-sw-{id}) در <style> همین‌جا نوشته می‌شود.
--}}
@php
    use Modules\ArtMentor\Support\SearchWidget as SW;
    use Modules\ArtMentor\Support\MegaMenuWidget as MM;
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c  = SW::normalize(is_array($content ?? null) ? $content : []);
    $st = $c['swStyle'];
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid = 'pb-sw-' . $wid;
    $S   = '#' . $uid;

    [$action, $param, $scopeToken] = SW::action($c);
    $trigger = MM::pick($c['trigger'] ?? null, ['button', 'enter', 'both'], 'both');
    $live    = ! empty($c['liveResults']);
    $settings = SW::settings($c);
    $inputIcon = NW::icon($c['inputIcon'] ?? '');
    $clearIcon = NW::icon($c['clearIcon'] ?? '') ?: '<span aria-hidden="true">×</span>';
    $btnIcon   = NW::icon($c['buttonIcon'] ?? '');
    $btnText   = trim((string) ($c['buttonText'] ?? ''));
    $placeholder = (string) ($c['placeholder'] ?? '');
    $resInField = ($st['dropdownWidth'] ?? 'field') !== 'widget';

    // ── CSS اختصاصی همین نمونه — سه دسته (دسکتاپ/تبلت/موبایل)؛ فیلدهای ریسپانسیو key / key_tablet / key_mobile ──
    $bp = [[], [], []];
    $F = $S . ' .pb-sw__field';
    $IN = $S . ' .pb-sw__input';
    $B = $S . ' .pb-sw__submit';
    $R = $S . ' .pb-sw__results';
    $G = $S . ' .pb-sw__grid';
    $col = fn ($k) => NW::color($st[$k] ?? null);
    $ms = fn ($k) => is_numeric($st[$k] ?? null) ? max(0, min(5000, (int) $st[$k])) : null;
    $push = function (string $sel, array $d) use (&$bp) { if ($d) $bp[0][] = [$sel, $d]; };
    $typo = function (string $sel, $t) use (&$bp) {
        [$a, $b, $m] = NW::typography($t ?? []);
        if ($a) $bp[0][] = [$sel, $a];
        if ($b) $bp[1][] = [$sel, $b];
        if ($m) $bp[2][] = [$sel, $m];
    };
    $border = function (string $sel, $b) use (&$bp) {
        [$b0, $b1, $b2] = MM::borderCss($b);
        if ($b0) $bp[0][] = [$sel, $b0];
        if ($b1) $bp[1][] = [$sel, $b1];
        if ($b2) $bp[2][] = [$sel, $b2];
    };

    NW::sizeRule($bp, $S, 'width:%s', $st, 'widgetWidth');

    // «فیلد جستجو»: تایپوگرافی + رنگ نگهدارنده؛ نرمال / کانون (focus-within)
    $typo($IN, $st['fieldTypo'] ?? null);
    if ($v = $col('placeholderColor')) $push($IN . '::placeholder', ['color:' . $v]);
    foreach (['' => $F, 'Focus' => $F . ':focus-within'] as $k => $sel) {
        $d = MM::bgCss($st['fieldBg' . $k] ?? null);
        if ($v = $col('fieldColor' . $k)) { $push(($k ? $F . ':focus-within' : $F) . ' .pb-sw__input', ['color:' . $v]); }
        if ($v = $col('fieldIconColor' . $k)) { $push($sel . ' .pb-sw__icon', ['color:' . $v]); }
        if ($v = MM::shadowCss($st['fieldShadow' . $k] ?? null)) $d[] = $v;
        $push($sel, $d);
        $border($sel, $st['fieldBorder' . $k] ?? null);
    }
    if (($t = $ms('fieldTransition')) !== null) $push($F, ['transition-duration:' . $t . 'ms']);
    NW::boxRule($bp, $F, 'border-radius:%s', $st, 'fieldRadius');
    NW::boxRule($bp, $F, 'padding:%s', $st, 'fieldPadding');
    NW::sizeRule($bp, $S . ' .pb-sw__form', 'gap:%s', $st, 'gap');

    // «پاک کردن»
    NW::sizeRule($bp, $S . ' .pb-sw__clear', 'font-size:%s', $st, 'clearSize');
    if ($v = $col('clearColor')) $push($S . ' .pb-sw__clear', ['color:' . $v]);
    if ($v = $col('clearColorHover')) $push($S . ' .pb-sw__clear:hover', ['color:' . $v]);
    if (($t = $ms('clearTransition')) !== null) $push($S . ' .pb-sw__clear', ['transition-duration:' . $t . 'ms']);

    // «دکمه ثبت»: تایپوگرافی؛ نرمال / هاور
    $typo($B, $st['btnTypo'] ?? null);
    foreach (['' => $B, 'Hover' => $B . ':hover'] as $k => $sel) {
        $d = [];
        if ($v = $col('btnColor' . $k)) $d[] = 'color:' . $v;
        $d = array_merge($d, MM::bgCss($st['btnBg' . $k] ?? null));
        if ($v = MM::shadowCss($st['btnShadow' . $k] ?? null)) $d[] = $v;
        $push($sel, $d);
        $border($sel, $st['btnBorder' . $k] ?? null);
    }
    if (($t = $ms('btnTransition')) !== null) $push($B, ['transition-duration:' . $t . 'ms']);
    NW::boxRule($bp, $B, 'border-radius:%s', $st, 'btnRadius');
    NW::boxRule($bp, $B, 'padding:%s', $st, 'btnPadding');

    // «نتایج»: قاب کشو + شبکه‌ی ستون‌ها
    $d = MM::bgCss($st['resBg'] ?? null);
    if ($v = MM::shadowCss($st['resShadow'] ?? null)) $d[] = $v;
    $push($R, $d);
    $border($R, $st['resBorder'] ?? null);
    NW::boxRule($bp, $R, 'border-radius:%s', $st, 'resRadius');
    NW::boxRule($bp, $R, 'padding:%s', $st, 'resPadding');
    NW::sizeRule($bp, $R, 'margin-top:%s', $st, 'resDistance');
    if (! empty($st['resCustomWidth'])) {
        NW::sizeRule($bp, $R, 'width:%s;inset-inline-end:auto', $st, 'resWidth');
    }
    NW::sizeRule($bp, $R, 'max-height:%s', $st, 'resMaxHeight');
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sx => $i) {
        $n = $c['columns' . $sx] ?? null;
        if (is_numeric($n) && (int) $n >= 1) $bp[$i][] = [$G, ['grid-template-columns:repeat(' . min(6, (int) $n) . ',minmax(0,1fr))']];
    }
    if (! empty($c['equalHeight'])) $push($G, ['align-items:stretch']);
    NW::sizeRule($bp, $G, 'column-gap:%s', $st, 'colGap');
    NW::sizeRule($bp, $G, 'row-gap:%s', $st, 'rowGap');
    $scopedCss = NW::emitResponsive($bp);

    $results = '<div class="pb-sw__results" id="' . $uid . '-r" role="region" aria-label="نتایج جستجو" aria-live="polite" hidden></div>';
@endphp
<style>{!! $scopedCss !!}</style>
<div class="pb-sw{{ ! empty($c['equalHeight']) ? ' pb-sw--eq' : '' }}" id="{{ $uid }}" data-pb-sw data-trigger="{{ $trigger }}"
     @if ($live) data-live="1" data-token="{{ SW::token($settings) }}" data-min="{{ $settings['min'] }}" data-loader="{{ ! empty($c['loader']) ? '1' : '0' }}" data-url="{{ route('builder.search.results') }}" @endif>
    <form class="pb-sw__form" role="search" action="{{ $action }}" method="get">
        <div class="pb-sw__wrap">
            <div class="pb-sw__field">
                @if ($inputIcon !== '')
                    <label class="pb-sw__icon" for="{{ $uid }}-q">{!! $inputIcon !!}</label>
                @endif
                <input class="pb-sw__input" id="{{ $uid }}-q" type="search" name="{{ $param }}" value="" placeholder="{{ $placeholder }}"
                       aria-label="{{ $placeholder !== '' ? $placeholder : 'جستجو' }}" autocomplete="{{ ! empty($c['autocomplete']) ? 'on' : 'off' }}"
                       @if ($live) aria-controls="{{ $uid }}-r" aria-expanded="false" @endif>
                <button type="button" class="pb-sw__clear" aria-label="پاک کردن جستجو" tabindex="-1">{!! $clearIcon !!}</button>
            </div>
            @if ($live && $resInField){!! $results !!}@endif
        </div>
        @if ($trigger !== 'enter')
            <button type="submit" class="pb-sw__submit{{ MM::hoverClass($st['btnHoverAnim'] ?? '') }}"@if ($btnText === '') aria-label="جستجو"@endif>{!! $btnIcon !!}@if ($btnText !== '')<span>{{ $btnText }}</span>@endif</button>
        @endif
        {{-- دامنه‌ی «کوئری» برای صفحه‌ی نتایج بعد از Enter (بعد از فیلد ⇒ آدرس ‎?q=…&pbs=…‎) --}}
        @if ($scopeToken !== '')<input type="hidden" name="{{ SW::PAGE_PARAM }}" value="{{ $scopeToken }}">@endif
    </form>
    @if ($live && ! $resInField){!! $results !!}@endif
</div>
{!! SW::assets() !!}
