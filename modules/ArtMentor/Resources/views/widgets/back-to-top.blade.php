{{--
    ویجت «بازگشت به بالا» (back-to-top) — رندرر PHP سایت (قانون ۴.۷). هم‌ارز markup() در
    modules/ArtMentor/Resources/js/widgets/back-to-top.js. runtime: [data-pb-btt] در widget-runtime/scripts.
--}}
@php
    $c = $content ?? [];
    $s = is_numeric($c['size'] ?? null) ? (float) $c['size'] : 48;
    $pos = ['right' => 'right:0', 'left' => 'left:0'][$c['align'] ?? ''] ?? 'left:50%;translate:-50% 0';
@endphp
<div class="pb-btt" data-pb-btt style="height:{{ $s }}px">
    @if ($c['line'] ?? true)
        <div class="pb-btt__line" style="background:{{ $c['lineColor'] ?? 'rgba(255,255,255,.08)' }};--sweep:{{ $c['sweepColor'] ?? '#ff6a00' }}"></div>
    @endif
    <button type="button" class="pb-btt__btn" aria-label="بازگشت به بالا"
            style="{{ $pos }};width:{{ $s }}px;height:{{ $s }}px;--bg:{{ $c['bg'] ?? '#120803' }};--bgh:{{ $c['bgHover'] ?? '#2a1206' }};color:{{ $c['iconColor'] ?? '#ffffff' }}">
        @if ($c['ring'] ?? true)
            <svg class="pb-btt__ring" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" style="stroke:{{ $c['trackColor'] ?? 'rgba(255,255,255,.12)' }}"/><circle class="pb-btt__fill" cx="24" cy="24" r="22" style="stroke:{{ $c['ringColor'] ?? '#ff6a00' }}"/></svg>
        @endif
        <svg class="pb-btt__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
    </button>
</div>
