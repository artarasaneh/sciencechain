{{--
    ویجت «گالری سه‌بعدی» (gallery-3d) — رندرر PHP سایت (قانون ۴.۷). دو چیدمان: ring | tunnel.
    هم‌ارز کانواس: modules/ArtMentor/Resources/js/widgets/gallery-3d.js
    runtime (چرخش/عمق با اسکرول، کشیدن، lightbox): partials/widget-runtime/scripts.blade.php

    ۲۰۲۶-۱۱-۱۶: `pbImageSizeAttrs()` (منبع واحد در `_render_functions.blade.php`) ⇒ ابعاد صریح +
    srcset/WebP. این ویجت در خزش سایت ظاهر نشد چون هیچ صفحه‌ی زنده‌ای با تصویر محلی از آن استفاده
    نمی‌کند؛ ولی همان ایراد سه ویجت دیگر را داشت و به‌محض استفاده بروز می‌کرد. اندازه‌ی نمایش با
    CSS (`.pb-g3d__img`) تعیین می‌شود، پس این صفت‌ها اثر بصری ندارند.
--}}
@php
    $c = $content ?? [];
    $num = fn ($v, $d) => is_numeric($v) ? (float) $v : $d;
    $layout = ($c['layout'] ?? 'ring') === 'tunnel' ? 'tunnel' : 'ring';
    $images = array_values(array_filter(array_map(
        fn ($i) => is_string($i) ? ['src' => $i, 'alt' => ''] : (array) $i,
        (array) ($c['images'] ?? [])
    ), fn ($i) => ($i['src'] ?? '') !== ''));
    $n = count($images);
    $tag = preg_match('/^(h[1-6]|div|p)$/', (string) ($c['titleTag'] ?? '')) ? $c['titleTag'] : 'h2';
    $stickyH = $num($c['stickyHeight'] ?? null, 100);
    $stickyMax = $num($c['stickyMax'] ?? null, 0);
    $top = $num($c['topOffset'] ?? null, 0);
    $len = $num($c['scrollLength'] ?? null, 420);
    // بلوک چسبان کوتاه‌تر از صفحه (مثل نسخه‌ی صفحه‌ی اول طرح): وسط ناحیه‌ی زیر سربرگ می‌ایستد.
    // فقط «حلقه» حالت چسبان کوتاه دارد؛ «پرواز در عمق» همیشه تمام‌صفحه است و «فاصله از بالا» فقط padding بالای آن است.
    $sh = $layout !== 'ring' ? null : ($stickyMax > 0
        ? "min(calc({$stickyH}svh - {$top}px - 32px), {$stickyMax}px)"
        : ($stickyH < 100 || $top > 0 ? "calc({$stickyH}svh - {$top}px)" : null));
    $alt = fn ($i, $k) => ($i['alt'] ?? '') !== '' ? $i['alt'] : 'تصویر ' . ($k + 1);
    $vars = '--pb-g3d-r:' . $num($c['radius'] ?? null, 18) . 'px;--pb-g3d-vw:' . $num($c['itemSize'] ?? null, 22) . 'vw;--pb-g3d-min:'
        . $num($c['itemMin'] ?? null, 200) . 'px;--pb-g3d-max:' . $num($c['itemMax'] ?? null, 330) . 'px;--step:' . ($n ? round(360 / $n, 4) : 36) . 'deg;';
    $secStyle = $vars . ($sh ? "height:calc({$sh} + {$len}vh);" : "height:{$len}vh;");
    $stickyStyle = $sh
        ? "top:calc({$top}px + (100svh - {$top}px - {$sh}) / 2);height:{$sh};overflow:visible;"
        : 'padding-top:' . ($top + 20) . 'px;';
    if ($layout === 'tunnel') {
        $stickyStyle .= 'background:radial-gradient(60% 60% at 50% 55%, ' . ($c['glowColor'] ?? 'transparent') . ', transparent 70%);';
    }
@endphp
<section class="pb-g3d pb-g3d--{{ $layout }} {{ $sh ? 'pb-g3d--compact' : '' }} {{ ($c['reflection'] ?? true) ? 'pb-g3d--reflect' : '' }}"
         data-pb-g3d="{{ $layout }}" data-lightbox-on="{{ ($c['lightbox'] ?? true) ? '1' : '0' }}" data-accent="{{ $c['accentColor'] ?? '#ff6a00' }}"
         style="{{ $secStyle }}">
    <div class="pb-g3d__sticky" style="{{ $stickyStyle }}">
        @if (($c['title'] ?? '') !== '')
            <{{ $tag }} class="pb-g3d__title" style="font-size:{{ $num($c['titleSize'] ?? null, 24) }}px;color:{{ $c['titleColor'] ?? 'inherit' }}">{{ $c['title'] }}</{{ $tag }}>
        @endif
        @if ($layout === 'ring')
            <div class="pb-g3d__stage"><div class="pb-g3d__ring">
                @foreach ($images as $k => $im)
                    <button type="button" class="pb-g3d__item" data-g3d-lb="{{ $k }}" style="--i:{{ $k }}" aria-label="نمایش بزرگ {{ $alt($im, $k) }}"><span class="pb-g3d__frame"><img class="pb-g3d__img" src="{{ $im['src'] }}" alt="{{ $alt($im, $k) }}"{!! pbImageSizeAttrs($im['src']) !!} decoding="async" draggable="false" loading="lazy"></span></button>
                @endforeach
            </div></div>
        @else
            <div class="pb-g3d__space">
                @foreach ($images as $k => $im)
                    <button type="button" class="pb-g3d__item" data-g3d-lb="{{ $k }}" aria-label="نمایش بزرگ {{ $alt($im, $k) }}"><span class="pb-g3d__frame"><img class="pb-g3d__img" src="{{ $im['src'] }}" alt="{{ $alt($im, $k) }}"{!! pbImageSizeAttrs($im['src']) !!} decoding="async" draggable="false"></span></button>
                @endforeach
            </div>
        @endif
    </div>
</section>
