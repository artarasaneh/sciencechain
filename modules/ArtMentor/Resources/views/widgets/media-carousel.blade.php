{{--
    ویجت «کاروسل رسانه» (media-carousel) — رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷؛ گام ۶ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹).
    منطق و فهرست مقدارها: Support\MediaCarousel؛ رفتار: public/js/artmentor/media-carousel.js (+ lightbox.js)؛
    CSS پایه: public/css/artmentor/media-carousel.css.

    مقدارهای ریسپانسیو (اسلایدها در هر مشاهده/جهت پیمایش، ارتفاع، عرض، فاصله، بندانگشتی‌ها) متغیر CSS همین نمونه‌اند
    (#pb-mcar-{شناسه}) با @media همان مرزهای سایت ⇒ runtime آن‌ها را از CSS می‌خواند و کانواس با همان @media جابه‌جا می‌شود.
--}}
@php
    use Modules\ArtMentor\Support\MediaCarousel as MC;
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c    = is_array($content ?? null) ? $content : [];
    $st   = is_array($c['mcStyle'] ?? null) ? $c['mcStyle'] : [];
    $wid  = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid  = 'pb-mcar-' . $wid;
    $sel  = '#' . $uid;

    $skin   = MC::pick($c['skin'] ?? 'carousel', MC::SKINS, 'carousel');
    $effect = $skin === 'coverflow' ? 'coverflow' : MC::pick($c['effect'] ?? 'slide', MC::EFFECTS, 'slide');
    $stack  = in_array($effect, ['fade', 'cube'], true) || $skin === 'slideshow';
    $slides = MC::slides($c);
    $n      = count($slides);

    // نمایش اسلاید صفحه‌گذاری ندارد (نوار بندانگشتی‌ها جایش است؛ پنل المنتور هم آن را پنهان می‌کند)
    $pagination = $skin === 'slideshow' ? '' : MC::pick($c['pagination'] ?? 'bullets', MC::PAGINATIONS, 'bullets');
    $arrows     = ($c['arrows'] ?? true) !== false;
    $loop       = ($c['loop'] ?? true) !== false;
    $autoplay   = ($c['autoplay'] ?? true) !== false;
    $overlay    = MC::pick($c['overlay'] ?? '', MC::OVERLAYS, '');
    $ovIcon     = MC::pick($c['overlayIcon'] ?? 'search-plus', MC::OVERLAY_ICONS, 'search-plus');
    $ovAnim     = MC::pick($c['overlayAnimation'] ?? 'fade', MC::OVERLAY_ANIMATIONS, 'fade');
    $fit        = MC::FITS[MC::pick($c['imageFit'] ?? 'cover', MC::FITS, 'cover')];
    $lazy       = ! empty($c['lazyLoad']);
    $speed      = is_numeric($c['speed'] ?? null) ? max(0, (int) $c['speed']) : 500;
    $delay      = is_numeric($c['autoplaySpeed'] ?? null) ? max(300, (int) $c['autoplaySpeed']) : 5000;
    $name       = trim((string) ($c['mcName'] ?? ''));

    // ── CSS اختصاصی همین نمونه ──
    $bp = [[], [], []];
    $spv = $stack ? [1, 1, 1] : MC::count($c, 'slidesPerView', MC::DEFAULT_SPV[$skin] ?? [3, 2, 1], 1, 10);
    $scroll = $stack ? [1, 1, 1] : MC::count($c, 'slidesToScroll', [1, 1, 1], 1, 10);
    foreach ([0, 1, 2] as $i) {
        $bp[$i][] = [$sel, ['--mc-spv:' . $spv[$i], '--mc-scroll:' . $scroll[$i]]];
    }
    $bp[0][] = [$sel, ['--mc-fit:' . $fit]];
    // «ارتفاع»: خالی در دسکتاپ ⇒ پیش‌فرض پوسته (۲۳۰px؛ نمایش اسلاید ۴۵۰px)
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sx => $i) {
        $h = NW::size($c['height' . $sx] ?? null) ?? ($i === 0 ? MC::DEFAULT_HEIGHT[$skin] : null);
        if ($h !== null) $bp[$i][] = [$sel, ['--mc-h:' . $h]];
    }
    if ($skin !== 'slideshow') {
        NW::sizeRule($bp, $sel . ' > .pb-mcar__main', 'width:%s', $c, 'width');
    }
    // تب استایل ‹ «اسلایدها» — «فاصله بینابینی» در نمایش اسلاید فاصله‌ی بندانگشتی‌هاست (اسلاید اصلی تکی است)
    NW::sizeRule($bp, $sel, ($skin === 'slideshow' ? '--mc-tgap' : '--mc-gap') . ':%s', $st, 'spaceBetween', ['value' => 10, 'unit' => 'px']);
    if ($skin === 'slideshow') {
        $tspv = MC::count($c, 'thumbsPerView', MC::DEFAULT_SPV['thumbs'], 1, 12);
        foreach ([0, 1, 2] as $i) {
            $bp[$i][] = [$sel, ['--mc-tspv:' . $tspv[$i]]];
        }
        $ratio = MC::RATIOS[MC::pick($c['thumbsRatio'] ?? '219', MC::RATIOS, '219')];
        $bp[0][] = [$sel, ['--mc-tratio:' . round($ratio, 4)]];
    }
    $slideSel = $sel . ' > .pb-mcar__main .pb-mcar__slide';
    $slideCss = [];
    if ($v = NW::color($st['slideBg'] ?? null)) $slideCss[] = 'background-color:' . $v;
    if ($v = NW::color($st['slideBorderColor'] ?? null)) $slideCss[] = 'border-color:' . $v;
    $bp[0][] = [$slideSel, $slideCss];
    $hasBorder = false;
    foreach (['', '_tablet', '_mobile'] as $sx) $hasBorder = $hasBorder || NW::box($st['slideBorderWidth' . $sx] ?? null) !== null;
    if ($hasBorder) $bp[0][] = [$slideSel, ['border-style:solid', 'border-width:0']];
    NW::boxRule($bp, $slideSel, 'border-width:%s', $st, 'slideBorderWidth');
    NW::sizeRule($bp, $slideSel, 'border-radius:%s', $st, 'slideRadius');
    NW::boxRule($bp, $slideSel, 'padding:%s', $st, 'slidePadding');

    // «ناوبری»: پیکان‌ها، صفحه‌گذاری، آیکون پخش
    NW::sizeRule($bp, $sel, '--mc-arrow-s:%s', $st, 'arrowsSize', ['value' => 20, 'unit' => 'px']);
    if ($v = NW::color($st['arrowsColor'] ?? null)) $bp[0][] = [$sel, ['--mc-arrow-c:' . $v]];
    NW::sizeRule($bp, $sel . ' > .pb-mcar__main > .pb-mcar__pagination', 'gap:%s', $st, 'dotsSpace');
    NW::sizeRule($bp, $sel, '--mc-dot-s:%s', $st, 'dotsSize');
    if ($v = NW::color($st['dotsColor'] ?? null)) {
        $bp[0][] = [$sel, ['--mc-dot-c:' . $v]];
        $bp[0][] = [$sel . ' .pb-mcar__dot:not(.is-active)', ['opacity:1']];
    }
    if ($v = NW::color($st['dotsActive'] ?? null)) $bp[0][] = [$sel, ['--mc-dot-ac:' . $v]];
    if ($v = NW::color(($st['dotsActive'] ?? '') ?: ($st['dotsColor'] ?? ''))) $bp[0][] = [$sel, ['--mc-frac-c:' . $v]];
    if ($v = NW::color($st['playColor'] ?? null)) $bp[0][] = [$sel, ['--mc-play-c:' . $v]];
    NW::sizeRule($bp, $sel, '--mc-play-s:%s', $st, 'playSize');
    $ps = is_array($st['playShadow'] ?? null) ? $st['playShadow'] : [];
    if (! empty($ps['enabled'])) {
        $pc = NW::color($ps['color'] ?? null) ?? 'rgba(0,0,0,0.3)';
        $bp[0][] = [$sel . ' .pb-mcar__play', ['filter:drop-shadow(' . (float) ($ps['x'] ?? 0) . 'px ' . (float) ($ps['y'] ?? 0) . 'px '
            . max(0, (float) ($ps['blur'] ?? 10)) . 'px ' . $pc . ')']];
    }

    // «لایت باکس» (متغیرها را lightbox.js هنگام باز شدن از همین ویجت می‌خواند)
    foreach (['lbColor' => '--mc-lb-bg', 'lbUi' => '--mc-lb-ui', 'lbUiHover' => '--mc-lb-ui-hover'] as $k => $var) {
        if ($v = NW::color($st[$k] ?? null)) $bp[0][] = [$sel, [$var . ':' . $v]];
    }
    NW::sizeRule($bp, $sel, '--mc-lb-vw:%s', $st, 'lbVideoWidth');

    $scopedCss = NW::emitResponsive($bp);

    // srcset: سهم تقریبی هر اسلاید از عرض صفحه در هر دستگاه
    $sizes = '(max-width:' . NW::mobileMax() . 'px) ' . (int) ceil(100 / $spv[2]) . 'vw, (max-width:' . NW::tabletMax() . 'px) '
           . (int) ceil(100 / $spv[1]) . 'vw, ' . (int) ceil(1200 / $spv[0]) . 'px';
    $eagerCount = (int) ceil($spv[0]);

    $imageSize = MC::pick($c['imageSize'] ?? 'full', MC::IMAGE_SIZES, 'full');
    $customW = $c['imageWidth'] ?? null;
    $img = function (array $s, int $i, bool $thumb = false) use ($sizes, $lazy, $eagerCount, $imageSize, $customW) {
        if ($s['src'] === '') {
            return '<span class="pb-mcar__ph" aria-hidden="true"></span>';
        }
        $alt = $s['alt'] !== '' ? $s['alt'] : $s['caption'];
        $attrs = \App\Support\ImageAttrs::dimensions($s['src']);
        // «رزولوشن تصویر»: «کامل» ⇒ فایل اصلی + srcset (مرورگر اندازه را انتخاب می‌کند)؛ بقیه ⇒ یک نسخه‌ی ثابت
        $src = MC::sizedSrc($s['src'], $imageSize, $customW);
        if ($src === null) {
            $src = $s['src'];
            $set = \App\Support\ResponsiveImage::srcset($s['src']);
            if ($set !== '') {
                $attrs .= ' srcset="' . e($set) . '" sizes="' . e($thumb ? '(max-width:767px) 33vw, 240px' : $sizes) . '"';
            }
        }
        $isLazy = $thumb || ($lazy && $i >= $eagerCount);

        return '<img class="pb-mcar__img" src="' . e($src) . '" alt="' . e($alt) . '"' . $attrs
             . ($isLazy ? ' loading="lazy"' : '') . ' decoding="async" draggable="false">';
    };
    $play = '<span class="pb-mcar__play" aria-hidden="true">' . MC::svg('play') . '</span>';
    $overlayHtml = function (array $s) use ($overlay, $ovIcon, $ovAnim) {
        if ($overlay === '') return '';
        $inner = $overlay === 'icon'
            ? '<span class="pb-mcar__overlay-icon">' . MC::svg($ovIcon) . '</span>'
            : '<span class="pb-mcar__overlay-text">' . e($s['caption'] !== '' ? $s['caption'] : $s['alt']) . '</span>';
        if ($overlay === 'text' && $s['caption'] === '' && $s['alt'] === '') return '';

        return '<span class="pb-mcar__overlay pb-mcar__overlay--' . $ovAnim . '" aria-hidden="true">' . $inner . '</span>';
    };
    $fa = fn ($v) => NW::fa($v);
@endphp
{!! MC::assets() !!}
<style>{!! $scopedCss !!}</style>
<div class="pb-mcar pb-mcar--{{ $skin }} pb-mcar--fx-{{ $effect }}" id="{{ $uid }}" data-pb-mcar data-wid="{{ $widget['id'] ?? '' }}"
     data-skin="{{ $skin }}" data-effect="{{ $effect }}" data-speed="{{ $speed }}" data-loop="{{ $loop ? 1 : 0 }}"
     data-autoplay="{{ $autoplay ? 1 : 0 }}" data-delay="{{ $delay }}"
     data-pause-hover="{{ ($c['pauseOnHover'] ?? true) !== false ? 1 : 0 }}" data-pause-interaction="{{ ($c['pauseOnInteraction'] ?? true) !== false ? 1 : 0 }}"
     data-thumbs-centered="{{ ! empty($c['thumbsCentered']) ? 1 : 0 }}"
     role="region" aria-roledescription="carousel" aria-label="{{ $name !== '' ? $name : 'کاروسل رسانه' }}">
    <div class="pb-mcar__main">
        <div class="pb-mcar__viewport">
            <div class="pb-mcar__track">
                @foreach($slides as $i => $s)
                    @php
                        $label = $fa($i + 1) . ' از ' . $fa($n);
                        $body = $img($s, $i) . ($s['type'] === 'video' ? $play : '') . $overlayHtml($s);
                        $v = $s['video'];
                        $cap = $s['caption'];
                    @endphp
                    <div class="pb-mcar__slide" role="group" aria-roledescription="slide" aria-label="{{ $label }}">
                        @if($s['type'] === 'video' && $v)
                            <a class="pb-mcar__media pb-mcar__media--video" href="{{ $s['href'] }}" target="_blank" rel="noopener"
                               data-pb-mlb data-lb-type="video" data-lb-embed="{{ $v['embed'] }}" data-lb-file="{{ $v['file'] }}" data-lb-caption="{{ $cap }}"
                               aria-label="{{ 'پخش ویدیو' . ($s['alt'] !== '' || $cap !== '' ? ': ' . ($cap !== '' ? $cap : $s['alt']) : '') }}">{!! $body !!}</a>
                        @elseif($s['linkType'] === 'file' && $s['src'] !== '')
                            <a class="pb-mcar__media" href="{{ $s['src'] }}" data-pb-mlb data-lb-type="image" data-lb-caption="{{ $cap }}">{!! $body !!}</a>
                        @elseif($s['linkType'] === 'custom')
                            @php
                                $rel = trim(($s['newTab'] ? 'noopener ' : '') . ($s['nofollow'] ? 'nofollow' : ''));
                                $linkAttrs = ($s['newTab'] ? ' target="_blank"' : '') . ($rel !== '' ? ' rel="' . e($rel) . '"' : '');
                            @endphp
                            <a class="pb-mcar__media" href="{{ $s['link'] }}"{!! $linkAttrs !!}>{!! $body !!}</a>
                        @else
                            <div class="pb-mcar__media{{ $s['src'] === '' ? ' pb-mcar__media--empty' : '' }}">{!! $body !!}</div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if($arrows && $n > 1)
                <button type="button" class="pb-mcar__arrow pb-mcar__arrow--prev" aria-label="اسلاید قبلی">{!! MC::svg('chevron-right') !!}</button>
                <button type="button" class="pb-mcar__arrow pb-mcar__arrow--next" aria-label="اسلاید بعدی">{!! MC::svg('chevron-left') !!}</button>
            @endif
        </div>
        @if($pagination !== '' && $n > 1)
            <div class="pb-mcar__pagination pb-mcar__pagination--{{ $pagination }}{{ ($st['paginationPosition'] ?? 'outside') === 'inside' ? ' pb-mcar__pagination--inside' : '' }}" data-type="{{ $pagination }}"></div>
        @endif
    </div>
    @if($skin === 'slideshow' && $n > 0)
        <div class="pb-mcar__thumbs">
            <div class="pb-mcar__viewport">
                <div class="pb-mcar__track">
                    @foreach($slides as $i => $s)
                        <div class="pb-mcar__slide">
                            <button type="button" class="pb-mcar__media pb-mcar__thumb{{ $s['src'] === '' ? ' pb-mcar__media--empty' : '' }}" aria-label="{{ 'نمایش اسلاید ' . $fa($i + 1) }}">{!! $img($s, $i, true) . ($s['type'] === 'video' ? $play : '') !!}</button>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
