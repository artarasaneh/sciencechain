{{--
    ویجت «سکانس اسکرول» (scroll-sequence) — رندرر PHP سایت منتشرشده (قانون ۴.۷).
    از _render_functions.blade.php با view('artmentor::widgets.scroll-sequence', [...]) صدا زده می‌شود.
    هم‌ارز کانواس: modules/ArtMentor/Resources/js/widgets/scroll-sequence.js
    runtime (پخش فریم‌ها با اسکرول + لودر): partials/widget-runtime/scripts.blade.php
    همه‌ی کلیدها با `??` (قانون ۴.۳).
--}}
@php
    $c = $content ?? [];
    $num = fn ($v, $d) => is_numeric($v) ? (float) $v : $d;
    $frames = max(1, (int) $num($c['frames'] ?? null, 100));
    $pad = max(1, min(6, (int) $num($c['padDigits'] ?? null, 3)));
    $pathD = (string) ($c['pathDesktop'] ?? '');
    $pathM = (string) ($c['pathMobile'] ?? '') ?: $pathD;
    $h = $num($c['height'] ?? null, 500);
    $hm = $num($c['heightMobile'] ?? null, 420);
    $bg = (string) ($c['bgColor'] ?? '#0b0b0c');
@endphp
<div class="pb-seq" data-pb-seq
     data-frames="{{ $frames }}" data-pad="{{ $pad }}" data-start="{{ (int) $num($c['startIndex'] ?? null, 0) }}"
     data-path="{{ $pathD }}" data-path-portrait="{{ $pathM }}"
     data-focus-x="{{ $num($c['focusX'] ?? null, 50) / 100 }}" data-focus-y="{{ $num($c['focusY'] ?? null, 50) / 100 }}"
     data-smoothing="{{ max(1, min(100, $num($c['smoothing'] ?? null, 14))) / 100 }}" data-bg="{{ $bg }}"
     style="--pb-seq-h:{{ $h }}vh;--pb-seq-hm:{{ $hm }}vh" aria-label="سکانس تصویری">
    <div class="pb-seq__sticky" style="background:{{ $bg }}">
        <canvas class="pb-seq__canvas" aria-hidden="true"></canvas>
        @if ($c['grain'] ?? true)
            <div class="pb-seq__grain" aria-hidden="true" style="opacity:{{ $num($c['grainOpacity'] ?? null, 6) / 100 }}"></div>
        @endif
        @if ($c['hint'] ?? true)
            <div class="pb-seq__hint" aria-hidden="true" style="color:{{ $c['hintColor'] ?? '#f5f3ef' }}">
                <span class="pb-seq__mouse"><span></span></span>
                <span class="pb-seq__hint-label">{{ $c['hintText'] ?? '' }}</span>
            </div>
        @endif
    </div>
    @if (($c['loader'] ?? true) && $pathD !== '')
        <div class="pb-seq__loader" role="status" aria-live="polite" style="background:{{ $c['loaderBg'] ?? '#0b0b0c' }};color:{{ $c['loaderColor'] ?? '#f5f3ef' }}">
            <div class="pb-seq__loader-inner">
                <span class="pb-seq__count"><span data-count>۰</span><small>٪</small></span>
                <span class="pb-seq__bar"><span data-bar></span></span>
                <span class="pb-seq__label">{{ $c['loaderText'] ?? '' }}</span>
            </div>
        </div>
    @endif
</div>
