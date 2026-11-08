{{--
    ویجت «نوار پیشرفت مطالعه» (reading-progress) — رندرر PHP (قانون ۴.۷). هم‌ارز js/widgets/reading-progress.js
--}}
@php($c = $content ?? [])
<div class="pb-rp" data-pb-rp data-target="{{ $c['target'] ?? '' }}" aria-hidden="true"
     style="height:{{ is_numeric($c['height'] ?? null) ? $c['height'] : 3 }}px;z-index:{{ (int) ($c['zIndex'] ?? 60) }}">
    <span style="background:linear-gradient(90deg,{{ $c['colorFrom'] ?? '#ffb26b' }},{{ $c['colorTo'] ?? '#ff6a00' }})"></span>
</div>
