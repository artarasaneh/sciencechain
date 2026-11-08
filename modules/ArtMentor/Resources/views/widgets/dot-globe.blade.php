{{--
    ویجت «کره‌ی نقطه‌ای» (dot-globe) — رندرر PHP سایت (قانون ۴.۷).
    هم‌ارز کانواس (SVG ثابت با همان فرمول): modules/ArtMentor/Resources/js/widgets/dot-globe.js
    runtime (چرخش canvas، قوس‌ها، کشیدن): partials/widget-runtime/scripts.blade.php
--}}
@php
    $c = $content ?? [];
    $num = fn ($v, $d) => is_numeric($v) ? (float) $v : $d;
    $justify = ['right' => 'flex-start', 'left' => 'flex-end'][$c['align'] ?? ''] ?? 'center';
    $drag = (bool) ($c['draggable'] ?? true);
@endphp
<div class="pb-globe {{ $drag ? 'pb-globe--drag' : '' }}" aria-hidden="true"
     style="justify-content:{{ $justify }};--pb-globe-size:{{ $num($c['size'] ?? null, 500) }}px;--pb-globe-size-m:{{ $num($c['sizeMobile'] ?? null, 380) }}px">
    <canvas class="pb-globe__canvas" data-pb-globe
            data-dots="{{ (int) max(50, min(4000, $num($c['dots'] ?? null, 1100))) }}" data-arcs="{{ (int) max(0, min(40, $num($c['arcs'] ?? null, 8))) }}"
            data-dot="{{ $c['dotColor'] ?? '#ff783c' }}" data-arc="{{ $c['arcColor'] ?? '#ffaa6e' }}" data-particle="{{ $c['particleColor'] ?? '#ffffff' }}"
            data-glow="{{ $c['glowColor'] ?? '#ff6a00' }}" data-speed="{{ $num($c['speed'] ?? null, 28) }}" data-drag="{{ $drag ? '1' : '0' }}"></canvas>
</div>
