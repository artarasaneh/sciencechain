{{--
    ویجت «کارت‌های پشته‌ای» (stacked-cards) — رندرر PHP سایت (قانون ۴.۷).
    هم‌ارز کانواس: modules/ArtMentor/Resources/js/widgets/stacked-cards.js (cardInnerHTML/cssVars)
    runtime (ورق خوردن با اسکرول، نشانگر، کج‌شدن با ماوس): partials/widget-runtime/scripts.blade.php
    «تصویر» هر کارت کد HTML/SVG خامِ مدیر است (مثل ویجت HTML) — عمداً escape نمی‌شود.
--}}
@php
    $c = $content ?? [];
    $num = fn ($v, $d) => is_numeric($v) ? (float) $v : $d;
    $items = array_values(array_filter((array) ($c['items'] ?? []), 'is_array'));
    $tag = preg_match('/^(h[1-6]|div|p)$/', (string) ($c['titleTag'] ?? '')) ? $c['titleTag'] : 'h2';
    $top = $num($c['topOffset'] ?? null, 0);
    $vars = '--pb-deck-accent:' . ($c['accentColor'] ?? '#ff6a00') . ';--pb-deck-card:' . ($c['cardColor'] ?? '#150a04')
        . ';--pb-deck-glow:' . ($c['cardGlow'] ?? 'transparent') . ';--pb-deck-r:' . $num($c['cardRadius'] ?? null, 30)
        . 'px;--pb-deck-w:' . $num($c['cardMaxWidth'] ?? null, 1100) . 'px;--pb-deck-h:' . $num($c['cardHeight'] ?? null, 520)
        . 'px;--pb-deck-tc:' . ($c['cardTitleColor'] ?? '#fff') . ';--pb-deck-xc:' . ($c['cardTextColor'] ?? 'rgba(245,243,239,.72)')
        . ';--pb-deck-len:' . $num($c['scrollLength'] ?? null, 420) . 'vh;';
@endphp
<section class="pb-deck" data-pb-deck data-tilt="{{ ($c['tilt'] ?? true) ? '1' : '0' }}" style="{{ $vars }}">
    <div class="pb-deck__sticky" style="padding-top:calc({{ $top }}px + clamp(16px, 3vh, 40px))">
        @if ($c['sectionGlow'] ?? true)
            <div class="pb-deck__glow" aria-hidden="true"></div>
        @endif
        <div class="pb-deck__head">
            @if (($c['title'] ?? '') !== '')
                <{{ $tag }} class="pb-deck__heading" style="font-size:{{ $num($c['titleSize'] ?? null, 24) }}px;color:{{ $c['titleColor'] ?? 'inherit' }}">{{ $c['title'] }}</{{ $tag }}>
            @else
                <span></span>
            @endif
            @if (($c['showSteps'] ?? true) && count($items) > 1)
                <ol class="pb-deck__steps" aria-label="مراحل">
                    @foreach ($items as $k => $it)
                        <li><button type="button" class="pb-deck__step" data-go="{{ $k }}" aria-label="{{ $it['title'] ?? '' }}"><span></span></button></li>
                    @endforeach
                </ol>
            @endif
        </div>
        <div class="pb-deck__stack">
            @foreach ($items as $k => $it)
                @php($lines = array_values(array_filter(array_map('trim', explode("\n", (string) ($it['list'] ?? ''))), fn ($s) => $s !== '')))
                <article class="pb-deck__card" data-index="{{ $k }}">
                    <div class="pb-deck__inner">
                        <div class="pb-deck__copy">
                            <h3 class="pb-deck__title">{{ $it['title'] ?? '' }}</h3>
                            <ul class="pb-deck__list">
                                @foreach ($lines as $line)<li>{{ $line }}</li>@endforeach
                            </ul>
                        </div>
                        {{-- ۲۰۲۶-۱۱-۱۶: «نمای کارت» HTMLِ ذخیره‌شده‌ی خودِ مدیر است (می‌تواند <img>
                             داشته باشد) ⇒ همان مسیر ویجت‌های `html`/`richtext`: ContentImages.
                             این‌جا pbImageSizeAttrs کار نمی‌کند چون تگ را رندرر نمی‌سازد. --}}
                        <div class="pb-deck__visual" aria-hidden="true">{!! \App\Support\ContentImages::optimize($it['visual'] ?? '') !!}</div>
                        <span class="pb-deck__sweep" aria-hidden="true"></span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
