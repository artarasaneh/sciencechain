{{--
    ویجت «کاروسل» (nested-carousel) — تازه (۲۰۲۶-۱۲-۰۸)، رندرر PHP سایت و کانواس نسخه‌ی ۲ (قانون ۴.۷).
    هر اسلاید یک کانتینر واقعی ($widget['children'][i]) با همان renderContainer() سایت ⇒ هر ویجت/کانتینری
    داخل اسلاید می‌رود (معادل Carousel تودرتوی المنتور پرو، با کد خودمان).

    موتور: اسکرول بومی با scroll-snap (کشیدن با انگشت/ترک‌پد، شتاب و راست‌به‌چپ را خودِ مرورگر می‌دهد) +
    runtime سبک (public/js/artmentor/nested.js) برای فلش‌ها، صفحه‌شمار، پخش خودکار و حلقه. هیچ اسلایدی کپی
    (clone) نمی‌شود ⇒ شناسه/فرم/ویدیوی داخل اسلاید تکراری نمی‌شود و کانواس همان یک نسخه را ویرایش می‌کند.
    «بی‌پایان» = بعد از آخرین اسلاید به اولی برمی‌گردد (و برعکس).

    دسترس‌پذیری (الگوی Carousel در WAI-ARIA APG): region با aria-roledescription=carousel، هر اسلاید group با
    برچسب «۲ از ۵»، فلش‌ها/نقطه‌ها دکمه‌ی واقعی با برچسب، توقف پخش خودکار با هاور/فوکوس، و بدون پخش خودکار
    وقتی کاربر «کاهش حرکت» را خواسته است.
--}}
@php
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c     = is_array($content ?? null) ? $content : [];
    $cs    = is_array($c['carStyle'] ?? null) ? $c['carStyle'] : [];
    $panes = array_values(array_filter($widget['children'] ?? [], fn ($p) => is_array($p) && ($p['type'] ?? 'container') !== 'widget'));
    $count = count($panes);
    $wid   = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid   = 'pb-ncar-' . $wid;
    $sel   = '#' . $uid;
    $fa    = fn ($n) => NW::fa($n);

    $spvOf = fn ($v) => (is_numeric($v) && (int) $v >= 1) ? min(10, (int) $v) : null;
    $spv   = $spvOf($c['slidesPerView'] ?? 3) ?? 3;
    $spvT  = $spvOf($c['slidesPerView_tablet'] ?? null);
    $spvM  = $spvOf($c['slidesPerView_mobile'] ?? null);
    $sts   = max(1, min(10, (int) ($c['slidesToScroll'] ?? 1)));
    $equal = ($c['equalHeight'] ?? true) !== false;
    $auto  = ($c['autoplay'] ?? true) !== false ? max(1000, (int) ($c['autoplaySpeed'] ?? 5000)) : 0;
    $speed = max(0, min(5000, (int) ($c['speed'] ?? 500)));
    $loop  = ($c['infinite'] ?? true) !== false;
    $arrows = ($c['arrows'] ?? true) !== false;
    $pagination = in_array($c['pagination'] ?? 'dots', ['dots', 'fraction', 'progress', 'none'], true) ? ($c['pagination'] ?? 'dots') : 'dots';
    $arrowsOutside = ($cs['arrowPosition'] ?? 'inside') === 'outside';

    // ── CSS اختصاصی همین نمونه ──
    $bp  = [[], [], []];
    $col = fn ($k, $d = null) => NW::color($cs[$k] ?? $d);
    // تبلت/موبایل خالی ⇒ ۲ و ۱ (نه بیشتر از دسکتاپ) — همان پیش‌فرض رایج سایت‌سازها
    $bp[0][] = [$sel, ['--pb-ncar-spv:' . $spv]];
    $bp[1][] = [$sel, ['--pb-ncar-spv:' . ($spvT ?? min($spv, 2))]];
    $bp[2][] = [$sel, ['--pb-ncar-spv:' . ($spvM ?? min($spvT ?? $spv, 1))]];
    NW::sizeRule($bp, $sel, '--pb-ncar-gap:%s', $cs, 'gap', ['value' => 20, 'unit' => 'px']);
    if (!$equal) $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__track', ['align-items:start']];

    // فلش‌ها
    $aSize = NW::size($cs['arrowSize'] ?? ['value' => 40, 'unit' => 'px']) ?? '40px';
    $arrow = ['width:' . $aSize, 'height:' . $aSize];
    NW::sizeRule($bp, $sel . ' > .pb-ncar__viewport > .pb-ncar__arrow', 'font-size:%s', $cs, 'arrowIconSize', ['value' => 16, 'unit' => 'px']);
    if ($v = $col('arrowColor', '#1e293b')) $arrow[] = 'color:' . $v;
    if ($v = $col('arrowBg', '#ffffff')) $arrow[] = 'background-color:' . $v;
    $abw = NW::size($cs['arrowBorderWidth'] ?? ['value' => 1, 'unit' => 'px']);
    if ($abw !== null && (float) $abw > 0) $arrow[] = 'border:' . $abw . ' solid ' . ($col('arrowBorderColor', '#e5e7eb') ?? '#e5e7eb');
    if (($v = NW::size($cs['arrowRadius'] ?? ['value' => 50, 'unit' => '%'])) !== null) $arrow[] = 'border-radius:' . $v;
    $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow', $arrow];
    $aHover = [];
    if ($v = $col('arrowColorHover')) $aHover[] = 'color:' . $v;
    if ($v = $col('arrowBgHover')) $aHover[] = 'background-color:' . $v;
    if ($aHover) $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow:hover:not(:disabled)', $aHover];
    $offset = NW::size($cs['arrowOffset'] ?? ['value' => 8, 'unit' => 'px']) ?? '0px';
    // «بیرون»: نمایشگر به‌اندازه‌ی فلش + دو برابر فاصله از دو طرف جا باز می‌کند و فلش‌ها در همان حاشیه می‌نشینند
    if ($arrows && $arrowsOutside) {
        $bp[0][] = [$sel . ' > .pb-ncar__viewport', ['padding-inline:calc(' . $aSize . ' + ' . $offset . ' * 2)']];
        $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow--prev', ['inset-inline-start:' . $offset]];
        $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow--next', ['inset-inline-end:' . $offset]];
    } else {
        $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow--prev', ['inset-inline-start:' . $offset]];
        $bp[0][] = [$sel . ' > .pb-ncar__viewport > .pb-ncar__arrow--next', ['inset-inline-end:' . $offset]];
    }

    // صفحه‌شمار
    NW::sizeRule($bp, $sel . ' > .pb-ncar__pagination', 'margin-top:%s', $cs, 'paginationSpacing', ['value' => 16, 'unit' => 'px']);
    NW::sizeRule($bp, $sel . ' > .pb-ncar__pagination .pb-ncar__dot', 'width:%s;height:%s', $cs, 'dotSize', ['value' => 8, 'unit' => 'px']);
    if ($v = $col('dotColor', '#cbd5e1')) $bp[0][] = [$sel . ' > .pb-ncar__pagination .pb-ncar__dot', ['background-color:' . $v]];
    NW::sizeRule($bp, $sel . ' > .pb-ncar__pagination > .pb-ncar__dots', 'gap:%s', $cs, 'dotGap', ['value' => 8, 'unit' => 'px']);
    if ($v = $col('dotColorActive', '#1967d2')) {
        $bp[0][] = [$sel . ' > .pb-ncar__pagination .pb-ncar__dot[aria-current="true"]', ['background-color:' . $v]];
        $bp[0][] = [$sel . ' > .pb-ncar__pagination .pb-ncar__progress-bar', ['background-color:' . $v]];
    }
    if ($v = $col('fractionColor', '#475569')) $bp[0][] = [$sel . ' > .pb-ncar__pagination > .pb-ncar__fraction', ['color:' . $v]];
    if ($v = $col('progressTrack', '#e2e8f0')) $bp[0][] = [$sel . ' > .pb-ncar__pagination > .pb-ncar__progress', ['background-color:' . $v]];

    $scopedCss = NW::emitResponsive($bp);
    $chevron = fn ($dir) => '<svg viewBox="0 0 16 16" width="1em" height="1em" aria-hidden="true" focusable="false"><path d="' . ($dir === 'right' ? 'M6 3l5 5-5 5' : 'M10 3L5 8l5 5') . '" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
@endphp
<style>{!! $scopedCss !!}</style>
<div class="pb-ncar{{ $arrows && $arrowsOutside ? ' pb-ncar--arrows-outside' : '' }}" id="{{ $uid }}" data-pb-ncar data-wid="{{ $widget['id'] ?? '' }}"
     data-autoplay="{{ $auto }}" data-pause-hover="{{ ($c['pauseOnHover'] ?? true) !== false ? '1' : '0' }}"
     data-pause-interaction="{{ ($c['pauseOnInteraction'] ?? true) !== false ? '1' : '0' }}"
     data-loop="{{ $loop ? '1' : '0' }}" data-speed="{{ $speed }}" data-scroll="{{ $sts }}"
     role="region" aria-roledescription="کاروسل" aria-label="{{ trim((string) ($c['ariaLabel'] ?? '')) !== '' ? $c['ariaLabel'] : 'اسلایدها' }}">
    <div class="pb-ncar__viewport">
    <div class="pb-ncar__track" id="{{ $uid }}-track" aria-live="{{ $auto ? 'off' : 'polite' }}">
        @foreach ($panes as $i => $pane)
            <div class="pb-ncar__slide" role="group" aria-roledescription="اسلاید" aria-label="{{ $fa($i + 1) }} از {{ $fa($count) }}" data-index="{{ $i }}">
                {!! renderContainer($pane, $depth + 1, [], null, $loopRecord) !!}
            </div>
        @endforeach
    </div>
    @if ($arrows && $count > 1)
        <button type="button" class="pb-ncar__arrow pb-ncar__arrow--prev" aria-controls="{{ $uid }}-track" aria-label="اسلاید قبلی">{!! $chevron('right') !!}</button>
        <button type="button" class="pb-ncar__arrow pb-ncar__arrow--next" aria-controls="{{ $uid }}-track" aria-label="اسلاید بعدی">{!! $chevron('left') !!}</button>
    @endif
    </div>
    @if ($pagination !== 'none' && $count > 1)
        <div class="pb-ncar__pagination">
            @if ($pagination === 'dots')
                <div class="pb-ncar__dots">
                    @foreach ($panes as $i => $pane)
                        <button type="button" class="pb-ncar__dot" data-index="{{ $i }}" aria-controls="{{ $uid }}-track" aria-label="رفتن به اسلاید {{ $fa($i + 1) }}"@if ($i === 0) aria-current="true"@endif></button>
                    @endforeach
                </div>
            @elseif ($pagination === 'fraction')
                <span class="pb-ncar__fraction"><span class="pb-ncar__fraction-current">{{ $fa(1) }}</span> / <span class="pb-ncar__fraction-total">{{ $fa($count) }}</span></span>
            @else
                <span class="pb-ncar__progress" role="presentation"><span class="pb-ncar__progress-bar" style="width:{{ round(100 / max(1, $count), 3) }}%"></span></span>
            @endif
        </div>
    @endif
</div>
