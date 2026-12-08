{{--
    ویجت «نمونه کار» (portfolio) — رندرر PHP سایت (قانون ۴.۷).
    همین فایل هم سایت منتشرشده را می‌سازد (pbRenderWidget ‹ case 'portfolio') هم پیش‌نمایش کانواس
    (PageBuilderController::portfolioPreview) ⇒ صفر واگرایی کانواس/سایت.
    runtime (فیلتر متحرک، مَیسونری): public/js/artmentor/portfolio.js
    پنل: partials/widget-settings/portfolio.blade.php (محتوا) و portfolio-style.blade.php (استایل)

    ۲۰۲۶-۱۲-۰۸ — مارک‌آپ، CSS و JS از صفر با کد خودمان نوشته شد (کلاس‌های BEM ‏pb-portfolio__*).
    نسخه‌ی قبلی کلاس‌ها و CSS پایه‌ی ویجت Portfolio المنتور پرو (GPLv3) را عیناً داشت که با فروش
    محصول با مجوز غیر GPL نمی‌خواند. ظاهر و رفتار همان است: قاب با «نسبت آیتم» (aspect-ratio +
    object-fit به‌جای جابه‌جایی دستی تصویر)، روکش با عنوان وسط، نوار فیلتر، و مَیسونری.

    کوئری: همان pbLoopGridQuery() شبکه حلقه/«نوشته‌ها» (content شکلش مثل selected.loopGrid است).
    «تاکسونومی» نوار فیلتر همه‌ی تاکسونومی‌ها را پیشنهاد می‌دهد؛ اگر به منبع انتخاب‌شده تعلق نداشته
    باشد، اولین طبقه‌بندیِ همان نوع جایش می‌نشیند؛ اگر هیچ آیتمی ترمی از آن نداشته باشد نوار رندر
    نمی‌شود. برگه‌ها تاکسونومی ندارند (Honest Gap، قانون ۴.۵).
--}}
@php
    if (!function_exists('pbPortfolioSize')) {
        /** مقدار {value,unit} ⇒ «12px»؛ خالی ⇒ null. */
        function pbPortfolioSize($v, string $defUnit = 'px'): ?string {
            if (!is_array($v)) return null;
            $val = $v['value'] ?? ($v['size'] ?? '');
            if ($val === '' || $val === null || !is_numeric($val)) return null;
            $unit = preg_match('/^(px|em|rem|%|vw|vh)$/', (string) ($v['unit'] ?? '')) ? $v['unit'] : $defUnit;
            return ((float) $val) . $unit;
        }
    }
    if (!function_exists('pbPortfolioColor')) {
        function pbPortfolioColor($v): ?string {
            $v = trim((string) ($v ?? ''));
            return ($v !== '' && preg_match('/^[#a-zA-Z0-9(),.%\s-]+$/', $v)) ? $v : null;
        }
    }
    if (!function_exists('pbPortfolioTypo')) {
        /** تایپوگرافی (همان شکل _typography_field) ⇒ [desktop decls, tablet decls, mobile decls]. */
        function pbPortfolioTypo($t): array {
            $t = is_array($t) ? $t : [];
            $out = [[], [], []];
            if (!empty($t['fontFamily'])) $out[0][] = "font-family:'" . e($t['fontFamily']) . "',Vazirmatn,sans-serif";
            if (($t['fontWeight'] ?? '') !== '' && is_numeric($t['fontWeight'])) $out[0][] = 'font-weight:' . (int) $t['fontWeight'];
            foreach (['textTransform' => 'text-transform', 'fontStyle' => 'font-style', 'textDecoration' => 'text-decoration'] as $k => $prop) {
                if (!empty($t[$k]) && preg_match('/^[a-z-]+$/', (string) $t[$k])) $out[0][] = $prop . ':' . $t[$k];
            }
            foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
                foreach (['fontSize' => 'font-size', 'lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing', 'wordSpacing' => 'word-spacing'] as $k => $prop) {
                    $s = pbPortfolioSize($t[$k . $sfx] ?? null);
                    if ($s !== null) $out[$i][] = $prop . ':' . $s;
                }
            }
            return $out;
        }
    }
    if (!function_exists('pbPortfolioRadius')) {
        /** «حاشیه گرد» — کنترل چهارضلعی {top,right,bottom,left,unit} ⇒ «border-radius:..»؛ همه خالی ⇒ null. */
        function pbPortfolioRadius($r): ?string {
            if (!is_array($r)) return null;
            $vals = [];
            $any = false;
            foreach (['top', 'right', 'bottom', 'left'] as $k) {
                $v = $r[$k] ?? '';
                if ($v !== '' && $v !== null && is_numeric($v)) $any = true;
                $vals[] = (is_numeric($v) ? (float) $v : 0);
            }
            if (!$any) return null;
            $unit = preg_match('/^(px|em|rem|%)$/', (string) ($r['unit'] ?? '')) ? $r['unit'] : 'px';
            return 'border-radius:' . implode(' ', array_map(fn ($v) => $v . $unit, $vals));
        }
    }
    if (!function_exists('pbPortfolioImageSrc')) {
        /**
         * «رزولوشن تصویر» — این پروژه اندازه‌های وردپرسی ندارد؛ کوچک‌ترین نسخه‌ی WebP ساخته‌شده
         * (ResponsiveImage::WIDTHS) که از عرض اسمی آن اندازه کمتر نباشد src می‌شود، وگرنه خودِ فایل اصلی.
         * srcset کامل مثل خروجی وردپرس کنارش می‌ماند.
         */
        function pbPortfolioImageSrc(string $url, string $res): string {
            $target = ['thumbnail' => 150, 'medium' => 300, 'medium_large' => 768, 'large' => 1024, '1536x1536' => 1536, '2048x2048' => 2048][$res] ?? null;
            if ($target === null || $url === '') return $url;
            $set = \App\Support\ResponsiveImage::srcset($url);
            if ($set === '') return $url;
            $best = null;
            foreach (explode(',', $set) as $cand) {
                if (preg_match('/^\s*(\S+)\s+(\d+)w\s*$/', $cand, $m) && (int) $m[2] >= $target && ($best === null || (int) $m[2] < $best[1])) {
                    $best = [$m[1], (int) $m[2]];
                }
            }
            return $best ? $best[0] : $url;
        }
    }
    if (!function_exists('pbPortfolioTaxonomies')) {
        /** تاکسونومی‌های قابل‌انتخاب نوار فیلتر ⇒ [کلید => [نوع محتوا، رابطه‌ی Eloquent، چندتایی؟]] */
        function pbPortfolioTaxonomies(): array {
            return [
                'category'         => ['posts', 'category', false],
                'post_tag'         => ['posts', 'tags', true],
                'project_category' => ['projects', 'category', false],
                'project_tag'      => ['projects', 'tags', true],
                'product_cat'      => ['products', 'categories', true],
                'product_tag'      => ['products', 'tags', true],
                'product_brand'    => ['products', 'brand', false],
            ];
        }
    }
    if (!function_exists('pbPortfolioItemTerms')) {
        /** ترم‌های یک آیتم در تاکسونومی انتخابی ⇒ [id => name]. */
        function pbPortfolioItemTerms($model, ?array $tax): array {
            if (!$tax || !$model) return [];
            [, $rel, $many] = $tax;
            $val = $model->{$rel} ?? null;
            if (!$val) return [];
            $terms = [];
            foreach ($many ? $val : [$val] as $term) {
                if (!$term || !isset($term->id)) continue;
                // دسته/برند غیرفعال در خود سایت پنهان است ⇒ دکمه‌ی فیلتر هم نمی‌گیرد.
                if (isset($term->is_active) && !$term->is_active) continue;
                $terms[(int) $term->id] = (string) ($term->name ?? '');
            }
            return $terms;
        }
    }

    $c   = is_array($content ?? null) ? $content : [];
    $ps  = is_array($c['portfolioStyle'] ?? null) ? $c['portfolioStyle'] : [];
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'preview')) ?: 'preview';
    $uid = 'pb-pf-' . $wid;
    $sel = '#' . $uid;
    $isPreview = !empty($preview);

    // ── طرح‌بندی (محتوا ‹ طرح‌بندی) — پیش‌فرض ستون‌ها: ۳ / تبلت ۲ / موبایل ۱ ──
    $colsOf = fn ($v, $d) => (is_numeric($v) && (int) $v >= 1) ? min(6, (int) $v) : $d;
    $cols  = $colsOf($c['columns'] ?? null, 3);
    $colsT = $colsOf($c['columns_tablet'] ?? null, null);
    $colsM = $colsOf($c['columns_mobile'] ?? null, null);
    $perPage   = max(1, min(100, (int) ($c['postsPerPage'] ?? 6)));
    // «نسبت آیتم» فقط وقتی مَیسونری خاموش است اعمال می‌شود؛ خودِ مَیسونری را runtime فقط وقتی
    // ستون‌های دستگاه فعلی ≥ ۲ باشد می‌چیند (تک‌ستون = جریان عادی).
    $masonry   = !empty($c['masonry']);
    $ratio     = is_numeric($c['itemRatio'] ?? null) ? max(0.1, min(2, (float) $c['itemRatio'])) : 0.66;
    $showTitle = ($c['showTitle'] ?? true) !== false;
    $titleTag  = preg_match('/^(h[1-6]|div|span|p)$/', (string) ($c['titleTag'] ?? '')) ? $c['titleTag'] : 'h3';
    $imageRes  = (string) ($c['imageResolution'] ?? 'medium');

    // ── کوئری ──
    [$items] = pbLoopGridQuery($c, 1, $perPage);
    $itemType = pbLoopGridResolvedSource($c);

    // ── نوار فیلتر ──
    $taxKey = (string) ($c['taxonomy'] ?? '');
    $taxAll = pbPortfolioTaxonomies();
    // خالی یا مال نوع دیگر ⇒ اولین طبقه‌بندیِ همین نوع (آینه‌ی syncTaxonomy در js/widgets/portfolio.js).
    // داده‌ی ذخیره‌شده‌ی قدیمی با taxonomy='' هم این‌طوری با روشن بودن «نمایش» واقعاً نوار می‌گیرد.
    if (!isset($taxAll[$taxKey]) || $taxAll[$taxKey][0] !== $itemType) {
        $taxKey = '';
        foreach ($taxAll as $k => $def) {
            if ($def[0] === $itemType) { $taxKey = $k; break; }
        }
    }
    $tax = $taxKey !== '' ? $taxAll[$taxKey] : null;
    if ($tax && $items->isNotEmpty() && method_exists($items, 'loadMissing')) $items->loadMissing($tax[1]);

    $rows = [];
    $filterTerms = [];
    foreach ($items as $m) {
        $rec = ['source' => $itemType, 'model' => $m];
        $terms = pbPortfolioItemTerms($m, $tax);
        $filterTerms += $terms;
        $rows[] = [
            'title' => (string) pbLoopRecordField($rec, 'title'),
            'link'  => (string) pbLoopRecordField($rec, 'link'),
            'image' => (string) pbLoopRecordField($rec, 'image'),
            'terms' => array_keys($terms),
        ];
    }
    // ترتیب دکمه‌ها: الفبایی بر اساس نام ترم (مقایسه‌ی بایتی)
    uasort($filterTerms, fn ($a, $b) => strcmp($a, $b));
    $showFilter = !empty($c['showFilterBar']) && $tax && !empty($filterTerms);

    // sizes تصویر = عرض واقعی ستون در هر breakpoint (srcset از ResponsiveImage)
    $sizes = '(max-width:' . PB_BREAKPOINT_MOBILE . 'px) ' . round(100 / ($colsM ?? 1)) . 'vw, '
           . '(max-width:' . PB_BREAKPOINT_TABLET . 'px) ' . round(100 / ($colsT ?? 2)) . 'vw, '
           . round(100 / $cols) . 'vw';

    // ── CSS اختصاصی همین نمونه (هر کنترل پنل ⇒ یک قاعده با شناسه‌ی همین ویجت) ──
    $bp  = [[], [], []]; // desktop / tablet / mobile
    $gridDecl = function ($n, $colGap, $rowGap) {
        $d = [];
        if ($n !== null) $d[] = 'grid-template-columns:repeat(' . $n . ',minmax(0,1fr))';
        if ($colGap !== null) $d[] = 'column-gap:' . $colGap;
        if ($rowGap !== null) $d[] = 'row-gap:' . $rowGap;
        return $d;
    };
    $bp[0][] = [$sel . ' .pb-portfolio__grid', $gridDecl($cols, pbPortfolioSize($ps['columnGap'] ?? null), pbPortfolioSize($ps['rowGap'] ?? null))];
    $bp[1][] = [$sel . ' .pb-portfolio__grid', $gridDecl($colsT ?? 2, null, null)];
    $bp[2][] = [$sel . ' .pb-portfolio__grid', $gridDecl($colsM ?? 1, null, null)];
    if (!$masonry) {
        // «نسبت آیتم» = ارتفاع قاب ÷ عرض آن
        $bp[0][] = [$sel . ' .pb-portfolio__media', ['aspect-ratio:1/' . $ratio]];
    }
    $radius = pbPortfolioRadius($ps['borderRadius'] ?? null);
    if ($radius !== null) {
        $bp[0][] = [$sel . ' .pb-portfolio__media,' . $sel . ' .pb-portfolio__overlay', [$radius]];
    }
    if ($v = pbPortfolioColor($ps['overlayBg'] ?? null)) $bp[0][] = [$sel . ' .pb-portfolio__overlay', ['background-color:' . $v]];
    if ($v = pbPortfolioColor($ps['titleColor'] ?? null)) $bp[0][] = [$sel . ' .pb-portfolio__title', ['color:' . $v]];
    foreach (pbPortfolioTypo($ps['titleTypography'] ?? null) as $i => $decls) {
        if ($decls) $bp[$i][] = [$sel . ' .pb-portfolio__title', $decls];
    }
    // نوار فیلتر (عکس 08): «فاصله بینابینی» بین دکمه‌ها (gap)، «فاصله» زیر نوار.
    if ($v = pbPortfolioColor($ps['filterColor'] ?? null)) $bp[0][] = [$sel . ' .pb-portfolio__filter', ['color:' . $v]];
    if ($v = pbPortfolioColor($ps['filterActiveColor'] ?? null)) $bp[0][] = [$sel . ' .pb-portfolio__filter.is-active', ['color:' . $v]];
    foreach (pbPortfolioTypo($ps['filterTypography'] ?? null) as $i => $decls) {
        if ($decls) $bp[$i][] = [$sel . ' .pb-portfolio__filter', $decls];
    }
    $filterDecls = [];
    if (($sp = pbPortfolioSize($ps['filterItemSpacing'] ?? ['value' => 10, 'unit' => 'px'])) !== null) $filterDecls[] = 'column-gap:' . $sp;
    if (($fs = pbPortfolioSize($ps['filterSpacing'] ?? ['value' => 10, 'unit' => 'px'])) !== null) $filterDecls[] = 'margin-bottom:' . $fs;
    if ($filterDecls) $bp[0][] = [$sel . ' .pb-portfolio__filters', $filterDecls];

    $emit = function (array $rules): string {
        $s = '';
        foreach ($rules as [$selector, $decls]) {
            if ($decls) $s .= $selector . '{' . implode(';', $decls) . '}';
        }
        return $s;
    };
    $scopedCss = $emit($bp[0]);
    // کانواس ویرایشگر iframe نیست و فقط عرض خودش را تنگ می‌کند ⇒ @media آنجا به عرض پنجره‌ی
    // مرورگر جواب می‌دهد نه دستگاه انتخاب‌شده. پس در پیش‌نمایش، قواعد دستگاه فعال بدون @media می‌آیند.
    // کانواس: .pb-widget-preview عمداً pointer-events:none دارد (اولویت با انتخاب ویجت). دکمه‌های
    // فیلتر دوباره کلیک‌پذیر می‌شوند (کلیک همچنان تا wrapper بالا می‌رود و ویجت را هم انتخاب می‌کند).
    // همین محدودیت :hover آیتم‌ها را هم می‌کشت ⇒ «پوشش مورد» و عنوان در کانواس هیچ‌وقت ظاهر نمی‌شدند
    // (گزارش کاربر ۲۰۲۶-۱۲-۰۸). خودِ article هدف موس می‌شود ولی لینک داخلش نه ⇒ هاور کار می‌کند و کلیک
    // ویرایشگر را به آدرس آیتم نمی‌برد. روی سایت هیچ‌کدام از این قاعده‌ها نمی‌آید.
    if ($isPreview) {
        $scopedCss .= $sel . ' .pb-portfolio__filter{pointer-events:auto}'
                    . $sel . ' .pb-portfolio__item{pointer-events:auto}'
                    . $sel . ' .pb-portfolio__link{pointer-events:none}';
    }
    $device = $isPreview ? (string) ($device ?? 'desktop') : '';
    if ($device === 'tablet' || $device === 'mobile') {
        $scopedCss .= $emit($bp[1]);
        if ($device === 'mobile') $scopedCss .= $emit($bp[2]);
    } else {
        if ($t = $emit($bp[1])) $scopedCss .= '@media (max-width:' . PB_BREAKPOINT_TABLET . 'px){' . $t . '}';
        if ($t = $emit($bp[2])) $scopedCss .= '@media (max-width:' . PB_BREAKPOINT_MOBILE . 'px){' . $t . '}';
    }
@endphp
@if (empty($rows))
    @if ($isPreview)
        <div style="text-align:center;padding:40px 20px;color:#94a3b8;font-size:13px">موردی برای نمایش پیدا نشد</div>
    @endif
@else
<style>
.pb-portfolio,.pb-portfolio *,.pb-portfolio ::before,.pb-portfolio ::after{box-sizing:border-box}
.pb-portfolio__filters{display:flex;flex-wrap:wrap;justify-content:center;margin:0;padding:0;list-style:none}
.pb-portfolio__filter{margin:0;padding:8px;list-style:none;cursor:pointer}
.pb-portfolio__filter:focus-visible{outline:1px solid currentColor;outline-offset:-1px}
.pb-portfolio__grid{display:grid;align-items:start;position:relative}
.pb-portfolio__item{position:relative;margin:0;padding:0;overflow:hidden}
.pb-portfolio__item.is-hidden{display:none}
.pb-portfolio__grid.is-masonry .pb-portfolio__item{position:absolute;top:0}
.pb-portfolio__link{display:block;position:relative;text-decoration:none;box-shadow:none}
.pb-portfolio__media{overflow:hidden}
.pb-portfolio__img{display:block;width:100%;height:auto;max-width:none;max-height:none;margin:0;border:0;border-radius:0;box-shadow:none}
.pb-portfolio__grid--ratio .pb-portfolio__media{background-color:rgba(0,0,0,.1)}
.pb-portfolio__grid--ratio .pb-portfolio__img{height:100%;object-fit:cover;object-position:center}
.pb-portfolio__overlay{position:absolute;inset:0;display:flex;flex-direction:column;justify-content:center;padding:15px;overflow:hidden;text-align:center;background-color:rgba(104,114,125,.8);opacity:0;transition:opacity 1s}
.pb-portfolio__item:hover .pb-portfolio__overlay,.pb-portfolio__item:focus-within .pb-portfolio__overlay{opacity:1;transition-duration:.5s}
.pb-portfolio__title{margin:0;padding:0;color:#fff;font-size:18px;line-height:1}
{!! $scopedCss !!}
</style>
<div class="pb-portfolio" id="{{ $uid }}" data-pb-portfolio data-masonry="{{ $masonry ? '1' : '0' }}">
    @if ($isPreview && !empty($c['showFilterBar']) && !$showFilter)
        {{-- فقط کانواس: چرا نوار روشن است ولی دیده نمی‌شود (روی سایت هیچ خروجی ندارد) --}}
        <div style="text-align:center;padding:6px 10px;margin-bottom:10px;font-size:12px;color:#94a3b8;border:1px dashed #cbd5e1;border-radius:4px">{{ $tax ? 'نوار فیلتر: آیتم‌های نمایش‌داده‌شده هیچ ' . ($tax[1] === 'tags' ? 'برچسبی' : ($tax[1] === 'brand' ? 'برندی' : 'دسته‌ای')) . ' ندارند' : 'نوار فیلتر: برگه‌ها دسته یا برچسب ندارند' }}</div>
    @endif
    @if ($showFilter)
        <ul class="pb-portfolio__filters">
            <li class="pb-portfolio__filter is-active" data-filter="__all" tabindex="0" role="button" aria-pressed="true">همه</li>
            @foreach ($filterTerms as $termId => $termName)
                <li class="pb-portfolio__filter" data-filter="{{ $termId }}" tabindex="0" role="button" aria-pressed="false">{{ $termName }}</li>
            @endforeach
        </ul>
    @endif
    <div class="pb-portfolio__grid{{ $masonry ? '' : ' pb-portfolio__grid--ratio' }}">
        @foreach ($rows as $row)
            <article class="pb-portfolio__item"@if ($showFilter && $row['terms']) data-terms="{{ implode(' ', $row['terms']) }}"@endif>
                <a class="pb-portfolio__link" href="{{ $row['link'] }}">
                    <div class="pb-portfolio__media">
                        @if ($row['image'] !== '')
                            <img class="pb-portfolio__img" src="{{ pbPortfolioImageSrc($row['image'], $imageRes) }}" alt="{{ $row['title'] }}" loading="lazy" decoding="async"{!! pbImageSizeAttrs($row['image'], $sizes) !!}>
                        @endif
                    </div>
                    <div class="pb-portfolio__overlay">
                        @if ($showTitle)
                            <{{ $titleTag }} class="pb-portfolio__title">{{ $row['title'] }}</{{ $titleTag }}>
                        @endif
                    </div>
                </a>
            </article>
        @endforeach
    </div>
</div>
@endif
