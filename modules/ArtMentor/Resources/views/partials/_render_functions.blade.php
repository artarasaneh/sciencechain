@php
// ── SHAPE DIVIDER SVG PATHS ───────────────────────────────────────────────
if (!function_exists('pbShapeDividers')) {
    function pbShapeDividers(array $container): string {
        $paths = [
            'wave'          => 'M0,50 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z',
            'curve'         => 'M0,100 C250,0 750,0 1000,100 Z',
            'drops'         => 'M0,100 L0,60 Q25,30 50,60 Q75,30 100,60 Q125,30 150,60 Q175,30 200,60 Q225,30 250,60 Q275,30 300,60 Q325,30 350,60 Q375,30 400,60 Q425,30 450,60 Q475,30 500,60 Q525,30 550,60 Q575,30 600,60 Q625,30 650,60 Q675,30 700,60 Q725,30 750,60 Q775,30 800,60 Q825,30 850,60 Q875,30 900,60 Q925,30 950,60 Q975,30 1000,60 L1000,100 Z',
            'triangles'     => 'M0,100 L50,0 L100,100 L150,0 L200,100 L250,0 L300,100 L350,0 L400,100 L450,0 L500,100 L550,0 L600,100 L650,0 L700,100 L750,0 L800,100 L850,0 L900,100 L950,0 L1000,100 Z',
            'clouds'        => 'M0,100 L0,70 Q50,30 100,70 Q150,30 200,70 Q250,30 300,70 Q350,30 400,70 Q450,30 500,70 Q550,30 600,70 Q650,30 700,70 Q750,30 800,70 Q850,30 900,70 Q950,30 1000,70 L1000,100 Z',
            'mountains'     => 'M0,100 L0,80 L100,20 L200,65 L300,10 L400,55 L500,25 L600,70 L700,15 L800,50 L900,30 L1000,60 L1000,100 Z',
            'split'         => 'M0,0 L1000,100 L0,100 Z',
            'tilt'          => 'M0,100 L1000,0 L1000,100 Z',
            'arrow'         => 'M0,0 L500,100 L1000,0 Z',
            'pyramids'      => 'M0,100 L125,0 L250,100 L375,0 L500,100 L625,0 L750,100 L875,0 L1000,100 Z',
            'waves-pattern' => 'M0,70 C200,100 400,40 600,70 C800,100 900,50 1000,70 L1000,100 L0,100 Z',
        ];
        $dividers = $container['style']['shapeDividers'] ?? [];
        $result   = '';
        foreach (['top', 'bottom'] as $position) {
            $cfg  = $dividers[$position] ?? [];
            $type = $cfg['type'] ?? 'none';
            if ($type === 'none' || empty($paths[$type])) continue;
            $posStyle  = $position === 'top' ? 'top:0' : 'bottom:0';
            $transform = !empty($cfg['flip']) ? 'scaleX(-1)' : 'none';
            $zIndex    = !empty($cfg['front']) ? 2 : 0;
            $height    = (int)($cfg['height'] ?? 100);
            $width     = (int)($cfg['width']  ?? 100);
            $color     = htmlspecialchars($cfg['color'] ?? '#ffffff', ENT_QUOTES);
            $path      = $paths[$type];
            $result   .= "<div style=\"position:absolute;left:0;right:0;{$posStyle};height:{$height}px;"
                       . "width:100%;overflow:hidden;z-index:{$zIndex};transform:{$transform};line-height:0\">"
                       . "<svg viewBox=\"0 0 1000 100\" preserveAspectRatio=\"none\" "
                       . "style=\"display:block;margin:0 auto;width:{$width}%;height:100%;fill:{$color}\">"
                       . "<path d=\"{$path}\"/></svg></div>\n";
        }
        return $result;
    }
}

// ── RESPONSIVE BREAKPOINTS (Phase 5.1/5.4) — single named source, mirrored
// by CANVAS_BREAKPOINTS in modules/ArtMentor/Resources/js/pagebuilder.js (the editor's own
// canvas-resize constant). PHP and JS can't literally share one constant
// across languages; keep these two values in sync by convention. ────────
if (!defined('PB_BREAKPOINT_TABLET')) define('PB_BREAKPOINT_TABLET', 1024);
if (!defined('PB_BREAKPOINT_MOBILE')) define('PB_BREAKPOINT_MOBILE', 767);

// ── SPACING LONGHAND HELPER ───────────────────────────────────────────────
// Phase 4 gave containers empty-string padding/margin sides by default and
// fixed the JS-side style generator to emit independent longhand properties
// per side instead of one shorthand (a single empty side makes a shorthand
// like "margin:10px px px px" invalid CSS, silently dropping the WHOLE
// declaration — including sides the user DID set). This is the same fix,
// PHP-side, shared by both the desktop and the tablet/mobile emitters below
// — the desktop emitter had never been fixed and was serving broken CSS to
// real site visitors for any container created after Phase 4.
if (!function_exists('pbSpacingLonghand')) {
    function pbSpacingLonghand(?array $vals, string $prop): string {
        if (!$vals || !isset($vals['unit'])) return '';
        $unit = $vals['unit'];
        $out  = [];
        foreach (['top', 'right', 'bottom', 'left'] as $side) {
            $v = $vals[$side] ?? '';
            if ($v === '' || $v === null) continue;
            $out[] = "{$prop}-{$side}:{$v}{$unit}";
        }
        return implode(';', $out);
    }
}

if (!function_exists('pbMediaStreamUrl')) {
    // بازنویسی URL ویدیوهای خودِ همین سایت به مسیر Range-aware
    // (PageBuilderController::mediaStream()) — رفع باگ واقعی «ویدیوی
    // آپلودشده پخش نمی‌شه» (2026-08-25): `php artisan serve` به هدر
    // Range پاسخ درست نمی‌ده، اکثر مرورگرها بدون اون اصلاً پخش رو شروع
    // نمی‌کنن. فقط لینک‌هایی که واقعاً روی همین میزبان هستن (یا
    // 127.0.0.1/localhost قدیمی، از قبل از رفع APP_URL در ادامه ۷۷)
    // *و* مسیرشون زیر storage/ هست بازنویسی می‌شن — لینک‌های خارجی
    // واقعی (یوتیوب، ویمیو، هر جای دیگه) کاملاً دست‌نخورده می‌مونن.
    function pbMediaStreamUrl(string $url): string {
        if ($url === '') return $url;
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && !in_array($host, ['127.0.0.1', 'localhost', request()->getHost()], true)) {
            return $url;
        }
        if (!preg_match('#/storage/(.+)$#', $url, $m)) {
            return $url;
        }
        return url('/api/builder/media-stream/' . $m[1]);
    }
}

if (!function_exists('pbVideoPlayIconHtml')) {
    // آیکون پخش روی «پوشش روی تصویر» ویجت ویدیو — آینه‌ی دقیق
    // videoPlayIconHtml() سمت کانواس (pagebuilder.js). سه حالت دقیقاً
    // مطابق ICONS control واقعی Widget_Video المنتور: پیش‌فرض/کتابخانه/
    // SVG آپلودی.
    function pbVideoPlayIconHtml(array $content): string {
        if (empty($content['showPlayIcon'])) return '';
        $type = $content['playIconType'] ?? 'default';
        // اندازه (تب استایل، «پوشش روی تصویر») — مقدار دسکتاپ؛ تبلت/موبایل
        // در pbBuildResponsiveCss() جدا اعمال می‌شن. رنگ فقط روی آیکون‌فونت
        // (پیش‌فرض/کتابخانه) معنی داره — تصویر SVG آپلودی با CSS color قابل
        // تغییر نیست.
        $sizeRaw = $content['playIconSize'] ?? null;
        $size = (is_array($sizeRaw) && ($sizeRaw['value'] ?? '') !== '')
            ? $sizeRaw['value'] . (($sizeRaw['unit'] ?? '') ?: 'px')
            : '64px';
        $color = htmlspecialchars(($content['playIconColor'] ?? '') ?: '#fff');
        if ($type === 'svg' && !empty($content['playIconSvg'])) {
            return '<img src="' . htmlspecialchars($content['playIconSvg']) . '" style="width:' . $size . ';height:' . $size . ';display:block">';
        }
        if ($type === 'library' && !empty($content['playIconClass'])) {
            return '<i class="' . htmlspecialchars($content['playIconClass']) . '" style="font-size:' . $size . ';color:' . $color . '"></i>';
        }
        return '<i class="mdi mdi-play-circle" style="font-size:' . $size . ';color:' . $color . '"></i>';
    }
}

if (!function_exists('pbImageCaptionText')) {
    // زیرنویس ویجت تصویر — آینه‌ی دقیق imageCaptionText() سمت کانواس
    // (pagebuilder.js)؛ خروجی HTML آماده (نه فقط متن)، چون هم اینجا هم
    // اونجا محل نمایش دقیقاً همینه: زیر خودِ عکس، داخل همون کانتینر عکس.
    // «پیوست کپشن» = نام فایل (این پروژه، برخلاف وردپرس، کپشن جدای هر
    // فایل رو ذخیره نمی‌کنه — طبق تأیید صریح کاربر 2026-08-25 منظورش
    // دقیقاً نام فایله)، «کپشن دلخواه» = content['caption'].
    function pbImageCaptionText(array $content): string {
        $src = $content['src'] ?? '';
        if ($src === '') return '';
        $source = $content['captionSource'] ?? 'none';
        $text = '';
        if ($source === 'custom') {
            $text = $content['caption'] ?? '';
        } elseif ($source === 'attachment') {
            $text = basename(parse_url($src, PHP_URL_PATH) ?: $src);
        }
        if ($text === '') return '';
        return '<div style="font-size:13px;color:#6b7280;margin-top:6px">' . htmlspecialchars($text) . '</div>';
    }
}

// ── ابعاد صریح + srcset برای تگ‌های <img>ی که خودِ رندرر می‌سازد (۲۰۲۶-۱۱-۱۶) ──
//
// 🐛 چرا یک منبع واحد و نه کپی در هر ویجت: دقیقاً همین منطق در یک روز سه بار
// جا افتاد (ویجت «محتوای نوشته»، «اسلایدر تصاویر»، و کارت‌های حلقه‌ی نوشته/محصول)
// و هر بار یک دور خزش کامل لازم شد تا پیدا شود. پیش‌تر هم سه کپیِ واگرا از
// «عادی‌سازی مسیر تصویر» سه بار باگ یکسان ساخت (۲۰۲۶-۱۱-۱۵، `ImageAttrs::relativePath`).
//
// ⚠️ `ContentImages::optimize()` فقط HTMLِ **ذخیره‌شده** را پوشش می‌دهد؛ هر جا رندرر
// خودش رشته‌ی <img> را می‌سازد، باید این را صدا بزند.
//
// عمداً `ImageAttrs::dimensions()` و نه `for()`: صفت `loading`/`fetchpriority` تصمیمِ
// خودِ فراخوان است (کارت‌ها از قبل `loading="lazy"` دارند و کاروسل عمداً eager است).
if (!function_exists('pbImageSizeAttrs')) {
    /**
     * رشته‌ی ` width=".." height=".." srcset=".." sizes=".."` برای یک مسیر/آدرس تصویر،
     * یا '' اگر تصویر محلیِ قابل‌خواندن نباشد (آدرس بیرونی، SVG، data: …).
     *
     * @param  ?string  $path   مسیر نسبی دیسک public، `/storage/...` یا آدرس کامل همین سایت
     * @param  ?string  $sizes  مقدار `sizes`؛ پیش‌فرض اندازه‌ی کارت
     */
    function pbImageSizeAttrs(?string $path, ?string $sizes = null): string {
        $out = \App\Support\ImageAttrs::dimensions($path);
        $set = \App\Support\ResponsiveImage::srcset($path);
        if ($set !== '') {
            $out .= ' srcset="' . e($set) . '" sizes="'
                  . e($sizes ?? \App\Support\ResponsiveImage::SIZES_CARD) . '"';
        }

        return $out;
    }
}

// ── NAV MENU — CSS انیمیشن Pointer، وابسته به نوع Pointer (ادامه ۱۵۴) ────
// آینه‌ی دقیق buildPointerAnimationCss() در pagebuilder.js — همون «دستور
// واحد» طبق نوع pointer/animation، این‌بار به PHP (نه اینکه کدی واقعاً بین
// دو زبان به اشتراک گذاشته بشه، چون امکانش نیست).
if (!function_exists('pbPointerAnimationCss')) {
    function pbPointerAnimationCss(string $base, string $state, string $pointer, string $animation, string $padX, string $pointerColor): string {
        // 🐛 پیشگیری از همون کلاس باگ مستندشده‌ی «ادامه ۱۴۹»: $state یک لیست
        // چند-سلکتوره‌ست («A:hover,B.pb-nm-active») — چسبوندن ساده‌ی
        // ::pseudo به انتهای کل رشته فقط سلکتور آخر رو هدف می‌گیره؛ باید
        // جدا به *هر* سلکتور اضافه بشه.
        $withPseudo = function (string $pseudoName) use ($state): string {
            $parts = array_map(fn($s) => trim($s) . '::' . $pseudoName, explode(',', $state));
            return implode(',', $parts);
        };
        if (in_array($pointer, ['underline', 'overline', 'double-line'], true)) {
            $sides = $pointer === 'double-line' ? ['bottom', 'top'] : ($pointer === 'overline' ? ['top'] : ['bottom']);
            $restByAnim = [
                'fade'      => 'opacity:0;transform:none',
                'slide'     => 'opacity:1;transform:translateX(100%)',
                'grow'      => 'opacity:1;transform:scaleX(0)',
                'drop-in'   => 'opacity:0;transform:translateY(-6px)',
                'drop-out'  => 'opacity:0;transform:translateY(6px)',
            ];
            $hoverByAnim = [
                'fade'      => 'opacity:1',
                'slide'     => 'transform:translateX(0)',
                'grow'      => 'transform:scaleX(1)',
                'drop-in'   => 'opacity:1;transform:translateY(0)',
                'drop-out'  => 'opacity:1;transform:translateY(0)',
            ];
            $rest  = $restByAnim[$animation]  ?? $restByAnim['grow'];
            $hover = $hoverByAnim[$animation] ?? $hoverByAnim['grow'];
            $out = '';
            foreach ($sides as $side) {
                $pseudoName = $side === 'bottom' ? 'after' : 'before';
                $out .= "{$base}{position:relative}{$base}::{$pseudoName}{content:'';position:absolute;{$side}:2px;right:{$padX};left:{$padX};height:2px;background:{$pointerColor};transition:transform .25s,opacity .25s;{$rest}}" . $withPseudo($pseudoName) . "{{$hover}}";
            }
            return $out;
        }
        if ($pointer === 'framed') {
            $byAnim = [
                'fade'    => ['rest' => 'border:1px solid transparent;transition:border-color .25s', 'hover' => "border-color:{$pointerColor}"],
                'grow'    => ['rest' => "border:1px solid {$pointerColor};transform:scale(.85);opacity:0;transition:transform .25s,opacity .25s", 'hover' => 'transform:scale(1);opacity:1'],
                'shrink'  => ['rest' => "border:1px solid {$pointerColor};transform:scale(1.15);opacity:0;transition:transform .25s,opacity .25s", 'hover' => 'transform:scale(1);opacity:1'],
                'draw'    => ['rest' => "border:1px solid {$pointerColor};clip-path:inset(0 100% 100% 0);transition:clip-path .3s", 'hover' => 'clip-path:inset(0 0 0 0)'],
                'corners' => ['rest' => "border:1px solid {$pointerColor};border-radius:50%;opacity:0;transition:border-radius .25s,opacity .25s", 'hover' => 'border-radius:4px;opacity:1'],
            ];
            $a = $byAnim[$animation] ?? $byAnim['fade'];
            return "{$base}{{$a['rest']}}{$state}{{$a['hover']}}"; // state خودش selector معمولیه (بدون pseudo) — ایمن
        }
        if ($pointer === 'background') {
            $dirClip = [
                'left'  => ['inset(0 100% 0 0)', 'inset(0 0 0 0)'],
                'right' => ['inset(0 0 0 100%)', 'inset(0 0 0 0)'],
                'up'    => ['inset(100% 0 0 0)', 'inset(0 0 0 0)'],
                'down'  => ['inset(0 0 100% 0)', 'inset(0 0 0 0)'],
            ];
            $rest = "background-color:{$pointerColor};transition:background-color .25s";
            $hover = '';
            if ($animation === 'fade') {
                $rest = 'background-color:transparent;transition:background-color .25s';
                $hover = "background-color:{$pointerColor}";
            } elseif ($animation === 'grow' || $animation === 'shrink') {
                $from = $animation === 'grow' ? 'scale(0)' : 'scale(1.3)';
                $rest = "background-color:{$pointerColor};opacity:0;transform:{$from};transition:transform .25s,opacity .25s";
                $hover = 'opacity:1;transform:scale(1)';
            } elseif (str_starts_with($animation, 'sweep-') || str_starts_with($animation, 'shutter-')) {
                $dir = explode('-', $animation)[1] ?? 'left';
                [$c0, $c1] = $dirClip[$dir] ?? $dirClip['left'];
                $rest = "background-color:{$pointerColor};clip-path:{$c0};transition:clip-path .3s";
                $hover = "clip-path:{$c1}";
            }
            return "{$base}{position:relative;z-index:0}{$base}::before{content:'';position:absolute;inset:0;z-index:-1;{$rest}}" . $withPseudo('before') . "{{$hover}}";
        }
        if ($pointer === 'text') {
            $byAnim = [
                'grow'   => 'transform:scale(1.08)',
                'shrink' => 'transform:scale(.92)',
                'sink'   => 'transform:translateY(3px)',
                'float'  => 'transform:translateY(-3px)',
                'skew'   => 'transform:skewX(-8deg)',
                'rotate' => 'transform:rotate(-4deg)',
            ];
            $t = $byAnim[$animation] ?? $byAnim['grow'];
            // ادامه ۱۶۱ — همون کلاس باگ !important که برای رنگ متن هاور
            // رفع شد (ادامه ۱۶۰): این تنها شاخه‌ست که مستقیم روی `color`ی
            // می‌نویسه که خودِ <a> همیشه inline داره.
            return "{$base}{transition:transform .25s,color .25s}{$state}{{$t};color:{$pointerColor}!important}";
        }
        return '';
    }
}

// ── LOOP GRID — کوئری واقعی + تگ‌های پویا ──────────────────────────────────

if (!function_exists('pbApplyLoopDateFilter')) {
    // ادامه ۱۸۱ — فیلتر «تاریخ» کوئری «شبکه حلقه»، ۷ گزینه‌ی تأییدشده‌ی
    // کاربر از پنل واقعی المنتور (لیست دقیق از خودِ کاربر، نه حدس). ستون
    // تاریخ همیشه واقعی منبعه: published_at برای posts/products/projects،
    // created_at برای pages چون Page ستون published_at ندارد (چک‌شده با
    // Schema::getColumnListing).
    function pbApplyLoopDateFilter($query, string $column, string $filter, string $from, string $to): void {
        $now = now();
        switch ($filter) {
            case 'last-day': $query->where($column, '>=', $now->copy()->subDay()); break;
            case 'last-week': $query->where($column, '>=', $now->copy()->subWeek()); break;
            case 'last-month': $query->where($column, '>=', $now->copy()->subMonth()); break;
            case 'last-3-months': $query->where($column, '>=', $now->copy()->subMonths(3)); break;
            case 'last-year': $query->where($column, '>=', $now->copy()->subYear()); break;
            case 'custom':
                if ($from !== '') $query->where($column, '>=', $from);
                if ($to !== '') $query->where($column, '<=', $to . ' 23:59:59');
                break;
            case 'all':
            default:
                break;
        }
    }
}

if (!function_exists('pbExtractLoopIncludeCriteria')) {
    // «شامل بر اساس» (includeBy) چند معیار جدا داره: {type:'term', items:[...]}
    // و {type:'author', items:[...]} — این تابع هر دو نوع رو از هم جدا و
    // شناسه‌ها رو یکدست می‌کنه، مستقل از این‌که منبع posts/products/projects
    // باشه (شکل includeBy برای هر سه یکسانه).
    function pbExtractLoopIncludeCriteria(array $includeBy): array {
        $termIds = []; $authorIds = [];
        foreach ($includeBy as $crit) {
            $type = $crit['type'] ?? '';
            $ids = array_values(array_filter(array_map('intval', array_column((array) ($crit['items'] ?? []), 'id'))));
            if ($type === 'term') $termIds = array_merge($termIds, $ids);
            elseif ($type === 'author') $authorIds = array_merge($authorIds, $ids);
        }
        return [array_values(array_unique($termIds)), array_values(array_unique($authorIds))];
    }
}

if (!function_exists('pbLoopGridModelQueryFor')) {
    // «انتخاب دستی»/«مرتبط» به یک itemType جدا نیاز دارن (چون source خودش
    // دیگه مدل رو مشخص نمی‌کنه) — این تابع کوئری پایه‌ی همون مدل رو
    // می‌گردونه، دقیقاً همون base queryهای posts/products/projects/pages
    // پایین‌تر همین فایل.
    function pbLoopGridModelQueryFor(string $itemType) {
        return match ($itemType) {
            'products' => \Modules\Shop\Models\Product::with('mainImage')->published(),
            'projects' => \App\Models\Project::published(),
            'pages'    => \App\Models\Page::published(),
            default    => \App\Models\Post::published()->with(['category', 'user']),
        };
    }
}

if (!function_exists('pbLoopGridManualQuery')) {
    // source==='manual': آیتم‌های دستی‌چیده‌شده، به همون ترتیبی که در پنل
    // اضافه شدن — دقیقاً الگوی pbProductsQuery منبع 'manual' پایین‌تر همین
    // فایل، فقط generic‌شده برای itemType دلخواه.
    function pbLoopGridManualQuery(array $loopGrid, int $page, int $perPage): array {
        $itemType = $loopGrid['itemType'] ?? 'posts';
        $ids = array_values(array_filter(array_map('intval', array_column((array) ($loopGrid['manualItems'] ?? []), 'id'))));
        if (empty($ids)) return [collect(), 0];

        $q = pbLoopGridModelQueryFor($itemType)->whereIn('id', $ids)
            ->orderByRaw('FIELD(id,' . implode(',', $ids) . ')');
        $total = (clone $q)->count();
        $items = $q->skip(($page - 1) * $perPage)->take($perPage)->get();
        return [$items, $total];
    }
}

if (!function_exists('pbLoopGridRelatedQuery')) {
    // source==='related': یک آیتم مرجع دستی (relatedRefId + itemType) +
    // آیتم‌های دیگر با دسته‌بندی مشترک — دقیقاً الگوی pbProductsQuery منبع
    // 'related' پایین‌تر همین فایل، generic‌شده. برگه نه تاکسونومی دارد نه
    // دسته‌بندی مشترک (Honest Gap، چک‌شده با Schema) — برای itemType='pages'
    // همیشه خالی برمی‌گرده.
    function pbLoopGridRelatedQuery(array $loopGrid, int $page, int $perPage): array {
        $itemType = $loopGrid['itemType'] ?? 'posts';
        $refId = (int) ($loopGrid['relatedRefId'] ?? 0);
        if (!$refId) return [collect(), 0];

        $dateColumn = 'published_at';
        if ($itemType === 'products') {
            $ref = \Modules\Shop\Models\Product::find($refId);
            if (!$ref) return [collect(), 0];
            $catIds = $ref->categories()->pluck('product_categories.id')->all();
            if (empty($catIds)) return [collect(), 0];
            $q = \Modules\Shop\Models\Product::with('mainImage')->published()
                ->where('id', '!=', $refId)
                ->whereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $catIds));
        } elseif ($itemType === 'projects') {
            $ref = \App\Models\Project::find($refId);
            if (!$ref || !$ref->project_category_id) return [collect(), 0];
            $q = \App\Models\Project::published()
                ->where('id', '!=', $refId)
                ->where('project_category_id', $ref->project_category_id);
        } elseif ($itemType === 'pages') {
            return [collect(), 0];
        } else {
            $ref = \App\Models\Post::find($refId);
            if (!$ref || !$ref->category_id) return [collect(), 0];
            $q = \App\Models\Post::published()->with(['category', 'user'])
                ->where('id', '!=', $refId)
                ->where('category_id', $ref->category_id);
        }

        // «مرتبط» هم فیلتر تاریخ/مرتب‌سازیِ پنل کوئری رو اعمال می‌کنه (وگرنه
        // این دو فیلد در UI بدون اثر واقعی بودن — نقض RULES.md ۴.۵).
        // ⚠️ یافته‌ی بازبینی کد (۲۰۲۶-۱۰-۲۰): menu_order/comment_count فراموش
        // شده بودن — همون منطق pbLoopGridQuery بالاتر همین فایل اینجا هم
        // عیناً تکرار شد، چون UI (loop-query-fields.blade.php) این دو گزینه
        // رو دقیقاً برای همین ترکیب‌های itemType نشون می‌ده.
        $orderBy = (string) ($loopGrid['orderBy'] ?? 'date');
        $order   = (($loopGrid['order'] ?? 'desc') === 'asc') ? 'asc' : 'desc';
        pbApplyLoopDateFilter($q, $dateColumn, (string) ($loopGrid['dateFilter'] ?? 'all'), (string) ($loopGrid['dateFrom'] ?? ''), (string) ($loopGrid['dateTo'] ?? ''));
        if ($orderBy === 'random') $q->inRandomOrder();
        elseif ($orderBy === 'title') $q->orderBy('title', $order);
        elseif ($orderBy === 'modified') $q->orderBy('updated_at', $order);
        elseif ($orderBy === 'menu_order' && $itemType === 'projects') $q->orderBy('sort_order', $order);
        elseif ($orderBy === 'menu_order' && $itemType === 'pages') $q->orderBy('order_column', $order);
        elseif ($orderBy === 'comment_count' && $itemType === 'posts') $q->withCount('comments')->orderBy('comments_count', $order);
        else $q->orderBy($dateColumn, $order);

        $total = (clone $q)->count();
        $items = $q->skip(($page - 1) * $perPage)->take($perPage)->get();
        return [$items, $total];
    }
}

if (!function_exists('pbLoopGridQuery')) {
    // کوئری واقعی «شبکه حلقه» — ادامه ۱۸۱: source گسترده‌تر (posts/
    // products/projects/pages + manual/current_query/related مطابق
    // Elementor Pro Loop Grid واقعی، + post-categories/product-categories
    // اختصاصی ArtaCMS که به تصمیم صریح کاربر دست‌نخورده موندن)،
    // include/exclude + «شامل بر اساس» (شرط=تاکسونومی، نویسنده)، فیلتر
    // تاریخ، مرتب‌سازی گسترده. فیلدهای قدیمی category/author/includeIds/
    // excludeIds برای سازگاری با صفحات ذخیره‌شده‌ی قبلی هنوز اعمال می‌شن
    // (RULES.md ۱.۳ — رفع همیشه سطح رندرر، نه پچ دیتابیس).
    //
    // تفسیر گزارش‌شده (نه حدس، RULES.md ۱.۱): «کوئری کنونی» بدون صفحه‌ی
    // آرشیو/تک‌پست قابل‌بایند در این پروژه معنای واقعی المنتور رو نداره
    // (همون محدودیتی که pbProductsQuery منبع 'current_query' پایین‌تر
    // همین فایل مستند کرده) — پس دقیقاً مثل 'posts' رفتار می‌کنه (جدیدترین
    // نوشته‌ها، با همون فیلترهای Query). «مرتبط»/«انتخاب دستی» هم به یک
    // itemType جدا نیاز دارن (posts/products/projects/pages) چون source
    // دیگه مدل رو مشخص نمی‌کنه — پنل این رو از کاربر می‌گیره.
    function pbLoopGridQuery(array $loopGrid, int $page, int $perPage): array {
        $source = $loopGrid['source'] ?? 'posts';

        if ($source === 'manual') return pbLoopGridManualQuery($loopGrid, $page, $perPage);
        if ($source === 'related') return pbLoopGridRelatedQuery($loopGrid, $page, $perPage);

        $orderBy = $loopGrid['orderBy'] ?? 'date';
        $order   = (($loopGrid['order'] ?? 'desc') === 'asc') ? 'asc' : 'desc';
        $offset  = max(0, (int) ($loopGrid['offset'] ?? 0));

        // legacy:
        $legacyCatSlug = trim($loopGrid['category'] ?? '');
        $legacyAuthor  = trim($loopGrid['author']   ?? '');
        $legacyInclude = array_values(array_filter(array_map('intval', explode(',', (string) ($loopGrid['includeIds'] ?? '')))));
        $legacyExclude = array_values(array_filter(array_map('intval', explode(',', (string) ($loopGrid['excludeIds'] ?? '')))));

        $includeExclude = (($loopGrid['includeExclude'] ?? 'include') === 'exclude') ? 'exclude' : 'include';
        [$termIds, $authorIds] = pbExtractLoopIncludeCriteria((array) ($loopGrid['includeBy'] ?? []));
        $dateFilter = (string) ($loopGrid['dateFilter'] ?? 'all');
        $dateFrom   = (string) ($loopGrid['dateFrom'] ?? '');
        $dateTo     = (string) ($loopGrid['dateTo'] ?? '');

        if ($source === 'posts' || $source === 'current_query') {
            $q = \App\Models\Post::published()->with(['category', 'user']);
            if (!empty($loopGrid['archiveCategoryId'])) $q->where('category_id', (int) $loopGrid['archiveCategoryId']);
            if (!empty($loopGrid['archiveTagId'])) $q->whereHas('tags', fn ($t) => $t->where('tags.id', (int) $loopGrid['archiveTagId']));
            if ($legacyCatSlug) {
                $cat = \App\Models\Category::where('slug', $legacyCatSlug)->first();
                $cat ? $q->where('category_id', $cat->id) : $q->whereRaw('1=0');
            }
            if ($legacyAuthor) {
                $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $legacyAuthor . '%'));
            }
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            if ($termIds) {
                if ($includeExclude === 'include') {
                    $q->where(fn ($w) => $w->whereIn('category_id', $termIds)->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $termIds)));
                } else {
                    $q->whereNotIn('category_id', $termIds)->whereDoesntHave('tags', fn ($t) => $t->whereIn('tags.id', $termIds));
                }
            }
            if ($authorIds) {
                $includeExclude === 'include' ? $q->whereIn('user_id', $authorIds) : $q->whereNotIn('user_id', $authorIds);
            }
            pbApplyLoopDateFilter($q, 'published_at', $dateFilter, $dateFrom, $dateTo);

            // «نادیده گرفتن نوشته‌های چسبان» — ویجت «نوشته‌ها» (posts، نه
            // شبکه حلقه که این کلید رو هیچ‌وقت نمی‌فرسته، پس پیش‌فرض true
            // رفتار قبلی شبکه حلقه رو کامل دست‌نخورده نگه می‌داره). این
            // پروژه ستون جدای is_sticky نداره؛ روی همون is_featured واقعی
            // Post سوار می‌شه (همون مفهوم «سنجاق‌شده»، تأییدشده با Schema).
            if (($loopGrid['ignoreSticky'] ?? true) === false) {
                $q->orderByDesc('is_featured');
            }

            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'title') $q->orderBy('title', $order);
            elseif ($orderBy === 'modified') $q->orderBy('updated_at', $order);
            elseif ($orderBy === 'comment_count') $q->withCount('comments')->orderBy('comments_count', $order);
            elseif ($orderBy === 'popular') $q->orderBy('view_count', $order);
            else $q->orderBy('published_at', $order);
        } elseif ($source === 'products') {
            $q = \Modules\Shop\Models\Product::with('mainImage')->published();
            if ($legacyCatSlug) {
                $cat = \App\Models\ProductCategory::where('slug', $legacyCatSlug)->first();
                $cat ? $q->whereHas('categories', fn ($c) => $c->where('product_categories.id', $cat->id)) : $q->whereRaw('1=0');
            }
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            if ($termIds) {
                if ($includeExclude === 'include') {
                    $q->where(fn ($w) => $w->whereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $termIds))
                        ->orWhereHas('tags', fn ($t) => $t->whereIn('product_tags.id', $termIds)));
                } else {
                    $q->whereDoesntHave('categories', fn ($c) => $c->whereIn('product_categories.id', $termIds))
                        ->whereDoesntHave('tags', fn ($t) => $t->whereIn('product_tags.id', $termIds));
                }
            }
            if ($authorIds) {
                $includeExclude === 'include' ? $q->whereIn('seller_id', $authorIds) : $q->whereNotIn('seller_id', $authorIds);
            }
            pbApplyLoopDateFilter($q, 'published_at', $dateFilter, $dateFrom, $dateTo);

            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'title') $q->orderBy('title', $order);
            elseif ($orderBy === 'modified') $q->orderBy('updated_at', $order);
            elseif ($orderBy === 'popular') $q->orderBy('views_count', $order);
            else $q->orderBy('created_at', $order);
        } elseif ($source === 'projects') {
            $q = \App\Models\Project::published();
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            if ($termIds) {
                if ($includeExclude === 'include') {
                    $q->where(fn ($w) => $w->whereIn('project_category_id', $termIds)->orWhereHas('tags', fn ($t) => $t->whereIn('project_tags.id', $termIds)));
                } else {
                    $q->whereNotIn('project_category_id', $termIds)->whereDoesntHave('tags', fn ($t) => $t->whereIn('project_tags.id', $termIds));
                }
            }
            if ($authorIds) {
                $includeExclude === 'include' ? $q->whereIn('user_id', $authorIds) : $q->whereNotIn('user_id', $authorIds);
            }
            pbApplyLoopDateFilter($q, 'published_at', $dateFilter, $dateFrom, $dateTo);

            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'title') $q->orderBy('title', $order);
            elseif ($orderBy === 'modified') $q->orderBy('updated_at', $order);
            elseif ($orderBy === 'menu_order') $q->orderBy('sort_order', $order);
            else $q->orderBy('published_at', $order);
        } elseif ($source === 'pages') {
            $q = \App\Models\Page::published();
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            // برگه نه تاکسونومی دارد نه نویسنده (Honest Gap، چک‌شده با
            // Schema::getColumnListing) — termIds/authorIds اینجا نادیده
            // گرفته می‌شن (پنل اصلاً این دو معیار رو برای این منبع نشون
            // نمی‌ده، پس همیشه خالی‌ان).
            pbApplyLoopDateFilter($q, 'created_at', $dateFilter, $dateFrom, $dateTo);

            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'title') $q->orderBy('title', $order);
            elseif ($orderBy === 'modified') $q->orderBy('updated_at', $order);
            elseif ($orderBy === 'menu_order') $q->orderBy('order_column', $order);
            else $q->orderBy('created_at', $order);
        } elseif ($source === 'post-categories') {
            $q = \App\Models\Category::query();
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'popular') $q->withCount('posts')->orderBy('posts_count', $order);
            else $q->orderBy('name', $order);
        } elseif ($source === 'product-categories') {
            $q = \App\Models\ProductCategory::query();
            if ($legacyInclude) $q->whereIn('id', $legacyInclude);
            if ($legacyExclude) $q->whereNotIn('id', $legacyExclude);
            if ($orderBy === 'random') $q->inRandomOrder();
            elseif ($orderBy === 'popular') $q->withCount('products')->orderBy('products_count', $order);
            else $q->orderBy('name', $order);
        } else {
            return [collect(), 0];
        }

        $total = (clone $q)->count();
        $items = $q->skip($offset + ($page - 1) * $perPage)->take($perPage)->get();
        return [$items, $total];
    }
}

if (!function_exists('pbProductsQuery')) {
    // ویجت «محصولات» — کنترل Query واقعی روی ماژول Shop، طبق دستور کاربر
    // بررسی‌شده روی خودِ مدل Modules\Shop\Models\Product (نه حدس):
    // scopeOnSale/scopeFeatured/scopeBestSelling واقعاً وجود دارن؛
    // categories()/tags() هر دو BelongsToMany واقعی‌ان؛ «نویسنده» معادل
    // seller_id/seller() است (این پروژه فیلد جدای author ندارد).
    // «کوئری فعلی» طبق تصمیم کاربر دقیقاً معادل «آخرین محصولات» رفتار
    // می‌کنه (این پروژه صفحه‌ی آرشیو/دسته‌بندیِ قابل‌بیلد ندارد که معنای
    // واقعی Current Query المنتور رو داشته باشه).
    function pbProductsQuery(array $content, int $page, int $perPage): array
    {
        $source = $content['querySource'] ?? 'current_query';

        if ($source === 'manual') {
            $ids = array_values(array_filter(array_map(
                'intval',
                array_column((array) ($content['manualProductItems'] ?? []), 'id')
            )));
            if (empty($ids)) return [collect(), 0];

            $q = \Modules\Shop\Models\Product::with('mainImage')
                ->whereIn('id', $ids)
                ->orderByRaw('FIELD(id,' . implode(',', $ids) . ')');
            $total = (clone $q)->count();
            $items = $q->skip(($page - 1) * $perPage)->take($perPage)->get();
            return [$items, $total];
        }

        if ($source === 'related') {
            $refId = (int) ($content['relatedRefProductId'] ?? 0);
            $ref   = $refId ? \Modules\Shop\Models\Product::find($refId) : null;
            if (!$ref) return [collect(), 0];
            $catIds = $ref->categories()->pluck('product_categories.id')->all();
            if (empty($catIds)) return [collect(), 0];

            $q = \Modules\Shop\Models\Product::with('mainImage')->published()
                ->where('id', '!=', $ref->id)
                ->whereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $catIds));
            $total = (clone $q)->count();
            $items = $q->skip(($page - 1) * $perPage)->take($perPage)->get();
            return [$items, $total];
        }

        $q = \Modules\Shop\Models\Product::with('mainImage')->published();
        if ($source === 'on_sale') {
            $q->onSale();
        } elseif ($source === 'featured') {
            $q->featured();
        } elseif ($source === 'best_selling') {
            $q->bestSelling();
        } else {
            // 'current_query' و 'latest' — هر دو یکسان (توضیح بالا)
            $q->orderByDesc('published_at');
        }

        $mode        = ($content['queryMode'] ?? 'include') === 'exclude' ? 'exclude' : 'include';
        $termItems   = (array) ($content['termItems']   ?? []);
        $authorItems = (array) ($content['authorItems'] ?? []);

        if (!empty($termItems)) {
            $catIds = array_column(array_filter($termItems, fn ($t) => ($t['type'] ?? '') === 'category'), 'id');
            $tagIds = array_column(array_filter($termItems, fn ($t) => ($t['type'] ?? '') === 'tag'), 'id');
            if ($mode === 'include') {
                $q->where(function ($w) use ($catIds, $tagIds) {
                    if ($catIds) $w->orWhereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $catIds));
                    if ($tagIds) $w->orWhereHas('tags', fn ($c) => $c->whereIn('product_tags.id', $tagIds));
                });
            } else {
                if ($catIds) $q->whereDoesntHave('categories', fn ($c) => $c->whereIn('product_categories.id', $catIds));
                if ($tagIds) $q->whereDoesntHave('tags', fn ($c) => $c->whereIn('product_tags.id', $tagIds));
            }
        }

        if (!empty($authorItems)) {
            $authorIds = array_values(array_filter(array_map('intval', array_column($authorItems, 'id'))));
            if ($authorIds) {
                $mode === 'include' ? $q->whereIn('seller_id', $authorIds) : $q->whereNotIn('seller_id', $authorIds);
            }
        }

        $total = (clone $q)->count();
        $items = $q->skip(($page - 1) * $perPage)->take($perPage)->get();
        return [$items, $total];
    }
}

if (!function_exists('pbProductsProQuery')) {
    // ادامه ۱۸۰ — ویجت مستقل «محصولات حرفه‌ای». برخلاف pbProductsQuery()
    // (شامل/محروم + شرط/نویسنده + بخش‌دستی/مرتبط)، اینجا فقط یک
    // queryType واحد انتخاب می‌شه — شکل دیتای این دو ویجت کاملاً فرق
    // داره، برای همین یک تابع کاملاً جداست، نه گسترش تابع قبلی. هر
    // گزینه‌ی queryType مستقیم به یک scope/ستون واقعی روی
    // Modules\Shop\Models\Product وصل می‌شه (تأییدشده با خوندن مستقیم
    // مدل، نه حدس): featured()، onSale()، bestSelling()، topRated().
    // «محصولات جدید» نیازی به scope جدا نداره — یعنی تازه‌ترین‌ها، که با
    // مرتب‌سازی روی published_at به دست میاد. گزینه‌ی «محصولات خاص»
    // (طبق تأیید کاربر) عمداً ساخته نشد — هیچ فلگ/ستون واقعی‌ای براش
    // وجود نداره.
    function pbProductsProQuery(array $content): \Illuminate\Support\Collection
    {
        $q = \Modules\Shop\Models\Product::with('mainImage')->published();

        $queryType = $content['queryType'] ?? 'all';
        // ⚠️ 'best_selling' و 'top' هرکدوم به یکی از دو scope
        // bestSelling()/topRated() وابسته‌ن که خودشون یک ORDER BY
        // اجباری دارن (این‌ها صرفاً فیلتر نیستن، اساساً «مرتب‌سازی»ان
        // — bestSelling() حتی هیچ WHERE ای هم نداره). این ORDER اولویت
        // داره و روی «مرتب با»/«ترتیب» زیر غالب می‌شه؛ برای بقیه‌ی
        // queryType ها (که فقط فیلترن، نه مرتب‌ساز)، «مرتب با»/«ترتیب»
        // به‌طور کامل و تمیز اعمال می‌شه.
        $hasIntrinsicOrder = false;
        if ($queryType === 'featured') {
            $q->featured();
        } elseif ($queryType === 'sale') {
            $q->onSale();
        } elseif ($queryType === 'best_selling') {
            $q->bestSelling();
            $hasIntrinsicOrder = true;
        } elseif ($queryType === 'top') {
            // «حراج» (topCriterion) تعیین می‌کنه منظور از «برتر» دقیقاً
            // چیه — پرفروش‌ترین‌ها یا بالاترین‌امتیازها (تأییدشده مستقیم
            // با کاربر: «وقتی حراج رو روی پرفروش می‌ذاریم، محصولات
            // پرفروش رو نشون می‌ده؛ همین معادله برای امتیاز هم صادقه»).
            $criterion = $content['topCriterion'] ?? 'best_selling';
            if ($criterion === 'top_rated') {
                $q->topRated();
            } else {
                $q->bestSelling();
            }
            $hasIntrinsicOrder = true;
        }
        // 'new' و 'all' → بدون scope خاص، فقط با مرتب‌سازی زیر مشخص می‌شن.

        // فیلتر دسته‌بندی — فقط دسته (نه برچسب؛ طبق درخواست صریح کاربر:
        // «بر اساس دسته‌بندی محصولات»).
        $catIds = array_values(array_filter(array_map('intval', array_column((array) ($content['termItems'] ?? []), 'id'))));
        if ($catIds) {
            $q->whereHas('categories', fn ($c) => $c->whereIn('product_categories.id', $catIds));
        }

        if (!$hasIntrinsicOrder) {
            $orderBy = $content['orderBy'] ?? 'date';
            $order   = ($content['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
            if ($orderBy === 'random') {
                $q->inRandomOrder();
            } elseif ($orderBy === 'popularity') {
                $q->orderBy('views_count', $order);
            } elseif ($orderBy === 'title') {
                $q->orderBy('title', $order);
            } elseif ($orderBy === 'id') {
                $q->orderBy('id', $order);
            } elseif ($orderBy === 'rating') {
                $q->withAvg(['reviews' => fn ($r) => $r->where('status', 'approved')], 'rating')
                  ->orderBy('reviews_avg_rating', $order);
            } else { // 'date'
                $q->orderBy('published_at', $order);
            }
        }

        $limit = max(1, min((int) ($content['limit'] ?? 8), 50));

        return $q->take($limit)->get();
    }
}

if (!function_exists('pbRenderProductsProCard')) {
    // ادامه ۱۸۱ — کارت محصول به یک هلپر مستقل استخراج شد (قبلاً فقط داخل
    // pbRenderProductsProGridInner() هاردکد بود) تا هم حالت گرید هم حالت
    // کاروسل (pbRenderProductsProCarousel) از یک منبع واحد کارت بسازن —
    // بدون این استخراج، دو رندرر جدا برای کارت داشتیم که می‌تونستن با هم
    // واگرا بشن، دقیقاً همون کلاس باگ dual-render-path که این پروژه چندبار
    // بهش برخورده.
    // ادامه ۱۸۶ — 🐛 رفع باگ واقعی: «یافتن عرض به‌صورت اتوماتیک» اشتباه
    // به‌عنوان یک تغییر اندازه‌ی خودِ اسلاید تعبیر شده بود. رفتار واقعی
    // (طبق توضیح دقیق کاربر): وقتی خاموشه (پیش‌فرض)، عنوان محصول همیشه
    // **یک خط** با «...» جایی که فضا تموم شد نشون داده می‌شه (ارتفاع
    // ثابت)؛ وقتی روشنه، عنوان کامل (حتی چندخطی) نشون داده می‌شه و
    // ارتفاع باکسِ همون محصولِ خاص، مستقل از بقیه، بیشتر می‌شه.
    function pbRenderProductsProCard($prod, bool $truncateTitle = false): string
    {
        $url     = route('shop.show', $prod->slug);
        $imgPath = $prod->mainImage->image_path ?? null;
        // ادامه ۱۸۹ — data-pp-part روی نقاط موجود، برای پاپ‌آپ عمومیِ
        // استایلِ اجزا در تب استایل (۱۹ بخش، PART_STYLE_KEYS در
        // pagebuilder.js). فقط بخش‌هایی که واقعاً مارک‌آپ دارن attribute
        // می‌گیرن — بقیه (ستاره‌ها/نشان‌حراجی/سبد/آیکون‌ها/نمایش‌سریع/
        // علاقه‌مندی‌ها) طبق تأیید صریح کاربر فعلاً بدون hook می‌مونن.
        // 🐛 باگ واقعی رفع شد (گزارش کاربر، هنوز باز مونده بود بعد از تلاش
        // قبلی): «overflow:hidden» — چه مستقیم روی «کانتینر» چه یک wrapper
        // داخلیِ دورِ کل محتوا — هر سایه‌ای رو که روی *هر* بخشِ داخلِ همون
        // overflow باشه می‌بره (نه فقط سایه‌ی خودِ کانتینر؛ سایه‌ی تصویر/
        // عنوان/قیمت هم اگه داخل یک overflow:hidden مشترک باشن، بریده
        // می‌شن). رفع نهایی: هیچ‌جای این کارت دیگه overflow:hidden نداره.
        // برای گردکردن گوشه‌ی بالای تصویر (تنها دلیل اصلیِ وجود اون
        // overflow قبلی)، به‌جای clip با یک wrapper، مستقیم border-radius
        // روی خودِ <img>/پلیس‌هولدر اعمال می‌شه — برای یک المان جایگزین‌شونده
        // (replaced element) مثل <img>، border-radius خودش محتوای تصویر رو
        // به شکل گرد clip می‌کنه، بدون نیاز به overflow:hidden؛ و برخلاف
        // overflow:hidden، border-radius هیچ‌وقت سایه‌ی خودِ همون المان رو
        // نمی‌بره — یعنی هم گوشه‌ی گرد هم سایه‌ی آزاد، هر دو با هم، روی
        // همون یک المان.
        $imgHtml = $imgPath
            ? "<a href=\"{$url}\" style=\"display:block;height:180px\"><img data-pp-part=\"image\" src=\"" . asset('storage/' . $imgPath) . "\" alt=\"" . htmlspecialchars($prod->title) . "\" loading=\"lazy\" style=\"width:100%;height:100%;object-fit:cover;display:block;border-radius:10px 10px 0 0\"></a>"
            : "<div data-pp-part=\"image\" style=\"background:#f1f5f9;height:180px;display:flex;align-items:center;justify-content:center;border-radius:10px 10px 0 0\"><i class=\"fa-solid fa-box\" style=\"font-size:28px;color:#94a3b8\"></i></div>";
        $cmpHtml = '';
        if ($prod->compare_price && $prod->compare_price > $prod->price) {
            $cmpHtml = "<span data-pp-part=\"price-regular\" style=\"font-size:11px;color:#94a3b8;text-decoration:line-through;margin-right:6px\">" . number_format($prod->compare_price) . " تومان</span>";
        }
        $titleStyle = 'font-size:13px;font-weight:700;color:#1e293b;line-height:1.4';
        if ($truncateTitle) {
            $titleStyle .= ';white-space:nowrap;overflow:hidden;text-overflow:ellipsis';
        }
        return "<div data-pp-part=\"container\" style=\"border:1px solid #e2e8f0;border-radius:10px;background:#fff;height:100%\">"
             . $imgHtml
             . "<div style=\"padding:12px\">"
             . "<a href=\"{$url}\" style=\"text-decoration:none\"><div data-pp-part=\"title\" style=\"{$titleStyle}\">" . htmlspecialchars($prod->title) . "</div></a>"
             . "<div style=\"margin-top:6px\">{$cmpHtml}<span data-pp-part=\"price-current\" style=\"font-size:13px;color:#1967d2;font-weight:700\">" . number_format($prod->price) . " تومان</span></div>"
             . "</div></div>";
    }
}

if (!function_exists('pbBuildProductsProArrowsHtml')) {
    // ادامه ۱۸۲ — آکاردئون «فلش‌ها» (Capture176). دو خانواده‌ی چیدمان:
    // «split» (قبلی/بعدی مستقل، هر کدوم یک طرف — دقیقاً همون رفتار
    // قدیمی‌ترِ ثابت‌شده، فقط حالا با انکر بالا/وسط/پایین قابل‌انتخاب) و
    // «both» (هر دو کنار هم، توی یک گوشه/لبه). $inside فقط علامت +/- روی
    // همون افست تعیین می‌کنه — «داخل» یعنی روی خودِ ویوپورت overlay
    // می‌شه (افست مثبت، رفتار قدیمی/پیش‌فرض)، «بیرون» یعنی از لبه‌ی
    // wrapper به بیرون می‌زنه (افست منفی) — چون خودِ دکمه‌ها فرزند
    // مستقیمِ ریشه‌ی #uid هستن (نه ویوپورتِ overflow:hidden)، این افست
    // منفی هیچ‌جا clip نمی‌شه.
    function pbBuildProductsProArrowsHtml(string $uid, array $c): string
    {
        $position = $c['arrowsPosition'] ?? 'middle-split';
        if ($position === 'none') return '';

        $inside   = ($c['arrowsInside'] ?? false) === true;
        $off      = $inside ? '10px' : '-46px';
        $iconPrev = htmlspecialchars($c['arrowIconPrev'] ?? 'fa-solid fa-chevron-left');
        $iconNext = htmlspecialchars($c['arrowIconNext'] ?? 'fa-solid fa-chevron-right');

        $prevBtn = fn (string $style) => '<button type="button" data-pp-part="arrow-prev" onclick="pbLoopCarPrev(\'' . $uid . '\')" class="pb-loop-carousel-arrow" style="' . $style . '" aria-label="قبلی"><i class="' . $iconPrev . '" aria-hidden="true"></i></button>';
        $nextBtn = fn (string $style) => '<button type="button" data-pp-part="arrow-next" onclick="pbLoopCarNext(\'' . $uid . '\')" class="pb-loop-carousel-arrow" style="' . $style . '" aria-label="بعدی"><i class="' . $iconNext . '" aria-hidden="true"></i></button>';

        // ⚠️ خودِ کلاس .pb-loop-carousel-arrow یک `top:50%;transform:
        // translateY(-50%)` پیش‌فرض داره (برای حالت وسط‌چین قدیمی) — هر
        // شاخه‌ای که این دو رو نمی‌خواد باید صریح `transform:none` ست
        // کنه، وگرنه از کلاس leak می‌کنه (inline فقط property‌هایی که
        // خودش می‌نویسه رو override می‌کنه، نه بقیه‌ی کلاس رو).
        if (in_array($position, ['top-split', 'middle-split', 'bottom-split'], true)) {
            $vAnchor = match ($position) {
                'top-split'    => "top:{$off};bottom:auto;transform:none",
                'bottom-split' => "bottom:{$off};top:auto;transform:none",
                default        => 'top:50%;bottom:auto;transform:translateY(-50%)',
            };
            return $prevBtn("position:absolute;{$vAnchor};right:{$off};left:auto") . $nextBtn("position:absolute;{$vAnchor};left:{$off};right:auto");
        }

        // خانواده‌ی «both» — هر دو دکمه با هم، توی یک گوشه/لبه.
        $groupPos = match ($position) {
            'top-left-both'      => "top:{$off};left:{$off};transform:none",
            'top-center-both'    => "top:{$off};left:50%;transform:translateX(-50%)",
            'top-right-both'     => "top:{$off};right:{$off};transform:none",
            'bottom-left-both'   => "bottom:{$off};left:{$off};transform:none",
            'bottom-center-both' => "bottom:{$off};left:50%;transform:translateX(-50%)",
            'bottom-right-both'  => "bottom:{$off};right:{$off};transform:none",
            default              => "bottom:{$off};right:{$off};transform:none",
        };
        return '<div style="position:absolute;display:flex;gap:8px;' . $groupPos . '">'
             . $prevBtn('position:static;transform:none') . $nextBtn('position:static;transform:none')
             . '</div>';
    }
}

if (!function_exists('pbBuildProductsProDotsHtml')) {
    // ادامه ۱۸۳ — آکاردئون «نقطه‌ها» (Capture177). برخلاف فلش‌ها (که دو
    // دکمه‌ی مستقل داره)، نقطه‌ها همیشه یک گروه واحدن — فرقشون فقط جهت
    // چیدمان داخلی (ردیف افقی برای موقعیت‌های بالا/پایین، ستون عمودی برای
    // موقعیت‌های «عمودی») و انکر (کدوم لبه/گوشه) هست. همون قرارداد
    // inside/outside آفست‌دهی که برای فلش‌ها ساختیم، اینجا هم reuse شد —
    // فقط با عدد کوچیک‌تر چون گروه نقطه‌ها خیلی نازک‌تر از دکمه‌های فلشه.
    function pbBuildProductsProDotsHtml(string $uid, array $c, int $realCount, int $sts): string
    {
        $position = $c['dotsPosition'] ?? 'none';
        if ($position === 'none') return '';

        $inside  = ($c['dotsInside'] ?? false) === true;
        $off     = $inside ? '14px' : '-26px';
        $preset  = $c['dotsPreset'] ?? 'default';
        $presetCls = 'pb-dots--' . preg_replace('/[^a-z0-9]/', '', strtolower($preset));

        $dotCount = max(1, (int) ceil($realCount / max(1, $sts)));
        $dotItems = '';
        for ($di = 0; $di < $dotCount; $di++) {
            $activeCls = $di === 0 ? ' active' : '';
            $dotItems .= '<button type="button" onclick="pbLoopCarGoDot(\'' . $uid . '\',' . $di . ')" class="pb-loop-carousel-dot' . $activeCls . '" aria-label="اسلاید ' . ($di + 1) . '"></button>';
        }

        $isVertical = str_starts_with($position, 'v-');
        $flexDir    = $isVertical ? 'column' : 'row';

        $posCss = match ($position) {
            'top-left'        => "top:{$off};left:{$off};transform:none",
            'top-center'      => "top:{$off};left:50%;transform:translateX(-50%)",
            'top-right'       => "top:{$off};right:{$off};transform:none",
            'bottom-left'     => "bottom:{$off};left:{$off};transform:none",
            'bottom-center'   => "bottom:{$off};left:50%;transform:translateX(-50%)",
            'bottom-right'    => "bottom:{$off};right:{$off};transform:none",
            'v-top-left'      => "top:{$off};left:{$off};transform:none",
            'v-middle-left'   => "top:50%;left:{$off};transform:translateY(-50%)",
            'v-bottom-left'   => "bottom:{$off};left:{$off};transform:none",
            'v-top-right'     => "top:{$off};right:{$off};transform:none",
            'v-middle-right'  => "top:50%;right:{$off};transform:translateY(-50%)",
            'v-bottom-right'  => "bottom:{$off};right:{$off};transform:none",
            default           => "bottom:{$off};left:50%;transform:translateX(-50%)",
        };

        // ⚠️ کلاس پایه‌ی .pb-loop-carousel-dots یک margin-top:14px برای
        // چیدمان قدیمی/in-flow (چرخ‌وفلک حلقه) داره — چون این wrapper الان
        // absolute-positioned، اون margin بدون override هنوز روی offset
        // نهایی اضافه می‌شه (margin روی absolute هم اثر داره). margin:0
        // صریح این رو خنثی می‌کنه.
        return '<div class="pb-loop-carousel-dots ' . $presetCls . '" style="position:absolute;margin:0;display:flex;flex-direction:' . $flexDir . ';gap:6px;' . $posCss . '">'
             . $dotItems . '</div>';
    }
}

if (!function_exists('pbRenderProductsProCarousel')) {
    // ادامه ۱۸۱ — آکاردئون «چرخ و فلک». عیناً همون معماری
    // pbRenderLoopCarouselItems() (کلون‌پدینگ برای حلقه‌ی بی‌نهایت واقعی +
    // موتور JS/CSS از‌قبل‌ساخته‌شده‌ی .pb-loop-carousel-*)، فقط به‌جای
    // «رکورد قالب حلقه»، مستقیم کارت محصول واقعی (pbRenderProductsProCard)
    // به‌عنوان اسلاید. موتور JS در render.blade.php کاملاً عمومیه (فقط با
    // id/کلاس/data-* کار می‌کنه، هیچ فرضی درباره‌ی loop-grid نداره) — پس
    // اینجا هیچ کد JS جدیدی لازم نیست، فقط باید همون ساختار HTML دقیق
    // تولید بشه.
    function pbRenderProductsProCarousel(array $content, string $widgetId = ''): string
    {
        $items = pbProductsProQuery($content);
        if ($items->isEmpty()) {
            return '<div style="text-align:center;padding:40px 20px;color:#94a3b8">موردی برای نمایش وجود ندارد</div>';
        }

        $c          = $content['carousel'] ?? [];
        $spv        = max(1, (int) ($c['slidesPerView'] ?? 4));
        $spvT       = $c['slidesPerView_tablet'] ?? null;
        $spvM       = $c['slidesPerView_mobile'] ?? null;
        $sts        = max(1, (int) ($c['slidesToScroll'] ?? 1));
        $gap        = max(0, (int) ($c['gap'] ?? 36));
        $autoplay   = ($c['autoplay'] ?? true) !== false;
        $autoSpeed  = max(500, (int) ($c['autoplaySpeed'] ?? 6000));
        $centerMode = ($c['centerMode'] ?? false) === true;
        $panorama   = ($content['carouselType'] ?? 'default') === 'panorama3d';

        // ادامه ۱۸۵ — «تنظیمات بیشتر» (Capture178).
        $showOverflow      = ($c['showOverflow'] ?? false) === true;
        $fadeEffect        = ($c['fadeEffect'] ?? false) === true;
        $mouseWheel        = ($c['mouseWheel'] ?? false) === true;
        $disableSlideLinks = ($c['disableSlideLinks'] ?? false) === true;
        $autoWidth         = ($c['autoWidth'] ?? false) === true;
        $vertical          = ($c['vertical'] ?? false) === true;
        $rows              = max(1, min(4, (int) ($c['rows'] ?? 1)));
        $parallax          = $c['parallax'] ?? 'none';

        // «تعداد ردیف‌ها» — به‌جای یک محصول، هر اسلاید یک «گروه» از N
        // محصول (چیده‌شده روی هم) می‌شه. با rows=1 (پیش‌فرض)، array_chunk
        // دقیقاً همون گروه‌بندیِ «هر گروه=۱ آیتم» قبلی رو تولید می‌کنه —
        // یعنی این تغییر ۱۰۰٪ سازگار با رفتار قبلیه، چیزی برای rows=1
        // عوض نمی‌شه؛ فقط $realCount از این به بعد «تعداد گروه» است، نه
        // «تعداد محصول خام» (کلون‌پدینگ/نقطه‌ها هم باید روی همین واحد
        // حساب بشن، نه محصول تکی).
        $itemsArr  = $items->all();
        $groups    = array_chunk($itemsArr, $rows);
        $realCount = count($groups);
        $infinite  = ($c['infiniteLoop'] ?? true) !== false && $realCount > $spv;

        $maxSpv     = max($spv, (int) ($spvT ?: $spv), (int) ($spvM ?: $spv), $sts);
        $cloneCount = $infinite ? min($realCount, $maxSpv) : 0;

        // ⚠️ رفع باگ ادامه ۱۸۶ — «یافتن عرض به‌صورت اتوماتیک» اشتباهاً
        // روی اندازه‌ی خودِ اسلاید اعمال شده بود. رفتار واقعی (طبق توضیح
        // دقیق کاربر) کاملاً درباره‌ی **عنوان محصول**ه: خاموش (پیش‌فرض)
        // یعنی عنوان همیشه یک‌خط با «...» بریده می‌شه (ارتفاع ثابت)؛
        // روشن یعنی عنوان کامل (حتی چندخطی) نشون داده می‌شه و فقط
        // ارتفاع باکسِ همون محصولِ خاص بیشتر می‌شه — نه بقیه. اندازه‌ی
        // خودِ اسلاید (basis) کاملاً مستقل از این فیلده.
        //
        // «عمودی؟» (طبق توضیح دقیق کاربر): ارتفاع باید متناسب با
        // اندازه‌ی واقعی کارت (عکس+متن) باشه، نه یک عدد ثابت دلخواه —
        // پس در این حالت اسلاید از فرمول درصدیِ spv خارج می‌شه و
        // اندازه‌ی طبیعیِ محتوای خودش رو می‌گیره (flex:0 0 auto)؛ ارتفاع
        // واقعیِ ویوپورت هم بعداً توسط pbLoopCarSyncVerticalHeight()
        // (اندازه‌گیری زنده‌ی JS، هم روی سایت هم کانواس) ست می‌شه، نه
        // اینجا.
        $basis         = 'calc((100% - ' . (($spv - 1) * $gap) . 'px) / ' . $spv . ')';
        $slideFlex     = $vertical ? '0 0 auto' : ('0 0 ' . $basis);
        $crossAxisSafe = $vertical ? 'min-height:0' : 'min-width:0';
        $truncateTitle = !$autoWidth;

        $renderSlide = function (array $group, bool $isClone) use ($slideFlex, $crossAxisSafe, $rows, $gap, $vertical, $truncateTitle) {
            $ariaHidden = $isClone ? ' aria-hidden="true"' : '';
            if ($rows <= 1) {
                $inner = pbRenderProductsProCard($group[0], $truncateTitle);
            } else {
                $cardsHtml = '';
                foreach ($group as $p) {
                    $cardsHtml .= '<div style="margin-bottom:' . $gap . 'px">' . pbRenderProductsProCard($p, $truncateTitle) . '</div>';
                }
                $cardsHtml = rtrim($cardsHtml, '');
                $inner = '<div style="display:flex;flex-direction:column">' . $cardsHtml . '</div>';
            }
            $crossFill = $vertical ? ';width:100%' : '';
            return '<div class="pb-loop-carousel-slide"' . $ariaHidden . ' style="flex:' . $slideFlex . ';' . $crossAxisSafe . $crossFill . '">'
                . $inner
                . '</div>';
        };

        $slidesHtml = '';
        if ($cloneCount > 0) {
            foreach (array_slice($groups, -$cloneCount) as $g) $slidesHtml .= $renderSlide($g, true);
            foreach ($groups as $g) $slidesHtml .= $renderSlide($g, false);
            foreach (array_slice($groups, 0, $cloneCount) as $g) $slidesHtml .= $renderSlide($g, true);
        } else {
            foreach ($groups as $g) $slidesHtml .= $renderSlide($g, false);
        }

        $uid = 'ppcar_' . substr($widgetId ?: uniqid(), 0, 12);

        // «حالت وسط‌چین»/«نمایش سرریز» — بدون هیچ تغییری در موتور JS/
        // محاسبه‌ی translateX (که کاملاً نسبت به عرض واقعی ترک کار می‌کنه،
        // مستقل از padding ویوپورت): فقط با padding روی ویوپورت، گروه
        // اسلایدهای در‌دید بصری پیک/برش می‌خورن — دقیقاً همون تکنیک
        // متداول CSS-only، بدون بازنویسی منطق موقعیت‌دهی. «سرریز» یک
        // پیک کوچیک‌تره (۱/۶ اسلاید) و یک لایه‌ی کم‌رنگ‌سازیِ JS-محور هم
        // داره (pbLoopCarApplyOverflowDim در render.blade.php)؛ چون
        // «عمودی» دیگه basis درصدی نداره (بالا)، پیک/سرریز فقط برای حالت
        // افقی معنی داره.
        // 🐛🔴 باگ واقعی رفع شد، این‌بار روی هر ۴ طرف (نه فقط محور عمود بر
        // جهت کشویی) — طبق دستور صریح و نهایی کاربر: «سایه باید از هر ۴
        // طرف بیرون از کانتینر باشه... حق انتخاب با خودِ کاربره که چقدر
        // بزرگ باشه». رفع قبلی («ادامه‌ی قبل») فقط محور عمود بر جهت کشویی
        // رو بافر می‌زد (چون محور کشویی، محل کلون‌های حلقه‌ی بی‌نهایته، باید
        // تنگ بمونه) — ولی این یعنی سایه‌ای که از لبه‌ی چپ/راستِ خودِ کارت
        // (برای کاروسل افقی) بیرون بزنه، دقیقاً روی اولین/آخرین کارتِ دیده‌شده
        // هنوز کمی بریده می‌موند (چون این دو کارت تنها کارت‌هایی‌ان که ضلعِ
        // بیرونیِ سایه‌شون دقیقاً به مرزِ clip می‌رسه — کارت‌های وسط سایه‌ی
        // چپ/راستشون زیر کارت همسایه قایمه).
        //
        // ⚠️ ریسکِ آگاهانه‌ی پذیرفته‌شده (با تأیید صریح کاربر): این بافر ۱۲۰px
        // روی محور کشویی هم اعمال می‌شه؛ اگه فاصله‌ی بین اسلایدها (gap) خیلی
        // کوچیک/صفر باشه، این بافر می‌تونه یک اسلایدِ کلونِ همسایه رو هم کمی
        // نمایان کنه. این پروژه از قبل یک الگوی مشابه («سرریز»/showOverflow،
        // چند خط پایین‌تر) داره که عمداً بخشی از کارت همسایه رو پیک/نمایان
        // می‌کنه — پس این «لو رفتن» یک کلون (که خودش کپیِ کاملاً یکسانِ یک
        // کارت واقعیه) از نظر بصری چیزی شبیه یک peek طبیعیه، نه یک باگ گرافیکی.
        // 🐛🔴 رفع باگ واقعی (۲۰۲۶-۱۰-۱۸، بازتولید شد با اندازه‌گیری هندسه‌ی
        // واقعی DOM: ویوپورت از لبه‌ی صفحه ۱۱۰px بیرون می‌زد، scrollWidth
        // واقعاً از clientWidth بیشتر می‌شد — اسکرول افقی واقعی روی صفحه).
        // ریشه: بافر ۱۲۰px همیشه و بدون شرط رزرو می‌شد، حتی وقتی کارت‌ها
        // اصلاً سایه‌ای نداشتن. چون والدِ این ویوپورت overflow:visible است
        // (عمداً، برای همون قانون canvas-live-parity flow-root بالا)، این
        // بافر همیشه تا جایی که اندازه‌اش اجازه بده بیرون از صفحه می‌زد.
        // رفع: بافر از سایه‌ی واقعاً تنظیم‌شده‌ی بخش «کانتینر» (تب استایل،
        // طبق تصمیم کاربر) محاسبه می‌شه — بدون سایه ⇒ بافر صفر ⇒ بدون
        // بیرون‌زدگی؛ با سایه ⇒ دقیقاً به اندازه‌ی لازم (نه همیشه ۱۲۰، نه
        // کمتر از چیزی که واقعاً لازمه) — همون «حق انتخاب با خودِ کاربره»ی
        // قبلی، این‌بار واقعاً متناسب با مقداری که کاربر ست کرده، نه یک
        // سقف ثابت صرف‌نظر از تنظیمات.
        $shadowBleedBuffer = (int) ceil(pbShadowMaxExtent($content['partStyles']['container'] ?? []));
        $viewportStyle = 'overflow:hidden;position:relative;'
            . 'padding-top:' . $shadowBleedBuffer . 'px;padding-bottom:' . $shadowBleedBuffer . 'px;'
            . 'padding-left:' . $shadowBleedBuffer . 'px;padding-right:' . $shadowBleedBuffer . 'px;'
            . 'margin-top:-' . $shadowBleedBuffer . 'px;margin-bottom:-' . $shadowBleedBuffer . 'px;'
            . 'margin-left:-' . $shadowBleedBuffer . 'px;margin-right:-' . $shadowBleedBuffer . 'px';
        if (!$vertical && ($centerMode || $showOverflow)) {
            // پیکِ «سرریز»/«حالت وسط‌چین» یک padding **اضافی** و **بدون**
            // margin منفیِ جبرانیه (عمداً — این padding واقعاً باید روی
            // چیدمان بیرونی اثر بذاره، چون کارِ اصلیِ خودش دقیقاً همینه: کوچیک
            // کردنِ ویوپورتِ دیداری تا لبه‌ی کارت‌های همسایه پیدا بشه). باید
            // روی بافرِ بالا **اضافه** بشه (calc)، نه جایگزینش بشه — وگرنه
            // بافرِ رفعِ کلیپ‌شدنِ سایه از بین می‌رفت.
            $frac = $centerMode ? 3 : 6;
            $sidePad = 'calc(' . $basis . ' / ' . $frac . ')';
            $viewportStyle .= ';padding-left:calc(' . $shadowBleedBuffer . 'px + ' . $sidePad . ');padding-right:calc(' . $shadowBleedBuffer . 'px + ' . $sidePad . ')';
        }

        $arrowsHtml = pbBuildProductsProArrowsHtml($uid, $c);
        $dotsHtml   = pbBuildProductsProDotsHtml($uid, $c, $realCount, $sts);

        $trackDir = $vertical ? 'column' : 'row';
        // align-items:flex-start — تا هر اسلاید ارتفاع/عرض طبیعیِ خودش رو
        // بگیره، نه اینکه (رفتار پیش‌فرض stretch مرورگر) به‌اندازه‌ی
        // بلندترین/عریض‌ترین همسایه‌ش کشیده بشه. این دقیقاً لازمه‌ی «یافتن
        // عرض به‌صورت اتوماتیک» است: وقتی عنوان یک محصول طولانی‌تره و
        // چندخطی می‌شه، فقط خودِ همون اسلاید باید بلندتر بشه، نه همه.
        $trackTransition = 'transform 500ms ease' . ($fadeEffect ? ', opacity 300ms ease' : '');
        $trackStyle = "display:flex;flex-direction:{$trackDir};align-items:flex-start;direction:ltr;gap:{$gap}px;transition:{$trackTransition};will-change:transform";

        // «تعداد اسلایدها برای اسکرول» طبق UI جدید ریسپانسیوـه، ولی خودِ
        // data-sts موتور JS مقدار «فعلیِ resolve‌شده» است (که pbLoopCarStep/
        // GoDot مستقیم ازش می‌خونن) — نه یک مقدار ثابت. data-sts-tablet/
        // -mobile فقط وقتی override واقعی داره emit می‌شن؛ یک sync عمومی
        // در render.blade.php (روی هر .pb-loop-carousel، هم این‌جا هم
        // چرخ‌وفلک حلقه) موقع لود/resize مقدار درست بازه رو داخل data-sts
        // می‌نویسه — قبل از این، این فیلد اصلاً وجود نداشت، پس این sync
        // برای چرخ‌وفلک حلقه هم صرفاً یک بهبود رایگان و بی‌اثره (چون
        // data-sts-tablet/-mobile روش هیچ‌وقت emit نمی‌شه).
        $stsT = $c['slidesToScroll_tablet'] ?? null;
        $stsM = $c['slidesToScroll_mobile'] ?? null;
        // ⚠️ باگ واقعی رفع‌شده حین تست: pbLoopCarSyncSts() فقط وقتی وارد
        // بازه‌ی تبلت/موبایل می‌شد data-sts رو overwrite می‌کرد — یعنی
        // مقدار اصلیِ دسکتاپ هیچ‌جا نگه داشته نمی‌شد و با resize دوباره به
        // بالای ۱۰۲۴px، sts هیچ‌وقت به مقدار دسکتاپ برنمی‌گشت (تأیید شد با
        // resize واقعی 800→1280px: مقدار «۲» تبلت برای همیشه می‌موند).
        // رفع: data-sts-desktop مقدار پایه رو جدا نگه می‌داره، sync همیشه
        // از این سه‌تا (desktop/tablet/mobile) تازه محاسبه می‌کنه، نه از
        // خودِ data-sts که هر بار overwrite می‌شه.
        $stsAttrs = ' data-sts-desktop="' . $sts . '"';
        if ($stsT !== null && $stsT !== '') $stsAttrs .= ' data-sts-tablet="' . max(1, (int) $stsT) . '"';
        if ($stsM !== null && $stsM !== '') $stsAttrs .= ' data-sts-mobile="' . max(1, (int) $stsM) . '"';

        $arrowsHoverAttr = (($c['arrowsHoverOnly'] ?? true) === true && ($c['arrowsPosition'] ?? 'middle-split') !== 'none') ? ' data-arrows-hover="1"' : '';
        $dotsHoverAttr   = (($c['dotsHoverOnly'] ?? false) === true && ($c['dotsPosition'] ?? 'none') !== 'none') ? ' data-dots-hover="1"' : '';

        // ادامه ۱۸۵ — «تنظیمات بیشتر»: هر ۶ توگل جدید به‌جای یک شاخه‌ی
        // جدا در JS، همگی از طریق data-attribute به همون یک موتور مشترک
        // (render.blade.php) وصل می‌شن — دقیقاً همون قرارداد قبلی
        // (panorama/arrows-hover/dots-hover)، نه یک مکانیزم جدید موازی.
        $verticalAttr    = $vertical ? ' data-vertical="1"' : '';
        $overflowAttr    = (!$autoWidth && $showOverflow) ? ' data-show-overflow="1"' : '';
        $fadeAttr        = $fadeEffect ? ' data-fade-effect="1"' : '';
        $wheelAttr       = $mouseWheel ? ' data-mouse-wheel="1"' : '';
        $noLinksClass    = $disableSlideLinks ? ' pb-loop-carousel--no-links' : '';
        // ادامه ۱۸۸ — «افکت پارالاکس». مقدار خام (vertical/vertical-mouse/
        // horizontal/horizontal-mouse/mouse) مستقیم روی data-parallax
        // می‌شینه؛ خودِ موتور JS (render.blade.php) از روی همین رشته هم
        // جهت اسکرول‌محور هم فعال‌بودن مؤلفه‌ی ماوس رو تشخیص می‌ده.
        $parallaxAttr    = ($parallax !== 'none') ? ' data-parallax="' . htmlspecialchars($parallax) . '"' : '';

        return '<div id="' . $uid . '" class="pb-loop-carousel' . $noLinksClass . '"'
             . ' data-real-count="' . $realCount . '" data-spv="' . $spv . '" data-sts="' . $sts . '"' . $stsAttrs . ' data-gap="' . $gap . '"'
             . ' data-infinite="' . ($infinite ? '1' : '0') . '" data-leading-clones="' . $cloneCount . '"'
             . ' data-autoplay="' . ($autoplay ? '1' : '0') . '" data-autoplay-speed="' . $autoSpeed . '" data-pause-hover="1"'
             . ' data-current="' . $cloneCount . '"' . ($panorama ? ' data-panorama="1"' : '') . $arrowsHoverAttr . $dotsHoverAttr
             . $verticalAttr . $overflowAttr . $fadeAttr . $wheelAttr . $parallaxAttr
             // display:flow-root — بدون این، چون ریشه position:relative ساده‌ست
             // (نه یک Block Formatting Context مستقل)، مارجین منفیِ بافرِ
             // شادو (بالا) از داخل ریشه به بیرون «نشت» می‌کنه؛ یعنی ارتفاع
             // خودِ ریشه به‌جای ارتفاع طبیعیِ محتوا (۲۹۰px، تأییدشده تجربی)،
             // برابر ارتفاع کامل ویوپورتِ بافردار (۵۳۰px) محاسبه می‌شه —
             // هر عنصر position:absolute که به لبه‌ی ریشه متکیه (نقطه‌ها با
             // bottom:-26px) به همون اندازه (۱۲۰px) پایین‌تر از جای درستش
             // می‌افته. flow-root دقیقاً همون تکنیک استاندارد CSS برای ساخت
             // BFC بدون هیچ clip ای‌ست (بر خلاف overflow:hidden که این‌جا
             // نقطه‌ها/فلش‌های position:absolute رو هم می‌بریید) — چون شادو
             // اصلاً به لایه‌ی ریشه ربطی نداره (کاملاً داخل خودِ ویوپورت،
             // با overflow:hidden خودِ ویوپورت کنترل می‌شه)، این تغییر هیچ
             // اثری روی مکانیزم رفعِ کلیپ‌شدن شادو نداره — فقط ارتفاعِ
             // محاسبه‌شده‌ی خودِ ریشه رو درست می‌کنه. تأیید تجربی مستقیم:
             // با toggle این مقدار، ارتفاع ریشه از ۵۳۰ به ۲۹۰ برگشت و
             // نقطه‌ها دقیقاً ۱۲۰px بالاتر (به جای اصلی‌شون) رفتن.
             . ' style="position:relative;display:flow-root">'
             . '<div class="pb-loop-carousel-viewport" style="' . $viewportStyle . '">'
             . '<div class="pb-loop-carousel-track" style="' . $trackStyle . '">' . $slidesHtml . '</div>'
             . '</div>'
             . $arrowsHtml . $dotsHtml
             . '</div>';
    }
}

if (!function_exists('pbPartStyleSelectorSuffix')) {
    // ادامه ۱۸۹ — نگاشت هر ۱۹ کلیدِ PART_STYLE_KEYS (pagebuilder.js) به
    // سلکتور CSS واقعی‌اش (نسبت به ریشه‌ی ویجت). بخش‌هایی که هنوز
    // مارک‌آپ ندارن (ستاره‌ها/نشان‌حراجی/سبد/آیکون‌ها/نمایش‌سریع/
    // علاقه‌مندی‌ها) null برمی‌گردونن — یعنی دیتاشون CSS تولید نمی‌کنه،
    // دقیقاً طبق تأیید کاربر (بدون اثر بصری تا وقتی خودِ مارک‌آپ ساخته بشه).
    function pbPartStyleSelectorSuffix(string $key, bool $carouselMode): ?string
    {
        return match ($key) {
            'container'     => '[data-pp-part="container"]',
            'collection'    => $carouselMode ? '.pb-loop-carousel-track' : '.pb-products-pro-grid',
            'image'         => '[data-pp-part="image"]',
            'title'         => '[data-pp-part="title"]',
            'priceRegular'  => '[data-pp-part="price-regular"]',
            'priceCurrent'  => '[data-pp-part="price-current"]',
            'slide'         => '.pb-loop-carousel-slide',
            'slideCenter'   => '.pb-pp-slide-center',
            'arrowPrev'     => '[data-pp-part="arrow-prev"]',
            'arrowNext'     => '[data-pp-part="arrow-next"]',
            'dotsContainer' => '.pb-loop-carousel-dots',
            'dot'           => '.pb-loop-carousel-dot',
            default         => null, // stars/saleBadge/addToCart/viewCart/icons/quickView/wishlist
        };
    }
}

if (!function_exists('pbPartStyleResolveBp')) {
    // دقیقاً معادل PHP منطق getResponsiveField (pagebuilder.js) — مقدار
    // بازه‌ی دلخواه رو می‌خونه، اگه ست نشده بود امن به مقدار دسکتاپ
    // برمی‌گرده. $bp: null (دسکتاپ) | 'tablet' | 'mobile'.
    function pbPartStyleResolveBp(array $obj, string $field, ?string $bp)
    {
        if ($bp === null) return $obj[$field] ?? null;
        $bpVal = $obj[$field . '_' . $bp] ?? null;
        return ($bpVal !== null && $bpVal !== '') ? $bpVal : ($obj[$field] ?? null);
    }
}

if (!function_exists('pbShadowMaxExtent')) {
    /**
     * حداکثر میزان بیرون‌زدگی بصریِ سایه‌ی یک بخش partStyle (مثلاً «کانتینر»
     * کارت چرخ‌وفلک) از لبه‌ی باکس خودش — برای تعیین بافرِ لازم تا سایه
     * clip نشود، بدون رزرو فضای ثابت وقتی هیچ سایه‌ای تنظیم نشده. هر دو
     * حالت normal/hover و هر سه بریک‌پوینت را در نظر می‌گیرد (چون بافر
     * inline و غیرریسپانسیوست، باید بدترین حالت را بپوشاند). فرمول
     * (یک سقف ایمن، نه دقیق‌ترین هندسه‌ی ممکن که واقعاً نیمی از blur
     * است): spread + blur + max(|x|,|y|).
     */
    function pbShadowMaxExtent(array $part): float
    {
        $max = 0.0;
        foreach (['normal', 'hover'] as $state) {
            $sh = (array) ($part['shadow'][$state] ?? []);
            if (empty($sh)) continue;
            foreach ([null, 'tablet', 'mobile'] as $bp) {
                $x      = (float) (pbPartStyleResolveBp($sh, 'x', $bp) ?: 0);
                $y      = (float) (pbPartStyleResolveBp($sh, 'y', $bp) ?: 0);
                $blur   = (float) (pbPartStyleResolveBp($sh, 'blur', $bp) ?: 0);
                $spread = (float) (pbPartStyleResolveBp($sh, 'spread', $bp) ?: 0);
                $max = max($max, $spread + $blur + max(abs($x), abs($y)));
            }
        }
        return $max;
    }
}

if (!function_exists('pbPartStyleDeclarations')) {
    // یک state واحد (عادی-دسکتاپ / عادی-تبلت / هاور-موبایل / ...) رو به
    // آرایه‌ی "property:value !important" تبدیل می‌کنه. فقط فیلدهای
    // واقعاً پرشده رو emit می‌کنه (خالی/null = بدون اثر، همون قرارداد
    // سراسری پروژه). $important همیشه true — چون این قوانین باید روی
    // inline styleِ از‌قبل‌موجودِ pbRenderProductsProCard() غالب بشن
    // (دقیقاً همون دلیلِ !important در pbBuildCustomCss/pbBuildResponsiveCss).
    function pbPartStyleDeclarations(array $side, ?string $bp): array
    {
        $out = [];
        $typo = $side['typography'] ?? [];
        $bg   = $side['background'] ?? [];
        $sz   = $side['sizes'] ?? [];
        $sp   = $side['spacing'] ?? [];
        $bd   = $side['border'] ?? [];
        $sh   = $side['shadow'] ?? [];
        $disp = $side['display'] ?? [];

        $fontFamily = pbPartStyleResolveBp($typo, 'fontFamily', $bp);
        if (!empty($fontFamily)) $out[] = "font-family:'{$fontFamily}',Vazirmatn,sans-serif !important";
        $fontWeight = pbPartStyleResolveBp($typo, 'fontWeight', $bp);
        if ($fontWeight !== null && $fontWeight !== '') $out[] = "font-weight:{$fontWeight} !important";
        $fontSize = pbPartStyleResolveBp($typo, 'fontSize', $bp);
        if (!empty($fontSize) && ($fontSize['value'] ?? '') !== '') $out[] = 'font-size:' . $fontSize['value'] . ($fontSize['unit'] ?? 'px') . ' !important';
        $color = pbPartStyleResolveBp($typo, 'color', $bp);
        if (!empty($color)) $out[] = "color:{$color} !important";
        // 🐛 باگ واقعی رفع شد — این ۵ فیلد از قبل توی UI پاپ‌آپ (ردیف ۶
        // آیکونِ زیرمجموعه‌ی تایپوگرافی) کامل قابل‌تنظیم بودن و درست
        // ذخیره می‌شدن، ولی هیچ‌وقت اینجا (تنها نقطه‌ای که واقعاً CSS
        // تولید می‌کنه، هم برای کانواس هم سایت منتشرشده) خونده نمی‌شدن —
        // یعنی هر ۵ تا (تراز، سبک فونت/ایتالیک، تبدیل حروف، ارتفاع خط،
        // فاصله حروف) بی‌اثر بودن، فارغ از این‌که کاربر چی انتخاب می‌کرد.
        $align = pbPartStyleResolveBp($typo, 'align', $bp);
        if (!empty($align)) $out[] = "text-align:{$align} !important";
        $fontStyle = pbPartStyleResolveBp($typo, 'fontStyle', $bp);
        if (!empty($fontStyle)) $out[] = "font-style:{$fontStyle} !important";
        $textTransform = pbPartStyleResolveBp($typo, 'textTransform', $bp);
        if (!empty($textTransform)) $out[] = "text-transform:{$textTransform} !important";
        $lineHeight = pbPartStyleResolveBp($typo, 'lineHeight', $bp);
        if (!empty($lineHeight) && ($lineHeight['value'] ?? '') !== '') $out[] = 'line-height:' . $lineHeight['value'] . ($lineHeight['unit'] ?? 'px') . ' !important';
        $letterSpacing = pbPartStyleResolveBp($typo, 'letterSpacing', $bp);
        if (!empty($letterSpacing) && ($letterSpacing['value'] ?? '') !== '') $out[] = 'letter-spacing:' . $letterSpacing['value'] . ($letterSpacing['unit'] ?? 'px') . ' !important';

        // پس‌زمینه — طبق تأیید دقیق کاربر: «رنگ» همون ۳ سواچِ گرادیانتِ
        // همیشگیه (شکل UI عوض نشده)، ولی رندر با یک منطق درجه‌ای/اولویتی
        // تصمیم می‌گیره: پیش‌فرض بی‌رنگ (transparent، هیچ background ای
        // تولید نمی‌شه)؛ فقط سواچ اول رنگ گرفته → کل فضای مربوطه با همون
        // یک رنگِ ساده (background-color، نه گرادیانت) پر می‌شه؛ سواچ دوم
        // هم رنگ گرفته → با رنگ اول ادغام و گرادیانتِ دورنگه می‌شه؛ سومی
        // هم رنگ گرفته → گرادیانتِ سه‌رنگه‌ی کامل. تصویر کاملاً جداست، هر
        // دو هم‌زمان قابل‌تنظیمن؛ «priority» فقط بین لایه‌ی گرادیانت (وقتی
        // ۲+ سواچ رنگ دارن) و لایه‌ی تصویر تصمیم می‌گیره کدوم بالاتر
        // بشینه — حالت تک‌رنگ (فقط ۱ سواچ) از اول یک background-color
        // پایه‌ست، همیشه زیرِ هر background-image ای می‌مونه.
        //
        // 🐛 محافظ واقعی — بخش‌هایی که هیچ‌وقت توی ویرایشگر باز نشدن هنوز
        // شکل خیلی قدیمی (type/color/gradient.type، از قبل از این بازسازی)
        // رو دارن؛ backfill سمت JS فقط lazy و به‌ازای همون بخشی که واقعاً
        // باز می‌شه اجرا می‌شه، نه هر ۱۹ بخش یک‌جا. بدون این محافظ، دیتای
        // قدیمی (که کلید `type` داره) با فرمول جدید به‌اشتباه تفسیر می‌شد و
        // رنگ‌های پیش‌فرض قدیمی (#1967d2→#8b5cf6) روی سایت واقعی ظاهر
        // می‌شدن — دقیقاً همون «اثر بصری ناخواسته»ای که قرار بود نباشه.
        // کلید `type` هیچ‌وقت توی شکل جدید وجود نداره، پس نشونه‌ی مطمئنیه.
        if (isset($bg['type'])) { $bg = []; }
        $bgImage = pbPartStyleResolveBp($bg, 'image', $bp);
        $grad    = pbPartStyleResolveBp($bg, 'gradient', $bp);
        $gradCss = null;
        $populatedStops = [];
        if (!empty($grad['stops'])) {
            foreach ($grad['stops'] as $s) {
                if (!empty($s['color'] ?? '')) $populatedStops[] = $s;
            }
        }
        if (count($populatedStops) === 1) {
            $out[] = 'background-color:' . $populatedStops[0]['color'] . ' !important';
        } elseif (count($populatedStops) >= 2) {
            $stopsCss = implode(', ', array_map(fn ($s) => $s['color'] . ' ' . ($s['position'] ?? 0) . '%', $populatedStops));
            $gradCss  = 'linear-gradient(' . ($grad['angle'] ?? 90) . "deg, {$stopsCss})";
        }
        $imgCss = !empty($bgImage) ? "url('" . addslashes($bgImage) . "')" : null;
        $priority = pbPartStyleResolveBp($bg, 'priority', $bp);
        $layers = [];
        if ($imgCss && $gradCss) {
            $layers = $priority === 'color' ? [$gradCss, $imgCss] : [$imgCss, $gradCss];
        } elseif ($imgCss) {
            $layers = [$imgCss];
        } elseif ($gradCss) {
            $layers = [$gradCss];
        }
        if (!empty($layers)) $out[] = 'background-image:' . implode(', ', $layers) . ' !important';

        $bgSize = pbPartStyleResolveBp($bg, 'size', $bp);
        if (!empty($bgSize)) $out[] = "background-size:{$bgSize} !important";
        $bgMode = pbPartStyleResolveBp($bg, 'mode', $bp);
        if (!empty($bgMode)) $out[] = "background-attachment:{$bgMode} !important";
        $bgPosition = pbPartStyleResolveBp($bg, 'position', $bp);
        if (!empty($bgPosition)) $out[] = "background-position:{$bgPosition} !important";
        $bgRepeat = pbPartStyleResolveBp($bg, 'repeat', $bp);
        if (!empty($bgRepeat)) $out[] = "background-repeat:{$bgRepeat} !important";

        $width = pbPartStyleResolveBp($sz, 'width', $bp);
        if (!empty($width) && ($width['value'] ?? '') !== '') $out[] = 'width:' . $width['value'] . ($width['unit'] ?? 'px') . ' !important';
        $height = pbPartStyleResolveBp($sz, 'height', $bp);
        if (!empty($height) && ($height['value'] ?? '') !== '') $out[] = 'height:' . $height['value'] . ($height['unit'] ?? 'px') . ' !important';

        foreach (['padding' => 'padding', 'margin' => 'margin'] as $field => $cssProp) {
            $box = pbPartStyleResolveBp($sp, $field, $bp);
            if (empty($box)) continue;
            $unit = $box['unit'] ?? 'px';
            $sides = [];
            foreach (['top', 'right', 'bottom', 'left'] as $side4) {
                $v = $box[$side4] ?? '';
                $sides[] = ($v !== '' && $v !== null) ? ($v . $unit) : '0' . $unit;
            }
            if (implode('', $sides) !== '0' . $unit . '0' . $unit . '0' . $unit . '0' . $unit) {
                $out[] = "{$cssProp}:" . implode(' ', $sides) . ' !important';
            }
        }

        // حاشیه (Capture187 + اصلاحات کاربر) — طرح (نوع خط) + رنگ + ضخامت +
        // شعاع. «پیش‌فرض» (رشته‌ی خالی) یعنی دست‌نخورده، ولی «هیچکدام»
        // (value=none) یک مقدار صریحه که باید واقعاً اعمال بشه.
        $borderType = pbPartStyleResolveBp($bd, 'type', $bp);
        if (!empty($borderType)) $out[] = "border-style:{$borderType} !important";
        $borderColor = pbPartStyleResolveBp($bd, 'color', $bp);
        if (!empty($borderColor)) $out[] = "border-color:{$borderColor} !important";
        $borderWidth = pbPartStyleResolveBp($bd, 'width', $bp);
        if (!empty($borderWidth) && ($borderWidth['value'] ?? '') !== '') $out[] = 'border-width:' . $borderWidth['value'] . ($borderWidth['unit'] ?? 'px') . ' !important';
        $radius = pbPartStyleResolveBp($bd, 'radius', $bp);
        if (!empty($radius) && ($radius['value'] ?? '') !== '') $out[] = 'border-radius:' . $radius['value'] . ($radius['unit'] ?? 'px') . ' !important';

        // سایه جعبه (Capture188) — عیناً فرمول box-shadow موجودِ کانتینر
        // (خط ۱۴۷۰/۱۷۰۳)، با یک تفاوت: چون این پاپ‌آپ toggle فعال/غیرفعال
        // جدا نداره، فقط وقتی حداقل یک فیلد واقعاً پرشده (یا inset روشنه)
        // چیزی emit می‌کنیم — وگرنه یک سایه‌ی پیش‌فرض ناخواسته (0 0 0 0،
        // بدون هیچ اثر بصری واقعی ولی هنوز یک declaration اضافه) روی هر
        // بخش backfill‌نشده‌ای ظاهر می‌شد.
        $shX      = pbPartStyleResolveBp($sh, 'x', $bp);
        $shY      = pbPartStyleResolveBp($sh, 'y', $bp);
        $shBlur   = pbPartStyleResolveBp($sh, 'blur', $bp);
        $shSpread = pbPartStyleResolveBp($sh, 'spread', $bp);
        $shColor  = pbPartStyleResolveBp($sh, 'color', $bp);
        $shInset  = pbPartStyleResolveBp($sh, 'inset', $bp);
        $shHasValue = ($shX !== null && $shX !== '') || ($shY !== null && $shY !== '')
            || ($shBlur !== null && $shBlur !== '') || ($shSpread !== null && $shSpread !== '')
            || !empty($shColor) || !empty($shInset);
        if ($shHasValue) {
            $insetPrefix = !empty($shInset) ? 'inset ' : '';
            $numOr0 = fn ($v) => ($v !== null && $v !== '') ? $v : 0;
            $out[] = "box-shadow:{$insetPrefix}" . $numOr0($shX) . 'px ' . $numOr0($shY) . 'px ' . $numOr0($shBlur) . 'px ' . $numOr0($shSpread) . 'px ' . ($shColor ?: 'rgba(0,0,0,0.1)') . ' !important';
        }

        // نمایش و موقعیت — مکان(position)/نمایش(display)/شناور(float)/
        // z-index/شفافیت(opacity)/چرخش(rotate). هر ۶ فیلد مقیاس سادهٔ
        // بدون واحد جدان (z-index/opacity/rotate واحد ثابت خودشون رو
        // دارن). ⚠️ عمداً `!== ''` استفاده شده، نه `empty()` — چون
        // z-index=0، opacity=0، و rotate=0 هرکدوم مقدار صریح و معناداری
        // هستن که کاربر واقعاً می‌تونه انتخاب/تایپ کنه؛ `empty('0')` توی
        // PHP همیشه true برمی‌گرده و این سه مقدار رو به‌اشتباه «خالی/
        // دست‌نخورده» حساب می‌کرد.
        $dispPosition = pbPartStyleResolveBp($disp, 'position', $bp);
        if ($dispPosition !== null && $dispPosition !== '') $out[] = "position:{$dispPosition} !important";
        $dispDisplay = pbPartStyleResolveBp($disp, 'display', $bp);
        if ($dispDisplay !== null && $dispDisplay !== '') $out[] = "display:{$dispDisplay} !important";
        $dispFloat = pbPartStyleResolveBp($disp, 'float', $bp);
        if ($dispFloat !== null && $dispFloat !== '') $out[] = "float:{$dispFloat} !important";
        $dispZIndex = pbPartStyleResolveBp($disp, 'zIndex', $bp);
        if ($dispZIndex !== null && $dispZIndex !== '') $out[] = "z-index:{$dispZIndex} !important";
        $dispOpacity = pbPartStyleResolveBp($disp, 'opacity', $bp);
        if ($dispOpacity !== null && $dispOpacity !== '') $out[] = "opacity:{$dispOpacity} !important";
        $dispRotate = pbPartStyleResolveBp($disp, 'rotate', $bp);
        if ($dispRotate !== null && $dispRotate !== '') $out[] = "rotate:{$dispRotate}deg !important";

        return $out;
    }
}

if (!function_exists('pbBuildProductsProPartStyleCss')) {
    // ادامه ۱۸۹ — تب استایل «محصولات حرفه‌ای»، پاپ‌آپ عمومیِ استایلِ
    // اجزا. یک <style> کامل (عادی + هاور واقعی + @media تبلت/موبایل)
    // مستقیم داخل خروجی pbRenderProductsProGridInner() تزریق می‌شه —
    // چون هم سایت منتشرشده هم endpoint پیش‌نمایش کانواس از همین یک تابع
    // می‌خونن (productsProPreview()، معماری از‌قبل‌تأییدشده)، این CSS
    // بدون هیچ مکانیزم JS جدا هم روی سایت هم کانواس اعمال می‌شه؛ و چون
    // این HTML واقعیه (نه یک شبیه‌سازیِ JS-templated)، هاورِ واقعیِ موس
    // در کانواس هم خودش‌به‌خود همین قانون :hover رو trigger می‌کنه —
    // نیازی به مکانیزم hoverPreviewId مصنوعی نیست.
    function pbBuildProductsProPartStyleCss(array $content, string $widgetId): string
    {
        $partStyles = $content['partStyles'] ?? [];
        if (empty($partStyles) || $widgetId === '') return '';

        $carouselMode = !empty($content['carouselEnabled']);
        $scope        = '[data-container-id="' . $widgetId . '"] ';

        $desktopCss = '';
        $tabletCss  = '';
        $mobileCss  = '';

        // ⚠️ ریشه‌ی یک باگ واقعی که اینجا رفع شد: دیتای واقعی (طبق
        // newPartStyleDefault() در pagebuilder.js) بخش/حالت رو *برعکسِ*
        // فرض اولیه‌ی این تابع تودرتو می‌کنه — یعنی
        // partStyles.{part}.typography.normal.color (بخش بیرون، حالت
        // داخل)، نه partStyles.{part}.normal.typography.color (حالت
        // بیرون، بخش داخل) که نسخه‌ی اول این تابع فرض کرده بود. تأیید شد
        // مستقیم با خوندن دیتای واقعیِ ذخیره‌شده‌ی یک ویجت واقعی بعد از
        // یک تست end-to-end کامل (باز‌کردن پاپ‌آپ واقعی در مرورگر، ست‌کردن
        // مقدار واقعی، save() واقعی، بعد خوندن مستقیم از دیتابیس) — بدون
        // این تست، فرض غلط اولیه هیچ‌وقت لو نمی‌رفت (چون فیکسچرهای تستی
        // خودم هم با همون فرض غلط دستی ساخته شده بودن، پس با خودشون سازگار
        // بودن ولی با دیتای واقعی نه). رفع: هر ۴ بخش رو جدا می‌خونیم و
        // .normal/.hover رو از *داخل* هرکدوم بیرون می‌کشیم، بعد یک شیءِ
        // مسطح (دقیقاً شکلی که pbPartStyleDeclarations() انتظار داره)
        // می‌سازیم.
        $extractState = function (array $part, string $state): array {
            return [
                'typography' => $part['typography'][$state] ?? [],
                'background' => $part['background'][$state] ?? [],
                'sizes'      => $part['sizes'][$state] ?? [],
                'spacing'    => $part['spacing'][$state] ?? [],
                'border'     => $part['border'][$state] ?? [],
                'shadow'     => $part['shadow'][$state] ?? [],
                'display'    => $part['display'][$state] ?? [],
            ];
        };

        foreach ($partStyles as $key => $part) {
            $suffix = pbPartStyleSelectorSuffix((string) $key, $carouselMode);
            if ($suffix === null) continue; // بدون hook — طبق تأیید کاربر، فقط دیتا ذخیره می‌شه
            $selector = $scope . $suffix;

            $normal = $extractState($part, 'normal');
            $hover  = $extractState($part, 'hover');

            foreach ([null, 'tablet', 'mobile'] as $bp) {
                $decls = pbPartStyleDeclarations($normal, $bp);
                if (!empty($decls)) {
                    $rule = "{$selector}{" . implode(';', $decls) . '}';
                    if ($bp === null) $desktopCss .= $rule;
                    elseif ($bp === 'tablet') $tabletCss .= $rule;
                    else $mobileCss .= $rule;
                }
                if ($hover) {
                    $hDecls = pbPartStyleDeclarations($hover, $bp);
                    if (!empty($hDecls)) {
                        $hRule = "{$selector}:hover{" . implode(';', $hDecls) . '}';
                        if ($bp === null) $desktopCss .= $hRule;
                        elseif ($bp === 'tablet') $tabletCss .= $hRule;
                        else $mobileCss .= $hRule;
                    }
                }
            }

            // CSS دلخواه — عیناً همون مکانیزم selector-placeholder کانتینر
            // (تب پیشرفته، خط ۵۵۶۴-۵۵۶۷) — نه normal/hover-split (خودِ
            // کاربر می‌تونه هر pseudo-class ای، شامل :hover، رو صریح
            // بنویسه)؛ همیشه توی بلوک دسکتاپ/پایه می‌ره، چون خودِ متن هم
            // می‌تونه @media دلخواه داشته باشه.
            $customCssField = trim((string) ($part['customCss'] ?? ''));
            if ($customCssField !== '') {
                $desktopCss .= str_replace('selector', $selector, $customCssField);
            }
        }

        if ($desktopCss === '' && $tabletCss === '' && $mobileCss === '') return '';

        $css = $desktopCss;
        if ($tabletCss !== '') $css .= '@media(max-width:1024px){' . $tabletCss . '}';
        if ($mobileCss !== '') $css .= '@media(max-width:767px){' . $mobileCss . '}';

        return '<style data-pp-style="' . $widgetId . '">' . $css . '</style>';
    }
}

if (!function_exists('pbRenderProductsProGridInner')) {
    // ادامه ۱۸۰/۱۸۱ — رندر «محصولات حرفه‌ای». وقتی «چرخ فلک؟» فعاله،
    // دیسپچ کامل به pbRenderProductsProCarousel() می‌شه (همون یک منبع
    // مشترک که هم سایت منتشرشده هم پیش‌نمایش کانواس صدا می‌زنن —
    // canvas-live-parity رایگان، بدون نیاز به یک مسیر جدا). ادامه ۱۸۹ —
    // pbBuildProductsProPartStyleCss() همیشه اول صدا زده می‌شه (چه گرید
    // چه کاروسل) تا CSS اجزا هم به هر دو حالت برسه.
    function pbRenderProductsProGridInner(array $content, string $widgetId = ''): string
    {
        $partCss = pbBuildProductsProPartStyleCss($content, $widgetId);

        if (!empty($content['carouselEnabled'])) {
            return $partCss . pbRenderProductsProCarousel($content, $widgetId);
        }

        $items = pbProductsProQuery($content);

        if ($items->isEmpty()) {
            return '<div style="text-align:center;padding:40px 20px;color:#94a3b8">موردی برای نمایش وجود ندارد</div>';
        }

        $html = $partCss . '<div class="pb-products-pro-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px">' . "\n";
        foreach ($items as $prod) {
            $html .= pbRenderProductsProCard($prod) . "\n";
        }
        $html .= "</div>\n";

        return $html;
    }
}

if (!function_exists('pbRenderProductsGridInner')) {
    // ادامه ۱۷۸ — قانون دائمی canvas-live-parity: این تابع خودِ محتوای
    // گرید محصولات رو تولید می‌کنه (بدون هیچ wrapper سطح-ویجتی — نه
    // <div class="pb-widget">، نه padding/margin/border عمومی ویجت که
    // pbRenderWidget() جدا اضافه می‌کنه). هم pbRenderWidget()'s
    // case 'products' (سایت منتشرشده) هم
    // PageBuilderController::productsPreview() (endpoint پیش‌نمایش زنده‌ی
    // کانواس) از همین یک تابع مشترک استفاده می‌کنن — یک reimplementation
    // جدا در جای دیگه نیست، پس این دو مسیر هیچ‌وقت نمی‌تونن با هم واگرا
    // بشن.
    function pbRenderProductsGridInner(array $content, string $widgetId = ''): string
    {
        $pColumns    = max(1, min((int) ($content['columns'] ?? 4), 6));
        $pRows       = max(1, min((int) ($content['rows']    ?? 4), 12));
        $pPerPage    = $pColumns * $pRows;
        $pPagination = !empty($content['paginationEnabled']);
        $pPageParam  = 'products_page_' . $widgetId;
        $pPage       = $pPagination ? max(1, (int) request()->query($pPageParam, 1)) : 1;

        [$pItems, $pTotal] = pbProductsQuery($content, $pPage, $pPerPage);

        if ($pItems->isEmpty()) {
            return '<div style="text-align:center;padding:40px 20px;color:#94a3b8">موردی برای نمایش وجود ندارد</div>';
        }

        $html = "<div class=\"pb-products-grid\" style=\"display:grid;grid-template-columns:repeat({$pColumns},1fr);gap:16px\">\n";
        foreach ($pItems as $pProd) {
            $pUrl     = route('shop.show', $pProd->slug);
            $pImgPath = $pProd->mainImage->image_path ?? null;
            $pImgHtml = $pImgPath
                ? "<a href=\"{$pUrl}\" style=\"display:block;overflow:hidden;height:200px\"><img src=\"" . asset('storage/' . $pImgPath) . "\" alt=\"" . htmlspecialchars($pProd->title) . "\" loading=\"lazy\"" . pbImageSizeAttrs($pImgPath) . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>"
                : "<div style=\"background:#f1f5f9;height:200px;display:flex;align-items:center;justify-content:center\"><i class=\"fa-solid fa-box\" style=\"font-size:32px;color:#94a3b8\"></i></div>";
            $pCmpHtml = '';
            if ($pProd->compare_price && $pProd->compare_price > $pProd->price) {
                $pCmpHtml = "<span style=\"font-size:11px;color:#94a3b8;text-decoration:line-through;margin-right:6px\">" . number_format($pProd->compare_price) . " تومان</span>";
            }
            $html .= "<div style=\"border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff\">"
                   . $pImgHtml
                   . "<div style=\"padding:12px\">"
                   . "<a href=\"{$pUrl}\" style=\"text-decoration:none\"><div style=\"font-size:14px;font-weight:700;color:#1e293b;line-height:1.4\">" . htmlspecialchars($pProd->title) . "</div></a>"
                   . "<div style=\"margin-top:6px\">{$pCmpHtml}<span style=\"font-size:14px;color:#1967d2;font-weight:700\">" . number_format($pProd->price) . " تومان</span></div>"
                   . "</div></div>\n";
        }
        $html .= "</div>\n";

        if ($pPagination && $pTotal > $pPerPage) {
            $pTotalPages = (int) ceil($pTotal / $pPerPage);
            $widgetIdJs  = htmlspecialchars($widgetId, ENT_QUOTES);
            // ادامه ۱۷۹ — دیگه یک لینک صفحه‌کامل نیست. `href` فقط fallback
            // (بدون JS) می‌مونه؛ کلیک واقعی رو `pbProductsGoPage()` می‌گیره
            // — که خودش دو پیاده‌سازیِ کاملاً جدا داره (سایت منتشرشده در
            // render.blade.php، کانواس در pagebuilder.js، عیناً الگوی
            // window.pbToggleTocCollapse) — این تابع مشترک اینجا فقط
            // markup رو تولید می‌کنه، نمی‌دونه (و نباید بدونه) کدوم محیط
            // صداش می‌زنه؛ هر دو محیط این تابع رو بی‌قیدوشرط تعریف می‌کنن
            // (نه فقط اگه یک شرطی برقرار باشه)، پس نیازی به چک‌کردن وجودش
            // توی خودِ markup نیست.
            $html .= '<div class="pb-loop-pagination" style="display:flex;justify-content:center;gap:6px;margin-top:20px">';
            for ($p = 1; $p <= $pTotalPages; $p++) {
                $qs     = array_merge(request()->query(), [$pPageParam => $p]);
                $href   = htmlspecialchars(request()->url() . '?' . http_build_query($qs));
                $active = $p === $pPage;
                $style  = 'display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;'
                        . 'border-radius:6px;text-decoration:none;font-size:13px;cursor:pointer;pointer-events:auto;' . ($active
                            ? 'background:#1967d2;color:#fff'
                            : 'background:#f1f5f9;color:#334155');
                $html .= "<a href=\"{$href}\" data-pb-products-page=\"{$p}\" data-pb-products-widget=\"{$widgetIdJs}\""
                       . " onclick=\"return pbProductsGoPage(this,'{$widgetIdJs}',{$p})\""
                       . " style=\"{$style}\">{$p}</a>";
            }
            $html .= '</div>';
        }

        return $html;
    }
}

if (!function_exists('pbRenderPostsGridInner')) {
    // ۲۰۲۶-۱۰-۱۸ — همون قانون canvas-live-parity: این تابع خودِ محتوای شبکه‌ی
    // مطالب رو تولید می‌کنه؛ هم pbRenderWidget()'s case 'posts-grid' (سایت
    // منتشرشده) هم PageBuilderController::postsGridPreview() (endpoint
    // پیش‌نمایش زنده‌ی کانواس) از همین یک تابع مشترک استفاده می‌کنن — قبلاً
    // این منطق inline داخل همون case بود و کانواس به‌جاش یک placeholder
    // ساختگی («عنوان مطلب نمونه») نشون می‌داد.
    function pbRenderPostsGridInner(array $content): string
    {
        $html = '';
        $pgCount      = max(1, min((int)($content['count']     ?? 6), 24));
        $pgColumns    = max(1, min((int)($content['columns']   ?? 3), 6));
        $pgOrderBy    = $content['orderBy']   ?? 'latest';
        $pgCatSlug    = trim($content['category'] ?? '');
        $pgShowImg    = ($content['showImage']    ?? true) !== false;
        $pgShowExc    = ($content['showExcerpt']  ?? true) !== false;
        $pgShowDate   = ($content['showDate']     ?? true) !== false;
        $pgShowCat    = ($content['showCategory'] ?? true) !== false;
        $pgShowAuth   = !empty($content['showAuthor']);
        $pgBtnText    = htmlspecialchars($content['btnText']   ?? 'بیشتر بخوانید');
        $pgTitle      = htmlspecialchars($content['title']     ?? '');
        $pgCardBg     = htmlspecialchars($content['cardBg']    ?? '#ffffff');
        $pgCardRadius = (int)($content['cardRadius'] ?? 10);

        // کوئری مطالب از دیتابیس
        $pgQuery = \App\Models\Post::published()->with(['category', 'user']);
        if ($pgCatSlug) {
            $pgCat = \App\Models\Category::where('slug', $pgCatSlug)->first();
            if ($pgCat) $pgQuery->where('category_id', $pgCat->id);
        }
        if ($pgOrderBy === 'popular')  $pgQuery->orderByDesc('view_count');
        elseif ($pgOrderBy === 'featured') $pgQuery->where('is_featured', true)->orderByDesc('published_at');
        else $pgQuery->orderByDesc('published_at');
        $pgPosts = $pgQuery->limit($pgCount)->get();
        if ($pgPosts->isEmpty()) return '';

        if ($pgTitle) {
            $html .= "<h2 style=\"font-size:22px;font-weight:700;color:#1e293b;margin:0 0 20px;text-align:right\">{$pgTitle}</h2>\n";
        }
        $html .= "<div style=\"display:grid;grid-template-columns:repeat({$pgColumns},1fr);gap:20px\">\n";
        foreach ($pgPosts as $pgPost) {
            $pgUrl    = route('blog.show', $pgPost->slug);
            $pgImgHtml = '';
            if ($pgShowImg) {
                if ($pgPost->featured_image) {
                    $pgImgUrl  = asset('storage/' . $pgPost->featured_image);
                    $pgImgHtml = "<a href=\"{$pgUrl}\" style=\"display:block;overflow:hidden;height:180px\">"
                               . "<img src=\"{$pgImgUrl}\" alt=\"" . htmlspecialchars($pgPost->title) . "\" loading=\"lazy\""
                               . pbImageSizeAttrs($pgPost->featured_image)
                               . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                } else {
                    $pgImgHtml = "<div style=\"background:#f1f5f9;height:180px;display:flex;align-items:center;justify-content:center\">"
                               . "<i class=\"fa-regular fa-image\" style=\"font-size:32px;color:#94a3b8\"></i></div>";
                }
            }
            $pgCatHtml = '';
            if ($pgShowCat && $pgPost->category) {
                $pgCatUrl  = route('category.show', $pgPost->category->slug);
                $pgCatHtml = "<a href=\"{$pgCatUrl}\" style=\"font-size:12px;color:#6366f1;text-decoration:none;font-weight:600\">"
                           . htmlspecialchars($pgPost->category->name) . "</a>";
            }
            $pgDateHtml = '';
            if ($pgShowDate && $pgPost->published_at) {
                $pgDateHtml = "<div style=\"font-size:11px;color:#94a3b8;margin-top:4px\">"
                            . $pgPost->published_at->format('Y/m/d') . "</div>";
            }
            $pgExcHtml = '';
            if ($pgShowExc && $pgPost->excerpt) {
                $pgExcHtml = "<div style=\"font-size:13px;color:#6b7280;line-height:1.7;margin-top:6px\">"
                           . htmlspecialchars(\Illuminate\Support\Str::limit($pgPost->excerpt, 80)) . "</div>";
            }
            $pgAuthHtml = '';
            if ($pgShowAuth && $pgPost->user) {
                $pgAuthHtml = "<div style=\"font-size:11px;color:#6b7280;margin-top:4px\">"
                            . htmlspecialchars($pgPost->user->name) . "</div>";
            }
            $html .= "<div style=\"border:1px solid #e2e8f0;border-radius:{$pgCardRadius}px;overflow:hidden;background:{$pgCardBg}\">"
                   . $pgImgHtml
                   . "<div style=\"padding:14px\">"
                   . ($pgCatHtml   ? "<div style=\"margin-bottom:5px\">{$pgCatHtml}</div>" : '')
                   . "<a href=\"{$pgUrl}\" style=\"text-decoration:none\">"
                   . "<div style=\"font-size:15px;font-weight:700;color:#1e293b;line-height:1.5\">" . htmlspecialchars($pgPost->title) . "</div>"
                   . "</a>"
                   . $pgDateHtml . $pgAuthHtml . $pgExcHtml
                   . "<a href=\"{$pgUrl}\" style=\"display:inline-block;margin-top:10px;font-size:12px;color:#6366f1;font-weight:600\">{$pgBtnText} &larr;</a>"
                   . "</div></div>\n";
        }
        $html .= "</div>\n";

        return $html;
    }
}

if (!function_exists('pbRenderPostsListInner')) {
    // ۲۰۲۶-۱۰-۱۸ — عیناً همون canvas-live-parity بالا، برای ویجت «لیست
    // مطالب». $widgetId فقط برای ساخت query-param صفحه‌بندی
    // (posts_page_{id}) لازم است — عیناً همون قرارداد pbRenderProductsGridInner.
    function pbRenderPostsListInner(array $content, string $widgetId = ''): string
    {
        $html = '';
        $plCount        = max(1, min((int)($content['count']     ?? 5), 20));
        $plOrderBy      = $content['orderBy']   ?? 'latest';
        $plCatSlug      = trim($content['category'] ?? '');
        $plShowImg      = ($content['showImage']    ?? true) !== false;
        $plShowExc      = ($content['showExcerpt']  ?? true) !== false;
        $plShowDate     = ($content['showDate']     ?? true) !== false;
        $plShowCat      = ($content['showCategory'] ?? true) !== false;
        $plShowAuth     = !empty($content['showAuthor']);
        $plDivider      = ($content['divider'] ?? true) !== false;
        $plImgW         = (int)($content['imageWidth'] ?? 120);
        $plImgH         = (int)($content['imgHeight']  ?? 90);
        $plExcWords       = max(1, (int)($content['excerptWords'] ?? 20));
        $plShowReadMore   = ($content['showReadMore'] ?? true) !== false;
        $plBtnText        = htmlspecialchars($content['btnText'] ?? 'بیشتر بخوانید');
        $plNoResultsMsg   = htmlspecialchars($content['noResultsMessage'] ?? 'موردی یافت نشد');
        $plPaginationType = $content['paginationType'] ?? 'none';

        $plQuery = \App\Models\Post::published()->with(['category', 'user']);
        if ($plCatSlug) {
            $plCatM = \App\Models\Category::where('slug', $plCatSlug)->first();
            if ($plCatM) $plQuery->where('category_id', $plCatM->id); else $plQuery->whereRaw('1=0');
        }
        if ($plOrderBy === 'popular')  $plQuery->orderByDesc('view_count');
        elseif ($plOrderBy === 'featured') $plQuery->where('is_featured', true)->orderByDesc('published_at');
        else $plQuery->orderByDesc('published_at');

        $plPageParam = 'posts_page_' . $widgetId;
        $plPage = 1;
        if ($plPaginationType === 'numbers') {
            $plPage = max(1, (int) request()->query($plPageParam, 1));
        }
        $plTotal = (clone $plQuery)->count();
        $plPosts = $plQuery->skip(($plPage - 1) * $plCount)->limit($plCount)->get();

        if ($plPosts->isEmpty()) {
            $html .= '<div style="text-align:center;padding:30px 20px;color:#94a3b8;font-size:13px">' . $plNoResultsMsg . '</div>';
            return $html;
        }

        $html .= "<div>\n";
        foreach ($plPosts as $idx => $plPost) {
            $plUrl       = route('blog.show', $plPost->slug);
            $plBorder    = ($plDivider && $idx < $plPosts->count() - 1) ? 'border-bottom:1px solid #f1f5f9' : '';
            $plImgHtml   = '';
            if ($plShowImg) {
                if ($plPost->featured_image) {
                    $plImgSrc  = asset('storage/' . $plPost->featured_image);
                    $plImgHtml = "<a href=\"{$plUrl}\" style=\"display:block;flex-shrink:0;width:{$plImgW}px;height:{$plImgH}px;overflow:hidden;border-radius:6px\">"
                               . "<img src=\"{$plImgSrc}\" alt=\"" . htmlspecialchars($plPost->title) . "\" loading=\"lazy\""
                               . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                } else {
                    $plImgHtml = "<div style=\"flex-shrink:0;width:{$plImgW}px;height:{$plImgH}px;background:#f1f5f9;border-radius:6px;"
                               . "display:flex;align-items:center;justify-content:center\">"
                               . "<i class=\"fa-regular fa-image\" style=\"font-size:20px;color:#94a3b8\"></i></div>";
                }
            }
            $plCatHtml  = '';
            if ($plShowCat && $plPost->category) {
                $plCatUrl  = route('category.show', $plPost->category->slug);
                $plCatHtml = "<a href=\"{$plCatUrl}\" style=\"font-size:11px;color:#6366f1;text-decoration:none;font-weight:600;display:block;margin-bottom:3px\">"
                           . htmlspecialchars($plPost->category->name) . "</a>";
            }
            $plDateHtml  = '';
            if ($plShowDate && $plPost->published_at) {
                $plDateHtml = "<div style=\"font-size:10px;color:#94a3b8;margin-top:3px\">"
                            . $plPost->published_at->format('Y/m/d') . "</div>";
            }
            $plAuthHtml = '';
            if ($plShowAuth && $plPost->user) {
                $plAuthHtml = "<div style=\"font-size:10px;color:#6b7280;margin-top:2px\">"
                            . htmlspecialchars($plPost->user->name) . "</div>";
            }
            $plExcHtml   = '';
            if ($plShowExc && $plPost->excerpt) {
                $plExcHtml = "<div style=\"font-size:12px;color:#6b7280;line-height:1.6;margin-top:3px\">"
                           . htmlspecialchars(\Illuminate\Support\Str::words($plPost->excerpt, $plExcWords, '...')) . "</div>";
            }
            $plReadMoreHtml = '';
            if ($plShowReadMore) {
                $plReadMoreHtml = "<a href=\"{$plUrl}\" style=\"display:inline-block;margin-top:5px;font-size:12px;color:#6366f1;font-weight:600\">{$plBtnText} &larr;</a>";
            }
            $html .= "<div style=\"display:flex;gap:12px;align-items:flex-start;padding:12px 0;{$plBorder}\">"
                   . $plImgHtml
                   . "<div style=\"flex:1;min-width:0\">"
                   . $plCatHtml
                   . "<a href=\"{$plUrl}\" style=\"text-decoration:none\">"
                   . "<div style=\"font-size:14px;font-weight:700;color:#1e293b;line-height:1.4\">" . htmlspecialchars($plPost->title) . "</div>"
                   . "</a>"
                   . $plDateHtml . $plAuthHtml . $plExcHtml . $plReadMoreHtml
                   . "</div></div>\n";
        }
        $html .= "</div>\n";

        if ($plPaginationType === 'numbers' && $plTotal > $plCount) {
            $plTotalPages = (int) ceil($plTotal / $plCount);
            $html .= '<div style="display:flex;justify-content:center;gap:6px;margin-top:16px">';
            for ($p = 1; $p <= $plTotalPages; $p++) {
                $plQs     = array_merge(request()->query(), [$plPageParam => $p]);
                $plHref   = htmlspecialchars(request()->url() . '?' . http_build_query($plQs));
                $plActive = $p === $plPage;
                $plStyle  = 'display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;'
                          . 'border-radius:6px;text-decoration:none;font-size:13px;' . ($plActive
                              ? 'background:#1967d2;color:#fff'
                              : 'background:#f1f5f9;color:#334155');
                $html .= "<a href=\"{$plHref}\" style=\"{$plStyle}\">{$p}</a>";
            }
            $html .= '</div>';
        }

        return $html;
    }
}

if (!function_exists('pbRenderPostsMetaItems')) {
    // چیپ‌های «داده‌ها» (تاریخ/نویسنده) مشترک هر سه پوسته‌ی ویجت
    // «نوشته‌ها» — طبق Capture363: یک فیلد تکیِ «فاصله جداساز» سراسری
    // (نه آیتم تو در توی repeater) بین آیتم‌های نمایش‌داده‌شده قرار
    // می‌گیره. $extraCss/$sepColor از تب استایل («محتوا» ‹ «متا»،
    // Capture370) میان — پارامترهای اختیاری با پیش‌فرض قبلی، صفر اثر روی
    // هر call site‌ای که قبل از این فیچر نوشته شده.
    function pbRenderPostsMetaItems($post, array $metaItems, string $separator = '', string $extraCss = '', string $sepColor = ''): string
    {
        if (!$metaItems) return '';
        $parts = [];
        foreach ($metaItems as $item) {
            $type = $item['type'] ?? '';
            if ($type === 'date' && $post->published_at) {
                $parts[] = '<span>' . $post->published_at->format('Y/m/d') . '</span>';
            } elseif ($type === 'author' && $post->user) {
                $parts[] = '<span>' . htmlspecialchars($post->user->name) . '</span>';
            } elseif ($type === 'jdate' && $post->published_at) {
                // ۲۰۲۶-۱۱-۰۷ — «تاریخ شمسی» (ارقام فارسی) و «زمان مطالعه» (واژه‌ها ÷ ۲۰۰) — تصمیم کاربر
                $parts[] = '<span>' . \App\Support\JalaliDate::format($post->published_at) . '</span>';
            } elseif ($type === 'readtime') {
                $parts[] = '<span>' . \App\Support\JalaliDate::faDigits((string) \App\Support\JalaliDate::readMinutes($post->content)) . ' دقیقه مطالعه</span>';
            }
        }
        if (!$parts) return '';
        $sepColorCss = $sepColor !== '' ? htmlspecialchars($sepColor) : '#cbd5e1';
        $sepHtml = $separator !== '' ? '<span style="color:' . $sepColorCss . '">' . htmlspecialchars($separator) . '</span>' : '';
        return '<div style="font-size:11px;color:#94a3b8;display:flex;gap:6px;align-items:center;margin-bottom:4px;' . $extraCss . '">' . implode($sepHtml, $parts) . '</div>';
    }
}

if (!function_exists('pbPostsTypoDecls')) {
    // تایپوگرافی عمومی تب استایل «نوشته‌ها» — عیناً همون فیلدهای
    // تایپوگرافیِ ویجت «سبد خرید» (cartButtonStyle)، فقط به یک آرایه‌ی
    // CSS decl تبدیل می‌شه تا در ۴ جای مختلف (متا/بیشتر‌بدانید/دکمه/پیام‌پایان)
    // reuse بشه.
    function pbPostsTypoDecls(array $t): array
    {
        $decls = [];
        if (!empty($t['fontFamily'])) $decls[] = "font-family:'" . htmlspecialchars($t['fontFamily']) . "',Vazirmatn,sans-serif";
        if (($t['fontWeight'] ?? '') !== '') $decls[] = 'font-weight:' . (int) $t['fontWeight'];
        if (!empty($t['textTransform'])) $decls[] = 'text-transform:' . htmlspecialchars($t['textTransform']);
        if (!empty($t['fontStyle'])) $decls[] = 'font-style:' . htmlspecialchars($t['fontStyle']);
        if (!empty($t['textDecoration'])) $decls[] = 'text-decoration:' . htmlspecialchars($t['textDecoration']);
        if (($t['fontSize']['value'] ?? '') !== '') $decls[] = 'font-size:' . (float) $t['fontSize']['value'] . ($t['fontSize']['unit'] ?? 'px');
        if (($t['lineHeight']['value'] ?? '') !== '') $decls[] = 'line-height:' . (float) $t['lineHeight']['value'] . ($t['lineHeight']['unit'] ?? 'px');
        if (($t['letterSpacing']['value'] ?? '') !== '') $decls[] = 'letter-spacing:' . (float) $t['letterSpacing']['value'] . ($t['letterSpacing']['unit'] ?? 'px');
        if (($t['wordSpacing']['value'] ?? '') !== '') $decls[] = 'word-spacing:' . (float) $t['wordSpacing']['value'] . ($t['wordSpacing']['unit'] ?? 'px');
        return $decls;
    }
}

if (!function_exists('pbPostsStyleCss')) {
    // تب استایل «نوشته‌ها» (Capture366-371) — محاسبه‌ی یک‌جای همه‌ی
    // CSSهای حالت-عادی (هاور جدا، در pbBuildCustomCss() با سلکتور واقعی
    // :hover، چون کارت/دکمه نیاز به تعامل واقعی مرورگر دارن). هر مقدار
    // خالی/پیش‌فرض یعنی دقیقاً ظاهر قبل از این فیچر حفظ می‌شه (fallback
    // فقط رندر، نه دیتا — قرارداد همیشگی پروژه).
    function pbPostsStyleCss(array $ps): array
    {
        $boxDecls = [];
        $bw = (array) ($ps['boxBorderWidth'] ?? []);
        if ((($bw['top'] ?? 0) ?: 0) || (($bw['right'] ?? 0) ?: 0) || (($bw['bottom'] ?? 0) ?: 0) || (($bw['left'] ?? 0) ?: 0)) {
            $bu = $bw['unit'] ?? 'px';
            $boxDecls[] = 'border-style:solid';
            $boxDecls[] = 'border-color:' . htmlspecialchars(($ps['boxBorderColor'] ?? '') ?: '#e2e8f0');
            $boxDecls[] = 'border-width:' . (float) ($bw['top'] ?? 0) . $bu . ' ' . (float) ($bw['right'] ?? 0) . $bu . ' ' . (float) ($bw['bottom'] ?? 0) . $bu . ' ' . (float) ($bw['left'] ?? 0) . $bu;
        }
        $br = (array) ($ps['boxBorderRadius'] ?? []);
        if (($br['value'] ?? '') !== '') $boxDecls[] = 'border-radius:' . (float) $br['value'] . ($br['unit'] ?? 'px');
        $bp = (array) ($ps['boxPadding'] ?? []);
        if (($bp['top'] ?? '') !== '' || ($bp['right'] ?? '') !== '' || ($bp['bottom'] ?? '') !== '' || ($bp['left'] ?? '') !== '') {
            $pu = $bp['unit'] ?? 'px';
            $boxDecls[] = 'padding:' . ((($bp['top'] ?? 0)) ?: 0) . $pu . ' ' . ((($bp['right'] ?? 0)) ?: 0) . $pu . ' ' . ((($bp['bottom'] ?? 0)) ?: 0) . $pu . ' ' . ((($bp['left'] ?? 0)) ?: 0) . $pu;
        }
        if (!empty($ps['boxBgColor'])) $boxDecls[] = 'background-color:' . htmlspecialchars($ps['boxBgColor']);
        $bs = (array) ($ps['boxShadow'] ?? []);
        if (!empty($bs['enabled'])) {
            $boxDecls[] = 'box-shadow:' . (!empty($bs['inset']) ? 'inset ' : '') . ((($bs['x'] ?? '') ?: 0)) . 'px ' . ((($bs['y'] ?? '') ?: 0)) . 'px ' . ((($bs['blur'] ?? '') ?: 0)) . 'px ' . ((($bs['spread'] ?? '') ?: 0)) . 'px ' . htmlspecialchars((($bs['color'] ?? '') ?: 'rgba(0,0,0,.2)'));
        }
        $boxCss = $boxDecls ? implode(';', $boxDecls) . ';' : '';

        $bcp = (array) ($ps['boxContentPadding'] ?? []);
        $contentPadCss = '';
        if (($bcp['top'] ?? '') !== '' || ($bcp['right'] ?? '') !== '' || ($bcp['bottom'] ?? '') !== '' || ($bcp['left'] ?? '') !== '') {
            $pu = $bcp['unit'] ?? 'px';
            $contentPadCss = 'padding:' . ((($bcp['top'] ?? 0)) ?: 0) . $pu . ' ' . ((($bcp['right'] ?? 0)) ?: 0) . $pu . ' ' . ((($bcp['bottom'] ?? 0)) ?: 0) . $pu . ' ' . ((($bcp['left'] ?? 0)) ?: 0) . $pu . ';';
        }

        $ir = (array) ($ps['imageBorderRadius'] ?? []);
        $imgRadiusCss = '';
        if (($ir['tl'] ?? '') !== '' || ($ir['tr'] ?? '') !== '' || ($ir['br'] ?? '') !== '' || ($ir['bl'] ?? '') !== '') {
            $ru = $ir['unit'] ?? 'px';
            $imgRadiusCss = 'border-radius:' . ((($ir['tl'] ?? 0)) ?: 0) . $ru . ' ' . ((($ir['tr'] ?? 0)) ?: 0) . $ru . ' ' . ((($ir['br'] ?? 0)) ?: 0) . $ru . ' ' . ((($ir['bl'] ?? 0)) ?: 0) . $ru . ';';
        }
        $imgSpacing = (array) ($ps['imageSpacingStyle'] ?? []);
        $imgSpacingVal = ($imgSpacing['value'] ?? '') !== '' ? (float) $imgSpacing['value'] . ($imgSpacing['unit'] ?? 'px') : null;

        $metaDecls = [];
        if (!empty($ps['metaColor'])) $metaDecls[] = 'color:' . htmlspecialchars($ps['metaColor']);
        $metaDecls = array_merge($metaDecls, pbPostsTypoDecls((array) ($ps['metaTypography'] ?? [])));
        $metaCss = $metaDecls ? implode(';', $metaDecls) . ';' : '';
        $metaSepColor = (string) ($ps['metaSeparatorColor'] ?? '');
        $metaSpacing = (array) ($ps['metaSpacingStyle'] ?? []);
        $metaSpacingVal = ($metaSpacing['value'] ?? '') !== '' ? (float) $metaSpacing['value'] . ($metaSpacing['unit'] ?? 'px') : null;

        $rmDecls = [];
        if (!empty($ps['readMoreColor'])) $rmDecls[] = 'color:' . htmlspecialchars($ps['readMoreColor']) . ' !important';
        $rmDecls = array_merge($rmDecls, pbPostsTypoDecls((array) ($ps['readMoreTypography'] ?? [])));
        $readMoreCss = $rmDecls ? implode(';', $rmDecls) . ';' : '';
        $rmSpacing = (array) ($ps['readMoreSpacingStyle'] ?? []);
        $readMoreSpacingVal = ($rmSpacing['value'] ?? '') !== '' ? (float) $rmSpacing['value'] . ($rmSpacing['unit'] ?? 'px') : null;

        // صفحه‌گذاری — دکمه‌ی «بارگذاری بیشتر»/«اسکرول بی‌نهایت» (Capture371).
        $btnDecls = [];
        if (!empty($ps['btnTextColor'])) $btnDecls[] = 'color:' . htmlspecialchars($ps['btnTextColor']);
        $btnDecls = array_merge($btnDecls, pbPostsTypoDecls((array) ($ps['btnTypography'] ?? [])));
        $bts = (array) ($ps['btnTextShadow'] ?? []);
        if (!empty($bts['enabled'])) {
            $btnDecls[] = 'text-shadow:' . ((($bts['offsetX'] ?? '') ?: 0)) . 'px ' . ((($bts['offsetY'] ?? '') ?: 0)) . 'px ' . ((($bts['blur'] ?? '') ?: 0)) . 'px ' . htmlspecialchars((($bts['color'] ?? '') ?: 'rgba(0,0,0,.3)'));
        }
        if (($ps['btnBgType'] ?? 'color') === 'gradient') {
            $bg = (array) ($ps['btnBgGradient'] ?? []);
            if (!empty($bg['stops'])) {
                $stops = implode(', ', array_map(fn ($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float) ($st['position'] ?? 0) . '%', $bg['stops']));
                $grad = ($bg['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$stops})" : 'linear-gradient(' . (float) ($bg['angle'] ?? 90) . "deg, {$stops})";
                $btnDecls[] = "background:{$grad}";
            }
        } elseif (!empty($ps['btnBgColor'])) {
            $btnDecls[] = 'background-color:' . htmlspecialchars($ps['btnBgColor']);
            $btnDecls[] = 'background-image:none';
        }
        $bbs = (array) ($ps['btnBoxShadow'] ?? []);
        if (!empty($bbs['enabled'])) {
            $btnDecls[] = 'box-shadow:' . (!empty($bbs['inset']) ? 'inset ' : '') . ((($bbs['x'] ?? '') ?: 0)) . 'px ' . ((($bbs['y'] ?? '') ?: 0)) . 'px ' . ((($bbs['blur'] ?? '') ?: 0)) . 'px ' . ((($bbs['spread'] ?? '') ?: 0)) . 'px ' . htmlspecialchars((($bbs['color'] ?? '') ?: 'rgba(0,0,0,.2)'));
        }
        $bb = (array) ($ps['btnBorder'] ?? []);
        if (($bb['type'] ?? 'none') !== 'none') {
            $bbw = (array) ($bb['width'] ?? []);
            $bbu = $bbw['unit'] ?? 'px';
            $btnDecls[] = 'border-style:' . htmlspecialchars($bb['type']);
            $btnDecls[] = 'border-color:' . htmlspecialchars(($bb['color'] ?? '') ?: '#e5e7eb');
            $btnDecls[] = 'border-width:' . (float) ($bbw['top'] ?? 0) . $bbu . ' ' . (float) ($bbw['right'] ?? 0) . $bbu . ' ' . (float) ($bbw['bottom'] ?? 0) . $bbu . ' ' . (float) ($bbw['left'] ?? 0) . $bbu;
        }
        $bbr = (array) ($ps['btnBorderRadius'] ?? []);
        if (($bbr['tl'] ?? '') !== '' || ($bbr['tr'] ?? '') !== '' || ($bbr['br'] ?? '') !== '' || ($bbr['bl'] ?? '') !== '') {
            $ru = $bbr['unit'] ?? 'px';
            $btnDecls[] = 'border-radius:' . ((($bbr['tl'] ?? 0)) ?: 0) . $ru . ' ' . ((($bbr['tr'] ?? 0)) ?: 0) . $ru . ' ' . ((($bbr['br'] ?? 0)) ?: 0) . $ru . ' ' . ((($bbr['bl'] ?? 0)) ?: 0) . $ru;
        }
        $bpad = (array) ($ps['btnPadding'] ?? []);
        if (($bpad['top'] ?? '') !== '' || ($bpad['right'] ?? '') !== '' || ($bpad['bottom'] ?? '') !== '' || ($bpad['left'] ?? '') !== '') {
            $pu = $bpad['unit'] ?? 'px';
            $btnDecls[] = 'padding:' . ((($bpad['top'] ?? 0)) ?: 0) . $pu . ' ' . ((($bpad['right'] ?? 0)) ?: 0) . $pu . ' ' . ((($bpad['bottom'] ?? 0)) ?: 0) . $pu . ' ' . ((($bpad['left'] ?? 0)) ?: 0) . $pu;
        }
        $btnCss = $btnDecls ? implode(';', $btnDecls) . ';' : '';
        $btnAlign = in_array($ps['btnAlign'] ?? '', ['right', 'center', 'left', 'justify'], true) ? ($ps['btnAlign'] ?? '') : '';

        // صفحه‌گذاری — «دیگر پیام ارسال نمی‌شود».
        $nmDecls = [];
        if (!empty($ps['noMoreColor'])) $nmDecls[] = 'color:' . htmlspecialchars($ps['noMoreColor']) . ' !important';
        $nmDecls = array_merge($nmDecls, pbPostsTypoDecls((array) ($ps['noMoreTypography'] ?? [])));
        $noMoreCss = $nmDecls ? implode(';', $nmDecls) . ';' : '';
        $noMoreSpinnerColor = (string) ($ps['noMoreSpinnerColor'] ?? '');
        $nmSpacing = (array) ($ps['noMoreSpacingStyle'] ?? []);
        $noMoreSpacingVal = ($nmSpacing['value'] ?? '') !== '' ? (float) $nmSpacing['value'] . ($nmSpacing['unit'] ?? 'px') : null;

        return compact('boxCss', 'contentPadCss', 'imgRadiusCss', 'imgSpacingVal', 'metaCss', 'metaSepColor', 'metaSpacingVal', 'readMoreCss', 'readMoreSpacingVal', 'btnCss', 'btnAlign', 'noMoreCss', 'noMoreSpinnerColor', 'noMoreSpacingVal');
    }
}

if (!function_exists('pbRenderPostsPagination')) {
    // ۶ حالت صفحه‌بندی، Elementor-parity — عیناً الگوی pbRenderLoopPagination/
    // pbRenderLoopAjaxPagination (شبکه حلقه)، کپی‌وفق‌دهی‌شده برای این‌که
    // ویجت «نوشته‌ها» یک widget معمولیه (نه containerType جدا با `.pb-ci`
    // خودش)، پس به‌جای pbLoopGridGoPage/pbLoopGridLoadMore از توابع
    // runtime اختصاصی خودش (pbPostsGoPage/pbPostsLoadMore) استفاده می‌کنه.
    // تفاوت عمدی دیگر: اسپینر/آیکون دکمه این‌جا واقعاً icon-picker‌ان
    // (کلاس CSS دلخواه)، نه toggle ساده‌ی نمایش/عدم‌نمایش شبکه حلقه —
    // تصمیم صریح کاربر.
    function pbRenderPostsPagination(array $content, string $id, int $page, int $total, int $perPage, string $pageParam): string
    {
        $type = $content['paginationType'] ?? 'none';
        if ($type === 'none') return '';
        $hasMore = ($page * $perPage) < $total;
        $p = (array) ($content['pagination'] ?? []);
        $ps = pbPostsStyleCss((array) ($content['postsStyle'] ?? []));
        $align = ($ps['btnAlign'] ?? '') ?: (in_array($p['align'] ?? '', ['right', 'center', 'left'], true) ? ($p['align'] ?? '') : 'center');

        if ($type === 'load-more' || $type === 'infinite-scroll') {
            return pbRenderPostsAjaxPagination($type, $p, $id, $page, $perPage, $align, $hasMore, $ps);
        }

        if ($total <= $perPage) return '';
        $totalPages = (int) ceil($total / $perPage);
        $pageLimit  = max(1, (int) ($p['pageLimit'] ?? 5));
        $shorten    = !empty($p['shorten']) && $type !== 'prev-next';
        $loadType   = (($p['loadType'] ?? 'reload') === 'ajax') ? 'ajax' : 'reload';
        $perInstanceJs = !empty($p['perInstance']) ? '1' : '0';

        $linkAttrs = function (int $target) use ($loadType, $id, $pageParam, $perInstanceJs): string {
            if ($loadType === 'ajax') {
                return ' href="#" onclick="return pbPostsGoPage(\'' . htmlspecialchars($id) . '\',\'' . htmlspecialchars($pageParam) . '\',' . $target . ',' . $perInstanceJs . ');"';
            }
            return ' href="' . pbLoopPaginationUrl($pageParam, $target) . '"';
        };

        $items = '';
        $numStyle = function (bool $active): string {
            return 'display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;'
                . 'border-radius:6px;text-decoration:none;font-size:13px;' . ($active
                    ? 'background:#1967d2;color:#fff'
                    : 'background:#f1f5f9;color:#334155');
        };

        if ($type === 'prev-next' || $type === 'numbers-prev-next') {
            $prevLabel = htmlspecialchars($p['prevLabel'] ?? 'قبلی');
            $nextLabel = htmlspecialchars($p['nextLabel'] ?? 'بعد');
            if ($page > 1) {
                $items .= '<a' . $linkAttrs($page - 1) . ' style="' . $numStyle(false) . ';padding:0 14px;width:auto">' . $prevLabel . '</a>';
            }
        }

        if ($type === 'numbers' || $type === 'numbers-prev-next') {
            $pagesToShow = range(1, $totalPages);
            if ($shorten && $totalPages > $pageLimit) {
                $window = max(1, (int) floor(($pageLimit - 2) / 2));
                $set = [1, $totalPages];
                for ($i = $page - $window; $i <= $page + $window; $i++) {
                    if ($i >= 1 && $i <= $totalPages) $set[] = $i;
                }
                $set = array_values(array_unique($set));
                sort($set);
                $pagesToShow = $set;
            }
            $prevP = 0;
            foreach ($pagesToShow as $p2) {
                if ($prevP && $p2 - $prevP > 1) {
                    $items .= '<span style="display:inline-flex;align-items:center;justify-content:center;min-width:20px;color:#94a3b8;font-size:13px">…</span>';
                }
                $items .= '<a' . $linkAttrs($p2) . ' style="' . $numStyle($p2 === $page) . '">' . $p2 . '</a>';
                $prevP = $p2;
            }
        }

        if ($type === 'prev-next' || $type === 'numbers-prev-next') {
            if ($page < $totalPages) {
                $nextLabel = htmlspecialchars($p['nextLabel'] ?? 'بعد');
                $items .= '<a' . $linkAttrs($page + 1) . ' style="' . $numStyle(false) . ';padding:0 14px;width:auto">' . $nextLabel . '</a>';
            }
        }

        return '<div class="pb-posts-pagination" data-posts-pagination="' . htmlspecialchars($id) . '" style="display:flex;justify-content:' . $align . ';align-items:center;gap:6px;margin-top:20px;position:relative;z-index:2">' . $items . '</div>';
    }
}

if (!function_exists('pbRenderPostsAjaxPagination')) {
    // اسپینر/آیکون دکمه toggle ساده‌ی نمایش/هیچ‌کدام‌اند (طبق Capture365،
    // عیناً الگوی شبکه حلقه) — تصحیح تصمیم قبلی که icon-picker واقعی
    // ساخته بود. محل/فاصله‌ی آیکون هم طبق همون عکس اضافه شد.
    function pbRenderPostsAjaxPagination(string $type, array $p, string $id, int $page, int $perPage, string $align, bool $hasMore, array $ps = []): string
    {
        $spinner     = !empty($p['spinner'] ?? true);
        $noMoreAlign = in_array($p['noMoreAlign'] ?? '', ['right', 'center', 'left', 'justify'], true) ? ($p['noMoreAlign'] ?? '') : 'center';
        $noMoreMsg   = !empty($p['noMoreCustomEnabled'])
            ? htmlspecialchars($p['noMoreMessage'] ?? 'پست دیگری برای نمایش وجود ندارد')
            : 'پست دیگری برای نمایش وجود ندارد';
        $idAttr = htmlspecialchars($id);

        $spinnerColor = ($ps['noMoreSpinnerColor'] ?? '') ?: '#1967d2';
        $spinnerHtml = $spinner
            ? '<div class="pb-posts-ajax-spinner" style="display:none;text-align:center;padding:16px"><i class="ti ti-loader-2" style="font-size:22px;color:' . htmlspecialchars($spinnerColor) . ';animation:pbSpin 0.8s linear infinite"></i></div>'
            : '';
        $noMoreStyle = 'display:none;text-align:' . $noMoreAlign . ';padding:16px;color:#94a3b8;font-size:13px;'
            . ($ps['noMoreCss'] ?? '') . (($ps['noMoreSpacingVal'] ?? null) !== null ? 'margin-top:' . $ps['noMoreSpacingVal'] . ';' : '');
        $noMoreHtml = '<div class="pb-posts-ajax-nomore" style="' . $noMoreStyle . '">' . $noMoreMsg . '</div>';

        if ($type === 'load-more') {
            if (!$hasMore) return '';
            $btnId = trim((string) ($p['buttonId'] ?? ''));
            $btnIdAttr = $btnId !== '' ? ' id="' . htmlspecialchars($btnId) . '"' : '';
            $btnText = htmlspecialchars($p['buttonText'] ?? 'بارگذاری بیشتر');
            $btnIcon = '';
            if (!empty($p['showIcon'] ?? true)) {
                $iconPos = (($p['iconPosition'] ?? 'end') === 'start') ? 'start' : 'end';
                $gapVal  = (float) ($p['iconGap']['value'] ?? 8);
                $gapUnit = $p['iconGap']['unit'] ?? 'px';
                $gapCss  = $iconPos === 'start' ? "margin-left:{$gapVal}{$gapUnit}" : "margin-right:{$gapVal}{$gapUnit}";
                $btnIcon = '<i class="ti ti-reload" style="' . $gapCss . '"></i>';
            }
            $btnInner = (!empty($p['showIcon'] ?? true) && ($p['iconPosition'] ?? 'end') === 'start')
                ? $btnIcon . $btnText
                : $btnText . $btnIcon;
            $wrapAlign = $align === 'right' ? 'right' : ($align === 'left' ? 'left' : ($align === 'justify' ? 'center' : 'center'));
            $btnStyle = 'padding:10px 22px;border:1px solid #1967d2;background:#fff;color:#1967d2;border-radius:6px;cursor:pointer;font-size:13px;display:inline-flex;align-items:center;'
                      . ($ps['btnCss'] ?? '') . ($align === 'justify' ? 'width:100%;justify-content:center' : '');
            return '<div class="pb-posts-loadmore-wrap" data-posts-pagination="' . $idAttr . '" style="text-align:' . $wrapAlign . ';margin-top:20px;position:relative;z-index:2">'
                . '<button type="button" class="pb-posts-loadmore-btn"' . $btnIdAttr . ' data-container="' . $idAttr . '" data-page="' . $page . '" data-per-page="' . $perPage . '"'
                . ' onclick="pbPostsLoadMore(this)" style="' . $btnStyle . '">' . $btnInner . '</button>'
                . $spinnerHtml . $noMoreHtml
                . '</div>';
        }

        // infinite-scroll
        if (!$hasMore) return '';
        return '<div class="pb-posts-infinite-wrap" data-posts-pagination="' . $idAttr . '">'
            . '<div class="pb-posts-infinite-sentinel" data-container="' . $idAttr . '" data-page="' . $page . '" data-per-page="' . $perPage . '" style="height:1px"></div>'
            . $spinnerHtml . $noMoreHtml
            . '</div>';
    }
}

if (!function_exists('pbRenderPostsInner')) {
    // ۲۰۲۶-۱۰-۲۰ — بازسازی کامل ویجت Posts واقعی المنتور (قانون دائمی
    // canvas-live-parity: هم pbRenderWidget()'s case 'posts' (سایت
    // منتشرشده) هم PageBuilderController::postsPreview()/postsWidgetPage()
    // (پیش‌نمایش زنده‌ی کانواس + AJAX صفحه‌بندی سایت منتشرشده) فقط از همین
    // تابع استفاده می‌کنن). مستقل از posts-grid/posts-list بالا.
    // $onlyItems=true یعنی فقط آیتم‌های خودِ صفحه برگردونده بشه (بدون
    // wrapper/pagination) — فقط برای «روی کلیک بارگذاری کنید»/«اسکرول
    // بی‌نهایت» که آیتم‌های صفحه‌ی بعد رو به انتهای گرید موجود append
    // می‌کنن، نه جایگزین کل ویجت.
    function pbRenderPostsInner(array $content, string $widgetId = '', bool $onlyItems = false): string
    {
        // ۲۰۲۶-۱۱-۰۸ — «مرتبط با نوشته‌ی جاری» (قالب تک‌نوشته): همان کوئری «مرتبط» شبکه حلقه با شناسه‌ی نوشته‌ی جاری
        $pbCurPost = request()->attributes->get('pb_current_post');
        if (!empty($content['relatedToCurrent']) && $pbCurPost) {
            $content['source'] = 'related';
            $content['itemType'] = 'posts';
            $content['relatedRefId'] = $pbCurPost->id;
        }
        // ۲۰۲۶-۱۱-۱۰ — «نوشته‌های دسته‌ی جاری» (قالب بایگانی دسته): فقط نوشته‌های همین دسته. با صفحه‌بندی ⇒ پارامتر ?page و
        // «تعداد پست‌ها در هر صفحه»ی «وبلاگ ‹ تنظیمات بایگانی» (همان صفحه‌بندی‌ای که canonical/prev/next کنترلر بر آن است)؛
        // بدون صفحه‌بندی (مثلاً فهرست کوتاه نوار کناری) ⇒ همان «تعداد» خودِ ویجت، مستقل از صفحه‌ی جاری.
        $pbCurCat = request()->attributes->get('pb_current_category');
        $pbCurTag = request()->attributes->get('pb_current_tag'); // ۲۰۲۶-۱۱-۱۴: صفحه‌ی برچسب با همین قالب
        if (!empty($content['currentArchive']) && ($pbCurCat || $pbCurTag)) {
            if ($pbCurCat) $content['archiveCategoryId'] = $pbCurCat->id;
            else $content['archiveTagId'] = $pbCurTag->id;
            if (($content['paginationType'] ?? 'none') !== 'none') {
                $content['pageParam'] = 'page';
                $pbArchivePer = (int) request()->attributes->get('pb_archive_per_page', 0);
                if ($pbArchivePer > 0) $content['postsPerPage'] = $pbArchivePer;
            }
        }
        $skin = $content['skin'] ?? 'classic';
        if ($skin === 'cards') {
            $out = pbRenderPostsCardsInner($content, $widgetId, $onlyItems);
        } elseif ($skin === 'full_content') {
            $out = pbRenderPostsFullContentInner($content, $widgetId, $onlyItems);
        } else {
            $out = pbRenderPostsClassicInner($content, $widgetId, $onlyItems);
        }
        // «مرتبط با نوشته‌ی جاری» بدون نتیجه ⇒ هیچ خروجی (نه پیام «موردی یافت نشد») تا بخش «مطالب مرتبط» پنهان شود
        if (!empty($content['relatedToCurrent']) && $pbCurPost && !str_contains($out, '<article')) {
            return '';
        }
        return $onlyItems ? $out : pbPostsFilterWrap($content, $out);
    }
}

if (!function_exists('pbPostItemAttrs')) {
    /**
     * ۲۰۲۶-۱۱-۰۷ — data-attributeهای هر نوشته برای «فیلتر دسته‌ها + جستجو» (تصمیم کاربر). همیشه خروجی
     * داده می‌شود (بی‌اثر وقتی فیلتر خاموش است) تا بارگذاری AJAX صفحه‌بندی هم همان شکل را داشته باشد.
     *
     * @param  \App\Models\Post  $post
     */
    function pbPostItemAttrs($post, int $index, array $content = []): string
    {
        $fx = '';
        // کج‌شدن + بازتاب نور کارت‌ها (همان runtime افکت ماوس کانتینر) و انیمیشن ورود هر کارت با تأخیر آبشاری
        if (!empty($content['cardTilt'])) {
            $fx .= " data-pb-mouse='" . htmlspecialchars(json_encode(['effect' => 'tilt', 'speed' => 1, 'hover' => true, 'glare' => (string) ($content['cardGlareColor'] ?? 'rgba(255,210,170,.12)')]), ENT_QUOTES) . "'";
        }
        $anim = (string) ($content['cardEntrance'] ?? '');
        if ($anim !== '' && $anim !== 'none') {
            $fx .= ' data-entrance="' . htmlspecialchars($anim) . '" data-entrance-duration="900" data-entrance-delay="' . (($index % 3) * 70) . '"';
        }
        $cat = $post->category->name ?? '';
        $text = mb_strtolower($post->title . ' ' . ($post->excerpt ?? '') . ' ' . $cat . ' ' . mb_substr(strip_tags((string) $post->content), 0, 3000));
        return ' class="pb-post' . ($index === 0 ? ' pb-post--first' : '') . '" data-cat="' . htmlspecialchars($cat) . '" data-search="' . htmlspecialchars(preg_replace('/\s+/u', ' ', $text)) . '"' . $fx;
    }
}

if (!function_exists('pbPostsFilterWrap')) {
    /**
     * «فیلتر دسته‌ها + جستجو» و «اولین نوشته ویژه» ویجت «نوشته‌ها» (۲۰۲۶-۱۱-۰۷). فیلتر سمت مرورگر روی همان
     * نوشته‌های واقعی رندرشده (runtime: [data-pb-postfilter] در widget-runtime/scripts.blade.php).
     * «ویژه»: کلاس pb-posts--featured روی wrapper؛ اولین نوشته فقط وقتی فیلتر/جستجو خالی است ویژه می‌ماند.
     *
     * @param  array<string, mixed>  $content
     */
    function pbPostsFilterWrap(array $content, string $html): string
    {
        $filter = !empty($content['filterBar']);
        $search = !empty($content['searchBox']);
        $featured = !empty($content['featuredFirst']);
        $more = max(0, (int) ($content['clientPerPage'] ?? 0));
        if (!$filter && !$search && !$featured && !$more) return $html;
        $tools = '';
        if ($search || $filter) {
            $tools .= '<div class="pb-posts-tools">';
            if ($search) {
                $ph = htmlspecialchars((string) ($content['searchPlaceholder'] ?? 'جستجو'));
                $tools .= '<label class="pb-posts-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg>'
                        . '<input type="search" placeholder="' . $ph . '" aria-label="' . $ph . '" autocomplete="off"></label>';
            }
            if ($filter) {
                $cats = \App\Models\Category::whereHas('posts', fn ($q) => $q->where('status', 'published'))->orderBy('id')->pluck('name');
                $tools .= '<div class="pb-posts-cats" role="tablist"><span class="pb-posts-cats-ind" aria-hidden="true"></span>'
                        . '<button type="button" role="tab" class="pb-posts-cat" data-cat="" aria-selected="true">' . htmlspecialchars((string) ($content['filterAllLabel'] ?? 'همه')) . '</button>';
                foreach ($cats as $c) {
                    $tools .= '<button type="button" role="tab" class="pb-posts-cat" data-cat="' . htmlspecialchars($c) . '" aria-selected="false">' . htmlspecialchars($c) . '</button>';
                }
                $tools .= '</div>';
            }
            $tools .= '</div>';
        }
        $after = '<p class="pb-posts-empty" hidden>' . htmlspecialchars((string) ($content['emptyText'] ?? 'مطلبی با این مشخصات پیدا نشد.')) . '</p>';
        if ($more) {
            $after .= '<div class="pb-posts-more-wrap"><button type="button" class="pb-posts-more" hidden>' . htmlspecialchars((string) ($content['moreText'] ?? 'بیشتر')) . '</button></div>';
        }
        return '<div class="pb-posts-filter' . ($featured ? ' pb-posts--featured' : '') . '" data-pb-postfilter data-pp="' . $more . '">' . $tools . $html . $after . '</div>';
    }
}

if (!function_exists('pbRenderPostsClassicInner')) {
    function pbRenderPostsClassicInner(array $content, string $widgetId = '', bool $onlyItems = false): string
    {
        $cols        = max(1, min((int) ($content['columns'] ?? 3), 6));
        $perPage     = max(1, min((int) ($content['postsPerPage'] ?? 6), 100));
        $imgPos      = in_array($content['imagePosition'] ?? 'top', ['top', 'left', 'right', 'none'], true) ? ($content['imagePosition'] ?? 'top') : 'top';
        $masonry     = !empty($content['masonry']);
        $imgRes      = $content['imageResolution'] ?? 'medium';
        $imgWidthPct = max(0, min(100, (int) ($content['imageWidth'] ?? 100)));
        $showTitle   = ($content['showTitle'] ?? true) !== false;
        $titleTag    = preg_match('/^(h[1-6]|div|span|p)$/', (string) ($content['titleTag'] ?? 'h3')) ? ($content['titleTag'] ?? 'h3') : 'h3';
        $showExcerpt = ($content['showExcerpt'] ?? true) !== false;
        $excLen      = max(1, (int) ($content['excerptLength'] ?? 25));
        $showReadMore = ($content['showReadMore'] ?? true) !== false;
        $readMoreTxt = htmlspecialchars($content['readMoreText'] ?? 'مطالعه بیشتر این مقاله »');
        $newTab      = !empty($content['openInNewTab']);
        $metaItems   = is_array($content['metaItems'] ?? null) ? $content['metaItems'] : [];
        $metaSep     = (string) ($content['metaSeparator'] ?? '');

        // این پروژه conversion واقعی وردپرسی (thumbnail/medium/large) نداره
        // (یک featured_image خام در دیتابیس)؛ «رزولوشن تصویر» این‌جا به یک
        // محدودیت CSS واقعی (max-width) روی خودِ <img> اعمال می‌شه — تصمیم
        // معماری، نه حدس روی محتوای ویدیو.
        $resMaxW = ['thumbnail' => 150, 'medium' => 300, 'medium_large' => 768, 'large' => 1024, 'full' => null][$imgRes] ?? 300;

        // کوئری واقعی — آکاردئون «کوئری» (شامل/محروم، شامل بر اساس
        // دسته‌بندی/برچسب/نویسنده، تاریخ، مرتب‌سازی) از همون
        // pbLoopGridQuery() شبکه حلقه استفاده می‌کنه (source همیشه ضمنی
        // 'posts'، چون این content شکلش دقیقاً مثل selected.loopGrid است) —
        // صفر reimplementation جدا، صفر واگرایی ممکن با شبکه حلقه.
        // صفحه‌ی فعلی از همون query-param‌ای خونده می‌شه که
        // pbRenderPostsPagination() خودش تولید می‌کنه (دقیقاً الگوی
        // pbRenderPostsListInner بالاتر همین فایل).
        $pageParam = ($content['pageParam'] ?? '') !== '' ? (string) $content['pageParam'] : (!empty($content['pagination']['perInstance']) ? ('posts_page_' . $widgetId) : 'posts_page');
        $page      = ($content['paginationType'] ?? 'none') !== 'none' ? max(1, (int) request()->query($pageParam, 1)) : 1;
        [$posts, $postsTotal] = pbLoopGridQuery($content, $page, $perPage);
        if ($posts->isEmpty()) {
            return $onlyItems ? '' : '<div style="text-align:center;padding:30px 20px;color:#94a3b8;font-size:13px">موردی یافت نشد</div>';
        }

        $target    = $newTab ? ' target="_blank" rel="noopener"' : '';
        $ps        = pbPostsStyleCss((array) ($content['postsStyle'] ?? []));
        $gapCss    = (($content['postsStyle']['columnGap']['value'] ?? '') !== '' || ($content['postsStyle']['rowGap']['value'] ?? '') !== '')
            ? 'column-gap:' . ((float) ($content['postsStyle']['columnGap']['value'] ?? 30)) . ($content['postsStyle']['columnGap']['unit'] ?? 'px')
              . ';row-gap:' . ((float) ($content['postsStyle']['rowGap']['value'] ?? 35)) . ($content['postsStyle']['rowGap']['unit'] ?? 'px')
            : 'gap:20px';
        $gridAlign = in_array($content['postsStyle']['align'] ?? '', ['right', 'center', 'left'], true) ? ';justify-items:' . $content['postsStyle']['align'] : '';
        $gridStyle = $masonry
            ? "column-count:{$cols};{$gapCss}"
            : "display:grid;grid-template-columns:repeat({$cols},1fr);{$gapCss}{$gridAlign}";

        $html = $onlyItems ? '' : "<div class=\"pb-posts-grid\" style=\"{$gridStyle}\">\n";
        $pbPostIdx = 0;
        foreach ($posts as $post) {
            $url         = route('blog.show', $post->slug);
            $breakInside = $masonry ? 'break-inside:avoid;margin-bottom:20px' : '';

            $imgHtml = '';
            if ($imgPos !== 'none') {
                $imgStyle = "width:{$imgWidthPct}%;";
                if ($resMaxW) $imgStyle .= "max-width:{$resMaxW}px;";
                if ($ps['imgSpacingVal'] !== null) $imgStyle .= 'margin:0 0 ' . $ps['imgSpacingVal'] . ';';
                if ($post->featured_image) {
                    $imgStyle .= 'height:auto;object-fit:cover;display:block;' . (($ps['imgRadiusCss'] ?? '') ?: 'border-radius:8px;');
                    $imgHtml = "<a href=\"{$url}\"{$target} style=\"display:block;flex-shrink:0\">"
                             . "<img src=\"" . asset('storage/' . $post->featured_image) . "\" alt=\"" . htmlspecialchars($post->title) . "\""
                             . \App\Support\ResponsiveImage::attrs($post->featured_image, false, \App\Support\ResponsiveImage::SIZES_CARD)
                             . " style=\"{$imgStyle}\"></a>";
                } else {
                    $imgStyle .= 'height:160px;object-fit:cover;display:block;' . (($ps['imgRadiusCss'] ?? '') ?: 'border-radius:8px;');
                    $imgHtml = "<div style=\"{$imgStyle};background:#f1f5f9;display:flex;align-items:center;justify-content:center;flex-shrink:0\">"
                             . '<i class="fa-regular fa-image" style="font-size:24px;color:#94a3b8"></i></div>';
                }
            }

            $titleHtml = '';
            if ($showTitle) {
                $titleHtml = "<a href=\"{$url}\"{$target} style=\"text-decoration:none\"><{$titleTag} style=\"font-size:16px;font-weight:700;color:#1e293b;margin:0 0 6px;line-height:1.4\">"
                           . htmlspecialchars($post->title) . "</{$titleTag}></a>";
            }

            $metaExtraCss = $ps['metaCss'] . ($ps['metaSpacingVal'] !== null ? 'margin-bottom:' . $ps['metaSpacingVal'] . ';' : '');
            $metaHtml = pbRenderPostsMetaItems($post, $metaItems, $metaSep, $metaExtraCss, $ps['metaSepColor']);

            // «بیشتر بدانید» (showReadMore) مستقل از «خلاصه‌سازی» (showExcerpt)
            // است (دو toggle جدا طبق Capture363) — باید حتی وقتی خلاصه
            // خاموشه هم نمایش داده بشه.
            $excHtml = '';
            if ($showExcerpt && $post->excerpt) {
                $excHtml = '<div style="font-size:13px;color:#6b7280;line-height:1.7;margin-top:6px">'
                         . htmlspecialchars(\Illuminate\Support\Str::words($post->excerpt, $excLen, '...')) . '</div>';
            }
            if ($showReadMore) {
                $rmStyle = 'display:inline-block;margin-top:' . ($ps['readMoreSpacingVal'] ?? '8px') . ';font-size:12px;color:#1967d2;font-weight:600;' . $ps['readMoreCss'];
                $excHtml .= "<a href=\"{$url}\"{$target} style=\"{$rmStyle}\">{$readMoreTxt} &larr;</a>";
            }

            $bodyHtml     = "<div style=\"flex:1;min-width:0;{$ps['contentPadCss']}\">{$metaHtml}{$titleHtml}{$excHtml}</div>";
            $itemDisplay  = in_array($imgPos, ['left', 'right'], true)
                ? 'display:flex;gap:14px;align-items:flex-start' . ($imgPos === 'right' ? ';flex-direction:row-reverse' : '')
                : '';

            $html .= "<article" . pbPostItemAttrs($post, $pbPostIdx++, $content) . " style=\"{$itemDisplay};{$breakInside};{$ps['boxCss']}\">{$imgHtml}{$bodyHtml}</article>\n";
        }
        if ($onlyItems) return $html;
        $html .= "</div>\n";
        $html .= pbRenderPostsPagination($content, $widgetId, $page, $postsTotal, $perPage, $pageParam);

        return $html;
    }
}

if (!function_exists('pbRenderPostsCardsInner')) {
    function pbRenderPostsCardsInner(array $content, string $widgetId = '', bool $onlyItems = false): string
    {
        $cols        = max(1, min((int) ($content['columns'] ?? 3), 6));
        $perPage     = max(1, min((int) ($content['postsPerPage'] ?? 6), 100));
        $showImage   = ($content['showImage'] ?? true) !== false;
        $equalHeight = !empty($content['equalHeight']);
        $imgRes      = $content['imageResolution'] ?? 'medium';
        $imgWidthPct = max(0, min(100, (int) ($content['imageWidth'] ?? 100)));
        $showTitle   = ($content['showTitle'] ?? true) !== false;
        $titleTag    = preg_match('/^(h[1-6]|div|span|p)$/', (string) ($content['titleTag'] ?? 'h3')) ? ($content['titleTag'] ?? 'h3') : 'h3';
        $showExcerpt = ($content['showExcerpt'] ?? true) !== false;
        $excLen      = max(1, (int) ($content['excerptLength'] ?? 25));
        $showReadMore = ($content['showReadMore'] ?? true) !== false;
        $readMoreTxt = htmlspecialchars($content['readMoreText'] ?? 'مطالعه بیشتر این مقاله »');
        $newTab      = !empty($content['openInNewTab']);
        $metaItems   = is_array($content['metaItems'] ?? null) ? $content['metaItems'] : [];
        $metaSep     = (string) ($content['metaSeparator'] ?? '');

        $resMaxW = ['thumbnail' => 150, 'medium' => 300, 'medium_large' => 768, 'large' => 1024, 'full' => null][$imgRes] ?? 300;

        // کوئری واقعی — آکاردئون «کوئری» (شامل/محروم، شامل بر اساس
        // دسته‌بندی/برچسب/نویسنده، تاریخ، مرتب‌سازی) از همون
        // pbLoopGridQuery() شبکه حلقه استفاده می‌کنه (source همیشه ضمنی
        // 'posts'، چون این content شکلش دقیقاً مثل selected.loopGrid است) —
        // صفر reimplementation جدا، صفر واگرایی ممکن با شبکه حلقه.
        $pageParam = ($content['pageParam'] ?? '') !== '' ? (string) $content['pageParam'] : (!empty($content['pagination']['perInstance']) ? ('posts_page_' . $widgetId) : 'posts_page');
        $page      = ($content['paginationType'] ?? 'none') !== 'none' ? max(1, (int) request()->query($pageParam, 1)) : 1;
        [$posts, $postsTotal] = pbLoopGridQuery($content, $page, $perPage);
        if ($posts->isEmpty()) {
            return $onlyItems ? '' : '<div style="text-align:center;padding:30px 20px;color:#94a3b8;font-size:13px">موردی یافت نشد</div>';
        }

        $target    = $newTab ? ' target="_blank" rel="noopener"' : '';
        $ps        = pbPostsStyleCss((array) ($content['postsStyle'] ?? []));
        // پیش‌فرض‌های قدیمی اول نوشته می‌شن، $ps['boxCss'] بعدش میاد — طبق
        // ترتیب cascade همون style attribute، فقط propertyهایی که کاربر
        // واقعاً در «باکس» ست کرده override می‌شن (نه جایگزینی کامل، وگرنه
        // مثلاً فقط ست‌کردن سایه‌جعبه، بردر/رادیوس پیش‌فرض رو هم پاک می‌کرد).
        $cardStyle = 'border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;' . $ps['boxCss']
                   . ($equalHeight ? ';display:flex;flex-direction:column;height:100%' : '');
        $gapCss    = (($content['postsStyle']['columnGap']['value'] ?? '') !== '' || ($content['postsStyle']['rowGap']['value'] ?? '') !== '')
            ? 'column-gap:' . ((float) ($content['postsStyle']['columnGap']['value'] ?? 30)) . ($content['postsStyle']['columnGap']['unit'] ?? 'px')
              . ';row-gap:' . ((float) ($content['postsStyle']['rowGap']['value'] ?? 35)) . ($content['postsStyle']['rowGap']['unit'] ?? 'px')
            : 'gap:20px';
        $gridAlign = in_array($content['postsStyle']['align'] ?? '', ['right', 'center', 'left'], true) ? ';justify-items:' . $content['postsStyle']['align'] : '';

        $html = $onlyItems ? '' : ("<div class=\"pb-posts-grid\" style=\"display:grid;grid-template-columns:repeat({$cols},1fr);{$gapCss}{$gridAlign}"
              . ($equalHeight ? ';align-items:stretch' : '') . "\">\n");
        $pbPostIdx = 0;
        foreach ($posts as $post) {
            $url = route('blog.show', $post->slug);

            $imgHtml = '';
            if ($showImage) {
                $imgStyle = "width:{$imgWidthPct}%;";
                if ($resMaxW) $imgStyle .= "max-width:{$resMaxW}px;";
                if ($ps['imgRadiusCss']) $imgStyle .= $ps['imgRadiusCss'];
                $badgeHtml = '';
                if ($post->category) {
                    $badgeHtml = '<span style="position:absolute;top:10px;right:10px;background:#22c55e;color:#fff;font-size:11px;'
                               . 'font-weight:600;padding:3px 10px;border-radius:999px">' . htmlspecialchars($post->category->name) . '</span>';
                }
                if ($post->featured_image) {
                    $imgInner = '<img src="' . asset('storage/' . $post->featured_image) . '" alt="' . htmlspecialchars($post->title) . '"'
                            . \App\Support\ResponsiveImage::attrs($post->featured_image, false, \App\Support\ResponsiveImage::SIZES_CARD)
                            . ' style="' . $imgStyle . 'height:auto;object-fit:cover;display:block">';
                } else {
                    $imgInner = "<div style=\"{$imgStyle}height:160px;object-fit:cover;display:flex;align-items:center;justify-content:center;background:#f1f5f9\"><i class=\"fa-regular fa-image\" style=\"font-size:28px;color:#94a3b8\"></i></div>";
                }
                $imgHtml = "<a href=\"{$url}\"{$target} style=\"display:block;position:relative\">{$imgInner}{$badgeHtml}</a>";
            }

            $titleHtml = '';
            if ($showTitle) {
                $titleHtml = "<a href=\"{$url}\"{$target} style=\"text-decoration:none\"><{$titleTag} style=\"font-size:16px;font-weight:700;color:#1e293b;margin:0 0 6px;line-height:1.4\">"
                           . htmlspecialchars($post->title) . "</{$titleTag}></a>";
            }

            $metaExtraCss = $ps['metaCss'] . ($ps['metaSpacingVal'] !== null ? 'margin-bottom:' . $ps['metaSpacingVal'] . ';' : '');
            $metaHtml = pbRenderPostsMetaItems($post, $metaItems, $metaSep, $metaExtraCss, $ps['metaSepColor']);

            // «بیشتر بدانید» (showReadMore) مستقل از «خلاصه‌سازی» (showExcerpt)
            // است (دو toggle جدا طبق Capture363) — باید حتی وقتی خلاصه
            // خاموشه هم نمایش داده بشه.
            $excHtml = '';
            if ($showExcerpt && $post->excerpt) {
                $excHtml = '<div style="font-size:13px;color:#6b7280;line-height:1.7;margin-top:6px">'
                         . htmlspecialchars(\Illuminate\Support\Str::words($post->excerpt, $excLen, '...')) . '</div>';
            }
            if ($showReadMore) {
                $rmStyle = 'display:inline-block;margin-top:' . ($ps['readMoreSpacingVal'] ?? '10px') . ';font-size:13px;color:#fff;font-weight:600;'
                         . 'background:#1967d2;padding:8px 18px;border-radius:6px;text-decoration:none;' . $ps['readMoreCss'];
                $excHtml .= "<a href=\"{$url}\"{$target} style=\"{$rmStyle}\">{$readMoreTxt}</a>";
            }

            $bodyStyle = 'padding:16px;' . $ps['contentPadCss'] . ($equalHeight ? 'flex:1;display:flex;flex-direction:column' : '');

            $html .= "<article" . pbPostItemAttrs($post, $pbPostIdx++, $content) . " style=\"{$cardStyle}\">{$imgHtml}<div class=\"pb-post__body\" style=\"{$bodyStyle}\">{$metaHtml}{$titleHtml}{$excHtml}</div></article>\n";
        }
        if ($onlyItems) return $html;
        $html .= "</div>\n";
        $html .= pbRenderPostsPagination($content, $widgetId, $page, $postsTotal, $perPage, $pageParam);

        return $html;
    }
}

if (!function_exists('pbRenderPostsFullContentInner')) {
    function pbRenderPostsFullContentInner(array $content, string $widgetId = '', bool $onlyItems = false): string
    {
        $perPage       = max(1, min((int) ($content['postsPerPage'] ?? 6), 100));
        $rowGapVal     = max(0, (int) ($content['rowGap']['value'] ?? 35));
        $rowGapUnit    = $content['rowGap']['unit'] ?? 'px';
        $showThumbnail = !empty($content['showThumbnail']);
        $showTitle     = ($content['showTitle'] ?? true) !== false;
        $titleTag      = preg_match('/^(h[1-6]|div|span|p)$/', (string) ($content['titleTag'] ?? 'h3')) ? ($content['titleTag'] ?? 'h3') : 'h3';
        $newTab        = !empty($content['openInNewTab']);
        $metaItems     = is_array($content['metaItems'] ?? null) ? $content['metaItems'] : [];
        $metaSep       = (string) ($content['metaSeparator'] ?? '');

        // کوئری واقعی — آکاردئون «کوئری» (شامل/محروم، شامل بر اساس
        // دسته‌بندی/برچسب/نویسنده، تاریخ، مرتب‌سازی) از همون
        // pbLoopGridQuery() شبکه حلقه استفاده می‌کنه (source همیشه ضمنی
        // 'posts'، چون این content شکلش دقیقاً مثل selected.loopGrid است) —
        // صفر reimplementation جدا، صفر واگرایی ممکن با شبکه حلقه.
        $pageParam = ($content['pageParam'] ?? '') !== '' ? (string) $content['pageParam'] : (!empty($content['pagination']['perInstance']) ? ('posts_page_' . $widgetId) : 'posts_page');
        $page      = ($content['paginationType'] ?? 'none') !== 'none' ? max(1, (int) request()->query($pageParam, 1)) : 1;
        [$posts, $postsTotal] = pbLoopGridQuery($content, $page, $perPage);
        if ($posts->isEmpty()) {
            return $onlyItems ? '' : '<div style="text-align:center;padding:30px 20px;color:#94a3b8;font-size:13px">موردی یافت نشد</div>';
        }

        $target = $newTab ? ' target="_blank" rel="noopener"' : '';
        $ps     = pbPostsStyleCss((array) ($content['postsStyle'] ?? []));

        $html = $onlyItems ? '' : "<div class=\"pb-posts-fullcontent\" style=\"display:flex;flex-direction:column;gap:{$rowGapVal}{$rowGapUnit}\">\n";
        foreach ($posts as $post) {
            $url = route('blog.show', $post->slug);

            $imgHtml = '';
            if ($showThumbnail && $post->featured_image) {
                $imgHtml = "<a href=\"{$url}\"{$target} style=\"display:block;margin-bottom:14px;border-radius:8px;overflow:hidden\">"
                         . '<img src="' . asset('storage/' . $post->featured_image) . '" alt="' . htmlspecialchars($post->title) . '"'
                         . \App\Support\ResponsiveImage::attrs($post->featured_image, false, \App\Support\ResponsiveImage::SIZES_CARD)
                         . ' style="width:100%;height:auto;display:block">'
                         . '</a>';
            }

            $titleHtml = '';
            if ($showTitle) {
                $titleHtml = "<a href=\"{$url}\"{$target} style=\"text-decoration:none\"><{$titleTag} style=\"font-size:20px;font-weight:700;color:#1e293b;margin:0 0 8px;line-height:1.4\">"
                           . htmlspecialchars($post->title) . "</{$titleTag}></a>";
            }

            $metaExtraCss = $ps['metaCss'] . ($ps['metaSpacingVal'] !== null ? 'margin-bottom:' . $ps['metaSpacingVal'] . ';' : '');
            $metaHtml = pbRenderPostsMetaItems($post, $metaItems, $metaSep, $metaExtraCss, $ps['metaSepColor']);

            // محتوای کامل پست — همون الگوی {!! $post->content !!} خام که
            // frontend/posts/show.blade.php هم استفاده می‌کنه (محتوای
            // ادمین‌نویس/ویرایشگر غنی، نه ورودی کاربر؛ safe به‌صورت خام).
            $contentHtml = '<div style="font-size:14px;color:#374151;line-height:1.9">' . ($post->content ?? '') . '</div>';

            $html .= "<article>{$imgHtml}{$metaHtml}{$titleHtml}{$contentHtml}</article>\n";
        }
        if ($onlyItems) return $html;
        $html .= "</div>\n";
        $html .= pbRenderPostsPagination($content, $widgetId, $page, $postsTotal, $perPage, $pageParam);

        return $html;
    }
}

if (!function_exists('pbRenderProductsGridWidgetInner')) {
    // ۲۰۲۶-۱۰-۱۸ — عیناً همون canvas-live-parity بالا، برای ویجت مستقل
    // «شبکه محصولات» (products-grid). ⚠️ اسم تابع عمداً ...WidgetInner است،
    // نه pbRenderProductsGridInner — آن اسم از قبل برای ویجت جداگانه‌ی
    // 'products' گرفته شده (بالاتر همین فایل).
    function pbRenderProductsGridWidgetInner(array $content): string
    {
        $html = '';
        $prCount     = max(1, min((int)($content['count']    ?? 8), 24));
        $prColumns   = max(1, min((int)($content['columns']  ?? 4), 6));
        $prOrderBy   = $content['orderBy']  ?? 'latest';
        $prCatId     = (int)($content['category'] ?? 0);
        $prShowImg   = ($content['showImage']       ?? true) !== false;
        $prShowPrice = ($content['showPrice']       ?? true) !== false;
        $prShowCmp   = ($content['showComparePrice'] ?? true) !== false;
        $prShowCart  = ($content['showAddToCart']   ?? true) !== false;
        $prTitle     = htmlspecialchars($content['title']    ?? '');
        $prCardBg    = htmlspecialchars($content['cardBg']   ?? '#ffffff');
        $prCardRad   = (int)($content['cardRadius'] ?? 10);

        // استفاده از مدل ماژول Shop که رابطه categories() و mainImage صحیح دارد
        $prQuery = \Modules\Shop\Models\Product::with('mainImage')->published();
        if ($prCatId > 0) {
            $prQuery->whereHas('categories', fn ($q) => $q->where('product_categories.id', $prCatId));
        }
        if ($prOrderBy === 'price_asc')  $prQuery->orderBy('price', 'asc');
        elseif ($prOrderBy === 'price_desc') $prQuery->orderBy('price', 'desc');
        elseif ($prOrderBy === 'featured')   $prQuery->where('is_featured', true)->orderByDesc('created_at');
        else $prQuery->orderByDesc('created_at');
        $prProducts = $prQuery->limit($prCount)->get();
        if ($prProducts->isEmpty()) return '';

        if ($prTitle) {
            $html .= "<h2 style=\"font-size:22px;font-weight:700;color:#1e293b;margin:0 0 20px;text-align:right\">{$prTitle}</h2>\n";
        }
        $html .= "<div style=\"display:grid;grid-template-columns:repeat({$prColumns},1fr);gap:16px\">\n";
        foreach ($prProducts as $prProd) {
            $prUrl     = route('shop.show', $prProd->slug);
            $prImgHtml = '';
            if ($prShowImg) {
                $prImgPath = $prProd->mainImage->image_path ?? null;
                if ($prImgPath) {
                    $prImgSrc  = asset('storage/' . $prImgPath);
                    $prImgHtml = "<a href=\"{$prUrl}\" style=\"display:block;overflow:hidden;height:200px\">"
                               . "<img src=\"{$prImgSrc}\" alt=\"" . htmlspecialchars($prProd->title) . "\" loading=\"lazy\""
                               . pbImageSizeAttrs($prImgPath)
                               . " style=\"width:100%;height:100%;object-fit:cover;display:block\"></a>";
                } else {
                    $prImgHtml = "<div style=\"background:#f1f5f9;height:200px;display:flex;align-items:center;justify-content:center\">"
                               . "<i class=\"fa-solid fa-box\" style=\"font-size:32px;color:#94a3b8\"></i></div>";
                }
            }
            $prPriceHtml = '';
            if ($prShowPrice) {
                $prCmpHtml = '';
                if ($prShowCmp && $prProd->compare_price && $prProd->compare_price > $prProd->price) {
                    $prCmpHtml = "<span style=\"font-size:11px;color:#94a3b8;text-decoration:line-through;margin-right:6px\">"
                               . number_format($prProd->compare_price) . " تومان</span>";
                }
                $prPriceHtml = "<div style=\"margin-top:6px\">{$prCmpHtml}"
                             . "<span style=\"font-size:14px;color:#6366f1;font-weight:700\">"
                             . number_format($prProd->price) . " تومان</span></div>";
            }
            $prCartHtml = '';
            if ($prShowCart) {
                $prCartHtml = "<a href=\"{$prUrl}\" style=\"display:block;margin-top:10px;background:#6366f1;color:#fff;border-radius:6px;"
                            . "padding:8px;text-align:center;font-size:12px;text-decoration:none;font-weight:600\">افزودن به سبد خرید</a>";
            }
            $html .= "<div style=\"border:1px solid #e2e8f0;border-radius:{$prCardRad}px;overflow:hidden;background:{$prCardBg}\">"
                   . $prImgHtml
                   . "<div style=\"padding:12px\">"
                   . "<a href=\"{$prUrl}\" style=\"text-decoration:none\">"
                   . "<div style=\"font-size:14px;font-weight:700;color:#1e293b;line-height:1.4\">" . htmlspecialchars($prProd->title) . "</div>"
                   . "</a>"
                   . $prPriceHtml . $prCartHtml
                   . "</div></div>\n";
        }
        $html .= "</div>\n";

        return $html;
    }
}

if (!function_exists('pbRenderProductCategoriesGridInner')) {
    // ویجت مستقل «دسته‌های محصولات». منبع واقعی:
    // Modules\Shop\Models\ProductCategory (نه App\Models\ProductCategory
    // که در نسخه‌ی قدیمی این ویجت استفاده می‌شد — اون مدل قدیمی/ناقصه،
    // فاقد is_active/order_column/image/icon که واقعاً روی خودِ جدول
    // product_categories وجود دارن، تأییدشده مستقیم از
    // Schema::getColumnListing() نه فرض). بدون صفحه‌بندی — طبق دستور
    // صریح کاربر فقط یک سقف تعداد ساده («تعداد دسته‌بندی‌ها»).
    function pbRenderProductCategoriesGridInner(array $content): string
    {
        $pcColumns   = max(1, min((int) ($content['columns'] ?? 3), 6));
        $pcCount     = max(1, min((int) ($content['categoryCount'] ?? 6), 100));
        $pcSource    = $content['source'] ?? 'all';
        $pcHideEmpty = !empty($content['hideEmpty']);
        $pcOrderBy   = $content['orderBy'] ?? 'name';
        $pcOrder     = ($content['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        $q = \Modules\Shop\Models\ProductCategory::query()->active()->withCount('products');

        if ($pcSource === 'manual') {
            $ids = array_values(array_filter(array_map(
                'intval',
                array_column((array) ($content['manualCategoryItems'] ?? []), 'id')
            )));
            if (empty($ids)) {
                return '<div style="text-align:center;padding:40px 20px;color:#94a3b8">موردی برای نمایش وجود ندارد</div>';
            }
            // مرتب‌سازی/ترتیبِ دراپ‌داون‌های عمومی عمداً نادیده گرفته
            // می‌شن — ترتیب دستیِ خودِ کاربر (FIELD()) برنده‌ست، دقیقاً
            // همون قرارداد «بخش دستی»ی pbProductsQuery() بالاتر همین فایل.
            $q->whereIn('id', $ids)->orderByRaw('FIELD(id,' . implode(',', $ids) . ')');
        } else {
            if ($pcSource === 'root') {
                $q->whereNull('parent_id');
            } elseif ($pcSource === 'children') {
                $q->whereNotNull('parent_id');
            }
            $pcColMap = ['slug' => 'slug', 'count' => 'products_count', 'description' => 'description', 'name' => 'name'];
            $q->orderBy($pcColMap[$pcOrderBy] ?? 'name', $pcOrder);
        }

        if ($pcHideEmpty) {
            $q->has('products');
        }

        $pcCats = $q->limit($pcCount)->get();
        if ($pcCats->isEmpty()) {
            return '<div style="text-align:center;padding:40px 20px;color:#94a3b8">موردی برای نمایش وجود ندارد</div>';
        }

        // تب استایل (Capture192) — چیدمان + تصویر + عنوان + تعداد. هر
        // فیلد خالی/پیش‌فرض دقیقاً همون ظاهر قدیمی رو حفظ می‌کنه (fallback
        // فقط توی رندر، نه دیتا — همون قرارداد همیشگی پروژه).
        $pcColGap = (int) ($content['columnGap']['value'] ?? 16) . ($content['columnGap']['unit'] ?? 'px');
        $pcRowGap = (int) ($content['rowGap']['value']    ?? 16) . ($content['rowGap']['unit']    ?? 'px');
        $pcAlignRaw = $content['align'] ?? 'center';
        $pcAlign  = in_array($pcAlignRaw, ['right', 'center', 'left'], true) ? $pcAlignRaw : 'center';

        $pcImgBorder = (array) ($content['imageBorder'] ?? []);
        $pcImgBorderCss = '';
        if (($pcImgBorder['type'] ?? 'none') !== 'none') {
            $pcImgBW = (array) ($pcImgBorder['width'] ?? []);
            $pcImgBorderCss = 'border-style:' . htmlspecialchars($pcImgBorder['type']) . ';'
                . 'border-color:' . htmlspecialchars(($pcImgBorder['color'] ?? '') ?: '#e2e8f0') . ';'
                . 'border-top-width:' . (int) ($pcImgBW['top'] ?? 0) . 'px;'
                . 'border-right-width:' . (int) ($pcImgBW['right'] ?? 0) . 'px;'
                . 'border-bottom-width:' . (int) ($pcImgBW['bottom'] ?? 0) . 'px;'
                . 'border-left-width:' . (int) ($pcImgBW['left'] ?? 0) . 'px;';
        }
        $pcImgRadius = (array) ($content['imageBorderRadius'] ?? []);
        $pcRadiusUnit = $pcImgRadius['unit'] ?? 'px';
        $pcHasCustomRadius = ($pcImgRadius['tl'] ?? '') !== '' || ($pcImgRadius['tr'] ?? '') !== ''
            || ($pcImgRadius['br'] ?? '') !== '' || ($pcImgRadius['bl'] ?? '') !== '';
        $pcImgRadiusCss = $pcHasCustomRadius
            ? 'border-radius:' . (($pcImgRadius['tl'] ?? 0) ?: 0) . $pcRadiusUnit . ' ' . (($pcImgRadius['tr'] ?? 0) ?: 0) . $pcRadiusUnit . ' '
                . (($pcImgRadius['br'] ?? 0) ?: 0) . $pcRadiusUnit . ' ' . (($pcImgRadius['bl'] ?? 0) ?: 0) . $pcRadiusUnit . ';'
            : 'border-radius:50%;';
        $pcImgSpacing = ($content['imageSpacing']['value'] ?? '') !== ''
            ? (int) $content['imageSpacing']['value'] . ($content['imageSpacing']['unit'] ?? 'px')
            : '10px';

        $pcTitleCss = 'font-weight:' . (int) ($content['titleFontWeight'] ?? 700) . ';'
            . 'color:' . htmlspecialchars(($content['titleColor'] ?? '') ?: '#1e293b') . ';';
        if (!empty($content['titleFontFamily'])) $pcTitleCss .= "font-family:'" . htmlspecialchars($content['titleFontFamily']) . "',Vazirmatn,sans-serif;";
        if (($content['titleFontSize']['value'] ?? '') !== '') $pcTitleCss .= 'font-size:' . (int) $content['titleFontSize']['value'] . ($content['titleFontSize']['unit'] ?? 'px') . ';';
        else $pcTitleCss .= 'font-size:14px;';

        $pcCountCss = 'font-weight:' . (int) ($content['countFontWeight'] ?? 400) . ';'
            . 'color:' . htmlspecialchars(($content['countColor'] ?? '') ?: '#6b7280') . ';';
        if (!empty($content['countFontFamily'])) $pcCountCss .= "font-family:'" . htmlspecialchars($content['countFontFamily']) . "',Vazirmatn,sans-serif;";
        if (($content['countFontSize']['value'] ?? '') !== '') $pcCountCss .= 'font-size:' . (int) $content['countFontSize']['value'] . ($content['countFontSize']['unit'] ?? 'px') . ';';
        else $pcCountCss .= 'font-size:12px;';

        $html = "<div class=\"pb-product-categories-grid\" style=\"display:grid;grid-template-columns:repeat({$pcColumns},1fr);"
              . "column-gap:{$pcColGap};row-gap:{$pcRowGap}\">\n";
        foreach ($pcCats as $pcCat) {
            $pcUrl = route('shop.index', ['category' => $pcCat->slug]);
            if (!empty($pcCat->image)) {
                $pcIconHtml = "<div style=\"width:52px;height:52px;overflow:hidden;margin:0 auto {$pcImgSpacing};{$pcImgRadiusCss}{$pcImgBorderCss}\">"
                            . "<img src=\"" . asset('storage/' . $pcCat->image) . "\" alt=\"\" style=\"width:100%;height:100%;object-fit:cover;display:block\"></div>";
            } else {
                $pcIconCls  = htmlspecialchars($pcCat->icon ?: 'fa-solid fa-tag');
                $pcIconHtml = "<div style=\"background:#eef2ff;width:52px;height:52px;"
                            . "display:flex;align-items:center;justify-content:center;margin:0 auto {$pcImgSpacing};{$pcImgRadiusCss}{$pcImgBorderCss}\">"
                            . "<i class=\"{$pcIconCls}\" style=\"color:#1967d2;font-size:20px\"></i></div>";
            }
            $html .= "<a href=\"{$pcUrl}\" style=\"display:block;border:1px solid #e2e8f0;border-radius:10px;"
                   . "text-align:{$pcAlign};padding:16px;text-decoration:none;background:#fff;transition:box-shadow .2s\">"
                   . $pcIconHtml
                   . "<div class=\"pb-pc-title\" style=\"{$pcTitleCss}\">" . htmlspecialchars($pcCat->name) . "</div>"
                   . "<div class=\"pb-pc-count\" style=\"margin-top:4px;{$pcCountCss}\">" . (int) $pcCat->products_count . " محصول</div>"
                   . "</a>\n";
        }
        $html .= "</div>\n";
        return $html;
    }
}

if (!function_exists('pbRenderAddToCartInner')) {
    // ویجت «افزودن به سبد خرید» — واقعاً روی endpoint واقعی سبد خرید
    // (POST /cart/add، Modules\Shop\Http\Controllers\Front\CartController::add())
    // و علاقه‌مندی‌ها (POST /account/wishlist/{id}/toggle — نیازمند لاگین)
    // سوار می‌شه؛ منطق کلیک واقعی توی render.blade.php (سایت منتشرشده) —
    // این تابع فقط HTML رو می‌سازه، هم برای همون‌جا هم برای پیش‌نمایش
    // کانواس (که عمداً غیرقابل‌کلیکه، دقیقاً مثل باقی محتوای
    // .pb-widget-preview — یک اکشن واقعیِ تغییردهنده‌ی سبد خرید نباید حین
    // ویرایش صفحه اتفاق بیفته، بر خلاف مثلاً پخش ویدیو که بی‌ضرره).
    //
    // «تولید» (target): 'all' (پیش‌فرض، یعنی رکورد فعلیِ شبکه‌حلقه اگه
    // این ویجت داخل اون context باشه) | 'product' (یک محصول ثابت) |
    // 'category' (اولین محصولِ منتشرشده‌ی همون دسته — یک category خودش
    // قابل‌افزودن به سبد نیست، پس محصول نماینده‌اش انتخاب می‌شه؛ این یک
    // تفسیرِ من از یک نکته‌ی مبهم در درخواست کاربره، نه چیزی که صریح
    // تأیید شده باشه — باید به کاربر گزارش بشه).
    function pbRenderAddToCartInner(array $content, array $style = [], ?array $loopRecord = null, string $widgetId = ''): string
    {
        $target = (array) ($content['target'] ?? ['type' => 'all']);
        $product = null;

        if ($target['type'] === 'product' && !empty($target['id'])) {
            $product = \Modules\Shop\Models\Product::find((int) $target['id']);
        } elseif ($target['type'] === 'category' && !empty($target['id'])) {
            $product = \Modules\Shop\Models\Product::published()
                ->whereHas('categories', fn ($q) => $q->where('product_categories.id', (int) $target['id']))
                ->first();
        } elseif ($loopRecord !== null && ($loopRecord['source'] ?? '') === 'products') {
            $product = $loopRecord['model'] ?? null;
        }

        $acType    = $content['buttonType'] ?? 'default';
        $acTypeMap = [
            'default' => '#1967d2',
            'info'    => '#3b82f6',
            'success' => '#22c55e',
            'warning' => '#f59e0b',
            'danger'  => '#ef4444',
        ];
        $acBg   = ($content['bgColor'] ?? '') ?: ($acTypeMap[$acType] ?? $acTypeMap['default']);
        $acText = htmlspecialchars(($content['buttonText'] ?? '') ?: 'افزودن به سبد خرید');

        // ── تب استایل «دکمه» (Capture193) — حالت عادی، مستقیم روی <button>.
        // حالت هاور (رنگ/بردر/سایه) به pbBuildCustomCss() سپرده می‌شه —
        // همون معماری «دکمه» widget: اینجا فقط normal-state رو inline
        // می‌سازیم، :hover واقعی CSS جدا تولید می‌شه.
        if (($content['bgType'] ?? 'color') === 'gradient' && !empty($content['bgGradient']['stops'])) {
            $acStops = implode(', ', array_map(fn ($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float) ($st['position'] ?? 0) . '%', $content['bgGradient']['stops']));
            $acBgCss = ($content['bgGradient']['type'] ?? 'linear') === 'radial'
                ? "background:radial-gradient(circle, {$acStops})"
                : 'background:linear-gradient(' . (float) ($content['bgGradient']['angle'] ?? 135) . "deg, {$acStops})";
        } else {
            $acBgCss = 'background-color:' . htmlspecialchars($acBg);
        }
        $acTextColor = htmlspecialchars(($content['textColor'] ?? '') ?: '#fff');

        $acBorder = $style['border'] ?? [];
        $acBorderCss = 'border:none';
        if (($acBorder['type'] ?? 'none') !== 'none') {
            $bw = $acBorder['width'] ?? [];
            $acBorderCss = 'border-style:' . htmlspecialchars($acBorder['type'])
                . ';border-color:' . htmlspecialchars($acBorder['color'] ?? '#e5e7eb')
                . ';border-width:' . (int) ($bw['top'] ?? 0) . 'px ' . (int) ($bw['right'] ?? 0) . 'px ' . (int) ($bw['bottom'] ?? 0) . 'px ' . (int) ($bw['left'] ?? 0) . 'px';
        }
        $acR = $acBorder['radius'] ?? [];
        $acRtl = ($acR['tl'] ?? '') !== '' ? $acR['tl'] : 8;
        $acRtr = ($acR['tr'] ?? '') !== '' ? $acR['tr'] : 8;
        $acRbr = ($acR['br'] ?? '') !== '' ? $acR['br'] : 8;
        $acRbl = ($acR['bl'] ?? '') !== '' ? $acR['bl'] : 8;
        $acRu  = $acR['unit'] ?? 'px';
        $acRadiusCss = "border-radius:{$acRtl}{$acRu} {$acRtr}{$acRu} {$acRbr}{$acRu} {$acRbl}{$acRu}";

        $acShadow = $style['shadow'] ?? [];
        $acShadowCss = '';
        if (!empty($acShadow['enabled'])) {
            $acShadowCss = ';box-shadow:' . (!empty($acShadow['inset']) ? 'inset ' : '')
                . ((($acShadow['x'] ?? '') ?: 0)) . 'px ' . ((($acShadow['y'] ?? '') ?: 4)) . 'px '
                . ((($acShadow['blur'] ?? '') ?: 16)) . 'px ' . ((($acShadow['spread'] ?? '') ?: 0)) . 'px '
                . htmlspecialchars((($acShadow['color'] ?? '') ?: 'rgba(0,0,0,0.1)'));
        }

        $acPad = $content['buttonPadding'] ?? [];
        $acPu  = $acPad['unit'] ?? 'px';
        $acPadHasValue = ($acPad['top'] ?? '') !== '' || ($acPad['right'] ?? '') !== '' || ($acPad['bottom'] ?? '') !== '' || ($acPad['left'] ?? '') !== '';
        $acPadCss = $acPadHasValue
            ? 'padding:' . (int) ($acPad['top'] ?? 0) . $acPu . ' ' . (int) ($acPad['right'] ?? 0) . $acPu . ' ' . (int) ($acPad['bottom'] ?? 0) . $acPu . ' ' . (int) ($acPad['left'] ?? 0) . $acPu
            : 'padding:11px 22px';

        $acReadSize = function ($field, string $fallbackUnit) use ($content) {
            $raw = $content[$field] ?? null;
            if (is_array($raw)) {
                $value = $raw['value'] ?? '';
                if ($value === '' || $value === null) return null;
                $unit = $raw['unit'] ?? '';
                return $value . ($unit !== '' ? $unit : $fallbackUnit);
            }
            return is_numeric($raw) ? $raw . $fallbackUnit : null;
        };
        $acFontSizeCss      = $acReadSize('fontSize', 'px');
        $acLineHeightCss    = $acReadSize('lineHeight', 'em');
        $acLetterSpacingCss = $acReadSize('letterSpacing', 'px');
        $acWordSpacingCss   = $acReadSize('wordSpacing', 'px');
        $acTypoCss = '';
        if (!empty($content['fontFamily']))     $acTypoCss .= ";font-family:'" . htmlspecialchars($content['fontFamily']) . "',Vazirmatn,sans-serif";
        if (!empty($content['fontWeight']))     $acTypoCss .= ';font-weight:' . (int) $content['fontWeight'];
        if (!empty($content['textTransform']))  $acTypoCss .= ';text-transform:' . htmlspecialchars($content['textTransform']);
        if (!empty($content['fontStyle']))      $acTypoCss .= ';font-style:' . htmlspecialchars($content['fontStyle']);
        if (!empty($content['textDecoration'])) $acTypoCss .= ';text-decoration:' . htmlspecialchars($content['textDecoration']);
        if ($acFontSizeCss !== null)      $acTypoCss .= ';font-size:' . htmlspecialchars($acFontSizeCss);
        if ($acLineHeightCss !== null)    $acTypoCss .= ';line-height:' . htmlspecialchars($acLineHeightCss);
        if ($acLetterSpacingCss !== null) $acTypoCss .= ';letter-spacing:' . htmlspecialchars($acLetterSpacingCss);
        if ($acWordSpacingCss !== null)   $acTypoCss .= ';word-spacing:' . htmlspecialchars($acWordSpacingCss);
        if ($acFontSizeCss === null) $acTypoCss = ';font-size:14px' . $acTypoCss;
        if (empty($content['fontWeight'])) $acTypoCss = ';font-weight:600' . $acTypoCss;

        $acTextShadow = $content['textShadow'] ?? null;
        $acTextShadowCss = '';
        if (!empty($acTextShadow['enabled'])) {
            $acTextShadowCss = ';text-shadow:' . (int) ($acTextShadow['offsetX'] ?? 0) . 'px ' . (int) ($acTextShadow['offsetY'] ?? 0) . 'px '
                . (int) ($acTextShadow['blur'] ?? 0) . 'px ' . htmlspecialchars($acTextShadow['color'] ?? 'rgba(0,0,0,0.3)');
        }

        $acAlign = $content['align'] ?? '';
        $acJustifyMap = ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'space-between'];
        $acWrapJustify = $acJustifyMap[$acAlign] ?? 'flex-start';
        $acWrapWidthCss = $acAlign === 'justify' ? ';width:100%' : '';

        $acIconType = $content['iconType'] ?? 'none';
        $acIconHtml = '';
        if ($acIconType === 'svg' && !empty($content['iconSvg'])) {
            $acIconHtml = '<img src="' . htmlspecialchars($content['iconSvg']) . '" alt="" style="width:16px;height:16px;object-fit:contain;display:inline-block">';
        } elseif ($acIconType === 'library' && !empty($content['iconClass'])) {
            $acIconHtml = '<i class="' . htmlspecialchars($content['iconClass']) . '" aria-hidden="true"></i>';
        }
        $acIconGap = (int) ($content['iconGap']['value'] ?? 8) . ($content['iconGap']['unit'] ?? 'px');

        $acLayout = $content['layout'] ?? 'inline';
        $acFlexDir = $acLayout === 'stacked' ? 'column' : 'row';

        $isInStock = $product ? $product->isInStock() : true;
        $acDisabled = !$product || !$isInStock;
        $acBtnText = !$product ? '[محصول]' : (!$isInStock ? 'ناموجود' : $acText);
        // بدون رنگ سفارشی/محصول نامعتبر → همون خاکستریِ غیرفعال قدیمی؛
        // وگرنه رنگ/گرادیانتِ واقعیِ تنظیم‌شده در تب استایل.
        $acBtnBgCss = $acDisabled ? 'background-color:#94a3b8' : $acBgCss;

        $acBtnInner = $acIconType !== 'none' && $acIconHtml
            ? ($content['iconPosition'] === 'end'
                ? "<span>{$acBtnText}</span><span style=\"margin-right:{$acIconGap};display:inline-flex\">{$acIconHtml}</span>"
                : "<span style=\"margin-left:{$acIconGap};display:inline-flex\">{$acIconHtml}</span><span>{$acBtnText}</span>")
            : "<span>{$acBtnText}</span>";

        $productId = $product ? (int) $product->id : 0;
        $btnIdAttr = '';
        if (!empty($content['buttonId'])) {
            $rawId = str_replace('%id%', (string) $productId, $content['buttonId']);
            $btnIdAttr = ' id="' . htmlspecialchars($rawId) . '"';
        }

        $btnStyle = "display:inline-flex;align-items:center;justify-content:center;gap:4px;"
            . "{$acBtnBgCss};color:{$acTextColor};{$acBorderCss};{$acRadiusCss};{$acPadCss};"
            . 'cursor:' . ($acDisabled ? 'not-allowed' : 'pointer') . ';white-space:nowrap' . $acShadowCss . $acTypoCss . $acTextShadowCss . ';';

        $acBtnHtml = "<button type=\"button\" class=\"pb-cart-add-btn\"{$btnIdAttr} data-product-id=\"{$productId}\""
               . ($acDisabled ? ' disabled' : " onclick=\"pbCartAdd(this)\"")
               . " style=\"{$btnStyle}\">{$acBtnInner}</button>\n";

        // طبق دستور دقیق کاربر: باکس مقدار سمت راستِ دکمه می‌شینه (یعنی
        // در RTL باید *قبل* از دکمه در HTML بیاد)، آیکون‌های علاقه‌مندی/
        // مقایسه سمت چپِ دکمه می‌شینن (یعنی *بعد* از دکمه) — این دو تا
        // عمداً از هم جدا نگه داشته شدن، نه یک بلوک واحد بعد از دکمه.
        $acQtyHtml = '';
        $acSideIconsHtml = '';
        if (!empty($content['showQuantity'])) {
            $qtyDefault = max(1, (int) ($content['quantityDefault'] ?? 1));
            $acQtyHtml = "<div class=\"pb-cart-qty\" style=\"display:flex;align-items:center;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden\">"
                   . "<button type=\"button\" onclick=\"pbCartQtyStep(this,1)\" style=\"width:30px;height:38px;border:none;background:#f8fafc;cursor:pointer;font-size:16px;color:#374151\">+</button>"
                   . "<input type=\"number\" class=\"pb-cart-qty-input\" value=\"{$qtyDefault}\" min=\"1\" style=\"width:44px;height:38px;border:none;border-right:1px solid #e2e8f0;border-left:1px solid #e2e8f0;text-align:center;font-size:13px;color:#1e293b\">"
                   . "<button type=\"button\" onclick=\"pbCartQtyStep(this,-1)\" style=\"width:30px;height:38px;border:none;background:#f8fafc;cursor:pointer;font-size:16px;color:#374151\">−</button>"
                   . "</div>\n";
            $acSideIconsHtml = "<button type=\"button\" class=\"pb-cart-wishlist-btn\" data-product-id=\"{$productId}\" onclick=\"pbWishlistToggle(this)\" title=\"افزودن به علاقه‌مندی‌ها\""
                   . " style=\"width:38px;height:38px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#374151\">"
                   . "<i class=\"mdi mdi-heart-outline\" aria-hidden=\"true\"></i></button>\n"
                   . "<button type=\"button\" class=\"pb-cart-compare-btn\" onclick=\"pbCompareClick(this)\" title=\"افزودن برای مقایسه\""
                   . " style=\"width:38px;height:38px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#374151\">"
                   . "<i class=\"mdi mdi-compare-horizontal\" aria-hidden=\"true\"></i></button>\n";
        }

        $html = "<div class=\"pb-add-to-cart\" style=\"display:flex;flex-direction:{$acFlexDir};align-items:center;justify-content:{$acWrapJustify}{$acWrapWidthCss};gap:10px\" data-widget-id=\"" . htmlspecialchars($widgetId) . "\">\n";
        $html .= $acQtyHtml . $acBtnHtml . $acSideIconsHtml;
        $html .= "</div>\n";
        return $html;
    }
}

if (!function_exists('pbRenderCartMenuInner')) {
    // ویجت «سبد خرید منو» (cart-menu) — Elementor «Menu Cart» واقعی، روی
    // بک‌اند واقعی همین پروژه (Modules\Shop\Services\CartService،
    // session-based، بدون نیاز به لاگین). برخلاف pbRenderAddToCartInner()
    // (فقط یک دکمه، کل تعامل واقعی‌ش سمت کلاینته)، این تابع خودش سرورساید
    // کل محتوای واقعی سبد (آیتم‌ها/جمع‌قیمت/تعداد) رو می‌خونه و رندر
    // می‌کنه — چون هم روی سایت منتشرشده (بارگذاری اولیه) هم توی
    // پیش‌نمایش زنده‌ی کانواس (فقط خواندنی/بدون mutation) هم توی رفرش
    // AJAX بعد از افزودن/حذف صدا زده می‌شه. باز/بسته‌شدن پنل و حذف زنده‌ی
    // یک آیتم، سمت کلاینت (render.blade.php's pbCartMenu*) پیاده می‌شه.
    //
    // تفسیرهای من از سه نکته‌ی کمی مبهم در متن دقیق درخواست کاربر (باید
    // به کاربر گزارش بشه، نه صریح تأییدشده):
    //   ۱) «زیرمجموعه» = نمایش متن جمع‌قیمت واقعی سبد کنار آیکون.
    //   ۲) «موقعیت» قیمت‌ومقدار (بالا/پائین) = محل بلوک قیمت+تعداد نسبت
    //      به عنوان محصول در هر ردیف آیتم (زیرش/ته ردیف).
    //   ۳) «مشاهده سبد خرید»/«وارسی»: توگل واقعاً نمایش/عدم‌نمایش دکمه رو
    //      کنترل می‌کنه (مثل بقیه‌ی توگل‌های این ویجت)؛ رفتار «وقتی خاموشه
    //      آیکون‌های تراز دیده می‌شن» دقیقاً همون‌طور که کاربر گفته فقط
    //      توی خودِ پنل تنظیمات (Content tab) پیاده شده — مقدار align
    //      انتخاب‌شده (حتی وقتی toggle روشنه و دیگه توی پنل دیده نمی‌شه)
    //      هروقت دکمه واقعاً نمایش داده بشه، همچنان اعمال می‌شه.
    function pbRenderCartMenuInner(array $content, string $widgetId = ''): string
    {
        $cart  = app(\Modules\Shop\Services\CartService::class)->getCart();
        $items = $cart->items;
        $count = $cart->totalQuantity();

        $hideIfEmpty = !empty($content['hideIfEmpty']);
        if ($hideIfEmpty && $count === 0) {
            return '<div class="pb-cart-menu" data-cart-menu-id="' . htmlspecialchars($widgetId) . '" style="display:none"></div>' . "\n";
        }

        // ── آیکون اصلی ──────────────────────────────────────────────
        $iconType = $content['iconType'] ?? 'library';
        $iconHtml = '';
        if ($iconType === 'svg' && !empty($content['iconSvg'])) {
            $iconHtml = '<img src="' . htmlspecialchars($content['iconSvg']) . '" alt="" style="width:22px;height:22px;object-fit:contain;display:inline-block">';
        } elseif ($iconType === 'library' && !empty($content['iconClass'])) {
            $iconHtml = '<i class="' . htmlspecialchars($content['iconClass']) . '" style="font-size:22px" aria-hidden="true"></i>';
        }

        // ── نمایش تعداد ─────────────────────────────────────────────
        $showCount = $content['showCount'] ?? 'bubble';
        $countHtml = '';
        if ($showCount === 'bubble') {
            $countHtml = '<span class="pb-cart-menu-count pb-cart-menu-count--bubble" style="position:absolute;top:-6px;left:-6px;min-width:18px;height:18px;border-radius:9px;background:#ef4444;color:#fff;font-size:11px;line-height:18px;text-align:center;padding:0 4px">' . $count . '</span>';
        } elseif ($showCount === 'simple') {
            $countHtml = '<span class="pb-cart-menu-count pb-cart-menu-count--simple" style="font-size:13px;color:#374151;margin-right:4px">(' . $count . ')</span>';
        }

        // ── زیرمجموعه ────────────────────────────────────────────────
        $subtotalHtml = '';
        if (!empty($content['showSubtotal'])) {
            $subtotalHtml = '<span class="pb-cart-menu-subtotal" style="font-size:13px;color:#374151;margin-right:6px">' . number_format($cart->subtotal()) . ' تومان</span>';
        }

        // ── ترازبندی ────────────────────────────────────────────────
        $alignMap = ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end'];
        $justify  = $alignMap[$content['align'] ?? ''] ?? 'flex-start';

        $cartType     = $content['cartType']    ?? 'side';
        $cartPosition = $content['cartPosition'] ?? 'right';
        $openTrigger  = $content['openTrigger'] ?? 'click';

        // ── آیکون بستن (شرطی) ────────────────────────────────────────
        $closeHtml = '';
        if (!empty($content['closeIconEnabled'])) {
            $closeIconType  = $content['closeIconType'] ?? 'library';
            $closeIconInner = '<i class="mdi mdi-close" aria-hidden="true"></i>';
            if ($closeIconType === 'svg' && !empty($content['closeIconSvg'])) {
                $closeIconInner = '<img src="' . htmlspecialchars($content['closeIconSvg']) . '" alt="" style="width:16px;height:16px;object-fit:contain">';
            } elseif ($closeIconType === 'library' && !empty($content['closeIconClass'])) {
                $closeIconInner = '<i class="' . htmlspecialchars($content['closeIconClass']) . '" aria-hidden="true"></i>';
            }
            $closeOrder = ($content['closeIconPosition'] ?? 'left') === 'right' ? '2' : '0';
            $closeHtml = '<button type="button" class="pb-cart-menu-close" onclick="pbCartMenuClose(this)" style="order:' . $closeOrder . ';width:28px;height:28px;border:none;background:transparent;cursor:pointer;color:#374151;display:flex;align-items:center;justify-content:center">' . $closeIconInner . '</button>';
        }

        // ── آیتم‌های واقعی سبد ───────────────────────────────────────
        $removeIconEnabled    = !empty($content['removeItemIconEnabled']);
        $removeAlignMap       = ['top' => 'flex-start', 'middle' => 'center', 'bottom' => 'flex-end'];
        $removeItemPlacement  = $removeAlignMap[$content['removeItemIconPlacement'] ?? 'middle'] ?? 'center';
        $priceQtyPosition     = $content['priceQtyPosition'] ?? 'top';
        $cartDivider          = !empty($content['cartDivider']);

        $itemsHtml = '';
        foreach ($items as $item) {
            $product = $item->product;
            if (!$product) continue;

            $img       = htmlspecialchars($product->main_image_url ?? '');
            $title     = htmlspecialchars($product->title ?? '');
            // 🐛 قبلاً lineTotal() (قیمت × تعداد) بود ⇒ «۲ × ۵۰۰,۰۰۰» برای کالای ۲۵۰,۰۰۰؛ کنار «تعداد ×» قیمت واحد درسته
            $unitPrice = number_format((int) $item->price);
            $qty       = (int) $item->quantity;

            $removeHtml = '';
            if ($removeIconEnabled) {
                $removeHtml = '<button type="button" class="pb-cart-menu-remove" data-cart-item-id="' . (int) $item->id . '" onclick="pbCartMenuRemoveItem(this)" style="align-self:' . $removeItemPlacement . ';width:24px;height:24px;border:none;background:transparent;cursor:pointer;color:#94a3b8;display:flex;align-items:center;justify-content:center;flex:none"><i class="mdi mdi-close" aria-hidden="true"></i></button>';
            }

            $priceQtyStyle = 'font-size:12px;color:#64748b' . ($priceQtyPosition === 'bottom' ? ';margin-top:auto' : '');
            $priceQtyHtml  = '<div class="pb-cart-menu-item-price" style="' . $priceQtyStyle . '">' . $qty . ' × ' . $unitPrice . ' تومان</div>';

            $itemBorder = $cartDivider ? ';border-bottom:1px solid #e6e9ec' : '';
            $itemsHtml .= '<div class="pb-cart-menu-item" style="display:flex;gap:8px;padding:10px 0' . $itemBorder . '">'
                . '<img src="' . $img . '" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;flex:none;background:#f1f5f9">'
                . '<div style="flex:1;display:flex;flex-direction:column;min-width:0">'
                . '<div style="font-size:13px;color:#1e293b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' . $title . '</div>'
                . $priceQtyHtml
                . '</div>'
                . $removeHtml
                . '</div>' . "\n";
        }

        $emptyHtml = $items->isEmpty()
            ? '<div class="pb-cart-menu-empty" style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:13px">سبد خرید شما خالی است</div>'
            : '';

        // ── دکمه‌های مشاهده/وارسی ────────────────────────────────────
        $btnAlignMap = ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'stretch'];

        $viewCartHtml = '';
        if (!empty($content['viewCartEnabled'])) {
            $vAlign = $btnAlignMap[$content['viewCartAlign'] ?? ''] ?? 'stretch';
            $viewCartHtml = '<a href="' . route('shop.cart.index') . '" class="pb-cart-menu-btn pb-cart-menu-btn--view" style="align-self:' . $vAlign . ';display:inline-block;text-align:center;padding:9px 14px;border:1px solid #1967d2;color:#1967d2;border-radius:6px;font-size:13px;text-decoration:none">مشاهده سبد خرید</a>';
        }
        $checkoutHtml = '';
        if (!empty($content['checkoutEnabled'])) {
            $cAlign = $btnAlignMap[$content['checkoutAlign'] ?? ''] ?? 'stretch';
            $checkoutHtml = '<a href="' . route('shop.checkout.address') . '" class="pb-cart-menu-btn pb-cart-menu-btn--checkout" style="align-self:' . $cAlign . ';display:inline-block;text-align:center;padding:9px 14px;background:#1967d2;color:#fff;border-radius:6px;font-size:13px;text-decoration:none">وارسی</a>';
        }
        $buttonsVerticalPosition = $content['buttonsVerticalPosition'] ?? 'top';
        $buttonsHtml = '';
        if ($viewCartHtml !== '' || $checkoutHtml !== '') {
            $buttonsPush = $buttonsVerticalPosition === 'bottom' ? ';margin-top:auto' : '';
            $buttonsHtml = '<div class="pb-cart-menu-buttons" style="display:flex;flex-direction:column;gap:8px;padding:12px;border-top:1px solid #e6e9ec' . $buttonsPush . '">' . $viewCartHtml . $checkoutHtml . '</div>';
        }

        // ── ساختار نهایی ─────────────────────────────────────────────
        $panelSideCss = $cartType === 'side'
            ? ($cartPosition === 'left'
                ? 'position:fixed;top:0;bottom:0;left:0;width:340px;max-width:90vw;transform:translateX(-100%);transition:transform .25s ease'
                : 'position:fixed;top:0;bottom:0;right:0;width:340px;max-width:90vw;transform:translateX(100%);transition:transform .25s ease')
            : ($cartPosition === 'left'
                ? 'position:absolute;top:calc(100% + 8px);left:0;width:320px;max-height:70vh;opacity:0;visibility:hidden;transform:translateY(-6px);transition:opacity .2s ease,transform .2s ease'
                : 'position:absolute;top:calc(100% + 8px);right:0;width:320px;max-height:70vh;opacity:0;visibility:hidden;transform:translateY(-6px);transition:opacity .2s ease,transform .2s ease');

        $html  = '<div class="pb-cart-menu" data-cart-menu-id="' . htmlspecialchars($widgetId) . '" data-open-trigger="' . htmlspecialchars($openTrigger) . '" data-cart-type="' . htmlspecialchars($cartType) . '" data-cart-position="' . htmlspecialchars($cartPosition) . '" data-auto-open="' . (!empty($content['autoOpenCart']) ? 1 : 0) . '" data-auto-update="' . (!empty($content['autoUpdateCart']) ? 1 : 0) . '" style="position:relative;display:inline-flex;align-items:center;justify-content:' . $justify . '">' . "\n";
        $html .= '<button type="button" class="pb-cart-menu-trigger" onclick="pbCartMenuTriggerClick(this)" style="position:relative;background:none;border:none;cursor:pointer;display:inline-flex;align-items:center;color:#1e293b;padding:6px">' . $iconHtml . $countHtml . '</button>' . "\n";
        $html .= $subtotalHtml;
        $html .= '<div class="pb-cart-menu-panel" style="' . $panelSideCss . ';background:#fff;box-shadow:0 8px 30px rgba(0,0,0,0.12);border-radius:' . ($cartType === 'mini' ? '10px' : '0') . ';z-index:9999;display:flex;flex-direction:column;overflow:hidden">' . "\n";
        $html .= '<div class="pb-cart-menu-header" style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #e6e9ec;font-size:14px;font-weight:600;color:#1e293b"><span>سبد خرید</span>' . $closeHtml . '</div>' . "\n";
        if ($buttonsVerticalPosition === 'bottom') {
            $html .= '<div class="pb-cart-menu-items" style="flex:1;overflow-y:auto;padding:0 16px">' . $itemsHtml . $emptyHtml . '</div>' . "\n";
            $html .= $buttonsHtml;
        } else {
            $html .= $buttonsHtml;
            $html .= '<div class="pb-cart-menu-items" style="flex:1;overflow-y:auto;padding:0 16px">' . $itemsHtml . $emptyHtml . '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
        $html .= '</div>' . "\n";

        return $html;
    }
}

if (!function_exists('pbFindWidgetContent')) {
    // ادامه ۱۷۹ — پیدا کردن `content` یک ویجت خاص، با گشتن بازگشتی توی کل
    // درخت کانتینرها/فرزندان، فقط از روی id — برای endpoint صفحه‌بندی
    // AJAX ویجت «محصولات» لازم شد: اون endpoint فقط شناسه‌ی صفحه + شناسه‌ی
    // ویجت رو داره (نه کل مسیر تودرتوی واقعی)، پس باید بتونه ویجت رو از
    // روی id، مستقل از عمق/محل واقعی‌ش توی درخت، پیدا کنه.
    function pbFindWidgetContent(array $containers, string $widgetId): ?array
    {
        foreach ($containers as $node) {
            if (($node['type'] ?? '') === 'widget' && ($node['id'] ?? '') === $widgetId) {
                return (array) ($node['content'] ?? []);
            }
            if (!empty($node['children'])) {
                $found = pbFindWidgetContent($node['children'], $widgetId);
                if ($found !== null) return $found;
            }
        }
        return null;
    }
}

if (!function_exists('pbFindLoopGridContainer')) {
    // ادامه ۱۸۳ — معادل pbFindWidgetContent بالا، برای خودِ کانتینر «شبکه
    // حلقه» (نه ویجت) — endpoint صفحه‌بندی AJAX به کل loopGrid/layout.gridCols
    // نیاز داره، نه فقط content یک ویجت.
    function pbFindLoopGridContainer(array $containers, string $containerId): ?array
    {
        foreach ($containers as $node) {
            $isLoopGrid = ($node['layout']['containerType'] ?? '') === 'loop-grid';
            if ($isLoopGrid && ($node['id'] ?? '') === $containerId) {
                return $node;
            }
            if (!empty($node['children'])) {
                $found = pbFindLoopGridContainer($node['children'], $containerId);
                if ($found !== null) return $found;
            }
        }
        return null;
    }
}

if (!function_exists('pbLoopRecordField')) {
    // یک رکورد واقعی حلقه (پست/محصول/دسته‌بندی مطلب/دسته‌بندی محصول) رو به
    // یکی از فیلدهای استاندارد تگ پویا (content.dynamicSource/dynamicLink)
    // تبدیل می‌کنه — توسط pbRenderWidget() برای heading/button/image صدا
    // زده می‌شه، وقتی داخل یک آیتم-قالب «شبکه حلقه» رندر می‌شن.
    // $loopRecord = ['source'=>'posts'|'products'|'post-categories'|'product-categories', 'model'=>$eloquentModel]
    function pbLoopRecordField(?array $loopRecord, string $field): ?string {
        if ($loopRecord === null) return null;
        $source = $loopRecord['source'] ?? '';
        $m      = $loopRecord['model']  ?? null;
        if (!$m) return null;

        if ($source === 'posts') {
            switch ($field) {
                case 'title':    return $m->title ?? '';
                case 'excerpt':  return $m->excerpt ?? '';
                case 'date':     return $m->published_at ? $m->published_at->format('Y/m/d') : '';
                case 'author':   return $m->user->name ?? '';
                case 'category': return $m->category->name ?? '';
                case 'price':    return '';
                case 'image':    return $m->featured_image ? asset('storage/' . $m->featured_image) : '';
                case 'link':     return route('blog.show', $m->slug);
                // ۲۰۲۶-۱۱-۰۸ — «قالب تک‌نوشته»: متن کامل، تاریخ شمسی، زمان مطالعه
                case 'content':  return (string) ($m->content ?? '');
                case 'jdate':    return $m->published_at ? \App\Support\JalaliDate::format($m->published_at) : '';
                // ۲۰۲۶-۱۱-۱۶ — تاریخ به‌روزرسانی. `updated_at` با هر ذخیره خودکار جلو می‌رود،
                // پس «آخرین به‌روزرسانی» روی سایت بدون کار اضافه تازه می‌ماند. همان ستونی است
                // که `SitemapController` برای `lastmod` و `SeoSchema` برای `dateModified` می‌خوانند.
                case 'updated':  return $m->updated_at ? $m->updated_at->format('Y/m/d') : '';
                case 'jupdated': return $m->updated_at ? \App\Support\JalaliDate::format($m->updated_at) : '';
                case 'readtime': return \App\Support\JalaliDate::faDigits((string) \App\Support\JalaliDate::readMinutes($m->content)) . ' دقیقه مطالعه';
                // ۲۰۲۶-۱۱-۱۴ — نویسنده ⇒ عضو «تیم» از روی ایمیل (App\Models\TeamMember::forUser): سمت، معرفی کوتاه، تصویر، آدرس پروفایل
                case 'author_position':
                case 'author_bio':
                case 'author_image':
                case 'author_url':
                    $tm = class_exists(\App\Models\TeamMember::class) ? \App\Models\TeamMember::forUser($m->user) : null;
                    if (!$tm) return '';
                    if ($field === 'author_position') return (string) ($tm->position ?? '');
                    if ($field === 'author_bio')      return $tm->shortBio();
                    if ($field === 'author_image')    return (string) ($tm->photoUrl() ?? '');
                    return $tm->url();
            }
        } elseif ($source === 'pages') {
            // ۲۰۲۶-۱۱-۱۶ — منبع «برگه». تاریخ انتشار برگه از `created_at` می‌آید
            // (تصمیم کاربر): جدول `pages` ستون `published_at` ندارد و اضافه‌کردنش
            // برای این کار لازم نبود. قانون ۴.۵ («هانست گپ»): فیلدهایی که برگه
            // معادل واقعی ندارد (نویسنده، دسته، قیمت) رشته‌ی خالی برمی‌گردانند،
            // نه یک مقدار ساختگی.
            switch ($field) {
                case 'title':    return $m->title ?? '';
                case 'excerpt':  return (string) ($m->meta_description ?? '');
                case 'content':  return (string) ($m->content ?? '');
                case 'date':     return $m->created_at ? $m->created_at->format('Y/m/d') : '';
                case 'jdate':    return $m->created_at ? \App\Support\JalaliDate::format($m->created_at) : '';
                case 'updated':  return $m->updated_at ? $m->updated_at->format('Y/m/d') : '';
                case 'jupdated': return $m->updated_at ? \App\Support\JalaliDate::format($m->updated_at) : '';
                case 'readtime': return \App\Support\JalaliDate::faDigits((string) \App\Support\JalaliDate::readMinutes($m->content)) . ' دقیقه مطالعه';
                case 'image':    return $m->featured_image ? asset('storage/' . $m->featured_image) : '';
                case 'link':     return route('page.show', $m->slug);
            }
        } elseif ($source === 'products') {
            switch ($field) {
                case 'title':    return $m->title ?? '';
                case 'excerpt':  return $m->short_description ?? '';
                case 'date':     return $m->created_at ? $m->created_at->format('Y/m/d') : '';
                case 'updated':  return $m->updated_at ? $m->updated_at->format('Y/m/d') : '';
                case 'jupdated': return $m->updated_at ? \App\Support\JalaliDate::format($m->updated_at) : '';
                case 'author':   return '';
                case 'category': $c = $m->categories->first() ?? null; return $c->name ?? '';
                case 'price':    return $m->price ? number_format((float) $m->price) . ' تومان' : '';
                case 'image':    $p = $m->mainImage->image_path ?? null; return $p ? asset('storage/' . $p) : '';
                case 'link':     return route('shop.show', $m->slug);
            }
        } elseif ($source === 'post-categories') {
            switch ($field) {
                case 'title':    return $m->name ?? '';
                case 'excerpt':  return $m->description ?? '';
                case 'date':     return '';
                case 'author':   return '';
                case 'category': return $m->name ?? '';
                case 'price':    return '';
                case 'image':    return '';
                case 'link':     return $m instanceof \App\Models\Tag ? route('tag.show', $m->slug) : route('category.show', $m->slug);
            }
        } elseif ($source === 'product-categories') {
            switch ($field) {
                case 'title':    return $m->name ?? '';
                case 'excerpt':  return $m->description ?? '';
                case 'date':     return '';
                case 'author':   return '';
                case 'category': return $m->name ?? '';
                case 'price':    return '';
                case 'image':    return '';
                case 'link':     return route('shop.index', ['category' => $m->slug]);
            }
        } elseif ($source === 'projects') {
            switch ($field) {
                case 'title':    return $m->title ?? '';
                case 'excerpt':  return $m->excerpt ?? '';
                case 'date':     return $m->published_at ? $m->published_at->format('Y/m/d') : '';
                case 'author':   return $m->user->name ?? '';
                case 'category': return $m->category->name ?? '';
                case 'price':    return '';
                case 'image':    return $m->featured_image ? asset('storage/' . $m->featured_image) : '';
                case 'link':     return route('projects.show', $m->slug);
            }
        } elseif ($source === 'pages') {
            // ادامه ۱۸۱ — برگه نه excerpt/featured_image/author/category
            // واقعی دارد (چک‌شده با Schema::getColumnListing) — Honest Gap
            // برای همین فیلدها (RULES.md ۴.۵)، نه مقدار ساختگی.
            switch ($field) {
                case 'title':    return $m->title ?? '';
                case 'excerpt':  return '';
                case 'date':     return $m->created_at ? $m->created_at->format('Y/m/d') : '';
                case 'author':   return '';
                case 'category': return '';
                case 'price':    return '';
                case 'image':    return '';
                case 'link':     return route('page.show', $m->slug);
            }
        }
        return '';
    }
}

if (!function_exists('pbResolveAlternateLoopTemplate')) {
    // ادامه ۱۸۲ — فاز ۲ («طرح‌بندی») ‹ «الگوی جایگزین». تفسیر گزارش‌شده
    // (RULES.md ۱.۱، نه حدس کورکورانه — راهنمای متنی خودِ پنل فقط برای
    // «موقعیت در شبکه» و «دهانه ستون» توضیح داشت، نه برای این دو toggle):
    // «موقعیت در شبکه» فاصله‌ی تکرار است، بر اساس موقعیت مطلق/absolute
    // در کل نتایج کوئری (نه فقط صفحه‌ی فعلی — پس با صفحه‌بندی هم تکرار
    // درست ادامه پیدا می‌کنه)؛ «یکبار درخواست کنید» یعنی فقط همون اولین
    // تطبیق (= موقعیت) جایگزین می‌شه، تکرار نمی‌کنه؛ «موقعیت مورد ثابت»
    // هم همون رفتار «یکبار» رو می‌ده چون در این پروژه معنای دیگری برایش
    // پیدا نشد — اگر رفتار واقعی المنتور فرق داره، این دقیقاً جاییه که
    // باید اصلاح بشه. چند الگوی جایگزین به ترتیبِ چیده‌شده در پنل چک
    // می‌شن؛ اولین تطبیق برنده است.
    // ⚠️ یافته‌ی بازبینی کد (۲۰۲۶-۱۰-۲۰): اندیس الگوی تطبیق‌یافته هم لازم
    // شد (نه فقط خودِ آیتم) — برای ساختن کلاس CSS پایدارِ هر «اسلات»ِ
    // الگوی جایگزین (pb-loop-alt-{containerId}-{altIndex}) که دهانه‌ی
    // ستونیِ ریسپانسیوش رو @media-aware می‌کنه (پایین‌تر، pbBuildResponsiveCss).
    function pbResolveAlternateLoopTemplate(array $alternateTemplates, int $globalIndex): ?array {
        foreach ($alternateTemplates as $idx => $alt) {
            $position = max(1, (int) ($alt['position'] ?? 1));
            $matched = (!empty($alt['fixedPosition']) || !empty($alt['onceOnly']))
                ? ($globalIndex === $position)
                : ($globalIndex % $position === 0);
            if ($matched) {
                $alt['_altIndex'] = $idx;
                return $alt;
            }
        }
        return null;
    }
}

if (!function_exists('pbLoopGridResolvedSource')) {
    // معادل PHP تابع loopGridTemplateSource() سمت JS — manual/related به
    // itemType انتخابی کاربر resolve می‌شن، current_query (تفسیر
    // گزارش‌شده، RULES.md ۱.۱ — توضیح کامل بالای pbLoopGridQuery) به
    // 'posts'. برای pbLoopRecordField() لازمه چون اون تابع نوع واقعی
    // مدل رو از همین مقدار تشخیص می‌ده، نه از source خام (که برای این سه
    // حالت فقط یک «حالت»، نه یک نوع محتواست).
    function pbLoopGridResolvedSource(array $loopGrid): string {
        $source = $loopGrid['source'] ?? 'posts';
        if ($source === 'manual' || $source === 'related') return $loopGrid['itemType'] ?? 'posts';
        if ($source === 'current_query') return 'posts';
        return $source;
    }
}

// ── RICHTEXT (Text Editor) CONTENT STYLE — Elementor parity ──────────────
// Mirrors generateRichTextContentStyle() in pagebuilder.js (canvas) field
// for field, same defaults, same selectors — deliberately duplicated
// rather than shared, since PHP and JS can't share one function across
// languages; keep the two in sync by convention (same as the responsive
// breakpoint constants above). Verified against the real
// elementor/includes/widgets/text-editor.php source before implementing —
// not built from general recollection of how Elementor "probably" looks.
if (!function_exists('pbRichTextContentStyle')) {
    function pbRichTextContentStyle(array $widget): array {
        $c = $widget['content'] ?? [];

        // Same ?? (never ?:) rule as everywhere else in this file — a field
        // missing its 'unit'/'value' key entirely (legacy/partial data) must
        // not throw and crash the whole page (BUG-06's exact class of bug).
        $readSize = function ($field, string $fallbackUnit) use ($c) {
            $raw = $c[$field] ?? null;
            if (!is_array($raw)) return null;
            $value = $raw['value'] ?? '';
            if ($value === '' || $value === null) return null;
            $unit = $raw['unit'] ?? '';
            return $value . ($unit !== '' ? $unit : $fallbackUnit);
        };

        $css = [];
        $align = $c['align'] ?? '';
        if ($align !== '') $css[] = 'text-align:' . $align;
        if (!empty($c['color'])) $css[] = 'color:' . $c['color'];
        if (!empty($c['fontFamily'])) $css[] = "font-family:'" . htmlspecialchars($c['fontFamily']) . "',Vazirmatn,sans-serif";
        if (($c['fontWeight'] ?? '') !== '') $css[] = 'font-weight:' . $c['fontWeight'];
        if (!empty($c['textTransform'])) $css[] = 'text-transform:' . $c['textTransform'];
        if (!empty($c['fontStyle'])) $css[] = 'font-style:' . $c['fontStyle'];
        if (!empty($c['textDecoration'])) $css[] = 'text-decoration:' . $c['textDecoration'];
        $fs = $readSize('fontSize', 'px'); if ($fs !== null) $css[] = 'font-size:' . $fs;
        $lh = $readSize('lineHeight', 'px'); if ($lh !== null) $css[] = 'line-height:' . $lh;
        $ls = $readSize('letterSpacing', 'px'); if ($ls !== null) $css[] = 'letter-spacing:' . $ls;
        $ws = $readSize('wordSpacing', 'px'); if ($ws !== null) $css[] = 'word-spacing:' . $ws;
        if (!empty($c['blendMode'])) $css[] = 'mix-blend-mode:' . $c['blendMode'];
        $sh = $c['textShadow'] ?? null;
        if (!empty($sh['enabled'])) {
            $css[] = 'text-shadow:' . (int)($sh['offsetX'] ?? 0) . 'px ' . (int)($sh['offsetY'] ?? 0) . 'px '
                   . (int)($sh['blur'] ?? 0) . 'px ' . ($sh['color'] ?? 'rgba(0,0,0,0.3)');
        }
        $cols = $c['columns'] ?? '';
        if ($cols !== '') {
            $css[] = 'column-count:' . (int)$cols;
            $gap = $readSize('columnGap', 'px');
            if ($gap !== null) $css[] = 'column-gap:' . $gap;
        }

        $extraCss = '';
        $id  = htmlspecialchars($widget['id'] ?? '', ENT_QUOTES);
        $sel = "[data-container-id=\"{$id}\"] .pb-richtext";
        if (!empty($c['linkColor'])) $extraCss .= "{$sel} a{color:" . $c['linkColor'] . "}";
        if (!empty($c['linkHoverColor'])) {
            $dur = (int)($c['linkHoverTransitionDuration'] ?? 300);
            $extraCss .= "{$sel} a:hover{color:" . $c['linkHoverColor'] . ";transition:color {$dur}ms}";
        }
        $psRaw = $c['paragraphSpacing'] ?? null;
        $ps = ($psRaw && ($psRaw['value'] ?? '') !== '' && ($psRaw['value'] ?? null) !== null)
            ? $psRaw['value'] . ($psRaw['unit'] ?? 'px') : null;
        if ($ps !== null) $extraCss .= "{$sel} p:not(:last-child){margin-bottom:{$ps}}";

        $dc = $c['dropCap'] ?? null;
        if (!empty($dc['enabled'])) {
            $dcCss = ['float:right', 'line-height:1', 'text-transform:none'];
            $dSize = ($dc['size']['value'] ?? '') !== '' ? $dc['size']['value'] . ($dc['size']['unit'] ?? 'em') : '3.75em';
            $dcCss[] = 'font-size:' . $dSize;
            $dSpace = ($dc['space']['value'] ?? '') !== '' ? $dc['space']['value'] . ($dc['space']['unit'] ?? 'px') : '10px';
            $dcCss[] = 'margin-left:' . $dSpace;
            $dt = $dc['typography'] ?? [];
            if (!empty($dt['fontFamily'])) $dcCss[] = "font-family:'" . htmlspecialchars($dt['fontFamily']) . "',Vazirmatn,sans-serif";
            if (($dt['fontWeight'] ?? '') !== '') $dcCss[] = 'font-weight:' . $dt['fontWeight'];
            if (!empty($dt['textTransform'])) $dcCss[] = 'text-transform:' . $dt['textTransform'];
            if (!empty($dt['fontStyle'])) $dcCss[] = 'font-style:' . $dt['fontStyle'];
            if (!empty($dt['textDecoration'])) $dcCss[] = 'text-decoration:' . $dt['textDecoration'];
            $dtLh = ($dt['lineHeight']['value'] ?? '') !== '' ? $dt['lineHeight']['value'] . ($dt['lineHeight']['unit'] ?? 'px') : null;
            if ($dtLh !== null) $dcCss[] = 'line-height:' . $dtLh;
            $dSh = $dc['shadow'] ?? null;
            if (!empty($dSh['enabled'])) {
                $dcCss[] = 'text-shadow:' . (int)($dSh['offsetX'] ?? 0) . 'px ' . (int)($dSh['offsetY'] ?? 0) . 'px '
                         . (int)($dSh['blur'] ?? 0) . 'px ' . ($dSh['color'] ?? 'rgba(0,0,0,0.3)');
            }
            $view = $dc['view'] ?? 'default';
            if ($view === 'stacked' || $view === 'framed') {
                $dcCss[] = 'display:inline-block'; $dcCss[] = 'padding:0.15em 0.2em'; $dcCss[] = 'text-align:center';
                if (!empty($dc['primaryColor'])) $dcCss[] = ($view === 'framed' ? 'border-color:' : 'background-color:') . $dc['primaryColor'];
                if (!empty($dc['secondaryColor'])) $dcCss[] = 'color:' . $dc['secondaryColor'];
                $dr = ($dc['borderRadius']['value'] ?? '') !== '' ? $dc['borderRadius']['value'] . ($dc['borderRadius']['unit'] ?? 'px') : null;
                if ($dr !== null) $dcCss[] = 'border-radius:' . $dr;
                if ($view === 'framed') {
                    $bw = $dc['borderWidth'] ?? [];
                    $bu = $bw['unit'] ?? 'px';
                    $bTop    = ($bw['top']    ?? '') !== '' ? $bw['top']    : 2;
                    $bRight  = ($bw['right']  ?? '') !== '' ? $bw['right']  : 2;
                    $bBottom = ($bw['bottom'] ?? '') !== '' ? $bw['bottom'] : 2;
                    $bLeft   = ($bw['left']   ?? '') !== '' ? $bw['left']   : 2;
                    $dcCss[] = 'border-style:solid';
                    $dcCss[] = "border-width:{$bTop}{$bu} {$bRight}{$bu} {$bBottom}{$bu} {$bLeft}{$bu}";
                }
            }
            $extraCss .= "{$sel} > *:first-child::first-letter{" . implode(';', $dcCss) . "}";
        }

        return ['wrapperStyle' => implode(';', $css), 'extraCss' => $extraCss];
    }
}

// ── INLINE STYLE GENERATOR ────────────────────────────────────────────────
if (!function_exists('pbContainerStyle')) {
    function pbContainerStyle(array $container, array $parentCtx = [], int $depth = 0): string {
        $l   = $container['layout']   ?? [];
        $s   = $container['style']    ?? [];
        $adv = $container['advanced'] ?? [];
        $bg  = $s['background']       ?? [];
        $css = [];

        // Layout props (flex/grid) are on the inner children wrapper, not here
        $css[] = 'display:block';

        // Width — adjust for parent's gap when inside a flex-row
        $wVal  = $l['width']['value'] ?? 100;
        $wUnit = $l['width']['unit']  ?? '%';
        if (!empty($parentCtx) && $wUnit === '%') {
            $gapCol   = $parentCtx['gapCol']   ?? 0;
            $siblings = $parentCtx['siblings']  ?? 1;
            if ($siblings > 1 && $gapCol > 0) {
                $deduction = ($siblings - 1) * $gapCol / $siblings;
                $css[] = "width:calc({$wVal}% - " . round($deduction, 1) . "px)";
            } else {
                $css[] = "width:{$wVal}{$wUnit}";
            }
        } else {
            $css[] = "width:{$wVal}{$wUnit}";
            // Root (mother) container narrowed below 100%: mirrors the
            // identical fix in containerWrapperStyle() (pagebuilder.js,
            // canvas) — this element sits directly in the page's own block
            // flow, not inside a flex row like every other (nested)
            // container, so with no margin a narrower box just starts at
            // the flow's start edge instead of centering — the right edge,
            // in this RTL project, confirmed live as "width shrinks but the
            // container slides to the right instead of staying centered."
            // margin-inline:auto is the logical (direction-aware) way to
            // center a block box, matching the inset-inline-end approach
            // already used elsewhere in this codebase for RTL-correctness.
            if (empty($parentCtx) && !($wUnit === '%' && $wVal >= 100)) {
                $css[] = 'margin-inline:auto';
            }
        }

        // Background — $bgType/$hasVisibleBg computed early so the height
        // block below can use them.
        $bgType = $bg['type'] ?? 'classic';
        $hasVisibleBg = (in_array($bgType, ['classic', 'color'], true) && !empty($bg['color']))
            || ($bgType === 'image' && !empty($bg['image']['src']))
            || ($bgType === 'gradient' && !empty($bg['gradient']['stops']));

        // Height type / MinHeight
        $heightType = $l['heightType'] ?? 'default';
        if ($heightType === 'fit-to-screen') {
            $css[] = 'min-height:100vh';
        } else {
            $mhVal  = $l['minHeight']['value'] ?? 0;
            $mhUnit = $l['minHeight']['unit']  ?? 'px';
            if ($mhVal > 0) {
                $css[] = "min-height:{$mhVal}{$mhUnit}";
            } elseif (empty($container['children']) && $hasVisibleBg) {
                // A container with a real background but no widgets and no
                // explicit min-height would otherwise collapse to 0px on the
                // published site — the background is applied correctly but
                // has nothing to paint onto, so it's invisible even though
                // it "worked". 60px matches the placeholder height the
                // editor canvas already gives an empty container
                // (.pb-children-area.empty / .empty-nested in index.blade.php)
                // purely for editing convenience — reusing the same number
                // here means a colored empty container actually looks the
                // same on the live site as it did in the editor, instead of
                // vanishing to a sliver. Containers with real content (any
                // child) get their height from that content as normal; this
                // fallback only fires for a background-only, truly empty one.
                $css[] = 'min-height:60px';
            }
        }
        if (in_array($bgType, ['classic', 'color'], true) && !empty($bg['color'])) {
            $css[] = 'background-color:' . $bg['color'];
        } elseif ($bgType === 'image' && !empty($bg['image']['src'])) {
            $img   = $bg['image'];
            $css[] = "background-image:url('" . addslashes($img['src']) . "')";
            $css[] = 'background-position:'   . ($img['position']   ?? 'center center');
            $css[] = 'background-size:'       . ($img['size']       ?? 'cover');
            $css[] = 'background-repeat:'     . ($img['repeat']     ?? 'no-repeat');
            $css[] = 'background-attachment:' . ($img['attachment'] ?? 'scroll');
        } elseif ($bgType === 'gradient') {
            $g     = $bg['gradient'] ?? [];
            $stops = implode(', ', array_map(
                fn ($st) => ($st['color'] ?? '#000') . ' ' . ($st['position'] ?? 0) . '%',
                $g['stops'] ?? []
            ));
            $css[] = (($g['type'] ?? 'linear') === 'linear')
                ? "background-image:linear-gradient(" . ($g['angle'] ?? 135) . "deg,{$stops})"
                : "background-image:radial-gradient(circle,{$stops})";
        } elseif ($bgType === 'video') {
            $css[] = 'overflow:hidden';
        }

        // Global container background fallback
        $gc = $s['globalColors'] ?? [];
        if (!empty($gc['containerBg']) && in_array($bgType, ['classic', 'color'], true) && empty($bg['color'])) {
            $css[] = 'background-color:' . $gc['containerBg'];
        }

        // Border
        $b     = $s['border'] ?? [];
        $bType = $b['type']   ?? 'none';
        if ($bType !== 'none') {
            $css[] = 'border-style:'        . $bType;
            $css[] = 'border-color:'        . ($b['color']           ?? '#e5e7eb');
            $css[] = 'border-top-width:'    . ($b['width']['top']    ?? 1) . 'px';
            $css[] = 'border-right-width:'  . ($b['width']['right']  ?? 1) . 'px';
            $css[] = 'border-bottom-width:' . ($b['width']['bottom'] ?? 1) . 'px';
            $css[] = 'border-left-width:'   . ($b['width']['left']   ?? 1) . 'px';
        }
        $r = $b['radius'] ?? [];
        if (!empty($r)) {
            // مقادیر خالی ('') روی گوشه‌های تنظیم‌نشده باید 0 حساب بشن — نه
            // فقط null/missing، چون پیش‌فرض جدید فیلدهای radius خالی است نه 0
            $rtl = ($r['tl'] ?? '') !== '' ? $r['tl'] : 0;
            $rtr = ($r['tr'] ?? '') !== '' ? $r['tr'] : 0;
            $rbr = ($r['br'] ?? '') !== '' ? $r['br'] : 0;
            $rbl = ($r['bl'] ?? '') !== '' ? $r['bl'] : 0;
            if (($rtl + $rtr + $rbr + $rbl) > 0) {
                $ru    = $r['unit'] ?? 'px';
                $css[] = "border-radius:{$rtl}{$ru} {$rtr}{$ru} {$rbr}{$ru} {$rbl}{$ru}";
            }
        }

        // Shadow — ادامه ۱۶۶: x/y/blur/spread می‌تونن رشته‌ی خالی باشن
        // (قرارداد toggle-off جدید)؛ `?? ''` فقط کلید غایب/null رو
        // می‌گیره نه رشته‌ی خالی، پس `?:` هم لازمه تا واقعاً fallback
        // بصری (0/4/16/0) اعمال بشه.
        $sh = $s['shadow'] ?? [];
        if (!empty($sh['enabled'])) {
            $inset  = !empty($sh['inset']) ? 'inset ' : '';
            $shX    = (($sh['x'] ?? '') ?: 0);
            $shY    = (($sh['y'] ?? '') ?: 4);
            $shBlur = (($sh['blur'] ?? '') ?: 16);
            $shSpread = (($sh['spread'] ?? '') ?: 0);
            $shColor  = ($sh['color'] ?? '') ?: 'rgba(0,0,0,0.1)';
            $css[] = "box-shadow:{$inset}{$shX}px {$shY}px {$shBlur}px {$shSpread}px {$shColor}";
        }

        // Spacing desktop — longhand per side, skipping empty ones (see
        // pbSpacingLonghand() above).
        $mCss = pbSpacingLonghand($adv['margin'] ?? null, 'margin');
        if ($mCss !== '') $css[] = $mCss;
        // Padding default (10px every side) as a RENDER-TIME fallback, not a
        // data mutation: a container saved before "ادامه ۳۵" (when the real
        // default became 10px) still carries padding:null forever unless
        // someone happens to re-save it — patching the database directly for
        // one page doesn't help every other page/container in the same
        // state, and even for the one page it was tried on, it silently got
        // overwritten by the next autosave from an already-open editor tab
        // (that tab's in-memory config still had the old null value). Faking
        // the same 10px default here, purely for rendering, makes every
        // container that has never explicitly set padding just look right —
        // permanently, with no dependency on when/whether the editor gets
        // reopened — while a container with any real value (including a
        // deliberate 0) is untouched. Mirrors the identical backfill added
        // to _normalizeContainerDefaults() in pagebuilder.js (canvas side).
        $padVal   = $adv['padding'] ?? null;
        $padUnset = !$padVal || (
            ($padVal['top']    ?? null) === null &&
            ($padVal['right']  ?? null) === null &&
            ($padVal['bottom'] ?? null) === null &&
            ($padVal['left']   ?? null) === null
        );
        if ($padUnset) {
            $padVal = ['top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10, 'unit' => 'px'];
        }
        $pCss = pbSpacingLonghand($padVal, 'padding');
        if ($pCss !== '') $css[] = $pCss;

        // Content width boxed — MUST come after the margin block above, same
        // reason as the stretch-row block below: margin-left/-right here
        // (the "auto" that centers the box) used to run BEFORE the general
        // margin block, so a container with any real (even zero)
        // advanced.margin-left/-right value silently overwrote just one side
        // of the centering — e.g. margin-left:auto got replaced by
        // margin-left:0px while margin-right:auto survived, so the box never
        // shifted left to center and all the leftover space piled up on the
        // right instead, making the whole page look left-anchored with the
        // right side empty. 1140px matches real Elementor's own default
        // boxed content width (Site Settings > Layout > Content Width).
        if (($l['contentWidth'] ?? 'full') === 'boxed' && empty($l['stretchRows'])) {
            $maxW  = $l['boxedMaxWidth'] ?? 1140;
            $css[] = "max-width:{$maxW}px";
            $css[] = 'margin-left:auto';
            $css[] = 'margin-right:auto';
        }

        // Stretch row — MUST come after the margin block above, not before:
        // $css is joined into one style="" string, and when a property is
        // declared twice in the same style attribute, CSS takes the LAST
        // one. This used to run before the margin block, so a container
        // with its own real (even zero) advanced.margin-left/-right value
        // silently overwrote the viewport-breakout margin-left/-right below
        // with e.g. "margin-left:0px" — canceling the stretch on whichever
        // side(s) the margin happened to specify, producing an asymmetric,
        // overflowing box instead of a clean full-bleed row. Horizontal
        // margin is exactly what "stretch to viewport edge" means to
        // override, so running this block last (letting it always win) is
        // correct — top/bottom margin from the block above is untouched.
        if (!empty($l['stretchRows']) && $depth === 0) {
            // var(--pb-vw100), not literal 100vw — 100vw is defined
            // relative to the initial containing block, which on most
            // browsers INCLUDES the vertical scrollbar's width, while
            // document.documentElement.clientWidth (and every plain %
            // value elsewhere on this page) excludes it. Using raw 100vw
            // here left a several-px gap between this "full-bleed" row and
            // the real edge of the page on both sides — invisible on its
            // own, but enough to push a border-radius corner completely
            // off-screen. render.blade.php sets --pb-vw100 in <head> (with
            // 100vw as the graceful no-JS fallback) to the true, scrollbar-
            // excluded width.
            $css[] = 'width:var(--pb-vw100,100vw)';
            $css[] = 'margin-left:calc((100% - var(--pb-vw100,100vw)) / 2)';
            $css[] = 'margin-right:calc((100% - var(--pb-vw100,100vw)) / 2)';
            $css[] = 'max-width:none';
            $css[] = 'position:relative';
        }

        // Align-self
        $alignSelf = $adv['alignSelf'] ?? 'auto';
        if ($alignSelf !== 'auto') $css[] = 'align-self:' . $alignSelf;

        // Order
        if (!empty($adv['order'])) $css[] = 'order:' . (int)$adv['order'];

        // Flex-size
        $flexSize = $adv['flexSize'] ?? 'default';
        if      ($flexSize === 'grow')   $css[] = 'flex:1 1 auto';
        elseif  ($flexSize === 'shrink') $css[] = 'flex:0 1 auto';
        elseif  ($flexSize === 'none')   $css[] = 'flex:0 0 auto';
        elseif  ($flexSize === 'custom' && !empty($adv['flexCustom'])) {
            $fc    = $adv['flexCustom'];
            $css[] = "flex:{$fc['grow']} {$fc['shrink']} {$fc['basis']}";
        }

        // Position
        $pos = $adv['position'] ?? 'default';
        if ($pos !== 'default') {
            $css[] = 'position:' . $pos;
            if ($pos === 'sticky') $css[] = 'top:' . ($adv['stickyOffset'] ?? 0) . 'px';
        }

        // Z-index
        $zi = $adv['zIndex'] ?? 0;
        if ($zi !== 0 && $zi !== '') $css[] = 'z-index:' . (int)$zi;

        // Overflow
        if (($adv['overflow'] ?? '') === 'hidden') $css[] = 'overflow:hidden';

        // Transform
        $tr         = $adv['transform'] ?? [];
        $transforms = [];
        if (!empty($tr['rotate']))                          $transforms[] = "rotate({$tr['rotate']}deg)";
        if (!empty($tr['rotateX']))                         $transforms[] = "rotateX({$tr['rotateX']}deg)";
        if (!empty($tr['rotateY']))                         $transforms[] = "rotateY({$tr['rotateY']}deg)";
        if (!empty($tr['skewX']))                           $transforms[] = "skewX({$tr['skewX']}deg)";
        if (!empty($tr['skewY']))                           $transforms[] = "skewY({$tr['skewY']}deg)";
        if (($tr['scaleX'] ?? 1) != 1 || ($tr['scaleY'] ?? 1) != 1)
            $transforms[] = "scale({$tr['scaleX']},{$tr['scaleY']})";
        if (!empty($tr['offsetX']) || !empty($tr['offsetY']))
            $transforms[] = "translate(" . ($tr['offsetX'] ?? 0) . "px," . ($tr['offsetY'] ?? 0) . "px)";
        if (!empty($tr['flipH'])) $transforms[] = 'scaleX(-1)';
        if (!empty($tr['flipV'])) $transforms[] = 'scaleY(-1)';
        if ($transforms) $css[] = 'transform:' . implode(' ', $transforms);

        return implode(';', array_filter($css));
    }
}

// ── WIDGET RENDERER ───────────────────────────────────────────────────────
if (!function_exists('pbHideClasses')) {
    // 🐛 رفع (۲۰۲۶-۱۰-۰۶): سوییچ‌های «مخفی در دسکتاپ/تبلت/موبایل» (تب پیشرفته ‹
    // واکنشگرا) در `advanced.responsive.*` ذخیره می‌شن (همون چیزی که کانواس
    // ویرایشگر می‌خونه — container-node.blade.php)، ولی این رندرر فقط
    // `advanced.hide*` سطح بالا رو می‌خوند ⇒ روی سایت منتشرشده هیچ اثری نداشتن.
    // حالا هر دو شکل خونده می‌شن (سطح بالا = داده‌ی قدیمیِ seed هدر/فوتر‌ساز).
    // CSS این کلاس‌ها هم قبلاً فقط در render.blade.php بود ⇒ هدر/فوتر‌ساز (که
    // خارج از اون صفحه رندر می‌شن) حتی با کلاس درست مخفی نمی‌شدن؛ برای همین
    // اولین باری که کلاسی لازمه، یک <style> هم‌مرز با render.blade.php همراهش میاد.
    function pbHideClasses(array $adv): string {
        $resp = is_array($adv['responsive'] ?? null) ? $adv['responsive'] : [];
        $cls = '';
        if (!empty($resp['hideDesktop']) || !empty($adv['hideDesktop'])) $cls .= ' pb-hide-desktop';
        if (!empty($resp['hideTablet'])  || !empty($adv['hideTablet']))  $cls .= ' pb-hide-tablet';
        if (!empty($resp['hideMobile'])  || !empty($adv['hideMobile']))  $cls .= ' pb-hide-mobile';
        return $cls;
    }

    // یک‌بار در هر درخواست (اولین المان مخفی‌شونده) — همون مرزهای render.blade.php
    function pbHideCssOnce(string $hideClasses): string {
        if ($hideClasses === '' || request()->attributes->get('pbHideCssEmitted')) return '';
        request()->attributes->set('pbHideCssEmitted', true);
        return '<style>@media (min-width:1025px){.pb-hide-desktop{display:none!important}}'
             . '@media (min-width:768px) and (max-width:1024px){.pb-hide-tablet{display:none!important}}'
             . '@media (max-width:767px){.pb-hide-mobile{display:none!important}}</style>';
    }
}

if (!function_exists('pbRenderWidget')) {
    // ادامه ۱۴۵ — $loopRecord: وقتی این ویجت داخل قالبِ یک «شبکه حلقه»
    // در حال تکرار به‌ازای یک رکورد واقعیه، این آرایه پر می‌شه (از
    // renderContainer() به‌صورت recursive پاس داده می‌شه — همیشه null
    // برای هر رندر عادیِ خارج از یک loop-grid). فقط heading/image/button
    // (فیلدهای dynamicSource/dynamicLink) بهش نگاه می‌کنن.
    function pbRenderWidget(array $widget, $parentAlign = null, ?array $loopRecord = null): string {
        $wType    = $widget['widget']   ?? 'html';
        $content  = $widget['content']  ?? [];
        $adv      = $widget['advanced'] ?? [];
        $id       = $widget['id']       ?? '';
        $cssId    = $adv['cssId']       ?? '';
        $cssClass = $adv['cssClass']    ?? '';

        $hideClasses = pbHideClasses($adv);

        $idAttr   = $cssId ? ' id="' . htmlspecialchars($cssId) . '"' : '';
        $allClass = trim('pb-widget ' . $cssClass . $hideClasses);

        // اعمال padding و margin ویجت از widget.style (مانند generateWidgetStyle در JS)
        $wStyle    = $widget['style'] ?? [];
        $wPadCss   = pbSpacingLonghand($wStyle['padding'] ?? null, 'padding');
        $wMarCss   = pbSpacingLonghand($wStyle['margin']  ?? null, 'margin');

        // Advanced-tab "پس‌زمینه" (2026-08-25) — universal for every widget
        // type, applied to this wrapper div. Unlike border/shadow above,
        // NOT skipped for button — a background panel behind the whole
        // widget's row is a different concept from button's own fill
        // color and doesn't have the "empty rectangle" problem (filling
        // the full-width wrapper is exactly the point here). Hover state
        // is a separate :hover rule in pbBuildCustomCss(), same as
        // everywhere else — this is normal-state only.
        $wBg = $wStyle['background'] ?? [];
        $wBgCss = '';
        if (($wBg['type'] ?? 'color') === 'gradient' && !empty($wBg['gradient']['stops'])) {
            $wBgStops = implode(', ', array_map(fn($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float)($st['position'] ?? 0) . '%', $wBg['gradient']['stops']));
            $wBgCss = ($wBg['gradient']['type'] ?? 'linear') === 'radial' ? "background:radial-gradient(circle, {$wBgStops})" : 'background:linear-gradient(' . (float)($wBg['gradient']['angle'] ?? 135) . "deg, {$wBgStops})";
        } elseif (!empty($wBg['color'])) {
            $wBgCss = 'background-color:' . htmlspecialchars($wBg['color']);
        }
        if ($wBgCss !== '') {
            $wBgDur = (int)($wStyle['backgroundHoverTransitionDuration'] ?? 300);
            $wBgCss .= ";transition:background-color {$wBgDur}ms ease, background {$wBgDur}ms ease";
        }

        // Border + Shadow (heading's Advanced tab, 3rd item) — same field
        // shapes/logic as renderContainer()'s own border+shadow block above,
        // just applied to $wStyle (widget.style) instead of the container's
        // $s. Only heading exposes UI for these right now, but reading them
        // generically off any widget's style.border/.shadow costs nothing
        // for widgets that don't (they're just absent/type:'none').
        // button is skipped here — it has its own "حاشیه" section in the
        // Style tab now, but applies it to the actual <a> tag ($btnStyle
        // inside case 'button': below), not this wrapper div. The wrapper
        // is always the row's full width ($wWidthCss below), so a border
        // on it would draw an empty rectangle instead of hugging the
        // visible button; see pbBuildCustomCss() for the matching :hover
        // redirect to the <a> tag.
        $wBorderCss = [];
        $wb = ($wType === 'button' || $wType === 'add-to-cart') ? [] : ($wStyle['border'] ?? []);
        $wbType = $wb['type'] ?? 'none';
        if ($wbType !== 'none') {
            $wBorderCss[] = 'border-style:'        . $wbType;
            $wBorderCss[] = 'border-color:'        . ($wb['color']           ?? '#e5e7eb');
            $wBorderCss[] = 'border-top-width:'    . ($wb['width']['top']    ?? 0) . 'px';
            $wBorderCss[] = 'border-right-width:'  . ($wb['width']['right']  ?? 0) . 'px';
            $wBorderCss[] = 'border-bottom-width:' . ($wb['width']['bottom'] ?? 0) . 'px';
            $wBorderCss[] = 'border-left-width:'   . ($wb['width']['left']   ?? 0) . 'px';
        }
        $wr = $wb['radius'] ?? [];
        if (!empty($wr)) {
            $wrtl = ($wr['tl'] ?? '') !== '' ? $wr['tl'] : 0;
            $wrtr = ($wr['tr'] ?? '') !== '' ? $wr['tr'] : 0;
            $wrbr = ($wr['br'] ?? '') !== '' ? $wr['br'] : 0;
            $wrbl = ($wr['bl'] ?? '') !== '' ? $wr['bl'] : 0;
            if (($wrtl + $wrtr + $wrbr + $wrbl) > 0) {
                $wru = $wr['unit'] ?? 'px';
                $wBorderCss[] = "border-radius:{$wrtl}{$wru} {$wrtr}{$wru} {$wrbr}{$wru} {$wrbl}{$wru}";
                // فقط ویدیو: بدون overflow:hidden، خودِ <video> (که یک
                // box مستطیلی جداست، دو سطح داخل‌تر از این wrapper) گوشه‌ی
                // گردشده رو نادیده می‌گیره و از حاشیه‌ی گرد بیرون می‌زنه —
                // گوشه‌های حاشیه گرد می‌شن ولی خودِ ویدیو مستطیلی می‌مونه.
                // بقیه‌ی ویجت‌ها عمداً دست‌نخورده موندن (این یک تغییر
                // مختص ویدیوئه، نه یک تغییر سراسری روی هر ویجت رادیوس‌دار).
                if ($wType === 'video') {
                    $wBorderCss[] = 'overflow:hidden';
                }
            }
        }
        $wsh = ($wType === 'button' || $wType === 'add-to-cart') ? [] : ($wStyle['shadow'] ?? []);
        if (!empty($wsh['enabled'])) {
            $wInset = !empty($wsh['inset']) ? 'inset ' : '';
            // ادامه ۱۶۶ — `?? 0` فقط کلید غایب/null رو می‌گیره؛ چون
            // x/y/blur/spread الان می‌تونن رشته‌ی خالی هم باشن (قرارداد
            // toggle-off)، `?:` هم لازمه تا fallback واقعاً اعمال بشه.
            $wBorderCss[] = "box-shadow:{$wInset}" . (($wsh['x'] ?? '') ?: 0) . 'px ' . (($wsh['y'] ?? '') ?: 4) . 'px ' . (($wsh['blur'] ?? '') ?: 16) . 'px ' . (($wsh['spread'] ?? '') ?: 0) . 'px ' . (($wsh['color'] ?? '') ?: 'rgba(0,0,0,0.1)');
        }

        // ⚠️ رفع «ادامه ۹۸» ناقص بود (۲۰۲۶-۰۸-۲۶) — با استثنا کردن مقدار
        // صریح 'stretch' (همراه با null/پیش‌فرض)، دکمه‌ی چهارم «تراز
        // المان‌ها» («کشش») عملاً هیچ‌وقت کار نمی‌کرد؛ کاربر با توضیح
        // کامل ۴ حالت (بالا/وسط/پایین/کشش) این رو گزارش داد. رفع درست:
        // فقط وقتی parentAlign واقعاً null/خالیه (یعنی کاربر اصلاً هیچ‌کدوم
        // از ۴ دکمه رو نزده) پیش‌فرض flex-start می‌مونه — هر مقدار صریح
        // دیگه (شامل خودِ 'stretch') دقیقاً همونی که کاربر انتخاب کرده رو
        // می‌گیره. یعنی حالا هر ۴ دکمه واقعاً کار می‌کنن: اولی (بالا) ویجت
        // رو با ارتفاع طبیعی از بالا می‌چسبونه، دومی (وسط) با ارتفاع
        // طبیعی وسط می‌ذاره، سومی (پایین) با ارتفاع طبیعی از پایین
        // می‌چسبونه، چهارمی (کشش) واقعاً از بالا تا پایین کانتینر کشیده
        // می‌شه. width:100% دست‌نخورده (رفتار افقی طبق دستور قبلی کاربر
        // فعلاً دست نمی‌خوره).
        // ⚠️ ادامه ۱۱۸ — یک تلاش اول (پیش‌فرض به 'center') اینجا اشتباه
        // بود و برگردانده شد. ریشه‌ی واقعیِ نامتقارنیِ گزارش‌شده اصلاً اینجا
        // نبود — یک margin-bottom:16px سراسری روی CSS ویرایشگر بود (فقط
        // canvas، این رندرر سایت منتشرشده اصلاً اون قانون رو نداشت)، رفع
        // شده در index.blade.php.
        $wAlignSelf = ($parentAlign !== null && $parentAlign !== '')
            ? htmlspecialchars($parentAlign)
            : 'flex-start';
        $wWidthCss = "width:100%;align-self:{$wAlignSelf}";

        // ⚠️ عمداً برگردانده شد (۲۰۲۶-۰۸-۲۳) — قانون قبلی «هر ویجتی جز
        // متن، هم افقی هم عمودی وسط کانتینرش» طبق دستور صریح کاربر لغو
        // شد؛ رفتار درست حالا پیش‌فرض معمولیه: بالا و سمت راست (بدون
        // flex/center). این تغییر هم یک عارضه‌ی جانبی مهم رفع کرد: وقتی
        // این باکس flex بود، فرزندش (مثلاً wrapper تراز دکمه) به‌اندازه‌ی
        // محتواش جمع می‌شد و text-align راست/وسط/چپ خودِ دکمه هیچ فضایی
        // برای جابه‌جایی نداشت — با برگشتن به block معمولی، فرزند دوباره
        // طبیعتاً ۱۰۰٪ عرض می‌گیره و text-align واقعاً اثر می‌ذاره.
        $wCenterCss = '';
        // ادامه ۱۳۶ — position:relative لازم شد چون pbShapeDividers()
        // (زیر همین‌جا) یک لایه‌ی position:absolute تولید می‌کنه که باید
        // نسبت به خودِ این wrapper موقعیت بگیره، نه یک جدِ دورتر — دقیقاً
        // همون چیزی که renderContainer() هم برای همین منظور از قبل داره.
        // ادامه ۱۳۷ — چون جدا کننده position:absolute است، هیچ محدودیت
        // طبیعی‌ای از ارتفاع واقعی ویجت (مثلاً یک فاصله‌گذار کوچیک) نداره؛
        // اگه ارتفاعِ تنظیم‌شده‌ی جدا کننده بیشتر از خودِ ویجت باشه، بدون
        // این clip می‌زنه بیرون. فقط وقتی واقعاً یک جدا کننده‌ی فعال هست
        // اضافه می‌شه، نه همیشه.
        $wDividers = $wStyle['shapeDividers'] ?? [];
        $wHasActiveDivider = (($wDividers['top']['type'] ?? 'none') !== 'none') || (($wDividers['bottom']['type'] ?? 'none') !== 'none');
        $wInline   = implode(';', array_filter([$wWidthCss, $wMarCss, $wPadCss, $wBgCss, implode(';', $wBorderCss), $wCenterCss, 'position:relative', $wHasActiveDivider ? 'overflow:hidden' : '']));
        $styleAttr = $wInline ? ' style="' . $wInline . '"' : '';

        $html     = pbHideCssOnce($hideClasses) . "<div{$idAttr} class=\"{$allClass}\"{$styleAttr} data-container-id=\"" . htmlspecialchars($id) . "\">\n";
        // ادامه ۱۳۶ — pbShapeDividers() (بخش «جدا کننده» تب استایل) قبلاً
        // فقط برای کانتینرها (renderContainer()) صدا زده می‌شد — هیچ‌جای
        // این تابع (رندرر واقعی ویجت‌ها روی سایت منتشرشده) صداش نمی‌زد.
        // یعنی حتی با دیتای درست (defaultWidget()/backfill)، تنظیم یک
        // جدا کننده روی یک ویجت (مثل فاصله‌گذار) هیچ اثری روی سایت واقعی
        // نداشت. همون تابع کاملاً عمومی، فقط با آرایه‌ی $widget به‌جای
        // $container صدا زده می‌شه.
        $html .= pbShapeDividers($widget);

        switch ($wType) {
            case 'heading':
                // ۲۰۲۶-۱۱-۱۰ (Elementor parity، سئو): «تگ HTML» علاوه بر h1–h6، div/p/span — متن تیتر‌مانند تزئینی (مثل هیروی
                // برگه که هم‌متن h1 است) بدون ساختن یک تیتر اضافه در outline صفحه. کانواس همیشه <div> رندر می‌کند (تگ فقط سایت).
                $tag    = in_array($content['tag'] ?? 'h2', ['h1','h2','h3','h4','h5','h6','div','p','span'], true) ? ($content['tag'] ?? 'h2') : 'h2';
                // empty color = no inline color at all, so the heading inherits
                // the theme's own text color via normal CSS cascade.
                $color  = $content['color'] ?? '';
                // پیش‌فرض '' (نه 'right') — «تراز دکمه»: بدون انتخاب صریح،
                // هیچ text-align‌ای ست نمی‌شه، فقط با flow طبیعی RTL راست‌چین.
                $align  = htmlspecialchars($content['align']      ?? '');
                $weight = (int)($content['fontWeight'] ?? 700);
                $text   = htmlspecialchars($content['text'] ?? '');
                // ادامه ۱۴۵ — منبع پویا: فقط وقتی واقعاً داخل تکرار یک
                // شبکه حلقه‌ست (loopRecord واقعی) جایگزین می‌شه؛ خارج از
                // اون context، هیچ‌وقت اثری نداره (چون loopRecord همیشه
                // null می‌مونه).
                if ($loopRecord !== null && !empty($content['dynamicSource'])) {
                    $text = htmlspecialchars(pbLoopRecordField($loopRecord, $content['dynamicSource']) ?? '');
                }

                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // arrays (matching the editor's Style-tab sliders); fontSize
                // also accepts a lone number for pre-{value,unit} legacy data.
                // ⚠️ always ?? for possibly-missing array keys here, never ?: —
                // this exact class of bug (Elvis operator on an undefined key,
                // escalated to a fatal 500 by this app's error handler) already
                // bit BUG-06's grid renderer once; repeated it here with
                // $raw['unit'] on data missing that key entirely (e.g. the
                // editor UI can produce {value:X} with no unit when starting
                // from legacy non-array data) until this fix.
                $readSize = function ($field, string $fallbackUnit) use ($content) {
                    $raw = $content[$field] ?? null;
                    if (is_array($raw)) {
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    }
                    return is_numeric($raw) ? $raw . $fallbackUnit : null;
                };
                $size          = $readSize('fontSize', 'px') ?? '32px';
                $lineHeightCss = $readSize('lineHeight', 'px');
                $letterSpacingCss = $readSize('letterSpacing', 'px');
                $wordSpacingCss   = $readSize('wordSpacing', 'px');

                $hStyle = "font-size:{$size};font-weight:{$weight};margin:0";
                if ($align !== '') $hStyle = "text-align:{$align};" . $hStyle;
                if ($color !== '') $hStyle = "color:" . htmlspecialchars($color) . ";" . $hStyle;
                if (!empty($content['fontFamily']))      $hStyle .= ";font-family:'" . htmlspecialchars($content['fontFamily']) . "',Vazirmatn,sans-serif";
                if (!empty($content['textTransform']))  $hStyle .= ';text-transform:' . htmlspecialchars($content['textTransform']);
                if (!empty($content['fontStyle']))       $hStyle .= ';font-style:' . htmlspecialchars($content['fontStyle']);
                if (!empty($content['textDecoration']))  $hStyle .= ';text-decoration:' . htmlspecialchars($content['textDecoration']);
                if ($lineHeightCss !== null)    $hStyle .= ';line-height:' . htmlspecialchars($lineHeightCss);
                if ($letterSpacingCss !== null) $hStyle .= ';letter-spacing:' . htmlspecialchars($letterSpacingCss);
                if ($wordSpacingCss !== null)   $hStyle .= ';word-spacing:' . htmlspecialchars($wordSpacingCss);
                if (!empty($content['blendMode']))       $hStyle .= ';mix-blend-mode:' . htmlspecialchars($content['blendMode']);
                $hShadow = $content['textShadow'] ?? null;
                if (!empty($hShadow['enabled'])) {
                    $hStyle .= ';text-shadow:' . (int)($hShadow['offsetX'] ?? 0) . 'px ' . (int)($hShadow['offsetY'] ?? 0) . 'px '
                             . (int)($hShadow['blur'] ?? 0) . 'px ' . htmlspecialchars($hShadow['color'] ?? 'rgba(0,0,0,0.3)');
                }

                // span: display:block — کانواس تیتر را همیشه <div> (بلوکی) رندر می‌کند؛ span درون‌خطی روی سایت ۱–۳px جابه‌جایی
                // عمودی می‌ساخت (قانون ۴.۲: سایت = کانواس). ۷۶ تیترِ «span» داده‌ی artarasaneh قبلاً به‌اشتباه h2 بلوکی رندر می‌شدند.
                if ($tag === 'span') $hStyle = 'display:block;' . $hStyle;
                // ۲۰۲۶-۱۱-۱۴ — نام نویسنده‌ی وصل به «تیم» ⇒ پیوند به صفحه‌ی پروفایلش (rel=author)
                if ($loopRecord !== null && ($content['dynamicSource'] ?? '') === 'author' && $text !== ''
                    && ($authorUrl = pbLoopRecordField($loopRecord, 'author_url')) !== '' && $authorUrl !== null) {
                    $text = '<a href="' . htmlspecialchars($authorUrl) . '" rel="author" style="color:inherit;text-decoration:none">' . $text . '</a>';
                }
                $html  .= "<{$tag} style=\"{$hStyle}\">{$text}</{$tag}>\n";
                break;

            case 'text':
                $color = htmlspecialchars($content['color']      ?? '#374151');
                $align = htmlspecialchars($content['align']      ?? 'right');
                $size  = (int)($content['fontSize']   ?? 16);
                $lh    = number_format((float)($content['lineHeight'] ?? 1.8), 1);
                $text  = nl2br(htmlspecialchars($content['text'] ?? ''));
                $html .= "<p style=\"color:{$color};text-align:{$align};font-size:{$size}px;line-height:{$lh};margin:0\">{$text}</p>\n";
                break;

            case 'html':
                // ۲۰۲۶-۱۱-۱۵: فقط صفت به <img>های داخلی اضافه می‌شود؛ خودِ HTML دست‌نخورده می‌ماند
                $html .= \App\Support\ContentImages::optimize($content['html'] ?? '') . "\n";
                break;

            case 'richtext':
                // محتوای HTML ذخیره‌شده توسط TinyMCE را مستقیماً رندر می‌کنیم
                // توجه: محتوا قبلاً توسط TinyMCE sanitize شده است.
                // Base direction/text-align/line-height/font-family come
                // BEFORE pbRichTextContentStyle()'s output in the same style
                // attribute, so any real value the user set there (align,
                // fontSize, lineHeight...) wins by simply appearing later in
                // the same string — same defaults-then-overrides convention
                // used everywhere else in this file.
                $rtHtml = $content['html'] ?? '';
                if ($rtHtml !== '') {
                    $rtStyle = pbRichTextContentStyle($widget);
                    $html .= "<div class=\"pb-richtext\" style=\"direction:rtl;text-align:right;line-height:1.8;font-family:Vazirmatn,Tahoma,sans-serif;" . $rtStyle['wrapperStyle'] . "\">"
                           // ۲۰۲۶-۱۱-۱۵: تصاویر داخل همین HTML تا امروز هیچ width/height و srcset نمی‌گرفتند
                           . \App\Support\ContentImages::optimize($rtHtml)
                           . "</div>\n";
                    if ($rtStyle['extraCss'] !== '') {
                        $html .= '<style>' . $rtStyle['extraCss'] . '</style>' . "\n";
                    }
                }
                break;

            case 'button':
                $btnText = htmlspecialchars($content['text']         ?? 'کلیک کنید');
                $url     = htmlspecialchars($content['url']          ?? '#');
                // ادامه ۱۴۵ — منبع پویا (متن) و پیوند پویا (href)، مستقل
                // از هم، هرکدوم فقط وقتی خودشون ست شده باشن.
                if ($loopRecord !== null && !empty($content['dynamicSource'])) {
                    $btnText = htmlspecialchars(pbLoopRecordField($loopRecord, $content['dynamicSource']) ?? '');
                }
                if ($loopRecord !== null && ($content['dynamicLink'] ?? '') === 'link') {
                    $url = htmlspecialchars(pbLoopRecordField($loopRecord, 'link') ?? '#');
                }
                $target  = htmlspecialchars($content['target']       ?? '_self');
                // پیش‌فرض '' (نه 'center') — طبق دستور کاربر، بدون انتخاب
                // صریح، دکمه باید با flow طبیعی RTL (بالا/راست) رندر بشه.
                $align   = htmlspecialchars($content['align']        ?? '');
                // bgColor/textColor now default to '' in the data (see
                // defaultWidget()'s comment — the color swatch UI should
                // look empty/unset even in the normal state, but the
                // rendered button should still default to blue/white). '??'
                // alone only falls back when the key is entirely MISSING,
                // not when it's present-but-empty-string — so plain
                // `?? '#fff'` would render an actually-invisible empty
                // color instead of white the moment this default landed.
                // `?? '' ?:` covers both: missing key AND empty string.
                $tc      = htmlspecialchars(($content['textColor'] ?? '') ?: '#ffffff');
                $px      = (int)($content['paddingX']     ?? 24);
                $py      = (int)($content['paddingY']     ?? 10);
                $radius  = (int)($content['borderRadius'] ?? 5);
                $size    = (int)($content['fontSize']     ?? 14);

                // پس‌زمینه — رنگ ساده یا گرادیانت (تب استایل، تب‌های
                // «عادی/هاور» این‌بار برای رنگ‌ها — 2026-08-23). فرمول
                // گرادیانت دقیقاً همون چیزیه که برای پس‌زمینه‌ی کانتینر
                // استفاده می‌شه (type/angle/stops)، نه یک فرمول جدید.
                $btnGradientCss = function (array $g): string {
                    $stops = implode(', ', array_map(fn($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float)($st['position'] ?? 0) . '%', $g['stops'] ?? []));
                    return ($g['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$stops})" : 'linear-gradient(' . (float)($g['angle'] ?? 135) . "deg, {$stops})";
                };
                // bgColor now defaults to '' — same '?? '' ?:' reasoning as
                // $tc above (plain '??' wouldn't fall back on an empty-but-
                // present string).
                $bg = ($content['bgType'] ?? 'color') === 'gradient'
                    ? $btnGradientCss($content['bgGradient'] ?? [])
                    : htmlspecialchars(($content['bgColor'] ?? '') ?: '#1967d2');

                // شناسه دکمه / نوفالو / خصوصیات سفارشی — attribute های
                // اضافی روی خودِ تگ <a>. کلید هر خصوصیت سفارشی به یک
                // الگوی امن (حرف/عدد/خط‌تیره/زیرخط) محدود می‌شه تا کاربر
                // نتونه با یک کلید عجیب ساختار HTML رو بشکنه؛ مقدار هم
                // مثل بقیه‌ی فیلدها با htmlspecialchars امن می‌شه.
                $extraAttrs = '';
                $btnId = trim($content['id'] ?? '');
                if ($btnId !== '') {
                    $extraAttrs .= ' id="' . htmlspecialchars($btnId) . '"';
                }
                if (!empty($content['nofollow'])) {
                    $extraAttrs .= ' rel="nofollow"';
                }
                $customAttrsRaw = trim($content['customAttributes'] ?? '');
                if ($customAttrsRaw !== '') {
                    foreach (preg_split('/\r\n|\r|\n/', $customAttrsRaw) as $attrLine) {
                        $attrLine = trim($attrLine);
                        if ($attrLine === '' || !str_contains($attrLine, '|')) continue;
                        [$attrKey, $attrVal] = array_map('trim', explode('|', $attrLine, 2));
                        if ($attrKey === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $attrKey)) continue;
                        $extraAttrs .= ' ' . htmlspecialchars($attrKey) . '="' . htmlspecialchars($attrVal) . '"';
                    }
                }

                // «کشیده» (چهارمین حالت تراز، «تراز دکمه») یعنی خودِ دکمه
                // تمام عرض کانتینرش رو پر کنه — یک text-align روی wrapper
                // هیچ اثری روی یک <a> با display:inline-block نداره، پس
                // این حالت باید display خودِ <a> رو عوض کنه، نه wrapper رو.
                // wrapper هم صریح width:100% می‌گیره (اطمینان بیشتر، نه
                // ضرورت مثل قبل — بعد از حذف flex/center از `.pb-widget`
                // این wrapper خودش هم طبیعتاً ۱۰۰٪ عرضه). وقتی align خالیه
                // (پیش‌فرض، هیچ انتخاب صریحی نشده)، هیچ text-align‌ای اصلاً
                // ست نمی‌شه — فقط با flow طبیعی RTL به‌صورت پیش‌فرض راست‌چین
                // می‌مونه.
                $stretch = ($align === 'justify');
                $wrapStyle = $stretch ? 'width:100%;box-sizing:border-box;' : ($align !== '' ? "text-align:{$align};" : '');
                $btnDisplayStyle = $stretch
                    ? 'display:block;width:100%;box-sizing:border-box;text-align:center;'
                    : 'display:inline-block;';

                // Typography + Text Shadow — copied from heading's, EXCEPT
                // fontSize: the button already had its own plain (non-
                // {value,unit}) "اندازه فونت" field ($size above) before
                // this, kept as-is by explicit user decision (2026-08-23).
                // fontWeight defaults to 600 (not heading's 700) — matching
                // the hardcoded font-weight:600 this renderer always used
                // before Typography existed on this widget, so existing
                // buttons don't visually change.
                $weight = (int)($content['fontWeight'] ?? 600);
                $readBtnSize = function ($field) use ($content) {
                    $raw = $content[$field] ?? null;
                    if (is_array($raw)) {
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : 'px');
                    }
                    return null;
                };
                $btnLineHeightCss    = $readBtnSize('lineHeight');
                $btnLetterSpacingCss = $readBtnSize('letterSpacing');
                $btnWordSpacingCss   = $readBtnSize('wordSpacing');

                $btnStyle = "{$btnDisplayStyle}background:{$bg};color:{$tc};"
                          . "padding:{$py}px {$px}px;border-radius:{$radius}px;"
                          . "font-size:{$size}px;text-decoration:none;font-weight:{$weight}";
                if (!empty($content['fontFamily']))     $btnStyle .= ";font-family:'" . htmlspecialchars($content['fontFamily']) . "',Vazirmatn,sans-serif";
                if (!empty($content['textTransform']))  $btnStyle .= ';text-transform:' . htmlspecialchars($content['textTransform']);
                if (!empty($content['fontStyle']))      $btnStyle .= ';font-style:' . htmlspecialchars($content['fontStyle']);
                if (!empty($content['textDecoration'])) $btnStyle .= ';text-decoration:' . htmlspecialchars($content['textDecoration']);
                if ($btnLineHeightCss !== null)    $btnStyle .= ';line-height:' . htmlspecialchars($btnLineHeightCss);
                if ($btnLetterSpacingCss !== null) $btnStyle .= ';letter-spacing:' . htmlspecialchars($btnLetterSpacingCss);
                if ($btnWordSpacingCss !== null)   $btnStyle .= ';word-spacing:' . htmlspecialchars($btnWordSpacingCss);
                $btnShadow = $content['textShadow'] ?? null;
                if (!empty($btnShadow['enabled'])) {
                    $btnStyle .= ';text-shadow:' . (int)($btnShadow['offsetX'] ?? 0) . 'px ' . (int)($btnShadow['offsetY'] ?? 0) . 'px '
                               . (int)($btnShadow['blur'] ?? 0) . 'px ' . htmlspecialchars($btnShadow['color'] ?? 'rgba(0,0,0,0.3)');
                }

                // Border + Box Shadow (Style tab, copied from heading's
                // Advanced-tab "حاشیه" section) — applied directly to this
                // <a> tag (the actual button box), not the wrapper div —
                // see the skip in pbRenderWidget()'s $wBorderCss/$wsh above
                // for why. Radius is deliberately excluded here (button
                // already has its own $radius above, from content.borderRadius).
                // Normal state only; hover is a separate :hover rule in
                // pbBuildCustomCss() targeting this same <a> tag.
                $btnBorder = $widget['style']['border'] ?? [];
                $btnBorderType = $btnBorder['type'] ?? 'none';
                if ($btnBorderType !== 'none') {
                    $btnBw = $btnBorder['width'] ?? [];
                    $btnStyle .= ';border-style:' . htmlspecialchars($btnBorderType) . ';border-color:' . htmlspecialchars($btnBorder['color'] ?? '#e5e7eb');
                    $btnStyle .= ';border-top-width:' . (int)($btnBw['top'] ?? 0) . 'px'
                               . ';border-right-width:' . (int)($btnBw['right'] ?? 0) . 'px'
                               . ';border-bottom-width:' . (int)($btnBw['bottom'] ?? 0) . 'px'
                               . ';border-left-width:' . (int)($btnBw['left'] ?? 0) . 'px';
                }
                $btnBoxShadow = $widget['style']['shadow'] ?? [];
                if (!empty($btnBoxShadow['enabled'])) {
                    $btnInset = !empty($btnBoxShadow['inset']) ? 'inset ' : '';
                    // ادامه ۱۶۶ — `?:` نه فقط `??`، چون x/y/blur/spread
                    // می‌تونن صریحاً رشته‌ی خالی باشن (قرارداد toggle-off).
                    $btnStyle .= ';box-shadow:' . $btnInset . (int)(($btnBoxShadow['x'] ?? '') ?: 0) . 'px ' . (int)(($btnBoxShadow['y'] ?? '') ?: 4) . 'px '
                               . (int)(($btnBoxShadow['blur'] ?? '') ?: 16) . 'px ' . (int)(($btnBoxShadow['spread'] ?? '') ?: 0) . 'px ' . htmlspecialchars(($btnBoxShadow['color'] ?? '') ?: 'rgba(0,0,0,0.1)');
                }

                $html   .= "<div style=\"{$wrapStyle}\">"
                         . "<a href=\"{$url}\" target=\"{$target}\"{$extraAttrs} "
                         . "style=\"{$btnStyle}\">{$btnText}</a></div>\n";
                break;

            case 'image':
                $src    = $content['src']        ?? '';
                // ادامه ۱۴۵ — تصویر پویا (فقط یک گزینه واقعی: 'image').
                if ($loopRecord !== null && ($content['dynamicSource'] ?? '') === 'image') {
                    $src = pbLoopRecordField($loopRecord, 'image') ?? '';
                }
                // ۲۰۲۶-۱۱-۱۴ — «تصویر پروفایل نویسنده» (عضو تیم) + پیوند به صفحه‌ی پروفایل؛ بدون عضو/عکس ⇒ چیزی نمایش داده نمی‌شود
                if ($loopRecord !== null && ($content['dynamicSource'] ?? '') === 'author_image') {
                    $src = pbLoopRecordField($loopRecord, 'author_image') ?? '';
                    $authorImgUrl = pbLoopRecordField($loopRecord, 'author_url') ?? '';
                    if ($authorImgUrl !== '') { $content['linkTo'] = 'custom'; $content['link'] = $authorImgUrl; }
                }
                $alt    = htmlspecialchars($content['alt']        ?? '');
                // ۲۰۲۶-۱۱-۲۴ (سئو) — تصویر پویا ⇒ alt از خود رکورد: تصویر شاخص = عنوان نوشته/برگه، تصویر نویسنده = نام
                // نویسنده. قبلاً alt ثابت ویجت قالب (مثلاً «تصویر شاخص نوشته») روی همه‌ی مقاله‌ها یکسان می‌نشست.
                // رکورد بی‌عنوان ⇒ همان alt ثابت ویجت (عقب‌گرد امن).
                $pbDynAltField = match ($content['dynamicSource'] ?? '') { 'image' => 'title', 'author_image' => 'author', default => null };
                if ($loopRecord !== null && $pbDynAltField !== null) {
                    $pbDynAlt = trim((string) (pbLoopRecordField($loopRecord, $pbDynAltField) ?? ''));
                    if ($pbDynAlt !== '') { $alt = htmlspecialchars($pbDynAlt); }
                }
                $align  = htmlspecialchars($content['align']      ?? 'center');
                $width  = htmlspecialchars($content['width']      ?? '100%');
                if ($src) {
                    // ۲۰۲۶-۱۱-۱۴ (بهینه‌سازی LCP): width/height واقعی فایل + srcset/WebP +
                    // fetchpriority برای اولین تصویر صفحه — App\Support\ResponsiveImage.
                    // روی artarasaneh.com همین ویجت عنصر LCP صفحه‌ی مقاله بود و فایل
                    // ۱۲۸۰×۷۲۰/۹۵KB را برای نمایش ۳۵۲px موبایل سرو می‌کرد.
                    // «اولین تصویر» یک تفسیر گزارش‌شده است نه حدس: در صفحه‌های مقاله
                    // تصویر شاخص بالای متن عملاً همیشه LCP است (با اندازه‌گیری Chrome
                    // تأیید شد). اگر جایی اشتباه باشد تنها اثرش یک راهنمای اولویت
                    // اضافه است، نه تغییر ظاهر. آدرس بیرونی/SVG ⇒ ویژگی‌ای اضافه نمی‌شود.
                    $imgTag = '<img src="' . htmlspecialchars($src) . "\" alt=\"{$alt}\""
                            . \App\Support\ResponsiveImage::attrs($src, \App\Support\ResponsiveImage::claimFirst())
                            . " style=\"max-width:{$width};height:auto;display:inline-block\">";
                    // زیرنویس — آینه‌ی دقیق imageCaptionText() سمت کانواس
                    // (pagebuilder.js)؛ «پیوست کپشن» = نام فایل عکس (این
                    // پروژه کپشن جدای فایل نداره، طبق تأیید صریح کاربر
                    // 2026-08-25)، «کپشن دلخواه» = content['caption'].
                    $captionHtml = pbImageCaptionText($content);

                    // پیوند — linkTo (none/file/custom) از این‌جا به بعد
                    // مرجع اصلیه، نه صرفاً وجود content['link'] (که قبلاً
                    // تنها شرط بود؛ الان فقط برای حالت 'custom' استفاده
                    // می‌شه). 'file' = خودِ عکس در سایز اصلی به‌صورت
                    // لایت‌باکس (data-pb-lightbox + اسکریپت render.blade.php)
                    // باز می‌شه؛ 'custom' دقیقاً همون الگوی نوفالو/خصوصیات
                    // سفارشی دکمه (2026-08-23) رو تکرار می‌کنه، نه یک
                    // فرمول جدید.
                    $linkTo = $content['linkTo'] ?? 'none';
                    $anchorAttrs = '';
                    $anchorHref  = '';
                    if ($linkTo === 'file') {
                        $anchorHref = htmlspecialchars($src);
                        $anchorAttrs = ' data-pb-lightbox="1"';
                    } elseif ($linkTo === 'custom' && !empty($content['link'])) {
                        $anchorHref = htmlspecialchars($content['link']);
                        $anchorAttrs = ' target="' . htmlspecialchars($content['linkTarget'] ?? '_self') . '"';
                        if (!empty($content['nofollow'])) {
                            $anchorAttrs .= ' rel="nofollow"';
                        }
                        $customAttrsRaw = trim($content['customAttributes'] ?? '');
                        if ($customAttrsRaw !== '') {
                            foreach (preg_split('/\r\n|\r|\n/', $customAttrsRaw) as $attrLine) {
                                $attrLine = trim($attrLine);
                                if ($attrLine === '' || !str_contains($attrLine, '|')) continue;
                                [$attrKey, $attrVal] = array_map('trim', explode('|', $attrLine, 2));
                                if ($attrKey === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $attrKey)) continue;
                                $anchorAttrs .= ' ' . htmlspecialchars($attrKey) . '="' . htmlspecialchars($attrVal) . '"';
                            }
                        }
                    }

                    if ($anchorHref !== '') {
                        $html .= "<div style=\"text-align:{$align}\">"
                               . '<a href="' . $anchorHref . '"' . $anchorAttrs . ">{$imgTag}</a>{$captionHtml}</div>\n";
                    } else {
                        $html .= "<div style=\"text-align:{$align}\">{$imgTag}{$captionHtml}</div>\n";
                    }
                }
                break;

            case 'video':
                $src      = $content['src']      ?? '';
                $vType    = $content['type']     ?? 'url';
                $align    = htmlspecialchars($content['align']    ?? 'center');
                // width عرض یک عدد ساده (درصد، ۱ تا ۱۰۰) شد — قبلاً رشته‌ی
                // آزاد بود (پیش‌فرض '100%') که با یک باکس type="text" ساده
                // ذخیره می‌شد؛ ویجت‌های قدیمی هنوز ممکنه همون رشته‌ی قدیمی
                // (با واحدش، مثلاً "100%") رو داشته باشن — این‌جا هر دو حالت
                // پشتیبانی می‌شه، بدون نیاز به migration.
                $rawWidth = $content['width'] ?? 100;
                $width    = is_numeric($rawWidth) ? ((int) $rawWidth) . '%' : htmlspecialchars((string) $rawWidth);
                // نسبت ابعاد ویدئو (تب استایل، 2026-08-25) — اولویت با نسبت
                // انتخاب‌شده است، نه نسبت واقعی فایل/YouTube (طبق درخواست
                // صریح کاربر: «حتی اگه دفرمه بشه»)؛ برای همین object-fit روی
                // خودِ <video> پایین‌تر fill است، نه cover.
                $aspectRatio = htmlspecialchars(str_replace(':', '/', $content['aspectRatio'] ?? '16:9'));
                $autoplay = !empty($content['autoplay']);
                $loop     = !empty($content['loop']);
                $muted    = !empty($content['muted']) || $autoplay;
                $controls = ($content['controls'] ?? true) !== false;
                if ($src) {
                    // wrapper خودش هم به همون max-width محدود می‌شه (نه فقط
                    // خودِ ویدیو) — قبلاً wrapper همیشه عرض کامل ردیف می‌موند
                    // (فقط text-align روی خودِ ویدیوی داخلش اثر داشت)، یعنی
                    // لایه‌ی پوشش (overlay، که با inset:0 دقیقاً اندازه‌ی
                    // همین wrapper رو می‌گیره) وقتی «عرض» کم می‌شد فقط از
                    // پایین (تبعیت از ارتفاعِ ویدیوی کوچک‌شده) جمع می‌شد، نه
                    // از عرض — چون ارتفاعِ wrapper از محتوای عادی (ویدیو)
                    // میاد ولی عرضش همیشه ۱۰۰٪ ردیف بود، فارغ از عرض واقعی
                    // ویدیو. حالا با محدودکردن خودِ wrapper، عرض overlay هم
                    // دقیقاً با عرض واقعی ویدیو/آیفریم یکی می‌مونه.
                    $marginCss = $align === 'center' ? 'margin-inline:auto;' : ($align === 'left' ? 'margin-inline-start:auto;' : '');
                    $html .= "<div style=\"position:relative;max-width:{$width};{$marginCss}\">";
                    if ($vType === 'youtube') {
                        preg_match(
                            '/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/',
                            $src,
                            $m
                        );
                        if (!empty($m[1])) {
                            $params = [];
                            if ($autoplay) $params[] = 'autoplay=1';
                            if ($loop)     $params[] = 'loop=1&playlist=' . $m[1];
                            if ($muted)    $params[] = 'mute=1';
                            $qs       = $params ? '?' . implode('&', $params) : '';
                            $embedUrl = htmlspecialchars('https://www.youtube.com/embed/' . $m[1] . $qs);
                            $html .= "<iframe src=\"{$embedUrl}\""
                                   . " style=\"display:block;width:100%;aspect-ratio:{$aspectRatio};border:0;border-radius:6px\""
                                   . " allowfullscreen loading=\"lazy\"></iframe>";
                        }
                    } else {
                        $attrs  = $autoplay ? ' autoplay'  : '';
                        $attrs .= $loop     ? ' loop'      : '';
                        $attrs .= $muted    ? ' muted'     : '';
                        $attrs .= $controls ? ' controls'  : '';
                        $attrs .= ' playsinline';
                        $poster = trim($content['poster'] ?? '');
                        if ($poster !== '') {
                            // ۲۰۲۶-۱۱-۱۵: نسخه‌ی WebP هم‌اندازه (ResponsiveImage::webpUrl) —
                            // صفت poster از srcset پشتیبانی نمی‌کند، پس یک آدرس تنها می‌دهیم.
                            // بعد از preload="none"، پوسترها بزرگ‌ترین هزینه‌ی باقی‌مانده‌ی
                            // ویدیوها بودند (اندازه‌گیری /seo-site: ۵ فایل، ۱۹۱٬۶۸۰ بایت).
                            // '' یعنی نسخه آماده/به‌صرفه نیست ⇒ همان اصل سرو می‌شود.
                            $posterWebp = \App\Support\ResponsiveImage::webpUrl($poster);
                            $attrs .= ' poster="' . htmlspecialchars($posterWebp !== '' ? $posterWebp : $poster) . '"';
                        }
                        // 🔴 ۲۰۲۶-۱۱-۱۵ (بهینه‌سازی PageSpeed): بدون صفت preload، مرورگر
                        // پیش‌فرض خودش را به کار می‌برد و **کل فایل** را لحظه‌ی باز شدن صفحه
                        // دانلود می‌کند. اندازه‌گیری واقعی روی /seo-site سایت زنده: ۵ ویدیو،
                        // مجموعاً ۷۸٬۷۲۸٬۷۷۵ بایت (~۷۹MB) که بازدیدکننده بدون زدن دکمه‌ی پخش
                        // می‌گرفت — بیش از ۹۸٪ کل حجم صفحه، و روی ۴G شبیه‌سازی‌شده‌ی PageSpeed
                        // پهنای باند را از CSS/فونت/تصویر می‌دزدید. همین یک صفت آن را صفر می‌کند.
                        //
                        // 'none' (نه 'metadata') انتخاب شد: پوستر از قبل هست، پس ظاهر صفر تغییر
                        // می‌کند؛ تنها هزینه‌اش این است که مدت زمان ویدیو تا قبل از اولین پخش در
                        // نوار کنترل دیده نمی‌شود — در برابر ۷۹ مگابایت، معاوضه‌ی روشنی است.
                        //
                        // ⚠️ با autoplay عمداً دست نمی‌زنیم: مرورگر برای شروع پخش خودکار به داده
                        // نیاز دارد و preload=none آن را می‌شکند.
                        if (! $autoplay) {
                            $attrs .= ' preload="none"';
                        }
                        // aspect-ratio از تب استایل (نه ثابت ۱۶:۹) + object-
                        // fit:cover (نه fill — اصلاح‌شده، 2026-08-25): اولویت
                        // با نسبت انتخاب‌شده است، ولی بدون دفرمه‌شدن؛ اگه
                        // بخشی از ویدیو داخل کادر جا نشه، همون برش می‌خوره و
                        // دیده نمی‌شه. width:100% (نه max-width) چون خودِ
                        // wrapper بالا همین الان به «عرض» درست محدود شده.
                        $vidSrc = pbMediaStreamUrl($src);
                        // display:block — بدون این، <video> به‌عنوان یک
                        // replaced element inline رفتار می‌کنه و طبق baseline
                        // alignment استاندارد چند پیکسل فضای خالی زیرش
                        // می‌مونه (همون کلاس باگ همیشگی <img> بدون
                        // display:block) — که باعث می‌شد ارتفاع پوشش
                        // (overlay، با inset:0 روی همین wrapper) چند پیکسل
                        // از خودِ ویدیو بلندتر بمونه.
                        $html  .= "<video{$attrs} style=\"display:block;width:100%;aspect-ratio:{$aspectRatio};object-fit:cover;background:#000\">"
                               .  '<source src="' . htmlspecialchars($vidSrc) . '">'
                               .  "</video>";
                    }
                    // پوشش روی تصویر (Image Overlay) — طبق سورس واقعی
                    // Widget_Video المنتور (includes/widgets/video.php،
                    // 2026-08-25). کلیک روی خودِ پوشش (`data-pb-video-overlay`،
                    // event delegation در render.blade.php، همون الگوی
                    // pbOpenLightbox) پخش رو واقعاً شروع می‌کنه و خودِ پوشش رو
                    // مخفی می‌کنه — بعدش نوار کنترل واقعی <video>/<iframe>
                    // کاملاً در دسترسه.
                    // آیکون پخش نباید به انتخاب «تصویر پوشش» وابسته باشه —
                    // این دو مستقل از همدیگه‌ان (کاربر می‌تونه فقط آیکون رو
                    // بخواد، بدون هیچ تصویر کاوری). لایه‌ی پوشش حالا با
                    // وجود *هرکدوم* از این دو (عکس یا آیکون) رندر می‌شه؛
                    // background-image فقط وقتی عکس واقعاً ست شده اضافه
                    // می‌شه.
                    $overlayImg = trim($content['overlayImage'] ?? '');
                    $showPlayIcon = !empty($content['showPlayIcon']);
                    if (!empty($content['overlayEnabled']) && ($overlayImg !== '' || $showPlayIcon)) {
                        $overlayBgCss = $overlayImg !== ''
                            ? "background-image:url('" . htmlspecialchars($overlayImg) . "');background-size:cover;background-position:center;"
                            : '';
                        $html .= '<div data-pb-video-overlay="1" style="position:absolute;inset:0;cursor:pointer;' . $overlayBgCss . 'display:flex;align-items:center;justify-content:center">'
                               . pbVideoPlayIconHtml($content)
                               . '</div>';
                    }
                    $html .= "</div>\n";
                }
                break;

            case 'divider':
                $color  = htmlspecialchars($content['color']     ?? '#e5e7eb');
                $thick  = (int)($content['thickness'] ?? 1);
                $dStyle = htmlspecialchars($content['style']     ?? 'solid');
                $width  = htmlspecialchars($content['width']     ?? '100%');
                $align  = $content['align'] ?? 'center';
                $margin = $align === 'right' ? '0 0 0 auto' : ($align === 'left' ? '0 auto 0 0' : '0 auto');
                $html  .= "<div style=\"padding:8px\">"
                        . "<hr style=\"border:none;border-top:{$thick}px {$dStyle} {$color};"
                        . "width:{$width};margin:{$margin};display:block\">"
                        . "</div>\n";
                break;

            case 'spacer':
                // ادامه ۱۶۸ — height به {value,unit} تبدیل شد («فرمول
                // جدید»)؛ چون این رندرر مستقیم از DB می‌خونه (بدون عبور از
                // backfillWidgetFields سمت JS)، باید هم شکل جدید هم دیتای
                // خیلی قدیمی (عدد خام) رو امن پشتیبانی کنه.
                $hRaw = $content['height'] ?? 40;
                if (is_array($hRaw)) {
                    $hVal  = ($hRaw['value'] ?? '') !== '' ? $hRaw['value'] : 40;
                    $hUnit = $hRaw['unit'] ?? 'px';
                } else {
                    $hVal  = is_numeric($hRaw) ? $hRaw : 40;
                    $hUnit = 'px';
                }
                $html  .= "<div style=\"height:{$hVal}{$hUnit}\"></div>\n";
                break;

            case 'icon':
                // بازسازی کامل Elementor-parity (۲۰۲۶-۰۸-۲۶) — آینه‌ی دقیق
                // منطق renderWidgetHTML() در pagebuilder.js (همون کلاس‌ها،
                // همون نام‌گذاری فیلد، همون قرارداد shape-baseline/custom-
                // radius override). حالت هاور اینجا معنی نداره (این رندر
                // فقط حالت عادیه)؛ هاور رنگ از طریق pbBuildCustomCss() و
                // انیمیشن هاور از طریق کلاس CSS خالص (:hover واقعی مرورگر،
                // بدون نیاز به JS) اعمال می‌شه.
                $iconClass = htmlspecialchars($content['icon'] ?? 'fa-solid fa-star');
                $iconView  = $content['view'] ?? 'default';
                $iconShape = $content['shape'] ?? 'circle';
                $iconAlign = htmlspecialchars($content['align'] ?? '');
                $iconPrimary   = htmlspecialchars(($content['primaryColor'] ?? '') ?: '#1967d2');
                $iconSecondary = $content['secondaryColor'] ?? '';
                $iReadSize = function ($field, string $fallbackUnit) use ($content) {
                    $raw = $content[$field] ?? null;
                    if (is_array($raw)) {
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    }
                    return null;
                };
                $iconSizeCss   = $iReadSize('size', 'px') ?? '48px';
                $iconRotateCss = $iReadSize('rotate', 'deg');

                $ibr = $content['borderRadius'] ?? [];
                $iconHasCustomRadius = ($ibr['tl'] ?? '') !== '' || ($ibr['tr'] ?? '') !== '' || ($ibr['br'] ?? '') !== '' || ($ibr['bl'] ?? '') !== '';
                if ($iconHasCustomRadius) {
                    $ru = $ibr['unit'] ?? 'px';
                    $iconRadiusCss = ($ibr['tl'] ?? 0) . $ru . ' ' . ($ibr['tr'] ?? 0) . $ru . ' ' . ($ibr['br'] ?? 0) . $ru . ' ' . ($ibr['bl'] ?? 0) . $ru;
                } else {
                    $iconRadiusCss = $iconShape === 'square' ? '0' : ($iconShape === 'circle' ? '50%' : '8px');
                }

                $iconBoxStyle = 'display:inline-flex;align-items:center;justify-content:center;transition:transform .3s,background-color .3s,border-color .3s';
                if ($iconView === 'framed') {
                    $ibw = $content['borderWidth'] ?? [];
                    $iconBoxStyle .= ';border-style:solid;border-color:' . $iconPrimary
                                   . ';border-width:' . (int)($ibw['top'] ?? 3) . 'px ' . (int)($ibw['right'] ?? 3) . 'px ' . (int)($ibw['bottom'] ?? 3) . 'px ' . (int)($ibw['left'] ?? 3) . 'px'
                                   . ';border-radius:' . $iconRadiusCss;
                    if ($iconSecondary !== '') $iconBoxStyle .= ';background-color:' . htmlspecialchars($iconSecondary);
                } elseif ($iconView === 'stacked') {
                    $iconBoxStyle .= ';background-color:' . $iconPrimary . ';border-radius:' . $iconRadiusCss;
                }
                if ($iconView !== 'default') {
                    // 🐛 رفع باگ واقعی (۲۰۲۶-۰۸-۲۶) — آینه‌ی دقیق رفع کانواس:
                    // عرض/ارتفاع صریح و برابر (اندازه + ۲×پدینگ) با
                    // box-sizing:border-box، وگرنه گلیف‌های آیکون‌فونتِ
                    // ذاتاً نامربع باعث می‌شدن دایره واقعاً بیضی رندر بشه.
                    $ipd = $content['padding'] ?? [];
                    $ipdVal = $ipd['value'] ?? '';
                    $iconPadCss = ($ipdVal !== '' && $ipdVal !== null) ? ($ipdVal . ($ipd['unit'] ?? 'px')) : '0px';
                    $iconBoxStyle .= ";padding:{$iconPadCss};box-sizing:border-box;width:calc({$iconSizeCss} + 2 * {$iconPadCss});height:calc({$iconSizeCss} + 2 * {$iconPadCss})";
                }
                if ($iconRotateCss !== null) $iconBoxStyle .= ';transform:rotate(' . $iconRotateCss . ')';

                $iconGlyphColor = $iconView === 'stacked' ? (($iconSecondary !== '' ? htmlspecialchars($iconSecondary) : '#ffffff')) : $iconPrimary;
                $iconGlyphStyle = "font-size:{$iconSizeCss};color:{$iconGlyphColor};line-height:1;display:block";
                $iconHoverAnimClass = !empty($content['hoverAnimation']) ? ' pb-hover-anim-' . htmlspecialchars($content['hoverAnimation']) : '';

                // لینک کامل (مثل دکمه/تصویر): url + پنجره جدید + نوفالو +
                // خصوصیات سفارشی — فقط وقتی url واقعی ست شده، وگرنه یک
                // <div> ساده (بدون تگ <a> اضافه‌ی بی‌معنی).
                $iconLink = trim($content['link'] ?? '');
                $iconExtraAttrs = '';
                if (!empty($content['nofollow'])) $iconExtraAttrs .= ' rel="nofollow"';
                $iconCustomAttrsRaw = trim($content['customAttributes'] ?? '');
                if ($iconCustomAttrsRaw !== '') {
                    foreach (preg_split('/\r\n|\r|\n/', $iconCustomAttrsRaw) as $attrLine) {
                        $attrLine = trim($attrLine);
                        if ($attrLine === '' || !str_contains($attrLine, '|')) continue;
                        [$attrKey, $attrVal] = array_map('trim', explode('|', $attrLine, 2));
                        if ($attrKey === '' || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]*$/', $attrKey)) continue;
                        $iconExtraAttrs .= ' ' . htmlspecialchars($attrKey) . '="' . htmlspecialchars($attrVal) . '"';
                    }
                }
                if ($iconLink !== '') {
                    $iconTarget = htmlspecialchars($content['linkTarget'] ?? '_self');
                    $iconBoxStyle .= ';text-decoration:none;cursor:pointer';
                    // 🐛 دسترس‌پذیری (۲۰۲۶-۱۱-۱۵): این ویجت هیچ فیلد متنی ندارد، پس وقتی
                    // لینک‌دار می‌شود یک <a> با فقط یک <i> تولید می‌کرد ⇒ صفحه‌خوان فقط
                    // «پیوند» می‌گفت. (ضمن تست رندر محلی پیدا شد — اسکن سایت زنده نشانش
                    // نداد چون آن صفحه‌ها این ویجت را نداشتند.)
                    // نام: اگر آیکون یک شبکه‌ی شناخته‌شده است ⇒ نام فارسی‌اش؛ وگرنه دامنه‌ی
                    // مقصد که یک نام صادقانه و واقعی است، نه یک متن ساختگی.
                    // اگر ادمین خودش در «خصوصیات سفارشی» aria-label گذاشته، دست نمی‌زنیم
                    // (وگرنه صفت تکراری تولید می‌شد).
                    $iconAria = '';
                    if (! preg_match('/\baria-label\s*=/i', $iconExtraAttrs)) {
                        $iconAria = \App\Support\SocialLabels::forIcon($iconClass);
                        if ($iconAria === \App\Support\SocialLabels::FALLBACK) {
                            $iconAria = (string) (parse_url($iconLink, PHP_URL_HOST) ?: '');
                        }
                        $iconAria = $iconAria !== '' ? ' aria-label="' . htmlspecialchars($iconAria) . '"' : '';
                    }
                    $iconBoxTag = 'a href="' . htmlspecialchars($iconLink) . "\" target=\"{$iconTarget}\"{$iconAria}{$iconExtraAttrs}";
                    $iconBoxCloseTag = 'a';
                } else {
                    $iconBoxTag = 'div';
                    $iconBoxCloseTag = 'div';
                }

                $iconWrapStyle = $iconAlign !== '' ? "text-align:{$iconAlign}" : '';
                $html .= "<div style=\"{$iconWrapStyle}\"><{$iconBoxTag} class=\"pb-icon-box{$iconHoverAnimClass}\" style=\"{$iconBoxStyle}\">"
                       . "<i class=\"{$iconClass}\" aria-hidden=\"true\" style=\"{$iconGlyphStyle}\"></i></{$iconBoxCloseTag}></div>\n";
                break;

            case 'alert':
                $alertType  = $content['type']  ?? 'info';
                $alertTitle = htmlspecialchars($content['title'] ?? 'توجه');
                $alertText  = htmlspecialchars($content['text']  ?? '');
                $alertCfg   = [
                    'info'    => ['bg'=>'#eff6ff','border'=>'#3b82f6','text'=>'#1d4ed8','icon'=>'fa-solid fa-circle-info'],
                    'success' => ['bg'=>'#f0fdf4','border'=>'#22c55e','text'=>'#15803d','icon'=>'fa-solid fa-circle-check'],
                    'warning' => ['bg'=>'#fffbeb','border'=>'#f59e0b','text'=>'#b45309','icon'=>'fa-solid fa-triangle-exclamation'],
                    'danger'  => ['bg'=>'#fef2f2','border'=>'#ef4444','text'=>'#b91c1c','icon'=>'fa-solid fa-circle-xmark'],
                ];
                $cfg = $alertCfg[$alertType] ?? $alertCfg['info'];
                $dismissBtn = !empty($content['dismissible'])
                    ? "<button onclick=\"this.closest('.pb-alert').remove()\" style=\"margin-right:auto;background:none;border:none;cursor:pointer;color:{$cfg['text']};font-size:18px;line-height:1;padding:0\">&times;</button>"
                    : '';
                $html .= "<div class=\"pb-alert\" style=\"background:{$cfg['bg']};border-right:4px solid {$cfg['border']};border-radius:6px;padding:12px 16px;display:flex;gap:10px;align-items:flex-start\">"
                       . "<i class=\"{$cfg['icon']}\" style=\"color:{$cfg['border']};font-size:16px;margin-top:2px\"></i>"
                       . "<div style=\"flex:1\"><div style=\"font-weight:700;color:{$cfg['text']};font-size:14px\">{$alertTitle}</div>"
                       . "<div style=\"color:{$cfg['text']};font-size:13px;margin-top:4px;opacity:.85\">{$alertText}</div></div>"
                       . $dismissBtn . "</div>\n";
                break;

            case 'star-rating':
                $rating   = (float)($content['rating']   ?? 4);
                $maxStars = (int)($content['maxStars']   ?? 5);
                $color    = htmlspecialchars($content['color']    ?? '#f59e0b');
                $size     = (int)($content['size']    ?? 24);
                $align    = htmlspecialchars($content['align']    ?? 'right');
                $label    = htmlspecialchars($content['label']    ?? '');
                $labelPos = $content['labelPos'] ?? 'right';
                $stars = '';
                for ($i = 0; $i < $maxStars; $i++) {
                    $cls = $i < $rating ? 'fa-solid fa-star' : 'fa-regular fa-star';
                    $clr = $i < $rating ? $color : '#d1d5db';
                    $stars .= "<i class=\"{$cls}\" style=\"color:{$clr};font-size:{$size}px\"></i>";
                }
                $justify = $align === 'left' ? 'flex-start' : ($align === 'right' ? 'flex-end' : 'center');
                $labelHtml = $label ? "<span style=\"font-size:13px;color:#6b7280\">{$label}</span>" : '';
                $inner = ($labelPos === 'left' && $label ? $labelHtml : '') . $stars . ($labelPos !== 'left' && $label ? $labelHtml : '');
                $html .= "<div style=\"display:flex;align-items:center;gap:8px;justify-content:{$justify};padding:8px\">{$inner}</div>\n";
                break;

            case 'counter':
                $number   = (int)($content['number']   ?? 0);
                $prefix   = htmlspecialchars($content['prefix']   ?? '');
                $suffix   = htmlspecialchars($content['suffix']   ?? '');
                $title    = htmlspecialchars($content['title']    ?? '');
                $color    = htmlspecialchars($content['color']    ?? '#6366f1');
                $tColor   = htmlspecialchars($content['titleColor'] ?? '#374151');
                $fSize    = (int)($content['fontSize'] ?? 48);
                $tfSize   = (int)($content['titleFontSize'] ?? 16);
                $align    = htmlspecialchars($content['align']    ?? 'center');
                $duration = (int)($content['duration'] ?? 2000);
                $counterId = 'counter_' . substr(str_replace([' ','.'], '_', $id), 0, 20);
                $html .= "<div style=\"text-align:{$align};padding:12px\">"
                       . "<div id=\"{$counterId}\" data-target=\"{$number}\" data-duration=\"{$duration}\""
                       . " style=\"font-size:{$fSize}px;font-weight:700;color:{$color}\">{$prefix}{$number}{$suffix}</div>"
                       . ($title ? "<div style=\"font-size:{$tfSize}px;color:{$tColor};margin-top:6px\">{$title}</div>" : '')
                       . "</div>\n";
                break;

            case 'audio':
                $src      = $content['src']      ?? '';
                $controls = ($content['controls']  ?? true) !== false;
                $autoplay = !empty($content['autoplay']);
                $loop     = !empty($content['loop']);
                $width    = htmlspecialchars($content['width'] ?? '100%');
                if ($src) {
                    $attrs  = $controls ? ' controls' : '';
                    $attrs .= $autoplay ? ' autoplay' : '';
                    $attrs .= $loop    ? ' loop' : '';
                    $html  .= "<div style=\"padding:8px\"><audio{$attrs} style=\"width:{$width}\">"
                           .  '<source src="' . htmlspecialchars($src) . '">'
                           .  "</audio></div>\n";
                }
                break;

            case 'menu-anchor':
                $anchorId = htmlspecialchars($content['anchorId'] ?? $id);
                $html .= "<div id=\"{$anchorId}\" style=\"position:absolute;top:-80px\"></div>\n";
                break;

            case 'image-box':
                $src      = $content['src']       ?? '';
                $alt      = htmlspecialchars($content['alt']       ?? '');
                $title    = htmlspecialchars($content['title']     ?? '');
                $text     = htmlspecialchars($content['text']      ?? '');
                $tag      = in_array($content['titleTag'] ?? 'h3', ['h1','h2','h3','h4','h5','h6']) ? ($content['titleTag'] ?? 'h3') : 'h3';
                $imgWidth = htmlspecialchars($content['imgWidth']  ?? '100%');
                $imgPos   = $content['imgPos'] ?? 'top';
                $align    = htmlspecialchars($content['align']     ?? 'center');
                $tColor   = htmlspecialchars($content['titleColor'] ?? '#1e293b');
                $txColor  = htmlspecialchars($content['textColor']  ?? '#6b7280');
                $tSize    = (int)($content['titleSize'] ?? 20);
                $txSize   = (int)($content['textSize']  ?? 14);
                $link     = $content['link'] ?? '';
                $lTarget  = htmlspecialchars($content['linkTarget'] ?? '_self');
                $imgTag   = $src ? "<img src=\"" . htmlspecialchars($src) . "\" alt=\"{$alt}\" style=\"max-width:{$imgWidth};border-radius:6px;display:block\">" : '';
                $textContent = "<{$tag} style=\"font-size:{$tSize}px;font-weight:700;color:{$tColor};margin:0 0 8px\">{$title}</{$tag}>"
                             . "<p style=\"font-size:{$txSize}px;color:{$txColor};margin:0\">{$text}</p>";
                if (in_array($imgPos, ['left', 'right'], true) && $imgTag) {
                    $flexDir = $imgPos === 'right' ? 'row-reverse' : 'row';
                    $inner = "<div style=\"display:flex;gap:14px;align-items:center;flex-direction:{$flexDir}\">"
                           . "<div style=\"flex-shrink:0\">{$imgTag}</div>"
                           . "<div>{$textContent}</div>"
                           . "</div>";
                } else {
                    $imgStyle = $imgTag ? str_replace('display:block', 'display:block;margin-left:auto;margin-right:auto;margin-bottom:10px', $imgTag) : '';
                    $inner = $imgStyle . $textContent;
                }
                if ($link) $inner = '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\" style=\"text-decoration:none\">{$inner}</a>";
                $html .= "<div style=\"text-align:{$align};padding:12px\">{$inner}</div>\n";
                break;

            case 'icon-box':
                $icon      = htmlspecialchars($content['icon']      ?? 'fa-solid fa-rocket');
                $iconColor = htmlspecialchars($content['iconColor'] ?? '#6366f1');
                $iconSize  = (int)($content['iconSize'] ?? 40);
                $iconBg    = htmlspecialchars($content['iconBg']    ?? '');
                $iconBgR   = (int)($content['iconBgRadius'] ?? 50);
                $title     = htmlspecialchars($content['title']     ?? '');
                $text      = htmlspecialchars($content['text']      ?? '');
                $tag       = in_array($content['titleTag'] ?? 'h3', ['h1','h2','h3','h4','h5','h6']) ? ($content['titleTag'] ?? 'h3') : 'h3';
                $tColor    = htmlspecialchars($content['titleColor'] ?? '#1e293b');
                $txColor   = htmlspecialchars($content['textColor']  ?? '#6b7280');
                $tSize     = (int)($content['titleSize'] ?? 20);
                $txSize    = (int)($content['textSize']  ?? 14);
                $align     = htmlspecialchars($content['align']     ?? 'center');
                $link      = $content['link'] ?? '';
                $lTarget   = htmlspecialchars($content['linkTarget'] ?? '_self');
                $iconStyle = "font-size:{$iconSize}px;color:{$iconColor}";
                if ($iconBg) $iconStyle .= ";background:{$iconBg};padding:12px;border-radius:{$iconBgR}%";
                $inner = "<div style=\"margin-bottom:12px\"><i class=\"{$icon}\" style=\"{$iconStyle}\"></i></div>"
                       . "<{$tag} style=\"font-size:{$tSize}px;font-weight:700;color:{$tColor};margin:0 0 8px\">{$title}</{$tag}>"
                       . "<p style=\"font-size:{$txSize}px;color:{$txColor};margin:0\">{$text}</p>";
                if ($link) $inner = '<a href="' . htmlspecialchars($link) . "\" target=\"{$lTarget}\" style=\"text-decoration:none\">{$inner}</a>";
                $html .= "<div style=\"text-align:{$align};padding:12px\">{$inner}</div>\n";
                break;

            case 'icon-list':
                $items    = $content['items']    ?? [];
                $iconSize = (int)($content['iconSize'] ?? 16);
                $textSize = (int)($content['textSize'] ?? 14);
                $txColor  = htmlspecialchars($content['textColor']  ?? '#374151');
                $spacing  = (int)($content['spacing'] ?? 10);
                $divider  = !empty($content['divider']);
                $divClr   = htmlspecialchars($content['dividerColor'] ?? '#e5e7eb');
                $rows = '';
                foreach ($items as $idx => $item) {
                    $iIcon  = htmlspecialchars($item['icon']  ?? 'fa-solid fa-check');
                    $iColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $iText  = htmlspecialchars($item['text']  ?? '');
                    $border = ($divider && $idx < count($items) - 1) ? ";border-bottom:1px solid {$divClr}" : '';
                    $rows .= "<div style=\"display:flex;align-items:center;gap:8px;padding:{$spacing}px 0{$border}\">"
                           . "<i class=\"{$iIcon}\" style=\"color:{$iColor};font-size:{$iconSize}px;min-width:{$iconSize}px\"></i>"
                           . "<span style=\"font-size:{$textSize}px;color:{$txColor}\">{$iText}</span>"
                           . "</div>";
                }
                $html .= "<div style=\"padding:8px\">{$rows}</div>\n";
                break;

            case 'progress-bar':
                $items     = $content['items']      ?? [];
                $height    = (int)($content['height']    ?? 12);
                $radius    = (int)($content['borderRadius'] ?? 6);
                $bgColor   = htmlspecialchars($content['bgColor']    ?? '#e5e7eb');
                $labelClr  = htmlspecialchars($content['labelColor'] ?? '#374151');
                $labelSize = (int)($content['labelSize'] ?? 13);
                $showPct   = ($content['showPercent'] ?? true) !== false;
                $bars = '';
                foreach ($items as $item) {
                    $label    = htmlspecialchars($item['label'] ?? '');
                    $value    = min(100, max(0, (int)($item['value'] ?? 0)));
                    $barColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $pctHtml  = $showPct ? "<span style=\"font-size:{$labelSize}px;color:{$barColor};font-weight:600\">{$value}%</span>" : '';
                    $bars .= "<div style=\"margin-bottom:12px\">"
                           . "<div style=\"display:flex;justify-content:space-between;margin-bottom:5px\">"
                           . "<span style=\"font-size:{$labelSize}px;color:{$labelClr};font-weight:600\">{$label}</span>{$pctHtml}</div>"
                           . "<div style=\"background:{$bgColor};border-radius:{$radius}px;height:{$height}px;overflow:hidden\">"
                           . "<div style=\"width:{$value}%;height:100%;background:{$barColor};border-radius:{$radius}px\"></div>"
                           . "</div></div>";
                }
                $html .= "<div style=\"padding:8px\">{$bars}</div>\n";
                break;

            case 'testimonial':
                $tText    = htmlspecialchars($content['text']        ?? '');
                $tName    = htmlspecialchars($content['name']        ?? '');
                $tRole    = htmlspecialchars($content['role']        ?? '');
                $tAvatar  = htmlspecialchars($content['avatar']      ?? '');
                $tRating  = (int)($content['rating']   ?? 5);
                $showR    = ($content['showRating'] ?? true) !== false;
                $tAlign   = htmlspecialchars($content['align']       ?? 'center');
                $tBg      = htmlspecialchars($content['bgColor']     ?? '#f8fafc');
                $tBorder  = htmlspecialchars($content['borderColor'] ?? '#e2e8f0');
                $tTxtClr  = htmlspecialchars($content['textColor']   ?? '#374151');
                $tNameClr = htmlspecialchars($content['nameColor']   ?? '#1e293b');
                $tRoleClr = htmlspecialchars($content['roleColor']   ?? '#6b7280');
                $starsHtml = '';
                if ($showR) {
                    for ($i = 0; $i < 5; $i++) {
                        $cls = $i < $tRating ? 'fa-solid fa-star' : 'fa-regular fa-star';
                        $clr = $i < $tRating ? '#f59e0b' : '#d1d5db';
                        $starsHtml .= "<i class=\"{$cls}\" style=\"color:{$clr};font-size:14px\"></i>";
                    }
                    $starsHtml = "<div style=\"margin-bottom:10px\">{$starsHtml}</div>";
                }
                $avatarHtml = $tAvatar
                    ? "<div style=\"margin-bottom:10px\"><img src=\"{$tAvatar}\" alt=\"{$tName}\" style=\"width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb\"></div>"
                    : '';
                $html .= "<div style=\"background:{$tBg};border:1px solid {$tBorder};border-radius:10px;padding:20px;text-align:{$tAlign}\">"
                       . "<div style=\"font-size:32px;color:#94a3b8;margin-bottom:8px\">&#8220;</div>"
                       . "<p style=\"color:{$tTxtClr};font-size:15px;line-height:1.7;margin:0 0 12px\">{$tText}</p>"
                       . $starsHtml
                       . $avatarHtml
                       . "<div style=\"font-weight:700;color:{$tNameClr};font-size:14px\">{$tName}</div>"
                       . "<div style=\"color:{$tRoleClr};font-size:12px;margin-top:3px\">{$tRole}</div>"
                       . "</div>\n";
                break;

            case 'social-icons':
                $items    = $content['items']  ?? [];
                $size     = (int)($content['size']    ?? 36);
                $spacing  = (int)($content['spacing'] ?? 8);
                $style    = $content['style']  ?? 'filled';
                $align    = $content['align']  ?? 'center';
                $radius   = (int)($content['borderRadius'] ?? 8);
                $justify  = $align === 'left' ? 'flex-start' : ($align === 'right' ? 'flex-end' : 'center');
                $iconMap  = ['instagram'=>'fa-brands fa-instagram','telegram'=>'fa-brands fa-telegram','whatsapp'=>'fa-brands fa-whatsapp','twitter'=>'fa-brands fa-x-twitter','facebook'=>'fa-brands fa-facebook-f','linkedin'=>'fa-brands fa-linkedin-in','youtube'=>'fa-brands fa-youtube','github'=>'fa-brands fa-github'];
                $icons = '';
                foreach ($items as $item) {
                    $platform  = $item['platform'] ?? 'instagram';
                    $url       = htmlspecialchars($item['url']   ?? '#');
                    $itemColor = htmlspecialchars($item['color'] ?? '#6366f1');
                    $faIcon    = $iconMap[$platform] ?? 'fa-brands fa-instagram';
                    if ($style === 'filled') {
                        $bgStyle  = "background:{$itemColor}";
                        $borderSt = ';border:none';
                        $textClr  = '#fff';
                    } elseif ($style === 'outline') {
                        $bgStyle  = 'background:transparent';
                        $borderSt = ";border:2px solid {$itemColor}";
                        $textClr  = $itemColor;
                    } else {
                        // minimal — icon only
                        $bgStyle  = 'background:transparent';
                        $borderSt = ';border:none';
                        $textClr  = $itemColor;
                    }
                    // 🐛 دسترس‌پذیری (۲۰۲۶-۱۱-۱۵): این پیوندها فقط یک <i> آیکون داشتند،
                    // بدون متن و بدون aria-label ⇒ صفحه‌خوان فقط «پیوند» می‌گفت. اسکن ۵
                    // صفحه‌ی سایت زنده روی هر پنج صفحه همین ۷ پیوند را گزارش کرد (قاعده‌ی
                    // link-name، شدت «serious»؛ امتیاز Accessibility سایت ۸۸ بود).
                    // نام از منبع واحد App\Support\SocialLabels می‌آید. aria-hidden روی
                    // خودِ آیکون تا صفحه‌خوان نام را دوبار نخواند. صفر تغییر بصری.
                    $aria = \App\Support\SocialLabels::for($platform);
                    $icons .= "<a href=\"{$url}\" aria-label=\"" . htmlspecialchars($aria) . "\" style=\"display:inline-flex;align-items:center;justify-content:center;width:{$size}px;height:{$size}px;{$bgStyle}{$borderSt};border-radius:{$radius}px;color:{$textClr};text-decoration:none\">"
                            . "<i class=\"{$faIcon}\" aria-hidden=\"true\" style=\"font-size:" . (int)round($size * .45) . "px\"></i></a>";
                }
                $html .= "<div style=\"display:flex;gap:{$spacing}px;flex-wrap:wrap;justify-content:{$justify};padding:8px\">{$icons}</div>\n";
                break;

            case 'google-map':
                // ادامه ۱۴۱ — بازسازی کامل: بدون API key، فقط آدرس متنی + زوم،
                // با همون تکنیک رایگان/بدون‌کلید maps.google.com/maps?q=...
                // &z=...&output=embed. embedUrl/lat/lng قدیمی حذف شدن (هیچ‌جای
                // UI ازشون استفاده نمی‌کرد، هیچ ویجت واقعی هم توی دیتابیس
                // نداشت). ارتفاع الان {value,unit} ریسپانسیوـه، نه یک عدد ساده.
                $address = $content['address'] ?? '';
                $zoom    = (int)($content['zoom'] ?? 14);
                $rawH    = $content['height'] ?? null;
                if (is_array($rawH)) {
                    $hVal = $rawH['value'] ?? '';
                    $hUnit = $rawH['unit'] ?? '';
                    $height = ($hVal === '' || $hVal === null) ? '400px' : $hVal . ($hUnit !== '' ? $hUnit : 'px');
                } else {
                    $height = is_numeric($rawH) ? $rawH . 'px' : '400px';
                }
                if ($address !== '') {
                    // آدرس فقط برای query string واقعاً url-encode می‌شه — نه
                    // htmlspecialchars، چون این‌جا وارد متن HTML نمی‌شه، وارد
                    // یک attribute src می‌شه که خودِ htmlspecialchars روی کل
                    // نتیجه‌ی نهایی (بعد از encode) دوباره اعمال می‌شه تا هم
                    // امنیت HTML هم صحت URL حفظ بشه.
                    $src = 'https://maps.google.com/maps?q=' . urlencode($address) . '&z=' . $zoom . '&output=embed';
                    $html .= "<div style=\"overflow:hidden;border-radius:8px;height:{$height}\">"
                           . "<iframe src=\"" . htmlspecialchars($src) . "\" width=\"100%\" height=\"100%\" style=\"border:0\" loading=\"lazy\"></iframe>"
                           . "</div>\n";
                } else {
                    $html .= "<div style=\"background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;height:{$height};display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:12px\">مکان تنظیم نشده</div>\n";
                }
                break;

            case 'gallery':
                // ادامه ۱۴۴ — بر اساس ویجت واقعی Gallery خودِ المنتور (Pro):
                // «مفرد» یک لیست تخت؛ «چندگانه» چند زیرگالریِ نام‌دار +
                // نوار فیلتر واقعی (کلیک‌پذیر، pbGalleryFilter در
                // render.blade.php) که تصاویر گروه انتخاب‌شده رو نشون
                // می‌ده. لینک/لایت‌باکس/زیرنویس عیناً همون قرارداد ویجت
                // «تصویر» (ادامه ۷۹/۸۰) — زیرنویس با pbImageCaptionText()ی
                // موجود reuse شد (چون اینجا هم فقط سراسری «هیچ/پیوست»‌ه).
                $galleryType = $content['galleryType'] ?? 'single';
                $groups = [];
                if ($galleryType === 'multiple') {
                    foreach (($content['groups'] ?? []) as $gi => $g) {
                        $groups[] = ['key' => 'g' . $gi, 'title' => $g['title'] ?? '', 'images' => $g['images'] ?? []];
                    }
                } else {
                    $groups[] = ['key' => 'all', 'title' => '', 'images' => $content['images'] ?? []];
                }
                $cols = (int)($content['columns'] ?? 4);
                $gGap = (int)($content['gap'] ?? 10);
                $ratioMap = ['1:1'=>'1/1','4:3'=>'4/3','3:2'=>'3/2','16:9'=>'16/9','9:16'=>'9/16','3:4'=>'3/4','2:3'=>'2/3'];
                $ratio = $ratioMap[$content['imageRatio'] ?? '1:1'] ?? '1/1';
                $link = $content['link'] ?? 'none';
                $lightboxOn = (bool)($content['lightbox'] ?? true);
                $captionSource = $content['captionSource'] ?? 'none';

                $totalImages = array_sum(array_map(fn($g) => count($g['images']), $groups));
                if ($totalImages === 0) {
                    $html .= "<div style=\"background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:32px;text-align:center;color:#94a3b8;font-size:12px\">گالری خالی است</div>\n";
                    break;
                }

                $filterBarHtml = '';
                if ($galleryType === 'multiple' && count($groups) > 1) {
                    $btns = '<button type="button" class="pb-gallery-filter-active" onclick="pbGalleryFilter(this,\'all\')" style="padding:4px 14px;border-radius:16px;border:0;background:#1967d2;color:#fff;font-size:12px;cursor:pointer">همه</button>';
                    foreach ($groups as $g) {
                        $btns .= '<button type="button" onclick="pbGalleryFilter(this,\'' . htmlspecialchars($g['key']) . '\')" style="padding:4px 14px;border-radius:16px;border:0;background:#f1f5f9;color:#374151;font-size:12px;cursor:pointer">' . htmlspecialchars($g['title']) . '</button>';
                    }
                    $filterBarHtml = "<div data-pb-gallery-filters style=\"display:flex;gap:8px;margin-bottom:{$gGap}px;flex-wrap:wrap\">{$btns}</div>";
                }

                $cells = '';
                foreach ($groups as $g) {
                    foreach ($g['images'] as $img) {
                        $imgSrc = $img['src'] ?? '';
                        if ($imgSrc === '') continue;
                        $imgAlt = htmlspecialchars($img['alt'] ?? '');
                        $inner = '<img src="' . htmlspecialchars($imgSrc) . "\" alt=\"{$imgAlt}\" style=\"width:100%;height:100%;object-fit:cover;display:block\">";
                        if ($link === 'file') {
                            $anchorAttrs = $lightboxOn ? ' data-pb-lightbox="1"' : '';
                            $inner = '<a href="' . htmlspecialchars($imgSrc) . "\"{$anchorAttrs}>{$inner}</a>";
                        }
                        $caption = pbImageCaptionText(['src' => $imgSrc, 'captionSource' => $captionSource]);
                        $cells .= "<div data-pb-gallery-item data-pb-gallery-group=\"" . htmlspecialchars($g['key']) . "\"><div style=\"aspect-ratio:{$ratio};overflow:hidden;border-radius:6px;background:#e5e7eb\">{$inner}</div>{$caption}</div>";
                    }
                }
                $html .= $filterBarHtml . "<div style=\"display:grid;grid-template-columns:repeat({$cols},1fr);gap:{$gGap}px\">{$cells}</div>\n";
                break;

            case 'tabs':
                $items      = $content['items']       ?? [];
                $activeIdx  = (int)($content['activeTab']     ?? 0);
                $tabBg      = htmlspecialchars($content['tabBg']       ?? '#f1f5f9');
                $activeTabBg  = htmlspecialchars($content['activeTabBg']  ?? '#6366f1');
                $activeTabClr = htmlspecialchars($content['activeTabColor'] ?? '#ffffff');
                $tabColor   = htmlspecialchars($content['tabColor']    ?? '#374151');
                $contentBg  = htmlspecialchars($content['contentBg']   ?? '#ffffff');
                $radius     = (int)($content['borderRadius'] ?? 8);
                $tabUid     = 'tabs_' . substr($id, 0, 12);
                $tabBtns = $tabContents = '';
                foreach ($items as $i => $item) {
                    $lbl     = htmlspecialchars($item['label']   ?? "تب " . ($i + 1));
                    $cnt     = $item['content'] ?? '';
                    $isActive = $i === $activeIdx;
                    $tabBtns .= "<button onclick=\"pbSwitchTab('{$tabUid}', {$i}, this)\" data-tab=\"{$i}\""
                              . " data-active-bg=\"{$activeTabBg}\" data-inactive-bg=\"{$tabBg}\""
                              . " data-active-color=\"{$activeTabClr}\" data-inactive-color=\"{$tabColor}\""
                              . " data-active-weight=\"700\" data-inactive-weight=\"500\""
                              . " style=\"padding:8px 16px;cursor:pointer;border:none;background:".($isActive?$activeTabBg:$tabBg).";color:".($isActive?$activeTabClr:$tabColor).";border-radius:{$radius}px {$radius}px 0 0;font-size:13px;font-weight:".($isActive?700:500)."\">"
                              . $lbl . "</button>";
                    $tabContents .= "<div id=\"{$tabUid}_content_{$i}\" style=\"display:".($isActive?'block':'none').";padding:14px;font-size:14px;color:#374151\">{$cnt}</div>";
                }
                $html .= "<div style=\"font-family:inherit\">"
                       . "<div style=\"display:flex;gap:4px;flex-wrap:wrap\">{$tabBtns}</div>"
                       . "<div style=\"background:{$contentBg};border:1px solid {$activeTabBg};border-radius:0 {$radius}px {$radius}px {$radius}px;overflow:hidden\">{$tabContents}</div>"
                       . "</div>\n";
                break;

            case 'accordion':
                $items     = $content['items']     ?? [];
                $openFirst = ($content['openFirst'] ?? true) !== false;
                $iconOpen  = htmlspecialchars($content['iconOpen']   ?? 'fa-solid fa-minus');
                $iconClose = htmlspecialchars($content['iconClosed'] ?? 'fa-solid fa-plus');
                $hBg       = htmlspecialchars($content['headerBg']   ?? '#f8fafc');
                $hColor    = htmlspecialchars($content['headerColor'] ?? '#1e293b');
                $cBg       = htmlspecialchars($content['contentBg']  ?? '#ffffff');
                $cColor    = htmlspecialchars($content['contentColor'] ?? '#374151');
                $bColor    = htmlspecialchars($content['borderColor'] ?? '#e5e7eb');
                $radius    = (int)($content['borderRadius'] ?? 8);
                $accUid    = 'acc_' . substr($id, 0, 12);
                $rows = '';
                foreach ($items as $idx => $item) {
                    $isOpen   = $idx === 0 && $openFirst;
                    $title    = htmlspecialchars($item['title']   ?? '');
                    $cnt      = $item['content'] ?? '';
                    $rows .= "<div style=\"border-bottom:1px solid {$bColor}\">"
                           . "<div onclick=\"pbToggleAcc('{$accUid}_{$idx}',this)\" style=\"background:{$hBg};padding:12px 16px;font-size:14px;font-weight:600;color:{$hColor};cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none\">"
                           . "<span>{$title}</span>"
                           . "<i class=\"" . ($isOpen ? $iconOpen : $iconClose) . "\" style=\"font-size:12px;color:#6b7280\" data-icon-open=\"{$iconOpen}\" data-icon-close=\"{$iconClose}\"></i>"
                           . "</div>"
                           . "<div id=\"{$accUid}_{$idx}\" style=\"background:{$cBg};display:" . ($isOpen ? 'block' : 'none') . ";padding:12px 16px;font-size:13px;color:{$cColor}\">{$cnt}</div>"
                           . "</div>";
                }
                $html .= "<div style=\"border:1px solid {$bColor};border-radius:{$radius}px;overflow:hidden\">{$rows}</div>\n";
                break;

            case 'countdown':
                $targetDate = $content['targetDate'] ?? '';
                $targetTime = $content['targetTime'] ?? '23:59';
                $title      = htmlspecialchars($content['title']    ?? '');
                $bgColor    = htmlspecialchars($content['bgColor']  ?? '#6366f1');
                $textColor  = htmlspecialchars($content['textColor'] ?? '#ffffff');
                $labelColor = htmlspecialchars($content['labelColor'] ?? 'rgba(255,255,255,0.8)');
                $digitSize  = (int)($content['digitSize']  ?? 42);
                $labelSize  = (int)($content['labelSize']  ?? 12);
                $gap        = (int)($content['gap']        ?? 12);
                $radius     = (int)($content['borderRadius'] ?? 12);
                $cdUid      = 'cd_' . substr($id, 0, 12);
                $targetISO  = $targetDate ? $targetDate . 'T' . $targetTime . ':00' : '';
                $labels     = ['days'=>'روز','hours'=>'ساعت','minutes'=>'دقیقه','seconds'=>'ثانیه'];
                $blocks = '';
                foreach ($labels as $key => $lbl) {
                    $blocks .= "<div id=\"{$cdUid}_{$key}\" style=\"background:{$bgColor};color:{$textColor};border-radius:{$radius}px;padding:12px 16px;text-align:center;min-width:70px\">"
                             . "<div class=\"cd-digit\" style=\"font-size:{$digitSize}px;font-weight:700;line-height:1\">00</div>"
                             . "<div style=\"font-size:{$labelSize}px;color:{$labelColor};margin-top:4px\">{$lbl}</div>"
                             . "</div>";
                }
                $html .= ($title ? "<div style=\"text-align:center;font-size:16px;font-weight:600;margin-bottom:12px;color:#374151\">{$title}</div>" : '')
                       . "<div id=\"{$cdUid}\" data-target=\"{$targetISO}\" style=\"display:flex;gap:{$gap}px;justify-content:center;flex-wrap:wrap\">{$blocks}</div>\n";
                break;

            case 'image-gallery':
                $images  = $content['images']       ?? [];
                $columns = (int)($content['columns'] ?? 3);
                $gap     = (int)($content['gap']     ?? 12);
                $radius  = (int)($content['borderRadius'] ?? 8);
                $imgH    = (int)($content['imgHeight'] ?? 200);
                $lightbox = ($content['lightbox'] ?? true) !== false;
                if (empty($images)) break;
                $items = '';
                foreach ($images as $img) {
                    $src = htmlspecialchars($img['src'] ?? $img ?? '');
                    $alt = htmlspecialchars($img['alt'] ?? '');
                    if (!$src) continue;
                    $wrap = $lightbox ? "<a href=\"{$src}\" data-lightbox=\"gallery_{$id}\" data-title=\"{$alt}\">" : '';
                    $wrapEnd = $lightbox ? '</a>' : '';
                    $items .= "<div style=\"overflow:hidden;border-radius:{$radius}px;height:{$imgH}px\">"
                            . $wrap
                            . "<img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" style=\"width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s\">"
                            . $wrapEnd . "</div>";
                }
                $html .= "<div style=\"display:grid;grid-template-columns:repeat({$columns},1fr);gap:{$gap}px\">{$items}</div>\n";
                break;

            case 'image-carousel':
                // بازطراحی کامل ۲۰۲۶-۰۹-۱۹ — نسخه‌ی قبلی یک اسلایدشوی تک‌عکسیِ
                // crossfade بود (نه کاروسل واقعی)؛ این نسخه یک ترک واقعیِ
                // چندعکسی با جابجایی px محاسبه‌شده در JS (`pbImgCar*` در
                // render.blade.php) و چرخش نامحدودِ بی‌درز با کلون‌های سرور-ساخته
                // (دقیقاً همون تکنیک اثبات‌شده‌ی موتور «چرخ‌وفلک حلقه»، ساده‌شده
                // و مستقل‌شده مخصوص این ویجت).
                $carImgsRaw  = array_values(array_filter($content['images'] ?? [], fn ($ci) => trim($ci['src'] ?? (is_string($ci) ? $ci : '')) !== ''));
                $carCount    = count($carImgsRaw);
                if ($carCount === 0) break;
                $carSpv      = max(1, min($carCount, (int)($content['slidesPerView'] ?? 3)));
                $carGap      = max(0, (int)($content['gap'] ?? 16));
                $carHeight   = (int)($content['height']       ?? 220);
                $carRadius   = (int)($content['borderRadius'] ?? 8);
                $carFit      = in_array($content['objectFit'] ?? 'cover', ['cover','contain','fill']) ? ($content['objectFit'] ?? 'cover') : 'cover';
                $carAutoplay = ($content['autoplay'] ?? true) !== false;
                $carSpeed    = max(500, (int)($content['autoplaySpeed'] ?? 3000));
                $carPauseHov = ($content['pauseOnHover'] ?? true) !== false;
                $carInfinite = ($content['infinite'] ?? true) !== false && $carCount > $carSpv;
                $carArrows   = ($content['showArrows'] ?? true) !== false;
                $carDots     = ($content['showDots']   ?? true) !== false;
                $carUid      = 'imgcar_' . substr($id, 0, 12);

                $renderSlide = function ($ci) use ($carFit, $carRadius, $carHeight) {
                    $raw = $ci['src'] ?? (is_string($ci) ? $ci : '');
                    $src = htmlspecialchars($raw);
                    $alt = htmlspecialchars($ci['alt'] ?? '');
                    // بدون loading="lazy" — چون کاروسل معمولاً یک المان
                    // بصریِ اصلیه که کاربر عمداً بهش رسیده، نه محتوای
                    // پایینِ صفحه‌ی قابل‌تأخیر؛ المنتور اصلی هم پیش‌فرض
                    // تصاویر کاروسل رو eager لود می‌کنه.
                    //
                    // 🐛 ۲۰۲۶-۱۱-۱۶: ابعاد صریح و srcset این‌جا جا افتاده بود ⇒ هر اسلاید
                    // کاروسل بدون width/height و بدون WebP بود (خزش: ۲۵ ارجاع روی ۴ صفحه،
                    // آخرین دسته‌ی تصاویر بدون ابعادِ سایت). عمداً `dimensions()` و نه
                    // `for()`: تصمیم بالا (بدون lazy) حفظ می‌شود و `fetchpriority` هم روی
                    // چند اسلاید — از جمله کلون‌های حلقه — بی‌معنی است.
                    // صفر تغییر بصری: `height`/`object-fit` در CSS همان بالا تعیین می‌شوند.
                    $resp = pbImageSizeAttrs($raw);

                    return "<div class=\"pb-image-carousel-slide\" style=\"flex-shrink:0\">"
                         . "<img src=\"{$src}\" alt=\"{$alt}\"{$resp}"
                         . " style=\"width:100%;height:{$carHeight}px;object-fit:{$carFit};display:block;border-radius:{$carRadius}px\">"
                         . "</div>";
                };

                $leadingClones = $carInfinite ? $carSpv : 0;
                $orderedImgs = $carInfinite
                    ? array_merge(array_slice($carImgsRaw, -$carSpv), $carImgsRaw, array_slice($carImgsRaw, 0, $carSpv))
                    : $carImgsRaw;
                $slides = implode('', array_map($renderSlide, $orderedImgs));

                $arrowBtnStyle = 'position:absolute;top:50%;transform:translateY(-50%);background:rgba(0,0,0,.45);color:#fff;border:none;border-radius:50%;width:36px;height:36px;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;z-index:2';
                $arrowsHtml = '';
                if ($carArrows) {
                    $arrowsHtml = "<button type=\"button\" onclick=\"pbImgCarPrev('{$carUid}')\" style=\"{$arrowBtnStyle};right:10px\"><i class='fa-solid fa-chevron-right'></i></button>"
                               . "<button type=\"button\" onclick=\"pbImgCarNext('{$carUid}')\" style=\"{$arrowBtnStyle};left:10px\"><i class='fa-solid fa-chevron-left'></i></button>";
                }
                $dotsHtml = '';
                if ($carDots) {
                    $dotItems = '';
                    for ($di = 0; $di < $carCount; $di++) {
                        $bg = $di === 0 ? '#fff' : 'rgba(255,255,255,.5)';
                        $dotItems .= "<button type=\"button\" onclick=\"pbImgCarGoDot('{$carUid}',{$di})\" class=\"pb-image-carousel-dot\" style=\"width:9px;height:9px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;background:{$bg}\"></button>";
                    }
                    $dotsHtml = "<div class=\"pb-image-carousel-dots\" style=\"position:absolute;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px;z-index:2\">{$dotItems}</div>";
                }

                $html .= "<div id=\"{$carUid}\" class=\"pb-image-carousel\""
                       . " data-spv=\"{$carSpv}\" data-gap=\"{$carGap}\" data-real-count=\"{$carCount}\" data-leading-clones=\"{$leadingClones}\""
                       . " data-infinite=\"" . ($carInfinite?'1':'0') . "\" data-current=\"{$leadingClones}\""
                       . " data-autoplay=\"" . ($carAutoplay?'1':'0') . "\" data-autoplay-speed=\"{$carSpeed}\" data-pause-hover=\"" . ($carPauseHov?'1':'0') . "\""
                       . " style=\"position:relative\">"
                       . "<div class=\"pb-image-carousel-viewport\" style=\"overflow:hidden\">"
                       . "<div class=\"pb-image-carousel-track\" style=\"display:flex;direction:ltr;gap:{$carGap}px\">{$slides}</div>"
                       . "</div>"
                       . $arrowsHtml . $dotsHtml
                       . "</div>\n";
                break;

            case 'slides':
                // «اسلاید» — معادل ویجت Slides المنتور: اسلایدر تمام‌عرض/تمام‌صفحه
                // با پس‌زمینه (عکس/ویدیو/رنگ) + روکش + محتوای متنی+دکمه به‌ازای
                // هر اسلاید. حالت لغزشی عیناً همون تکنیک اثبات‌شده و رفع‌باگ‌شده‌ی
                // «کاروسل تصویر» (ترک + direction:ltr + کلون‌سازی سرور برای چرخش
                // بی‌درز) رو با spv=1 دوباره استفاده می‌کنه؛ حالت محو‌شونده چون
                // فقط یک اسلاید در هر لحظه دیده می‌شه، به کلون‌سازی نیازی نداره.
                $slItems = $content['slides'] ?? [];
                $slCount = count($slItems);
                if ($slCount === 0) break;
                // ارتفاع حالا یک فیلد ریسپانسیوِ استاندارد {value,unit} است (مثل
                // layout.width/minHeight کانتینر) — فقط مقدار دسکتاپ رو می‌خونیم؛
                // نسخه‌های تبلت/موبایل (`height_tablet`/`height_mobile`) فقط توی
                // ویرایشگر ذخیره/دیده می‌شن، هنوز به CSS سایت منتشرشده اعمال نمی‌شن
                // (همون محدودیت مستندشده‌ی قبلی برای انیمیشن ورود همین ویجت).
                $slHeightVal  = $content['height']['value'] ?? 100;
                $slHeightUnit = $content['height']['unit']  ?? 'vh';
                $slTransition   = in_array($content['transition'] ?? 'fade', ['slide','fade']) ? ($content['transition'] ?? 'fade') : 'fade';
                $slTransSpeed   = max(100, (int)($content['transitionSpeed'] ?? 500));
                $slEntrance     = in_array($content['entranceAnimation'] ?? 'up', ['none','up','down','right','left','zoom']) ? ($content['entranceAnimation'] ?? 'up') : 'up';
                $slAutoplay     = ($content['autoplay'] ?? true) !== false;
                $slSpeed        = max(500, (int)($content['autoplaySpeed'] ?? 5000));
                $slPauseHover   = ($content['pauseOnHover'] ?? true) !== false;
                $slPauseInteract= ! empty($content['pauseOnInteraction']);
                $slInfinite     = ($content['infinite'] ?? true) !== false && $slCount > 1;
                $slNavigation   = in_array($content['navigation'] ?? 'arrows-dots', ['arrows-dots','arrows','dots','none']) ? ($content['navigation'] ?? 'arrows-dots') : 'arrows-dots';
                $slArrows       = in_array($slNavigation, ['arrows-dots','arrows']);
                $slDots         = in_array($slNavigation, ['arrows-dots','dots']);
                $slTitleTag       = in_array($content['titleTag']       ?? 'div', ['h1','h2','h3','h4','h5','h6','div','span','p']) ? $content['titleTag']       : 'div';
                $slDescriptionTag = in_array($content['descriptionTag'] ?? 'div', ['h1','h2','h3','h4','h5','h6','div','span','p']) ? ($content['descriptionTag'] ?? 'div') : 'div';
                $slUid = 'slides_' . substr($id, 0, 12);
                $heightCss = $slHeightVal . $slHeightUnit;

                // «دلخواه» فقط per-slide است (نه سراسری روی کل ویجت) — طبق تصریح
                // کاربر، جایگاه‌افقی/موقعیت‌عمودی/چینش‌متن/رنگ‌محتوا/سایه‌متن هر
                // کدوم می‌تونن برای هر اسلاید مستقل باشن؛ وقتی خاموشه، این ۵ مورد
                // اصلاً اثری روی رندر نمی‌ذارن (پیش‌فرض‌های خنثی اعمال می‌شن).
                $renderSlideInner = function ($s) use ($slEntrance, $slTitleTag, $slDescriptionTag) {
                    $bgColor = htmlspecialchars($s['backgroundColor'] ?? '#1967d2');
                    $bgImage = htmlspecialchars($s['backgroundImage'] ?? '');
                    $title       = trim($s['title'] ?? '');
                    $description = trim($s['description'] ?? '');
                    $btnText     = trim($s['buttonText'] ?? '');
                    $btnLink     = htmlspecialchars($s['buttonLink'] ?? '#');

                    $custom = ! empty($s['customStyle']);
                    $hAlign     = ($custom && in_array($s['hAlign'] ?? '', ['right','center','left'])) ? ($s['hAlign'] ?? '') : 'center';
                    $vAlign     = ($custom && in_array($s['vAlign'] ?? '', ['top','middle','bottom'])) ? ($s['vAlign'] ?? '') : 'middle';
                    $textAlign  = ($custom && in_array($s['textAlign'] ?? '', ['right','center','left'])) ? ($s['textAlign'] ?? '') : 'center';
                    $contentColor = ($custom && ! empty($s['contentColor'])) ? htmlspecialchars($s['contentColor']) : '#ffffff';
                    $alignItemsMap = ['right' => 'flex-end', 'center' => 'center', 'left' => 'flex-start'];
                    $justifyMap    = ['top' => 'flex-start', 'middle' => 'center', 'bottom' => 'flex-end'];

                    $shadowCss = '';
                    if ($custom && ! empty($s['textShadow']['enabled'])) {
                        $ts = $s['textShadow'];
                        $shadowCss = ";text-shadow:" . (int)($ts['offsetX'] ?? 0) . "px " . (int)($ts['offsetY'] ?? 0) . "px " . max(0, (int)($ts['blur'] ?? 0)) . "px " . htmlspecialchars($ts['color'] ?? 'rgba(0,0,0,.3)');
                    }

                    // رنگ همیشه به‌عنوان پایه اعمال می‌شه؛ اگه تصویری هم ست شده باشه،
                    // روی همون رنگ overlay می‌شه (نه جایگزینش) — دقیقاً مطابق
                    // رفتار واقعی ویجت Slides المنتور (بدون سوییچ نوع پس‌زمینه).
                    $bgCss = "background-color:{$bgColor}";
                    if ($bgImage) {
                        $bgCss .= ";background-image:url('{$bgImage}');background-size:cover;background-position:center";
                    }

                    $animAttr = $slEntrance !== 'none' ? " data-pb-slide-anim=\"{$slEntrance}\"" : '';
                    $contentHtml = "<div class=\"pb-slides-content\"{$animAttr} style=\"position:relative;z-index:2;height:100%;display:flex;flex-direction:column;padding:48px;box-sizing:border-box;align-items:{$alignItemsMap[$hAlign]};justify-content:{$justifyMap[$vAlign]};text-align:{$textAlign};color:{$contentColor}\">";
                    if ($title)       $contentHtml .= "<{$slTitleTag} style=\"font-size:clamp(24px,4vw,44px);font-weight:800;margin-bottom:14px;max-width:720px;line-height:1.3{$shadowCss}\">" . nl2br(htmlspecialchars($title)) . "</{$slTitleTag}>";
                    if ($description) $contentHtml .= "<{$slDescriptionTag} style=\"font-size:16px;margin-bottom:20px;max-width:600px;line-height:1.7{$shadowCss}\">" . nl2br(htmlspecialchars($description)) . "</{$slDescriptionTag}>";
                    if ($btnText) {
                        $contentHtml .= "<a href=\"{$btnLink}\" style=\"display:inline-block;padding:13px 30px;border-radius:8px;font-size:15px;text-decoration:none;background:#1967d2;color:#ffffff{$shadowCss}\">" . htmlspecialchars($btnText) . "</a>";
                    }
                    $contentHtml .= "</div>";

                    return "<div class=\"pb-slides-bg\" style=\"position:absolute;inset:0;overflow:hidden;{$bgCss}\">"
                         . $contentHtml
                         . "</div>";
                };

                if ($slTransition === 'fade') {
                    $slidesHtml = '';
                    foreach ($slItems as $i => $s) {
                        $slidesHtml .= "<div class=\"pb-slides-fade-slide\" data-slide-index=\"{$i}\" style=\"position:absolute;inset:0;opacity:" . ($i === 0 ? '1' : '0') . ";transition:opacity {$slTransSpeed}ms ease\">" . $renderSlideInner($s) . "</div>";
                    }
                    $html .= "<div id=\"{$slUid}\" class=\"pb-slides pb-slides--fade\" data-mode=\"fade\" data-real-count=\"{$slCount}\" data-current=\"0\""
                           . " data-infinite=\"" . ($slInfinite ? '1' : '0') . "\" data-autoplay=\"" . ($slAutoplay ? '1' : '0') . "\" data-autoplay-speed=\"{$slSpeed}\" data-pause-hover=\"" . ($slPauseHover ? '1' : '0') . "\" data-pause-interaction=\"" . ($slPauseInteract ? '1' : '0') . "\""
                           . " style=\"position:relative;overflow:hidden;height:{$heightCss}\">"
                           . $slidesHtml;
                } else {
                    $leadingClones = $slInfinite ? 1 : 0;
                    $ordered = $slInfinite
                        ? array_merge(array_slice($slItems, -1), $slItems, array_slice($slItems, 0, 1))
                        : $slItems;
                    $slidesHtml = '';
                    foreach ($ordered as $s) {
                        $slidesHtml .= "<div class=\"pb-slides-track-slide\" style=\"flex-shrink:0;width:100%;position:relative;height:100%\">" . $renderSlideInner($s) . "</div>";
                    }
                    $html .= "<div id=\"{$slUid}\" class=\"pb-slides pb-slides--slide\" data-mode=\"slide\" data-real-count=\"{$slCount}\" data-leading-clones=\"{$leadingClones}\""
                           . " data-infinite=\"" . ($slInfinite ? '1' : '0') . "\" data-current=\"{$leadingClones}\""
                           . " data-autoplay=\"" . ($slAutoplay ? '1' : '0') . "\" data-autoplay-speed=\"{$slSpeed}\" data-pause-hover=\"" . ($slPauseHover ? '1' : '0') . "\" data-pause-interaction=\"" . ($slPauseInteract ? '1' : '0') . "\""
                           . " style=\"position:relative;overflow:hidden;height:{$heightCss}\">"
                           . "<div class=\"pb-slides-viewport\" style=\"overflow:hidden;height:100%\">"
                           . "<div class=\"pb-slides-track\" style=\"display:flex;direction:ltr;height:100%;transition:transform {$slTransSpeed}ms ease\">{$slidesHtml}</div>"
                           . "</div>";
                }

                $slArrowStyle = 'position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.2);color:#fff;border:none;border-radius:50%;width:44px;height:44px;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center;z-index:4';
                if ($slArrows && $slCount > 1) {
                    $html .= "<button type=\"button\" onclick=\"pbSlidesPrev('{$slUid}')\" style=\"{$slArrowStyle};right:16px\"><i class='fa-solid fa-chevron-right'></i></button>"
                           . "<button type=\"button\" onclick=\"pbSlidesNext('{$slUid}')\" style=\"{$slArrowStyle};left:16px\"><i class='fa-solid fa-chevron-left'></i></button>";
                }
                if ($slDots && $slCount > 1) {
                    $dotItems = '';
                    for ($di = 0; $di < $slCount; $di++) {
                        $bg = $di === 0 ? '#fff' : 'rgba(255,255,255,.5)';
                        $dotItems .= "<button type=\"button\" onclick=\"pbSlidesGoDot('{$slUid}',{$di})\" class=\"pb-slides-dot\" style=\"width:10px;height:10px;border-radius:50%;border:none;cursor:pointer;transition:background .2s;background:{$bg}\"></button>";
                    }
                    $html .= "<div class=\"pb-slides-dots\" style=\"position:absolute;bottom:20px;left:50%;transform:translateX(-50%);display:flex;gap:8px;z-index:4\">{$dotItems}</div>";
                }
                $html .= "</div>\n";
                break;

            case 'toggle':
                $togItems  = $content['items']       ?? [];
                $iconOpen  = htmlspecialchars($content['iconOpen']    ?? 'fa-solid fa-minus');
                $iconClose = htmlspecialchars($content['iconClosed']  ?? 'fa-solid fa-plus');
                $hBg       = htmlspecialchars($content['headerBg']    ?? '#f8fafc');
                $hColor    = htmlspecialchars($content['headerColor'] ?? '#1e293b');
                $cBg       = htmlspecialchars($content['contentBg']   ?? '#ffffff');
                $cColor    = htmlspecialchars($content['contentColor'] ?? '#374151');
                $bColor    = htmlspecialchars($content['borderColor'] ?? '#e5e7eb');
                $radius    = (int)($content['borderRadius'] ?? 8);
                $togUid    = 'tog_' . substr($id, 0, 12);
                $rows = '';
                foreach ($togItems as $idx => $item) {
                    $title = htmlspecialchars($item['title']   ?? '');
                    $cnt   = $item['content'] ?? '';
                    $rows .= "<div style=\"border-bottom:1px solid {$bColor}\">"
                           . "<div onclick=\"pbToggleItem('{$togUid}_{$idx}',this)\" style=\"background:{$hBg};padding:12px 16px;font-size:14px;font-weight:600;color:{$hColor};cursor:pointer;display:flex;justify-content:space-between;align-items:center;user-select:none\">"
                           . "<span>{$title}</span>"
                           . "<i class=\"{$iconClose}\" style=\"font-size:12px;color:#6b7280\" data-icon-open=\"{$iconOpen}\" data-icon-close=\"{$iconClose}\"></i>"
                           . "</div>"
                           . "<div id=\"{$togUid}_{$idx}\" style=\"background:{$cBg};display:none;padding:12px 16px;font-size:13px;color:{$cColor}\">{$cnt}</div>"
                           . "</div>";
                }
                $html .= "<div style=\"border:1px solid {$bColor};border-radius:{$radius}px;overflow:hidden\">{$rows}</div>\n";
                break;

            case 'read-more':
                $rmPreview  = htmlspecialchars($content['previewText'] ?? '');
                $rmFull     = htmlspecialchars($content['fullText']    ?? '');
                $rmBtn      = htmlspecialchars($content['btnText']     ?? 'بیشتر بخوانید');
                $rmLess     = htmlspecialchars($content['lessText']    ?? 'کمتر');
                $rmBtnClr   = htmlspecialchars($content['btnColor']    ?? '#6366f1');
                $rmBtnTxt   = htmlspecialchars($content['btnTextColor'] ?? '#ffffff');
                $rmTxtClr   = htmlspecialchars($content['textColor']   ?? '#374151');
                $rmFontSize = (int)($content['fontSize'] ?? 14);
                $rmAlign    = in_array($content['align'] ?? 'right', ['right','center','left']) ? ($content['align'] ?? 'right') : 'right';
                $rmBtnAlign = in_array($content['btnAlign'] ?? 'right', ['right','center','left']) ? ($content['btnAlign'] ?? 'right') : 'right';
                $rmUid      = 'rm_' . substr($id, 0, 12);
                $html .= "<div>"
                       . "<div id=\"{$rmUid}_preview\" style=\"font-size:{$rmFontSize}px;color:{$rmTxtClr};text-align:{$rmAlign};margin-bottom:8px;line-height:1.7\">{$rmPreview}</div>"
                       . "<div id=\"{$rmUid}_full\" style=\"font-size:{$rmFontSize}px;color:{$rmTxtClr};text-align:{$rmAlign};margin-bottom:8px;line-height:1.7;display:none\">{$rmFull}</div>"
                       . "<div style=\"text-align:{$rmBtnAlign}\">"
                       . "<button id=\"{$rmUid}_btn\" onclick=\"pbToggleReadMore('{$rmUid}')\" data-more=\"{$rmBtn}\" data-less=\"{$rmLess}\""
                       . " style=\"background:{$rmBtnClr};color:{$rmBtnTxt};border:none;border-radius:6px;padding:8px 20px;font-size:13px;cursor:pointer\">{$rmBtn}</button>"
                       . "</div></div>\n";
                break;

            // ── المان‌های مطالب ───────────────────────────────────────────
            case 'posts-grid':
                // ۲۰۲۶-۱۰-۱۸ — منطق واقعی به pbRenderPostsGridInner() منتقل
                // شد (canvas-live-parity؛ همون تابع، بدون reimplementation
                // جدا، توسط endpoint پیش‌نمایش زنده‌ی کانواس هم صدا زده می‌شه).
                $html .= pbRenderPostsGridInner($content);
                break;

            case 'posts-list':
                // ۲۰۲۶-۱۰-۱۸ — همون الگو، برای ویجت «لیست مطالب».
                $html .= pbRenderPostsListInner($content, $id);
                break;

            case 'posts':
                // ۲۰۲۶-۱۰-۲۰ — همون الگو، برای ویجت مستقل «نوشته‌ها»
                // (بازسازی کامل Posts واقعی المنتور، مستقل از posts-grid/
                // posts-list بالا).
                $html .= pbRenderPostsInner($content, $id);
                break;

            // ── المان‌های محصولات ─────────────────────────────────────────
            case 'products-grid':
                // ۲۰۲۶-۱۰-۱۸ — همون الگو، برای ویجت مستقل «شبکه محصولات».
                $html .= pbRenderProductsGridWidgetInner($content);
                break;

            case 'products':
                // ادامه ۱۷۸ — منطق واقعی به pbRenderProductsGridInner()
                // منتقل شد (canvas-live-parity؛ همون تابع، بدون
                // reimplementation جدا، توسط endpoint پیش‌نمایش زنده‌ی
                // کانواس هم صدا زده می‌شه).
                $html .= pbRenderProductsGridInner($content, $id);
                break;

            case 'products-pro':
                // ادامه ۱۸۰ — همون الگو، برای ویجت مستقل «محصولات حرفه‌ای».
                $html .= pbRenderProductsProGridInner($content, $id);
                break;

            case 'product-categories':
                // بازسازی کامل، همون قانون canvas-live-parity: هم سایت
                // منتشرشده هم endpoint پیش‌نمایش کانواس از همین یک تابع
                // مشترک می‌خونن.
                $html .= pbRenderProductCategoriesGridInner($content);
                break;

            case 'add-to-cart':
                $html .= pbRenderAddToCartInner($content, $wStyle, $loopRecord, $id);
                break;

            case 'cart-menu':
                $html .= pbRenderCartMenuInner($content, $id);
                break;

            case 'toc':
                $tocTitle    = $content['title']       ?? 'فهرست مطالب';
                $tocShowT    = !isset($content['showTitle']) || !empty($content['showTitle']);
                $tocLevels   = $content['levels']      ?? ['h2','h3'];
                $tocStyle    = $content['style']       ?? 'bullets';
                $tocSticky   = !empty($content['sticky']);
                $tocStickyT  = (int)($content['stickyTop']  ?? 20);
                // ⚠️ این ۴ رنگ (bgColor/linkColor/activeColor/borderColor)
                // طبق درخواست کاربر توی UI خالی/ترنسپرنت پیش‌فرضن — یعنی
                // کلید توی دیتا هست ولی مقدارش رشته‌ی خالیه، نه غایب. اینجا
                // باید `?:` (Elvis) باشه نه `??` — `??` فقط کلید غایب/null
                // رو می‌گیره، رشته‌ی خالیِ موجود رو نادیده می‌گیره و یک
                // `color:;` نامعتبر تولید می‌کنه (همون کلاس باگ قدیمی
                // مستندشده‌ی این پروژه برای padding/margin).
                $tocBg       = ($content['bgColor']     ?? '') ?: '#f8fafc';
                $tocRadius   = (int)($content['borderRadius'] ?? 8);
                $tocPad      = (int)($content['padding']     ?? 16);
                $tocTitleC   = $content['titleColor']  ?? '#1e293b';
                $tocTitleSz  = (int)($content['titleSize']   ?? 16);
                $tocLinkC    = ($content['linkColor']   ?? '') ?: '#374151';
                $tocActiveC  = ($content['activeColor'] ?? '') ?: '#1967d2';
                $tocBorderL  = !isset($content['borderLeft']) || !empty($content['borderLeft']);
                $tocBorderC  = ($content['borderColor'] ?? '') ?: '#1967d2';
                $tocIndentH3 = !isset($content['indentH3'])  || !empty($content['indentH3']);
                $tocIndentH4 = !isset($content['indentH4'])  || !empty($content['indentH4']);
                // ادامه ۱۴۷ — «قابل جمع شدن» (Minimize Box، همسان‌سازی با
                // Table of Contents واقعی المنتور): پیش‌فرض غیرفعال (تا
                // رفتار ویجت‌های قدیمی بی‌اجازه عوض نشه)؛ وقتی فعاله، حالت
                // پیش‌فرضِ جمع‌شده فقط با یک @media محدود به موبایل اعمال
                // می‌شه — نه با JS، چون سرور از عرض واقعی صفحه‌ی بازدیدکننده
                // خبر نداره؛ کلیک کاربر با inline style همیشه روی همون
                // @media غالب می‌شه (بدون نیاز به !important).
                $tocCollapsible     = !empty($content['collapsible']);
                $tocCollapsedMobile = !isset($content['collapsedOnMobile']) || !empty($content['collapsedOnMobile']);
                $tocUid      = 'toc_' . ($widget['id'] ?? uniqid());
                $levelsJson  = json_encode(array_values(array_filter($tocLevels)));

                $stickyStyle  = $tocSticky  ? "position:sticky;top:{$tocStickyT}px;" : '';
                $borderStyle  = $tocBorderL ? 'border-right:3px solid ' . htmlspecialchars($tocBorderC) . ';' : '';

                // 🐛 رفع باگ واقعی — همه‌ی رنگ‌های زیر قبلاً بدون
                // htmlspecialchars() مستقیم توی style="" می‌رفتن (برخلاف
                // قرارداد همیشگی این فایل، مثل posts-grid's cardBg) — یک
                // مقدار رنگ حاوی نویسه‌ی " می‌تونست از attribute بیرون
                // بزنه.
                $tocBgSafe    = htmlspecialchars($tocBg);
                $tocTitleCSafe= htmlspecialchars($tocTitleC);

                $headerParts = [];
                if ($tocShowT) {
                    $headerParts[] = '<div style="font-size:' . $tocTitleSz . 'px;font-weight:700;color:' . $tocTitleCSafe . '">' . htmlspecialchars($tocTitle) . '</div>';
                }
                if ($tocCollapsible) {
                    $headerParts[] = "<button type=\"button\" id=\"{$tocUid}_toggle\" style=\"background:none;border:none;cursor:pointer;padding:2px 4px;color:{$tocTitleCSafe};display:flex;align-items:center;font-size:14px\" aria-label=\"جمع/باز کردن فهرست\"><i class=\"fa-solid fa-chevron-down\" id=\"{$tocUid}_chevron\" style=\"transition:transform .2s\"></i></button>";
                }
                $headerHtml = $headerParts
                    ? '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e5e7eb">' . implode('', $headerParts) . '</div>'
                    : '';

                $mobileCollapseCss = '';
                if ($tocCollapsible && $tocCollapsedMobile) {
                    $mobileCollapseCss = "<style>@media(max-width:767px){#{$tocUid}_nav{display:none}}</style>";
                }

                $html .= "<div class=\"pb-widget-toc\" id=\"{$tocUid}\" style=\"background:{$tocBgSafe};border-radius:{$tocRadius}px;padding:{$tocPad}px;{$stickyStyle}{$borderStyle}font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl\">"
                       . $headerHtml
                       . $mobileCollapseCss
                       . "<nav id=\"{$tocUid}_nav\"></nav>"
                       . "<script>"
                       . "(function(){"
                       . "var uid=" . json_encode($tocUid) . ";"
                       . "var levels=" . $levelsJson . ";"
                       . "var linkColor=" . json_encode($tocLinkC) . ";"
                       . "var activeColor=" . json_encode($tocActiveC) . ";"
                       . "var tocStyle=" . json_encode($tocStyle) . ";"
                       . "var indentH3=" . ($tocIndentH3 ? 'true' : 'false') . ";"
                       . "var indentH4=" . ($tocIndentH4 ? 'true' : 'false') . ";"
                       . "var collapsible=" . ($tocCollapsible ? 'true' : 'false') . ";"
                       . "var counter=0;"
                       . "function buildToc(){"
                       . "var nav=document.getElementById(uid+'_nav');"
                       . "if(!nav)return;"
                       . "var scope=" . json_encode((string) ($content['scopeSelector'] ?? '')) . ";"
                       . "var sel=scope?levels.map(function(l){return scope+' '+l;}).join(','):levels.join(',');"
                       . "var allH=[];try{allH=Array.from(document.querySelectorAll(sel));}catch(e){}"
                       . "var self=document.getElementById(uid);"
                       . "var headings=allH.filter(function(h){return !h.closest('header')&&!h.closest('nav')&&!h.closest('.site__header')&&!(self&&self.contains(h));});"
                       . "if(!headings.length){nav.innerHTML='<div style=\"color:#9ca3af;font-size:13px;padding:4px 8px\">عنوانی در صفحه یافت نشد</div>';return;}"
                       . "var html='';"
                       . "headings.forEach(function(h,i){"
                       . "if(!h.id){h.id='toc-h-'+(++counter);}"
                       . "var tag=h.tagName.toLowerCase();"
                       . "var indent='';"
                       . "if(tag==='h3'&&indentH3)indent='padding-right:14px;';"
                       . "if(tag==='h4'&&indentH4)indent='padding-right:28px;';"
                       . "var prefix=tocStyle==='bullets'?'• ':tocStyle==='numbers'?(i+1)+'. ':'';"
                       . "html+='<a href=\"#'+h.id+'\" data-toc-h=\"'+h.id+'\" style=\"display:block;'+indent+'padding:5px 8px;font-size:13px;color:'+linkColor+';text-decoration:none;border-radius:5px;line-height:1.5\">'+prefix+h.textContent+'</a>';"
                       . "});"
                       . "nav.innerHTML=html;"
                       . "nav.querySelectorAll('a[data-toc-h]').forEach(function(a){"
                       . "a.addEventListener('click',function(e){e.preventDefault();var t=document.getElementById(this.dataset.tocH);if(t)t.scrollIntoView({behavior:'smooth',block:'start'});});"
                       . "a.addEventListener('mouseenter',function(){if(!this.classList.contains('toc-active')){this.style.color=activeColor;this.style.background='rgba(99,102,241,0.07)';}});"
                       . "a.addEventListener('mouseleave',function(){if(!this.classList.contains('toc-active')){this.style.color=linkColor;this.style.background='';}});"
                       . "});"
                       . "}"
                       . "function updateActive(){"
                       . "var nav=document.getElementById(uid+'_nav');if(!nav)return;"
                       . "var links=nav.querySelectorAll('a[data-toc-h]');var active=null;"
                       . "links.forEach(function(a){var el=document.getElementById(a.dataset.tocH);if(el&&el.getBoundingClientRect().top<=100)active=a;});"
                       . "links.forEach(function(a){if(a===active){a.style.color=activeColor;a.style.background='rgba(99,102,241,0.07)';a.classList.add('toc-active');}else{a.style.color=linkColor;a.style.background='';a.classList.remove('toc-active');}});"
                       . "}"
                       . "if(collapsible){"
                       . "var toggleBtn=document.getElementById(uid+'_toggle');"
                       . "var chevron=document.getElementById(uid+'_chevron');"
                       . "if(toggleBtn){toggleBtn.addEventListener('click',function(){"
                       . "var nav=document.getElementById(uid+'_nav');if(!nav)return;"
                       . "var isHidden=getComputedStyle(nav).display==='none';"
                       . "nav.style.display=isHidden?'block':'none';"
                       . "if(chevron)chevron.style.transform=isHidden?'rotate(0deg)':'rotate(-90deg)';"
                       . "});}"
                       . "}"
                       . "if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',buildToc);}else{buildToc();}"
                       . "window.addEventListener('scroll',updateActive,{passive:true});"
                       . "})();"
                       // 🐛 رفع باگ واقعی و جدی (قدیمی، از قبل از این سشن) —
                       // "\/" هیچ‌وقت یک escape sequence شناخته‌شده‌ی PHP
                       // نیست؛ توی رشته‌ی دابل-کوت، PHP خودِ بک‌اسلش رو هم
                       // عیناً چاپ می‌کنه («<\/script>» با ۱۰ کاراکتر، شامل
                       // بک‌اسلش واقعی). یعنی مرورگر هیچ‌وقت یک </script>
                       // معتبر نمی‌دید — تگ اسکریپت این ویجت هیچ‌وقت واقعاً
                       // بسته نمی‌شد؛ پارسر HTML مجبور می‌شد ادامه‌ی صفحه
                       // (هر چقدر HTML بعدش بود) رو به‌عنوان متن خام همین
                       // اسکریپت قورت بده، تا برسه به یک </script> واقعی
                       // بعدی (مال یک ویجت/باندل کاملاً بی‌ربط) — که باعث
                       // می‌شد هم فهرست مطالب خالی بمونه (buildToc() هیچ‌وقت
                       // واقعاً اجرا نمی‌شد) هم یک SyntaxError واقعی
                       // («Unexpected token '<'») توی کنسول بیفته. با یک
                       // </script> واقعی (بدون بک‌اسلش) تأیید و رفع شد.
                       . "</script>"
                       . "</div>";
                break;

            case 'form':
                // ⚠️ بازنویسی کامل ۲۰۲۶-۰۹-۲۷ — نسخه‌ی قبلی فقط ۱۳ فیلد قدیمی
                // (submitText/submitBg/.../inputSize) رو می‌خوند؛ هر چیزی که
                // این ادامه (آکاردئون‌های «فیلد»/«دکمه‌ها»/«پیام‌ها»/«مراحل» +
                // f.width/inputSizePreset/showLabels) اضافه کرده بود، هیچ‌وقت
                // اینجا مصرف نمی‌شد — یعنی روی سایت واقعی صفر اثر داشت، دقیقاً
                // همون چیزی که کاربر گزارش داد. حالا هر فیلدی که مقدار واقعی
                // ذخیره می‌کنه، واقعاً روی HTML نهایی اعمال می‌شه.
                $fields       = $content['fields']       ?? [];
                $showLabels   = $content['showLabels']   ?? true;
                $requiredMark = $content['requiredMark'] ?? false;
                $inputSizeH   = ['xs'=>28,'sm'=>34,'md'=>40,'lg'=>46,'xl'=>52][$content['inputSizePreset'] ?? 'sm'] ?? 34;
                $successMsg   = $content['successMsg']   ?? 'پیام شما با موفقیت ارسال شد.';
                $errorMsg     = $content['errorMsg']     ?? 'خطایی رخ داد. لطفاً دوباره تلاش کنید.';
                $toEmail      = $content['toEmail']      ?? '';
                $subject      = $content['subject']      ?? 'پیام جدید از فرم تماس';
                $widgetId     = $widget['id'] ?? uniqid('form_');

                // ── تایپوگرافی ۹فیلدی — یک closure مشترک، به‌جای تکرار
                // برای هر ۴ پیشوند (label/htmlField/field/button/message).
                $typoCss = function (string $prefix) use ($content) {
                    $css = '';
                    if (!empty($content[$prefix.'FontFamily']))  $css .= ";font-family:'" . htmlspecialchars($content[$prefix.'FontFamily']) . "',Vazirmatn,sans-serif";
                    if (!empty($content[$prefix.'FontWeight']))  $css .= ';font-weight:' . (int)$content[$prefix.'FontWeight'];
                    if (!empty($content[$prefix.'TextTransform'])) $css .= ';text-transform:' . htmlspecialchars($content[$prefix.'TextTransform']);
                    if (!empty($content[$prefix.'FontStyle']))     $css .= ';font-style:' . htmlspecialchars($content[$prefix.'FontStyle']);
                    if (!empty($content[$prefix.'TextDecoration'])) $css .= ';text-decoration:' . htmlspecialchars($content[$prefix.'TextDecoration']);
                    foreach (['FontSize'=>'font-size','LineHeight'=>'line-height','LetterSpacing'=>'letter-spacing','WordSpacing'=>'word-spacing'] as $k => $cssProp) {
                        $raw = $content[$prefix.$k] ?? null;
                        if (is_array($raw) && $raw['value'] !== '' && $raw['value'] !== null) {
                            $css .= ";{$cssProp}:" . $raw['value'] . ($raw['unit'] ?? 'px');
                        }
                    }
                    return $css;
                };

                // ── آکاردئون «فیلد» — رنگ متن/پس‌زمینه/حاشیه واقعیِ ورودی‌ها
                $fieldColor    = $content['fieldColor']       ?? '#9ca3af';
                $fieldBg       = $content['fieldBgColor']     ?? '#ffffff';
                $fbw           = $content['fieldBorderWidth'] ?? [];
                $fbr           = $content['fieldBorderRadius'] ?? [];
                $fieldBorderColor = ($content['fieldBorderColor'] ?? '') ?: '#e5e7eb';
                $fieldBorderCss = 'border-style:solid;border-color:' . htmlspecialchars($fieldBorderColor)
                    . ';border-top-width:' . (($fbw['top'] ?? '') !== '' ? $fbw['top'] : 1) . ($fbw['unit'] ?? 'px')
                    . ';border-right-width:' . (($fbw['right'] ?? '') !== '' ? $fbw['right'] : 1) . ($fbw['unit'] ?? 'px')
                    . ';border-bottom-width:' . (($fbw['bottom'] ?? '') !== '' ? $fbw['bottom'] : 1) . ($fbw['unit'] ?? 'px')
                    . ';border-left-width:' . (($fbw['left'] ?? '') !== '' ? $fbw['left'] : 1) . ($fbw['unit'] ?? 'px');
                $fbrUnit = $fbr['unit'] ?? 'px';
                $fieldRadiusCss = 'border-radius:' . (($fbr['tl'] ?? '') !== '' ? $fbr['tl'] : 8) . $fbrUnit
                    . ' ' . (($fbr['tr'] ?? '') !== '' ? $fbr['tr'] : 8) . $fbrUnit
                    . ' ' . (($fbr['br'] ?? '') !== '' ? $fbr['br'] : 8) . $fbrUnit
                    . ' ' . (($fbr['bl'] ?? '') !== '' ? $fbr['bl'] : 8) . $fbrUnit;
                $fieldStyle = "width:100%;box-sizing:border-box;background:" . htmlspecialchars($fieldBg) . ";{$fieldBorderCss};{$fieldRadiusCss};color:" . htmlspecialchars($fieldColor) . ";direction:rtl" . $typoCss('field');

                // ── آکاردئون «فرم» — رنگ/تایپوگرافیِ برچسب + فاصله‌ی ستون‌ها
                $labelColor = ($content['labelColor'] ?? '') ?: '#374151';
                $labelSpacing = $content['labelSpacing']['value'] ?? '';
                $labelSpacingCss = ($labelSpacing !== '' && $labelSpacing !== null) ? ';margin-top:' . $labelSpacing . ($content['labelSpacing']['unit'] ?? 'px') : '';
                $labelStyle = 'display:block;color:' . htmlspecialchars($labelColor) . ';margin-bottom:4px;font-weight:500' . $labelSpacingCss . $typoCss('label');
                $colGap = $content['formColumnGap']['value'] ?? 10;
                $colGapUnit = $content['formColumnGap']['unit'] ?? 'px';
                $rowGap = $content['formRowGap']['value'] ?? 10;
                $rowGapUnit = $content['formRowGap']['unit'] ?? 'px';

                $html .= "<div class=\"pb-widget-form\" style=\"direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif\">"
                       . "<div class=\"pb-form-success\" id=\"success_{$widgetId}\" style=\"display:none;background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:14px;margin-bottom:12px;color:" . htmlspecialchars(($content['successMsgColor'] ?? '') ?: '#166534') . $typoCss('message') . "\">" . htmlspecialchars($successMsg) . "</div>"
                       . "<div class=\"pb-form-error\" id=\"error_{$widgetId}\" style=\"display:none;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:14px;margin-bottom:12px;color:" . htmlspecialchars(($content['errorMsgColor'] ?? '') ?: '#991b1b') . $typoCss('message') . "\">" . htmlspecialchars($errorMsg) . "</div>"
                       . "<form id=\"form_{$widgetId}\" data-widget-id=\"" . htmlspecialchars($widgetId) . "\" onsubmit=\"pbFormSubmit(event,'" . htmlspecialchars($widgetId) . "')\" style=\"display:flex;flex-direction:column\">"
                       . "<div style=\"display:flex;flex-wrap:wrap;margin:-" . ($rowGap/2) . $rowGapUnit . " -" . ($colGap/2) . $colGapUnit . "\">";

                foreach ($fields as $field) {
                    $type  = $field['type']        ?? 'text';
                    $label = $field['label']        ?? '';
                    $name  = $field['name']         ?? 'field';
                    $ph    = $field['placeholder']  ?? '';
                    $req   = !empty($field['required']) ? 'required' : '';
                    $fw    = $field['width'] ?? '100';

                    $html .= "<div style=\"box-sizing:border-box;width:{$fw}%;padding:" . ($rowGap/2) . $rowGapUnit . ' ' . ($colGap/2) . "{$colGapUnit};margin-bottom:0\">";
                    if ($showLabels) {
                        $html .= "<label style=\"{$labelStyle}\">" . htmlspecialchars($label) . (($req && $requiredMark) ? ' <span style="color:#ef4444">*</span>' : '') . "</label>";
                    }

                    if ($type === 'textarea') {
                        $rows = (int)($field['rows'] ?? 4);
                        $html .= "<textarea name=\"" . htmlspecialchars($name) . "\" placeholder=\"" . htmlspecialchars($ph) . "\" rows=\"{$rows}\" {$req} style=\"{$fieldStyle};padding:8px 10px;resize:vertical\"></textarea>";
                    } elseif ($type === 'select' && !empty($field['options'])) {
                        $html .= "<select name=\"" . htmlspecialchars($name) . "\" {$req} style=\"{$fieldStyle};height:{$inputSizeH}px;padding:0 10px\">";
                        foreach (explode("\n", $field['options'] ?? '') as $opt) {
                            $opt = trim($opt);
                            if ($opt) $html .= "<option value=\"" . htmlspecialchars($opt) . "\">" . htmlspecialchars($opt) . "</option>";
                        }
                        $html .= "</select>";
                    } else {
                        $html .= "<input type=\"" . htmlspecialchars($type) . "\" name=\"" . htmlspecialchars($name) . "\" placeholder=\"" . htmlspecialchars($ph) . "\" {$req} style=\"{$fieldStyle};height:{$inputSizeH}px;padding:0 10px\">";
                    }
                    $html .= "</div>";
                }
                $html .= "</div>"; // پایان .pb-form-fields

                // ── آکاردئون «دکمه‌ها» — «دکمه ثبت و بعدی» = همون دکمه‌ی
                // submit وقتی فرم تک‌مرحله‌ای است (stepType==='none'، تنها
                // حالت واقعاً پیاده‌سازی‌شده)؛ رنگ‌های nextBtn* اگر ست شده
                // باشن اولویت دارن، وگرنه به submitBg/submitColor قدیمی
                // fallback می‌کنن (سازگاری عقب‌رو).
                $btnSizeH = ['xs'=>28,'sm'=>34,'md'=>40,'lg'=>46,'xl'=>52][$content['buttonSize'] ?? 'sm'] ?? 34;
                $btnColW  = $content['buttonColumnWidth'] ?? '';
                $btnAlignMap = ['right'=>'flex-end', 'center'=>'center', 'left'=>'flex-start', 'justify'=>'stretch'];
                $btnJustify = $btnAlignMap[$content['buttonAlign'] ?? ''] ?? 'flex-end';
                $btnAlignSelf = ($content['buttonPosition'] ?? '') ?: 'flex-start';
                $btnBg    = ($content['nextBtnBgColor'] ?? '')  ?: ($content['submitBg']    ?? '#1967d2');
                $btnColor = ($content['nextBtnTextColor'] ?? '') ?: ($content['submitColor'] ?? '#ffffff');
                $btnBt = $content['buttonBorderType'] ?? 'none';
                $btnBorderCss = '';
                if ($btnBt !== 'none') {
                    $bbw = $content['buttonBorderWidth'] ?? [];
                    $btnBorderCss = ';border-style:' . htmlspecialchars($btnBt) . ';border-color:' . htmlspecialchars(($content['buttonBorderColor'] ?? '') ?: '#e5e7eb')
                        . ';border-top-width:' . (($bbw['top'] ?? '') !== '' ? $bbw['top'] : 1) . ($bbw['unit'] ?? 'px')
                        . ';border-right-width:' . (($bbw['right'] ?? '') !== '' ? $bbw['right'] : 1) . ($bbw['unit'] ?? 'px')
                        . ';border-bottom-width:' . (($bbw['bottom'] ?? '') !== '' ? $bbw['bottom'] : 1) . ($bbw['unit'] ?? 'px')
                        . ';border-left-width:' . (($bbw['left'] ?? '') !== '' ? $bbw['left'] : 1) . ($bbw['unit'] ?? 'px');
                } else {
                    $btnBorderCss = ';border:none';
                }
                $bbr = $content['buttonBorderRadius'] ?? [];
                $bbrUnit = $bbr['unit'] ?? 'px';
                $btnRadiusCss = 'border-radius:' . (($bbr['tl'] ?? '') !== '' ? $bbr['tl'] : 6) . $bbrUnit
                    . ' ' . (($bbr['tr'] ?? '') !== '' ? $bbr['tr'] : 6) . $bbrUnit
                    . ' ' . (($bbr['br'] ?? '') !== '' ? $bbr['br'] : 6) . $bbrUnit
                    . ' ' . (($bbr['bl'] ?? '') !== '' ? $bbr['bl'] : 6) . $bbrUnit;
                $btp = $content['buttonTextPadding'] ?? [];
                $btpUnit = $btp['unit'] ?? 'px';
                $btnPadCss = (($btp['top'] ?? '') !== '')
                    ? 'padding:' . $btp['top'] . $btpUnit . ' ' . ($btp['right'] ?? 28) . $btpUnit . ' ' . ($btp['bottom'] ?? $btp['top']) . $btpUnit . ' ' . ($btp['left'] ?? 28) . $btpUnit
                    : 'padding:10px 28px';
                $btnStyle = "background:" . htmlspecialchars($btnBg) . ";color:" . htmlspecialchars($btnColor) . ";{$btnRadiusCss};{$btnPadCss};font-size:14px;cursor:pointer;font-family:inherit{$btnBorderCss}" . $typoCss('button');
                if ($btnColW !== '') {
                    $btnStyle = "flex:0 0 {$btnColW}%;box-sizing:border-box;{$btnStyle}";
                } elseif ($btnJustify === 'stretch') {
                    $btnStyle = "width:100%;box-sizing:border-box;{$btnStyle}";
                }

                // ضد اسپم (۲۰۲۶-۱۱-۱۶) — این فرم کاملاً عمومی است و تا امروز هیچ محافظی نداشت.
                // honeypot با position:absolute پنهان می‌شود نه display:none (بعضی ربات‌ها
                // فیلد display:none را رد می‌کنند). منطق: App\Support\SpamGuard
                $html .= "<div aria-hidden=\"true\" style=\"position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden\">"
                       . "<input type=\"text\" name=\"" . \App\Support\SpamGuard::HONEYPOT . "\" value=\"\" tabindex=\"-1\" autocomplete=\"off\"></div>"
                       . "<input type=\"hidden\" name=\"" . \App\Support\SpamGuard::TIMESTAMP . "\" value=\"" . htmlspecialchars(\App\Support\SpamGuard::timestamp()) . "\">"
                       . "<input type=\"hidden\" name=\"_widget_id\" value=\"" . htmlspecialchars($widgetId) . "\">"
                       . "<input type=\"hidden\" name=\"_to_email\" value=\"" . htmlspecialchars($toEmail) . "\">"
                       . "<input type=\"hidden\" name=\"_subject\" value=\"" . htmlspecialchars($subject) . "\">"
                       . "<div style=\"display:flex;justify-content:{$btnJustify};align-self:{$btnAlignSelf};margin-top:8px" . ($btnJustify === 'stretch' || $btnColW !== '' ? ';width:100%' : '') . "\">"
                       . "<button type=\"submit\" style=\"{$btnStyle}\">" . htmlspecialchars($content['submitText'] ?? 'ارسال پیام') . "</button>"
                       . "</div>"
                       . "</form></div>";
                break;

            // ── ۲۰۲۶-۰۹-۲۷ — ویجت «ورود» (login) تا همین لحظه اصلاً هیچ
            // case‌ی توی این switch نداشت — یعنی روی سایت منتشرشده کاملاً
            // نامرئی بود (فقط wrapper خالی). فرم واقعی ورود لاراول
            // (`AuthenticatedSessionController@store`، فیلدهای واقعی
            // email/password/remember طبق LoginRequest) اینجا وایر شد؛
            // CSRF واقعی، خطاهای واقعی از `$errors` (که middleware سراسری
            // `web` خودش شیر می‌کنه)، و حالت «از قبل وارد شده‌اید» واقعی
            // از `Auth::check()`.
            case 'login':
                $showLabels    = $content['showLabels']    ?? true;
                $inputSizeH    = ['xs'=>28,'sm'=>34,'md'=>40,'lg'=>46,'xl'=>52][$content['inputSizePreset'] ?? 'sm'] ?? 34;
                $buttonText    = $content['buttonText']    ?? 'ورود به سایت';
                $btnSizeH      = ['xs'=>28,'sm'=>34,'md'=>40,'lg'=>46,'xl'=>52][$content['buttonSizePreset'] ?? 'sm'] ?? 34;
                $btnAlignMap   = ['right'=>'flex-end', 'center'=>'center', 'left'=>'flex-start', 'justify'=>'stretch'];
                $btnJustify    = $btnAlignMap[$content['buttonAlign'] ?? ''] ?? 'flex-end';
                $showForgot    = $content['showForgotPassword']  ?? true;
                $showRemember  = $content['showRememberMe']      ?? true;
                $showLoggedMsg = $content['showLoggedInMessage'] ?? true;
                $customLabels  = $content['customLabels'] ?? false;
                $usernameLabel = $customLabels ? ($content['usernameLabel'] ?? 'نام کاربری') : 'ایمیل';
                $passwordLabel = $customLabels ? ($content['passwordLabel'] ?? 'رمز عبور') : 'رمز عبور';
                $widgetId      = $widget['id'] ?? uniqid('login_');

                $inputStyle = "width:100%;box-sizing:border-box;height:{$inputSizeH}px;padding:0 10px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif";
                $labelStyle = "display:block;color:#374151;margin-bottom:4px;font-weight:500";

                $html .= "<div class=\"pb-widget-login\" style=\"direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif\">";

                if (auth()->check() && $showLoggedMsg) {
                    // ── حالت «کاربر از قبل وارد شده» — واقعی، نه ساختگی
                    $html .= "<div style=\"background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:14px;margin-bottom:10px;color:#166534\">شما با نام «" . htmlspecialchars(auth()->user()->name ?? '') . "» وارد شده‌اید.</div>"
                           . "<form method=\"POST\" action=\"" . e(route('logout')) . "\">"
                           . csrf_field()
                           . "<button type=\"submit\" style=\"background:#ef4444;color:#fff;border:none;border-radius:8px;padding:10px 28px;font-size:14px;cursor:pointer;font-family:inherit\">خروج از حساب</button>"
                           . "</form>";
                } else {
                    // ── خطای واقعی از session flash (Laravel's ShareErrorsFromSession) —
                    // چون فرم POST به‌جای بازگشت به همون صفحه (`back()`) هدایت
                    // می‌شه، این خطا فقط وقتی دیده می‌شه که کاربر واقعاً از همین
                    // صفحه فرم رو ارسال کرده باشه.
                    // ⚠️ 🐛 باگ واقعی — $errors یک متغیر محلیِ خودِ ویوی بلید
                    // است (که ShareErrorsFromSession فقط توی اسکوپ کامپایل‌شده‌ی
                    // خودِ ویو تزریق می‌کنه)، نه یک متغیر/تابع سراسری؛
                    // pbRenderWidget() یک تابع PHP معمولیه با اسکوپ کاملاً
                    // ایزوله، پس $errors اونجا اصلاً تعریف‌نشده بود — باعث
                    // ۵۰۰ واقعی می‌شد (نه فقط این ویجت، کل صفحه). session('errors')
                    // دقیقاً همون دیتای زیرینیه که $errors ازش پر می‌شه،
                    // ولی چون یک تابع سراسریه (نه یک متغیر محلی)، از هر
                    // اسکوپی در دسترسه.
                    $errBag = session('errors');
                    if ($errBag && $errBag->any()) {
                        $html .= "<div style=\"background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;padding:12px;margin-bottom:10px;color:#991b1b;font-size:13px\">" . htmlspecialchars($errBag->first()) . "</div>";
                    }
                    if (session('status')) {
                        $html .= "<div style=\"background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:12px;margin-bottom:10px;color:#166534;font-size:13px\">" . htmlspecialchars(session('status')) . "</div>";
                    }

                    $html .= "<form method=\"POST\" action=\"" . e(route('login')) . "\">"
                           . csrf_field()
                           . "<div style=\"margin-bottom:10px\">";
                    if ($showLabels) $html .= "<label style=\"{$labelStyle}\">" . htmlspecialchars($usernameLabel) . "</label>";
                    $html .= "<input type=\"email\" name=\"email\" value=\"" . e(old('email')) . "\" required autofocus style=\"{$inputStyle}\">"
                           . "</div>"
                           . "<div style=\"margin-bottom:10px\">";
                    if ($showLabels) $html .= "<label style=\"{$labelStyle}\">" . htmlspecialchars($passwordLabel) . "</label>";
                    $html .= "<input type=\"password\" name=\"password\" required style=\"{$inputStyle}\">"
                           . "</div>";

                    if ($showRemember || $showForgot) {
                        $html .= "<div style=\"display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-size:13px\">";
                        if ($showRemember) {
                            $html .= "<label style=\"display:flex;align-items:center;gap:6px;color:#6b7280;cursor:pointer\"><input type=\"checkbox\" name=\"remember\"> مرا بخاطر بسپار</label>";
                        } else {
                            $html .= "<span></span>";
                        }
                        if ($showForgot) {
                            $html .= "<a href=\"" . e(route('password.request')) . "\" style=\"color:#1967d2;text-decoration:none\">رمز عبور خود را فراموش کرده‌اید؟</a>";
                        }
                        $html .= "</div>";
                    }

                    $btnStyle = "height:{$btnSizeH}px;padding:0 28px;background:#1967d2;color:#fff;border:none;border-radius:8px;font-size:14px;cursor:pointer;font-family:inherit";
                    $btnStyle .= ($btnJustify === 'stretch') ? ';width:100%' : '';
                    $html .= "<div style=\"display:flex;justify-content:{$btnJustify}\">"
                           . "<button type=\"submit\" style=\"{$btnStyle}\">" . htmlspecialchars($buttonText) . "</button>"
                           . "</div>"
                           . "</form>";
                }

                $html .= "</div>";
                break;

            case 'cta':
                $ctaTitle    = $content['title']        ?? 'آماده شروع هستید؟';
                $ctaSubtitle = $content['subtitle']     ?? 'همین امروز با ما تماس بگیرید.';
                $ctaBtnText  = $content['btnText']      ?? 'شروع کنید';
                $ctaBtnUrl   = $content['btnUrl']       ?? '#';
                $ctaBtnBg    = $content['btnBg']        ?? '#6366f1';
                $ctaBtnColor = $content['btnColor']     ?? '#ffffff';
                $ctaAlign    = $content['align']        ?? 'center';
                $ctaBgType   = $content['bgType']       ?? 'color';
                $ctaBgColor  = $content['bgColor']      ?? '#1e293b';
                $ctaBgImage  = $content['bgImage']      ?? '';
                $ctaOverlay  = (float)($content['overlay'] ?? 0.4);
                $ctaOverlayC = $content['overlayColor'] ?? '#000000';
                $ctaTitleC   = $content['titleColor']   ?? '#ffffff';
                $ctaSubC     = $content['subtitleColor']?? '#94a3b8';
                $ctaTitleSz  = (int)($content['titleSize'] ?? 30);
                $ctaSubSz    = (int)($content['subtitleSize'] ?? 16);
                $ctaPad      = (int)($content['padding'] ?? 60);
                $ctaRadius   = (int)($content['borderRadius'] ?? 12);

                $ctaBgStyle = $ctaBgType === 'image' && $ctaBgImage
                    ? "background-image:url(" . htmlspecialchars($ctaBgImage) . ");background-size:cover;background-position:center;background-color:{$ctaBgColor}"
                    : "background:{$ctaBgColor}";

                $ctaOverlayHtml = '';
                if ($ctaBgType === 'image' && $ctaBgImage) {
                    $ctaOverlayHtml = "<div style=\"position:absolute;inset:0;background:{$ctaOverlayC};opacity:{$ctaOverlay};pointer-events:none\"></div>";
                }

                $html .= "<div class=\"pb-widget-cta\" style=\"position:relative;overflow:hidden;border-radius:{$ctaRadius}px;{$ctaBgStyle};padding:{$ctaPad}px 40px;text-align:{$ctaAlign}\">"
                       . $ctaOverlayHtml
                       . "<div style=\"position:relative;z-index:1\">"
                       . "<h2 style=\"color:{$ctaTitleC};font-size:{$ctaTitleSz}px;font-weight:700;margin:0 0 12px;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaTitle) . "</h2>"
                       . "<p style=\"color:{$ctaSubC};font-size:{$ctaSubSz}px;margin:0 0 24px;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaSubtitle) . "</p>"
                       . "<a href=\"" . htmlspecialchars($ctaBtnUrl) . "\" style=\"display:inline-block;background:{$ctaBtnBg};color:{$ctaBtnColor};padding:12px 32px;border-radius:8px;font-size:16px;font-weight:600;text-decoration:none;font-family:Vazirmatn,Tahoma,sans-serif\">" . htmlspecialchars($ctaBtnText) . "</a>"
                       . "</div>"
                       . "</div>";
                break;

            case 'price-table':
                // طبق قانون ۴.۷ RULES.md — رندرر این ویجت به
                // modules/ArtMentor/Resources/views/widgets/price-table.blade.php
                // منتقل شده. @include این‌جا کار نمی‌کنه چون pbRenderWidget()
                // یک تابع خام PHP داخل @php است، نه یک Blade view — به‌جاش از
                // helper سراسری view() استفاده می‌شه (از هر جای PHP کار می‌کنه).
                $html .= view('artmentor::widgets.price-table', ['content' => $content, 'widget' => $widget])->render();
                break;

            case 'portfolio':
                // «نمونه کار» (Portfolio المنتور پرو) — فایل مستقل (قانون ۴.۷)؛ همان view
                // پیش‌نمایش کانواس (PageBuilderController::portfolioPreview) را هم می‌سازد.
                $html .= view('artmentor::widgets.portfolio', ['content' => $content, 'widget' => $widget])->render();
                break;

            // ویجت‌های «جلوه‌های تعاملی» (۲۰۲۶-۱۱-۰۷) — هر کدام فایل مستقل (قانون ۴.۷).
            case 'scroll-sequence':
            case 'gallery-3d':
            case 'stacked-cards':
            case 'dot-globe':
            case 'back-to-top':
            case 'post-content':
            case 'reading-progress':
            case 'comments':
            case 'aparat-video':
            case 'breadcrumb':
            case 'post-meta':
            case 'language-switcher':
                $html .= view('artmentor::widgets.' . $widget['widget'], ['content' => $content, 'widget' => $widget, 'loopRecord' => $loopRecord])->render();
                break;

            case 'testimonial-carousel':
                $tcItems      = $content['items']       ?? [];
                $tcAutoplay   = !empty($content['autoplay']);
                $tcInterval   = (int)($content['interval'] ?? 4000);
                $tcArrows     = !empty($content['showArrows']);
                $tcDots       = !empty($content['showDots']);
                $tcRating     = !empty($content['showRating']);
                $tcAvatar     = !empty($content['showAvatar']);
                $tcBg         = $content['bgColor']     ?? '#f8fafc';
                $tcCardBg     = $content['cardBg']      ?? '#ffffff';
                $tcTextColor  = $content['textColor']   ?? '#374151';
                $tcNameColor  = $content['nameColor']   ?? '#1e293b';
                $tcRoleColor  = $content['roleColor']   ?? '#6b7280';
                $tcStarColor  = $content['starColor']   ?? '#f59e0b';
                $tcRadius     = (int)($content['borderRadius'] ?? 12);
                $tcShadow     = !empty($content['cardShadow']);
                $tcUid        = 'tc_' . ($widget['id'] ?? uniqid());

                $tcItemsJson  = json_encode($tcItems, JSON_UNESCAPED_UNICODE);
                $tcAutoStr    = $tcAutoplay ? 'true' : 'false';
                $tcArrowStr   = $tcArrows   ? 'true' : 'false';
                $tcDotStr     = $tcDots     ? 'true' : 'false';
                $tcRatStr     = $tcRating   ? 'true' : 'false';
                $tcAvaStr     = $tcAvatar   ? 'true' : 'false';
                $tcShadowStr  = $tcShadow   ? 'box-shadow:0 4px 20px rgba(0,0,0,0.08)' : '';

                $html .= "<div class=\"pb-widget-testimonial-carousel\" id=\"{$tcUid}\" style=\"background:{$tcBg};border-radius:{$tcRadius}px;padding:24px;direction:rtl;font-family:Vazirmatn,Tahoma,sans-serif\">"
                       . "<div id=\"{$tcUid}_card\" style=\"background:{$tcCardBg};border-radius:{$tcRadius}px;padding:24px;{$tcShadowStr}\"></div>"
                       . "<div id=\"{$tcUid}_nav\" style=\"display:flex;justify-content:space-between;align-items:center;margin-top:14px\"></div>"
                       . "<script>"
                       . "(function(){"
                       . "var items=" . $tcItemsJson . ";"
                       . "var idx=0,timer=null;"
                       . "var card=document.getElementById('" . $tcUid . "_card');"
                       . "var nav=document.getElementById('" . $tcUid . "_nav');"
                       . "if(!items.length||!card)return;"
                       . "function stars(r){"
                       . "var s='';for(var i=1;i<=5;i++){s+='<span style=\"color:'+(i<=r?'" . $tcStarColor . "':'#d1d5db')+'\">★</span>';}return s;"
                       . "}"
                       . "function render(){"
                       . "var it=items[idx];"
                       . "var html='';"
                       . ($tcRating ? "html+='<div style=\"margin-bottom:10px\">'+stars(it.rating||5)+'</div>';" : '')
                       . "html+='<p style=\"color:" . $tcTextColor . ";font-size:14px;line-height:1.7;margin:0 0 14px\">'+(it.text||'')+'</p>';"
                       . "html+='<div style=\"display:flex;align-items:center;gap:10px\">';"
                       . ($tcAvatar ? "if(it.avatar){html+='<img src=\"'+it.avatar+'\" style=\"width:40px;height:40px;border-radius:50%;object-fit:cover\">';}else{html+='<div style=\"width:40px;height:40px;border-radius:50%;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:14px;color:#9ca3af\">👤</div>';}" : '')
                       . "html+='<div><div style=\"font-weight:600;font-size:14px;color:" . $tcNameColor . "\">'+(it.name||'')+'</div><div style=\"font-size:12px;color:" . $tcRoleColor . "\">'+(it.role||'')+'</div></div>';"
                       . "html+='</div>';"
                       . "card.innerHTML=html;"
                       . "renderNav();"
                       . "}"
                       . "function renderNav(){"
                       . "var n='';"
                       . ($tcArrows ? "n+='<button onclick=\"prev()\" style=\"background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:16px\">‹</button>';" : "n+='<span></span>';")
                       . ($tcDots ? "n+='<div style=\"display:flex;gap:6px\">';for(var d=0;d<items.length;d++){n+='<button onclick=\"go('+d+')\" style=\"width:8px;height:8px;border-radius:50%;border:none;cursor:pointer;background:'+(d===idx?'#6366f1':'#d1d5db')+'\"></button>';}n+='</div>';" : "n+='<span></span>';")
                       . ($tcArrows ? "n+='<button onclick=\"next()\" style=\"background:rgba(0,0,0,.07);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;font-size:16px\">›</button>';" : "n+='<span></span>';")
                       . "nav.innerHTML=n;"
                       . "}"
                       . "window.next=function(){idx=(idx+1)%items.length;render();};"
                       . "window.prev=function(){idx=(idx-1+items.length)%items.length;render();};"
                       . "window.go=function(i){idx=i;render();};"
                       . "render();"
                       . ($tcAutoplay ? "timer=setInterval(function(){idx=(idx+1)%items.length;render();},{$tcInterval});" : '')
                       . "})();"
                       // 🐛 همون باگ «</script> با بک‌اسلش» که در case 'toc'
                       // پیدا و رفع شد — اینجا هم عیناً وجود داشت.
                       . "</script>"
                       . "</div>";
                break;

            // ── Header Widgets ────────────────────────────────────────────────────
            case 'site-logo':
                $logoUrl       = $content['logoUrl']       ?? '';
                $logoAlt       = htmlspecialchars($content['alt']  ?? 'لوگوی سایت', ENT_QUOTES);
                $logoWidth     = (int)($content['width']   ?? 140);
                $showSiteName  = !empty($content['showSiteName']);
                $siteNameColor = $content['siteNameColor'] ?? '#1e293b';

                // fallback: use site logo from settings if not explicitly set
                if (empty($logoUrl)) {
                    try {
                        $logoUrl = \App\Models\Setting::get('site_logo', '');
                    } catch (\Throwable $e) {
                        $logoUrl = '';
                    }
                }

                // Elementor-style Home/Custom/None link control. Old data
                // (saved before this field existed) has no linkType — its
                // old free-text $content['link'] default was always '/',
                // which is what 'home' resolves to anyway, so treating
                // missing linkType as 'home' is a safe, visually-identical
                // upgrade path.
                $linkType = $content['linkType'] ?? 'home';
                $logoLink = match ($linkType) {
                    'none'   => null,
                    'custom' => htmlspecialchars($content['link'] ?? '/', ENT_QUOTES),
                    default  => htmlspecialchars(url('/'), ENT_QUOTES),
                };

                if (!empty($logoUrl)) {
                    // ۲۰۲۶-۱۱-۱۵: لوگو در همه‌ی ۱۰۰۶ صفحه‌ی سایت بدون width/height بود (۲ تا ۳ بار
                    // در هر صفحه). عرضش با CSS رزرو می‌شد ولی ارتفاعش نه، پس تا لحظه‌ی رسیدن فایل
                    // می‌توانست سربرگ را جابه‌جا کند. فقط ابعاد اضافه می‌شود (نه loading/fetchpriority):
                    // لوگو بالای صفحه است و lazy کردنش به LCP ضربه می‌زند.
                    $img = "<img src=\"" . htmlspecialchars($logoUrl, ENT_QUOTES) . "\""
                         . \App\Support\ImageAttrs::dimensions($logoUrl)
                         . " alt=\"{$logoAlt}\" style=\"width:{$logoWidth}px;max-height:70px;object-fit:contain\">";
                    $html .= $logoLink !== null ? "<a href=\"{$logoLink}\" style=\"display:inline-block\">{$img}</a>" : $img;
                } elseif ($showSiteName) {
                    $siteName = htmlspecialchars(config('app.name', 'سایت'), ENT_QUOTES);
                    $nameEl = "<span style=\"font-size:22px;font-weight:700;color:{$siteNameColor}\">{$siteName}</span>";
                    $html .= $logoLink !== null ? "<a href=\"{$logoLink}\" style=\"text-decoration:none\">{$nameEl}</a>" : $nameEl;
                }
                break;

            case 'nav-menu':
                // ادامه ۱۴۹ — بازسازی کامل با المنتور واقعی: هر ۳ چیدمان
                // (افقی/عمودی/کشویی-آکاردئونی)، زیرمنوهای واقعاً تودرتو
                // (از همون schema که resources/views/components/theme/
                // header.blade.php هم استفاده می‌کنه — children بازگشتی)،
                // Pointer با ۷ گزینه (انیمیشن ساده، طبق تأیید کاربر)،
                // نشانگر زیرمنو، Breakpoint قابل‌انتخاب (موبایل/تبلت/
                // هیچ‌کدام) مستقل از سیستم ریسپانسیو کلی پروژه، و همبرگر
                // موبایل واقعاً کلیک‌پذیر.
                $menuLocation = $content['menuLocation'] ?? ($content['menuSlug'] ?? 'main_menu');
                $layout       = $content['layout'] ?? ($content['direction'] ?? 'horizontal');
                if (!in_array($layout, ['horizontal', 'vertical', 'dropdown'], true)) {
                    $layout = 'horizontal';
                }
                $align        = $content['align']        ?? 'right';
                $pointer      = $content['pointer']       ?? 'underline';
                // ادامه ۱۵۴ — انیمیشن Pointer (وابسته به نوع Pointer)
                $pointerAnimation = $content['pointerAnimation'] ?? 'grow';
                $breakpoint   = $content['breakpoint']    ?? 'mobile';

                // ادامه ۱۶۷ — طبق درخواست صریح کاربر، آیتم‌های منو دیگه
                // به‌صورت پیش‌فرض هاور/فعال آبی ندارن؛ فقط رنگ عادی
                // (linkColor) پیش‌فرض واقعی داره. اگه کاربر خودش صریحاً
                // یک رنگ هاور/فعال انتخاب کنه، همون اعمال می‌شه — وگرنه
                // این دو خالی می‌مونن و هیچ‌جای پایین‌تر نباید بی‌صدا به
                // آبی fallback کنه (هر جا این دو استفاده می‌شن، فالبک
                // نهایی باید $linkColor باشه، نه یک رنگ هاردکد).
                $linkColor       = $content['linkColor']       ?? '#1e293b';
                $linkColorHover  = ($content['linkColorHover'] ?? '') ?: ($content['hoverColor'] ?? '');
                $linkColorActive = $content['linkColorActive'] ?? '';
                // ادامه ۱۵۰ — اندازه فونت/پدینگ افقی/عمودی از عدد ساده به
                // {value,unit} تبدیل شدن؛ چون این رندرر مستقیم از DB
                // می‌خونه (بدون عبور از backfillWidgetFields سمت JS)، باید
                // هم شکل جدید (آرایه) هم دیتای خیلی قدیمی (عدد خام) رو
                // امن پشتیبانی کنه.
                $sizeWithUnit = static function ($raw, $fallbackValue): string {
                    if (is_array($raw)) {
                        $v = $raw['value'] ?? $fallbackValue;
                        $u = $raw['unit'] ?? 'px';
                        return $v . $u;
                    }
                    return (is_numeric($raw) ? $raw : $fallbackValue) . 'px';
                };
                $fontSize        = $sizeWithUnit($content['fontSize'] ?? null, 14);
                $fontWeight      = (int)($content['fontWeight'] ?? 500);
                $padX            = $sizeWithUnit($content['itemPaddingX'] ?? null, 16);
                $padY            = $sizeWithUnit($content['itemPaddingY'] ?? null, 10);
                // ادامه ۱۵۶ — itemGap از عدد ساده به {value,unit} ارتقا یافت
                // (بازسازی «منوی اصلی»)؛ $sizeWithUnit از قبل هم شکل جدید
                // (آرایه) هم دیتای خیلی قدیمی (عدد خام) رو امن پشتیبانی می‌کنه.
                $itemGap         = $sizeWithUnit($content['itemGap'] ?? null, 8);
                $pointerColor    = ($content['pointerColor'] ?? '') ?: '#1967d2';

                // ادامه ۱۵۶ — تایپوگرافی سفارشیِ «منوی اصلی» (پنل pencil-toggle
                // در تب استایل)؛ هر فیلد فقط وقتی واقعاً مقدار داره اعمال
                // می‌شه، وگرنه از استایل پایه‌ی سایت ارث می‌بره (دقیقاً همون
                // قرارداد heading).
                $sizeWithUnitOptional = static function ($raw): string {
                    if (is_array($raw) && isset($raw['value']) && $raw['value'] !== '' && $raw['value'] !== null) {
                        return $raw['value'] . ($raw['unit'] ?? 'px');
                    }
                    return '';
                };
                $navFontFamily      = $content['fontFamily'] ?? '';
                $navTextTransform   = $content['textTransform'] ?? '';
                $navFontStyleCss    = $content['fontStyle'] ?? '';
                $navTextDecoration  = $content['textDecoration'] ?? '';
                $navLineHeight      = $sizeWithUnitOptional($content['lineHeight'] ?? null);
                $navLetterSpacing   = $sizeWithUnitOptional($content['letterSpacing'] ?? null);
                $navWordSpacing     = $sizeWithUnitOptional($content['wordSpacing'] ?? null);
                $navTypoCss = ($navFontFamily ? "font-family:'{$navFontFamily}',Vazirmatn,sans-serif;" : '')
                    . ($navTextTransform ? "text-transform:{$navTextTransform};" : '')
                    . ($navFontStyleCss ? "font-style:{$navFontStyleCss};" : '')
                    . ($navTextDecoration ? "text-decoration:{$navTextDecoration};" : '')
                    . ($navLineHeight ? "line-height:{$navLineHeight};" : '')
                    . ($navLetterSpacing ? "letter-spacing:{$navLetterSpacing};" : '')
                    . ($navWordSpacing ? "word-spacing:{$navWordSpacing};" : '');
                $indicatorSize   = $sizeWithUnit($content['indicatorSize'] ?? null, 10);
                $itemDivider     = !empty($content['itemDivider']);

                $dropdownBg        = ($content['dropdownBg'] ?? '') ?: '#ffffff';
                $dropdownDistance  = (int)($content['dropdownDistance'] ?? 8);
                $dropdownRadius    = (int)($content['dropdownRadius'] ?? 8);
                $dropdownMinWidth  = (int)($content['dropdownMinWidth'] ?? 200);
                $dropdownItemPad   = (int)($content['dropdownItemPadding'] ?? 10);
                $dropdownShadow    = !isset($content['dropdownShadow']) || !empty($content['dropdownShadow']);
                $dropdownIndColor  = ($content['dropdownIndicatorColor'] ?? '') ?: $linkColor;

                // ادامه ۱۶۲ — استایل مستقلِ ردیف‌های زیرمنو/پنل موبایل («موبایل»،
                // دومین آکاردئون تب استایل). آینه‌ی دقیق pagebuilder.js —
                // فال‌بک هر فیلد خالی، همون مقدار top-level که این ردیف‌ها
                // *قبل* از این فیچر استفاده می‌کردن (صفر رگرسیون بصری).
                $ddPadX      = $sizeWithUnitOptional($content['dropdownPaddingX'] ?? null) ?: $padX;
                $ddPadY      = $sizeWithUnitOptional($content['dropdownPaddingY'] ?? null) ?: ($dropdownItemPad . 'px');
                $ddFontSize  = $sizeWithUnit($content['dropdownFontSize'] ?? null, 14);
                $ddFontWeight = (int)($content['dropdownFontWeight'] ?? 400);
                $ddFontFamily = $content['dropdownFontFamily'] ?? '';
                $ddTextTransform = $content['dropdownTextTransform'] ?? '';
                $ddFontStyleCss  = $content['dropdownFontStyle'] ?? '';
                $ddTextDecoration = $content['dropdownTextDecoration'] ?? '';
                $ddLineHeight    = $sizeWithUnitOptional($content['dropdownLineHeight'] ?? null);
                $ddLetterSpacing = $sizeWithUnitOptional($content['dropdownLetterSpacing'] ?? null);
                $ddWordSpacing   = $sizeWithUnitOptional($content['dropdownWordSpacing'] ?? null);
                $ddTypoCss = ($ddFontFamily ? "font-family:'{$ddFontFamily}',Vazirmatn,sans-serif;" : '')
                    . ($ddTextTransform ? "text-transform:{$ddTextTransform};" : '')
                    . ($ddFontStyleCss ? "font-style:{$ddFontStyleCss};" : '')
                    . ($ddTextDecoration ? "text-decoration:{$ddTextDecoration};" : '')
                    . ($ddLineHeight ? "line-height:{$ddLineHeight};" : '')
                    . ($ddLetterSpacing ? "letter-spacing:{$ddLetterSpacing};" : '')
                    . ($ddWordSpacing ? "word-spacing:{$ddWordSpacing};" : '');
                $ddBorder = $content['dropdownBorder'] ?? [];
                $ddBorderCss = '';
                if (!empty($ddBorder['type']) && $ddBorder['type'] !== 'none') {
                    $w = $ddBorder['width'] ?? [];
                    $ddBorderCss = "border-style:{$ddBorder['type']};border-color:" . ($ddBorder['color'] ?? '#e5e7eb') . ';'
                        . 'border-top-width:' . ($w['top'] ?? 0) . 'px;'
                        . 'border-right-width:' . ($w['right'] ?? 0) . 'px;'
                        . 'border-bottom-width:' . ($w['bottom'] ?? 0) . 'px;'
                        . 'border-left-width:' . ($w['left'] ?? 0) . 'px;';
                }
                $ddRadius = $content['dropdownBorderRadius'] ?? [];
                $ddRadiusHasValue = false;
                foreach (['tl', 'tr', 'br', 'bl'] as $k) {
                    if (isset($ddRadius[$k]) && $ddRadius[$k] !== '') { $ddRadiusHasValue = true; break; }
                }
                $ddRadiusUnit = $ddRadius['unit'] ?? 'px';
                $ddRadiusCss = $ddRadiusHasValue
                    ? 'border-radius:' . ($ddRadius['tl'] ?? 0) . $ddRadiusUnit . ' ' . ($ddRadius['tr'] ?? 0) . $ddRadiusUnit . ' ' . ($ddRadius['br'] ?? 0) . $ddRadiusUnit . ' ' . ($ddRadius['bl'] ?? 0) . $ddRadiusUnit . ';'
                    : '';
                $ddShadow = $content['dropdownItemShadow'] ?? [];
                // ادامه ۱۶۶ — `?:` نه فقط `??` (رشته‌ی خالی هم باید
                // fallback بگیره)؛ Y/Blur هم‌راستا با defaultWidget() به
                // 4/16 (نه 0) fallback می‌کنن.
                $ddShadowCss = !empty($ddShadow['enabled'])
                    ? 'box-shadow:' . (!empty($ddShadow['inset']) ? 'inset ' : '') . (($ddShadow['x'] ?? '') ?: 0) . 'px ' . (($ddShadow['y'] ?? '') ?: 4) . 'px ' . (($ddShadow['blur'] ?? '') ?: 16) . 'px ' . (($ddShadow['spread'] ?? '') ?: 0) . 'px ' . (($ddShadow['color'] ?? '') ?: 'rgba(0,0,0,0.1)') . ';'
                    : '';
                $ddRowExtraCss = $ddBorderCss . $ddRadiusCss . $ddShadowCss . $ddTypoCss;
                // رنگ متن/پس‌زمینه‌ی هر ردیف — حالت عادی/فعال inline (همون
                // درسِ ادامه ۱۶۰/۱۶۱: بدون !important، قانون هاور CSS
                // هیچ‌وقت واقعاً روی رنگ inline غالب نمی‌شه، پایین‌تر جدا).
                $ddItemColor = static function (bool $isActive) use ($content, $linkColor, $linkColorActive): string {
                    if ($isActive) {
                        // ادامه ۱۶۷ — $linkColorActive الان می‌تونه خالی
                        // باشه (پیش‌فرض جدید)؛ فالبک نهایی باید $linkColor
                        // باشه، نه یک رشته‌ی خالی (که color:; نامعتبر می‌سازه).
                        return ($content['dropdownTextColorActive'] ?? '') ?: (($content['dropdownTextColor'] ?? '') ?: ($linkColorActive ?: $linkColor));
                    }
                    return ($content['dropdownTextColor'] ?? '') ?: $linkColor;
                };
                $ddItemBg = static function (bool $isActive) use ($content): string {
                    if ($isActive) {
                        return ($content['dropdownItemBgActive'] ?? '') ?: (($content['dropdownItemBg'] ?? '') ?: 'transparent');
                    }
                    return ($content['dropdownItemBg'] ?? '') ?: 'transparent';
                };
                $ddBorderHover = $content['dropdownBorderHover'] ?? [];
                $ddBorderHoverCss = '';
                if (!empty($ddBorderHover['type']) && $ddBorderHover['type'] !== 'none') {
                    $wh = $ddBorderHover['width'] ?? [];
                    $ddBorderHoverCss = "border-style:{$ddBorderHover['type']}!important;border-color:" . ($ddBorderHover['color'] ?? '#e5e7eb') . '!important;'
                        . 'border-top-width:' . ($wh['top'] ?? 0) . 'px!important;'
                        . 'border-right-width:' . ($wh['right'] ?? 0) . 'px!important;'
                        . 'border-bottom-width:' . ($wh['bottom'] ?? 0) . 'px!important;'
                        . 'border-left-width:' . ($wh['left'] ?? 0) . 'px!important;';
                }
                $ddShadowHover = $content['dropdownItemShadowHover'] ?? [];
                $ddShadowHoverCss = !empty($ddShadowHover['enabled'])
                    ? 'box-shadow:' . (!empty($ddShadowHover['inset']) ? 'inset ' : '') . (($ddShadowHover['x'] ?? '') ?: 0) . 'px ' . (($ddShadowHover['y'] ?? '') ?: 4) . 'px ' . (($ddShadowHover['blur'] ?? '') ?: 16) . 'px ' . (($ddShadowHover['spread'] ?? '') ?: 0) . 'px ' . (($ddShadowHover['color'] ?? '') ?: 'rgba(0,0,0,0.1)') . '!important;'
                    : '';
                // ادامه ۱۶۷ — $linkColorHover الان می‌تونه خالی باشه؛ فالبک
                // نهایی $linkColor است (یعنی «بدون تغییر رنگ روی هاور»).
                $ddHoverColor = ($content['dropdownTextColorHover'] ?? '') ?: (($content['dropdownTextColor'] ?? '') ?: ($linkColorHover ?: $linkColor));
                $ddHoverBg    = ($content['dropdownItemBgHover'] ?? '') ?: (($content['dropdownItemBg'] ?? '') ?: 'transparent');

                $toggleIcon        = $content['toggleIcon'] ?? 'fa-solid fa-bars';
                // 🐛 رفع باگ واقعی + بازسازی «کشویی» — دقیقاً مطابق توضیح
                // کاربر از رفتار واقعی المنتور: کل منو (نه فقط زیرمنوها) پشت
                // یک همبرگر تکی جمع می‌شه، مستقل از breakpoint؛ کلیک روش
                // پنل زیرش رو باز می‌کنه؛ خودِ آیکون با باز شدن پنل به
                // ضربدر تبدیل می‌شه.
                $toggleIconClose   = $content['toggleIconClose'] ?? 'fa-solid fa-xmark';
                // ادامه ۱۵۴ — آیکون state-aware (رنگ هاور مستقل + آیکون
                // مستقل هاور، طبق بازسازی کامل زیربخش «دکمه تغییر»)
                $toggleIconHover   = $content['toggleIconHover'] ?? '';
                $toggleColorHover  = $content['toggleColorHover'] ?? '';
                // ادامه ۱۷۰ — «انیمیشن هاور» تب هاورِ «دکمه تغییر»؛ یک
                // کلاس CSS خالص (pb-hover-anim-*، در builder-animations.css
                // — همون فایلی که ویجت آیکون هم استفاده می‌کنه)، فعال با
                // :hover/:focus/:active واقعی روی خودِ دکمه.
                $toggleHoverAnimation = $content['toggleHoverAnimation'] ?? '';
                $toggleHoverAnimClass = $toggleHoverAnimation ? ' pb-hover-anim-' . htmlspecialchars($toggleHoverAnimation, ENT_QUOTES) : '';
                $toggleFullWidth   = !isset($content['toggleFullWidth']) || !empty($content['toggleFullWidth']);
                $toggleColor       = ($content['toggleColor'] ?? '') ?: '#1e293b';
                $toggleColorActive = ($content['toggleColorActive'] ?? '') ?: '#1967d2';
                // ادامه ۱۶۳ — toggleSize از یک عدد ساده به {value,unit}
                // ارتقا یافت (طبق عکس ۷۰: دراپ‌داون واحد واقعی داره)؛ چون
                // این رندرر مستقیم از DB می‌خونه (بدون backfillWidgetFields
                // سمت JS)، هم شکل جدید هم عدد خام قدیمی امن پشتیبانی می‌شه.
                $toggleSizeRaw     = $content['toggleSize'] ?? 22;
                if (is_array($toggleSizeRaw)) {
                    $toggleSize     = (int)($toggleSizeRaw['value'] ?? 22);
                    $toggleSizeUnit = $toggleSizeRaw['unit'] ?? 'px';
                } else {
                    $toggleSize     = (int)$toggleSizeRaw;
                    $toggleSizeUnit = 'px';
                }
                $toggleSizeCss     = $toggleSize . $toggleSizeUnit;
                $mobileBg          = ($content['mobileBg'] ?? '') ?: '#ffffff';

                // ادامه ۱۶۳ — آکاردئون «دکمه همبرگر» تب استایل، طبق عکس
                // ۷۰: پس‌زمینه/عرض‌کادر state-aware (نرمال/هاور)، اندازه/
                // انحنای‌حاشیه ساده (بدون state). رنگ حاشیه ثابت (بدون
                // فیلد جدا، عکس فقط «عرض کادر» رو نشون می‌داد).
                $toggleBg          = ($content['toggleBg'] ?? '') ?: 'transparent';
                $toggleBgHover     = $content['toggleBgHover'] ?? '';
                $toggleBWRaw       = $content['toggleBorderWidth'] ?? [];
                $toggleBWVal       = is_array($toggleBWRaw) ? (float)($toggleBWRaw['value'] ?? 0) : 0;
                $toggleBWUnit      = is_array($toggleBWRaw) ? ($toggleBWRaw['unit'] ?? 'px') : 'px';
                $toggleBWHoverRaw  = $content['toggleBorderWidthHover'] ?? [];
                $toggleBWHoverVal  = is_array($toggleBWHoverRaw) && isset($toggleBWHoverRaw['value']) ? (float)$toggleBWHoverRaw['value'] : $toggleBWVal;
                $toggleBWHoverUnit = is_array($toggleBWHoverRaw) ? ($toggleBWHoverRaw['unit'] ?? $toggleBWUnit) : $toggleBWUnit;
                $toggleBorderCss      = $toggleBWVal > 0 ? "border:{$toggleBWVal}{$toggleBWUnit} solid #e5e7eb;" : 'border:none;';
                $toggleBorderHoverCss = $toggleBWHoverVal > 0
                    ? "border:{$toggleBWHoverVal}{$toggleBWHoverUnit} solid #e5e7eb!important;"
                    : ($toggleBWVal > 0 ? 'border:none!important;' : '');
                $toggleRadiusRaw   = $content['toggleBorderRadius'] ?? [];
                $toggleRadiusVal   = is_array($toggleRadiusRaw) ? (float)($toggleRadiusRaw['value'] ?? 0) : 0;
                $toggleRadiusUnit  = is_array($toggleRadiusRaw) ? ($toggleRadiusRaw['unit'] ?? 'px') : 'px';
                $toggleRadiusCss   = "border-radius:{$toggleRadiusVal}{$toggleRadiusUnit};";
                // ترازبندی مستقل خودِ دکمه‌ی همبرگر — جدا از $align که فقط
                // چیدمان لینک‌های خودِ منوئه (دقیقاً مطابق اسکرین‌شات واقعی
                // المنتور: «ترازبندی دکمه» یک فیلد کاملاً جداست).
                $toggleAlign    = $content['toggleAlign'] ?? 'center';
                $toggleJustify  = $toggleAlign === 'left' ? 'flex-end' : ($toggleAlign === 'right' ? 'flex-start' : 'center');

                // ادامه ۱۵۴ — «نشانگر زیرمنو» دیگه یک enum نیست، خودِ کلاس
                // آیکونه (آیکون‌پیکر واقعی). چون این رندرر مستقیم از DB
                // می‌خونه (بدون عبور از backfillWidgetFields سمت JS)، باید
                // هم مقدار جدید (کلاس خام) هم دیتای خیلی قدیمی (enum) رو
                // امن پشتیبانی کنه — دقیقاً همون نگاشتی که قبلاً
                // INDICATOR_ICONS تولید می‌کرد.
                $legacySubIndicator = ['none' => '', 'classic' => 'fa-solid fa-caret-down', 'chevron' => 'fa-solid fa-chevron-down', 'angle' => 'fa-solid fa-angle-down', 'plus' => 'fa-solid fa-plus'];
                $rawSubIndicator = $content['subIndicator'] ?? 'fa-solid fa-chevron-down';
                $indicatorClass = array_key_exists($rawSubIndicator, $legacySubIndicator) ? $legacySubIndicator[$rawSubIndicator] : $rawSubIndicator;

                $menuItems = [];
                if ($menuLocation) {
                    try {
                        $menuModel = \App\Models\Menu::where('location', $menuLocation)->first();
                        if ($menuModel) {
                            $menuItems = $menuModel->items ?? [];
                        }
                    } catch (\Throwable $e) {
                        $menuItems = [];
                    }
                }

                $uid = 'nm_' . ($widget['id'] ?? uniqid());
                $breakpointPx = $breakpoint === 'tablet' ? 1024 : ($breakpoint === 'mobile' ? 767 : 0);
                $justify = $align === 'left' ? 'flex-end' : ($align === 'center' ? 'center' : ($align === 'justify' ? 'space-between' : 'flex-start'));
                // 🐛 رفع باگ واقعی — پیدا شد حین تست end-to-end با URL='/'
                // (خانه): `ltrim('/','/')` رشته‌ی خالی می‌ده، پس الگوی
                // request()->is(''.'*') === request()->is('*') می‌شد که با
                // *هر* آدرسی مچ می‌شه — یعنی لینک خانه همیشه، حتی توی
                // صفحات دیگه، «فعال» نشون داده می‌شد.
                $isActiveUrl = static function (string $url): bool {
                    if ($url === '' || $url === '#') {
                        return false;
                    }
                    $path = ltrim($url, '/');
                    return $path === '' ? request()->is('/') : request()->is($path . '*');
                };

                // زیرمنوی آکاردئونی — برای چیدمان «کشویی» و پنل موبایل، هر دو.
                // ادامه ۱۶۲ — «موبایل» یعنی این منوی کامل (هر عمقی) رو
                // تحت‌تأثیر می‌ذاره، پس همه‌ی ردیف‌های buildAccordion از
                // فیلدهای dropdown استفاده می‌کنن (نه linkColor/... منوی
                // اصلی)، دقیقاً آینه‌ی pagebuilder.js.
                $buildAccordion = function (array $list, int $depth) use (&$buildAccordion, $uid, $indicatorClass, $dropdownIndColor, $indicatorSize, $ddFontSize, $ddFontWeight, $ddPadX, $ddPadY, $ddRowExtraCss, $ddItemColor, $ddItemBg, $isActiveUrl): string {
                    if (empty($list)) {
                        return '';
                    }
                    $out = '<ul style="list-style:none;margin:0;padding:0;' . ($depth > 0 ? 'padding-right:16px;' : '') . '">';
                    foreach (array_values($list) as $i => $it) {
                        $itemUid = "{$uid}_acc_{$depth}_{$i}";
                        $kids    = $it['children'] ?? [];
                        $hasKids = !empty($kids);
                        $label   = htmlspecialchars($it['label'] ?? $it['title'] ?? '', ENT_QUOTES);
                        $url     = htmlspecialchars($it['url'] ?? $it['href'] ?? '#', ENT_QUOTES);
                        $active  = $isActiveUrl($url);
                        $icon    = ($hasKids && $indicatorClass) ? "<i class=\"{$indicatorClass}\" data-nm-caret style=\"font-size:{$indicatorSize};color:{$dropdownIndColor};transition:transform .2s\"></i>" : '';
                        $out .= "<li class=\"pb-nm-ddli\" style=\"border-bottom:1px solid rgba(0,0,0,.06);position:relative\">"
                              . "<a href=\"{$url}\"" . ($hasKids ? " data-nm-toggle=\"{$itemUid}\"" : '') . " class=\"pb-nm-link pb-nm-dditem" . ($active ? ' pb-nm-active' : '') . "\" style=\"display:flex;align-items:center;justify-content:space-between;gap:6px;padding:{$ddPadY} {$ddPadX};color:" . $ddItemColor($active) . ";background-color:" . $ddItemBg($active) . ";font-size:{$ddFontSize};font-weight:{$ddFontWeight};text-decoration:none;{$ddRowExtraCss}\">"
                              . "<span>{$label}</span>{$icon}</a>";
                        if ($hasKids) {
                            $out .= "<div data-nm-panel=\"{$itemUid}\" style=\"display:none;background:rgba(0,0,0,.02)\">" . $buildAccordion($kids, $depth + 1) . '</div>';
                        }
                        $out .= '</li>';
                    }
                    return $out . '</ul>';
                };

                // فهرست/فلای‌اوت hover-based (CSS خالص) — برای چیدمان افقی/عمودی
                // 🐛 رفع باگ واقعی («نمی‌شه به ساب‌منو رسید») — دقیقاً همون
                // رفع کانواس (pagebuilder.js): زیرمنو دیگه با margin از
                // والدش فاصله نمی‌گیره (که یک ناحیه‌ی «مرده»/بدون-هاور بین
                // `<li>` و زیرمنو می‌ساخت و باعث می‌شد قبل از رسیدن موس به
                // زیرمنو، :hover قطع بشه) — یک لایه‌ی «پل» نامرئی
                // (`pb-nm-fly-bridge`) بدون margin به `<li>` می‌چسبه و فاصله‌ی
                // بصری رو با padding (قابل‌هاور) شبیه‌سازی می‌کنه.
                // ۲۰۲۶-۱۱-۱۰ (کاهش حجم HTML) — منوی بزرگ (مثلاً ۱۱۷ آیتم) هر <li>/<a>/<i>/پل/پنل را با همان رشته‌ی
                // style inline تکرار می‌کرد (~۶۰۰ بایت در هر آیتم). حالا هر رشته‌ی style یکتا یک‌بار به کلاس
                // pb-nm-sN تبدیل می‌شود و قانونش در <style> همین ویجت می‌آید با سلکتور دو-ID
                // (#uid #uid_desktop .pb-nm-sN، specificity 2,1,0): اعلان‌ها دقیقاً همان‌اند؛ قانون‌های !important
                // (هاور/نمایش زیرمنو/@media) مثل قبل غالب‌اند و قانون‌های عادی دیگر — که قبلاً به inline می‌باختند —
                // به این سلکتور دو-ID هم می‌بازند. فقط فلای‌اوت دسکتاپ؛ آکاردئون موبایل/کشو دست‌نخورده.
                $nmStyleClasses = [];
                $nmIntern = function (string $style) use (&$nmStyleClasses): string {
                    if (!isset($nmStyleClasses[$style])) {
                        $nmStyleClasses[$style] = 'pb-nm-s' . count($nmStyleClasses);
                    }
                    return $nmStyleClasses[$style];
                };
                $buildFlyoutItem = null;
                $buildFlyout = function (array $list, int $depth) use (&$buildFlyout, &$buildFlyoutItem, $nmIntern, $layout, $justify, $itemGap, $dropdownDistance, $dropdownMinWidth, $dropdownBg, $dropdownRadius, $dropdownShadow): string {
                    if (empty($list)) {
                        return '';
                    }
                    if ($depth === 0) {
                        $rootStyle = 'display:flex;flex-direction:' . ($layout === 'vertical' ? 'column' : 'row') . ";justify-content:{$justify};gap:{$itemGap};";
                        $out = '<ul class="pb-nm-fly ' . $nmIntern("list-style:none;margin:0;padding:0;{$rootStyle}") . '">';
                        foreach (array_values($list) as $i => $it) {
                            $out .= $buildFlyoutItem($it, $depth, $i);
                        }
                        return $out . '</ul>';
                    }
                    $isHorizontalSub = $depth === 1 && $layout === 'horizontal';
                    $bridgeStyle = $isHorizontalSub
                        ? "position:absolute;top:100%;right:0;padding-top:{$dropdownDistance}px;display:none;z-index:50;"
                        : "position:absolute;top:0;right:100%;padding-right:{$dropdownDistance}px;display:none;z-index:50;";
                    $panelStyle = "list-style:none;margin:0;min-width:{$dropdownMinWidth}px;background:{$dropdownBg};border-radius:{$dropdownRadius}px;" . ($dropdownShadow ? 'box-shadow:0 8px 24px rgba(0,0,0,.12);' : '') . 'padding:6px;';
                    $out = '<div class="pb-nm-fly-bridge ' . $nmIntern($bridgeStyle) . '"><ul class="pb-nm-fly ' . $nmIntern($panelStyle) . '">';
                    foreach (array_values($list) as $i => $it) {
                        $out .= $buildFlyoutItem($it, $depth, $i);
                    }
                    return $out . '</ul></div>';
                };
                $buildFlyoutItem = function (array $it, int $depth, int $i = 0) use (&$buildFlyout, $nmIntern, $indicatorClass, $dropdownIndColor, $indicatorSize, $linkColor, $linkColorActive, $fontSize, $fontWeight, $padX, $padY, $navTypoCss, $isActiveUrl, $ddPadX, $ddPadY, $ddFontSize, $ddFontWeight, $ddRowExtraCss, $ddItemColor, $ddItemBg): string {
                    $kids    = $it['children'] ?? [];
                    $hasKids = !empty($kids);
                    $label   = htmlspecialchars($it['label'] ?? $it['title'] ?? '', ENT_QUOTES);
                    $url     = htmlspecialchars($it['url'] ?? $it['href'] ?? '#', ENT_QUOTES);
                    $active  = $isActiveUrl($url);
                    // ادامه ۱۶۲ — روی دسکتاپ فقط ساب‌منوها (depth>0) از
                    // فیلدهای «موبایل» استفاده می‌کنن؛ سطح‌بالا (depth===0)
                    // دست‌نخورده از منوی اصلی می‌مونه.
                    // ادامه ۱۶۷ — $linkColorActive ممکنه خالی باشه (پیش‌فرض
                    // جدید)؛ فالبک نهایی $linkColor است.
                    $color   = $depth === 0 ? ($active ? ($linkColorActive ?: $linkColor) : $linkColor) : $ddItemColor($active);
                    $bgCss   = $depth === 0 ? '' : ('background-color:' . $ddItemBg($active) . ';');
                    $extraCss = $depth === 0 ? '' : $ddRowExtraCss;
                    $rowFontSize   = $depth === 0 ? $fontSize : $ddFontSize;
                    $rowFontWeight = $depth === 0 ? $fontWeight : $ddFontWeight;
                    $icon    = ($hasKids && $indicatorClass) ? "<i class=\"{$indicatorClass} " . $nmIntern("font-size:{$indicatorSize};color:{$dropdownIndColor};" . ($depth > 0 ? 'transform:rotate(90deg);' : '')) . "\"></i>" : '';
                    $pad     = $depth === 0 ? "{$padY} {$padX}" : "{$ddPadY} {$ddPadX}";
                    // ادامه ۱۵۷ — «تقسیم‌کننده» دیگه اینجا (inline روی <li>)
                    // اعمال نمی‌شه؛ به یک قانون ::before مستقل توی <style>
                    // منتقل شد (چون یک خط با طول/رنگ/سبک مستقل نیاز داشت،
                    // نه فقط border ساده‌ی تمام‌ارتفاع) — رجوع کن به
                    // $dividerRule بالای همین case.
                    // ادامه ۱۵۸ — رفع نهایی «ساب‌منو بسته می‌شه/کلیک نمی‌شه»:
                    // به‌جای `.pb-c:has(.pb-nm-fly-item:hover)` (ادامه ۱۵۷)
                    // که هر حرکت موس رو مجبور به محاسبه‌ی مجدد یک سلکتور
                    // `:has()` روی *هر* کانتینر ریشه‌ی صفحه می‌کرد (یک
                    // عملیات سنگین که می‌تونه باعث تأخیر/جاماندن مرورگر از
                    // رویدادهای hover واقعی بشه — دقیقاً همون «قطع شدن وسط
                    // راه» که کاربر گزارش داد)، از mouseenter/mouseleave
                    // خام روی خودِ <li> استفاده شد. ⚠️ نسخه‌ی اول این رفع
                    // فقط نزدیک‌ترین `.pb-c` رو بالا می‌برد — با تست مستقیم
                    // (document.elementFromPoint روی دیتای واقعی صفحه‌ی
                    // کاربر) مشخص شد کافی نیست وقتی ویجت داخل یک کانتینر
                    // تودرتوئه (دقیقاً سناریوی واقعی: دو لایه‌ی `.pb-ci`/
                    // `.pb-c` قبل از `.site__body`). رفع نهایی: از خودِ
                    // `<li>` تا ریشه، *هر* `.pb-ci`ای (نه `.pb-c` — چون
                    // `.pb-ci`ست که z-index:2 واقعی داره) که رد می‌شه
                    // z-index می‌گیره، نه فقط نزدیک‌ترین.
                    // ۲۰۲۶-۱۱-۱۰: همین دو handler دیگر روی هر <li> تکرار نمی‌شوند — اسکریپت انتهای ویجت (پایین‌تر،
                    // «z-index هاور») همان کد را با addEventListener روی هر .pb-nm-fly-item می‌بندد.
                    $liClass = 'pb-nm-fly-item' . ($depth > 0 ? ' pb-nm-ddli' : '');
                    $itemClass = 'pb-nm-link' . ($depth > 0 ? ' pb-nm-dditem' : '') . ($active ? ' pb-nm-active' : '');
                    $out = '<li class="' . $liClass . ' ' . $nmIntern('position:relative') . '">'
                          . "<a href=\"{$url}\" class=\"{$itemClass} " . $nmIntern("display:flex;align-items:center;justify-content:space-between;gap:6px;padding:{$pad};color:{$color};{$bgCss}font-size:{$rowFontSize};font-weight:{$rowFontWeight};text-decoration:none;white-space:nowrap;border-radius:6px;position:relative;" . ($depth === 0 ? $navTypoCss : $extraCss)) . "\">"
                          . "<span>{$label}</span>{$icon}</a>";
                    if ($hasKids) {
                        $out .= $buildFlyout($kids, $depth + 1);
                    }
                    return $out . '</li>';
                };

                if (empty($menuItems)) {
                    $html .= "<span style=\"font-size:{$fontSize};color:#94a3b8;padding:{$padY} 0\">منو انتخاب نشده یا خالی است</span>";
                    break;
                }

                // «کشویی» یعنی همیشه جمع‌شده (مستقل از breakpoint)؛ افقی/
                // عمودی هم وقتی از نقطه‌شکست خودشون رد بشن، همون یک
                // مکانیزم toggle+پنل رو به ارث می‌برن (پایین‌تر، بخش
                // $mediaCss) — یک منبع واحد markup برای هر دو سناریو.
                $isDropdownLayout = $layout === 'dropdown';
                $desktopHtml = $isDropdownLayout ? '' : $buildFlyout($menuItems, 0);
                $mobileHtml  = $buildAccordion($menuItems, 0);

                // Pointer effect CSS — فقط برای چیدمان hover-based (افقی/
                // عمودی)؛ هم :hover هم .pb-nm-active (تعیین‌شده سمت سرور بر
                // اساس URL جاری، دقیقاً همون request()->is(...) که theme
                // header هم استفاده می‌کنه) با هم پوشش داده می‌شن.
                // ادامه ۱۵۴ — از pbPointerAnimationCss() (data-driven، بر
                // اساس pointerAnimation) استفاده می‌شه، نه ۴ شاخه‌ی هاردکد
                // قدیمی (که فقط یک انیمیشن ثابت به ازای هر pointer داشت).
                $pointerCss = '';
                if (!$isDropdownLayout && $pointer !== 'none') {
                    $base = ".pb-nm-{$uid} .pb-nm-fly>.pb-nm-fly-item>.pb-nm-link";
                    $state = "{$base}:hover,{$base}.pb-nm-active";
                    $pointerCss = pbPointerAnimationCss($base, $state, $pointer, $pointerAnimation, $padX, $pointerColor);
                }

                // ادامه ۱۵۷ — «تقسیم‌کننده» بازسازی کامل (Capture167، رفتار
                // واقعی Elementor Pro: Style/Width(ضخامت)/Height(طول)/رنگ).
                // ::before نه یک المان واقعیه، پس فقط از طریق <style> قابل
                // استایل‌دهی‌ه (نه inline روی خودِ <li>) — دقیقاً آینه‌ی JS.
                $dividerRule = '';
                if (!empty($content['itemDivider'])) {
                    $dividerStyleVal  = $content['itemDividerStyle'] ?? 'solid';
                    $dividerWidthCss  = $sizeWithUnit($content['itemDividerWidth'] ?? null, 1);
                    $dividerHeightCss = $sizeWithUnit($content['itemDividerHeight'] ?? null, 100);
                    // ⚠️ توجه: $sizeWithUnit فقط وقتی راه‌کار fallback واحد
                    // 'px' رو داره؛ itemDividerHeight پیش‌فرضش '%'ه، پس اگه
                    // دیتای ذخیره‌شده unit نداشته باشه (خیلی‌بعید، چون
                    // پیش‌فرض جدید همیشه unit داره)، به px برمی‌گرده نه %،
                    // یک لبه‌ی نظری بی‌خطر (فقط ظاهر کمی فرق می‌کنه، کرش نمی‌کنه).
                    $dividerColorCss  = ($content['itemDividerColor'] ?? '') ?: 'rgba(0,0,0,.15)';
                    // ادامه ۱۵۹ — رفع باگ واقعی: سلکتور قبلی
                    // (`.pb-nm-{uid} .pb-nm-fly>...`) با *هر* `<ul
                    // class="pb-nm-fly">`ای مچ می‌شد — چه لیست سطح‌بالا چه
                    // زیرمنوهای تودرتو (که داخل .pb-nm-fly-bridge هم همین
                    // کلاس رو دارن) — یعنی تقسیم‌کننده اشتباهاً بین آیتم‌های
                    // زیرمنو هم ظاهر می‌شد. `#{uid}_desktop` فقط یک بار،
                    // مستقیم دورِ `<ul class="pb-nm-fly">` سطح‌بالا هست —
                    // با `>` (فرزند مستقیم) این تمایز تضمین می‌شه.
                    $dividerSel = "#{$uid}_desktop>.pb-nm-fly>.pb-nm-fly-item:not(:first-child)::before";
                    $dividerRule = $layout === 'vertical'
                        ? "{$dividerSel}{content:'';position:absolute;top:0;left:50%;transform:translateY(-50%) translateX(-50%);width:{$dividerHeightCss};border-top:{$dividerWidthCss} {$dividerStyleVal} {$dividerColorCss}}"
                        : "{$dividerSel}{content:'';position:absolute;top:50%;right:0;transform:translateY(-50%) translateX(50%);height:{$dividerHeightCss};border-right:{$dividerWidthCss} {$dividerStyleVal} {$dividerColorCss}}";
                }

                // ادامه ۱۶۲ — تقسیم‌کننده‌ی ردیف‌های دراپ‌داون/موبایل، عیناً
                // همون منطق $dividerRule بالا («منوی اصلی»)، این‌بار روی
                // .pb-nm-ddli (کلاسی که فقط ردیف‌های داخل بریج/آکاردئون
                // دارن) — نیازی به `>` مستقیم برای اسکوپ‌کردن نیست، خودِ
                // کلاس همین کارو می‌کنه.
                $ddDividerRule = '';
                if (!empty($content['dropdownItemDivider'])) {
                    $ddDividerStyleVal  = $content['dropdownItemDividerStyle'] ?? 'solid';
                    $ddDividerWidthCss  = $sizeWithUnit($content['dropdownItemDividerWidth'] ?? null, 1);
                    $ddDividerColorCss  = ($content['dropdownItemDividerColor'] ?? '') ?: 'rgba(0,0,0,.15)';
                    $ddDividerRule = ".pb-nm-{$uid} .pb-nm-ddli:not(:first-child)::before{content:'';position:absolute;top:0;right:0;left:0;border-top:{$ddDividerWidthCss} {$ddDividerStyleVal} {$ddDividerColorCss}}";
                }
                // هاور ردیف‌های دراپ‌داون/موبایل — قانون CSS جدا با
                // !important (همون درسِ ادامه ۱۶۰/۱۶۱)، چون <a> همیشه رنگ
                // inline داره؛ حالت عادی/فعال بالا inline اعمال شدن.
                $ddHoverCss = ".pb-nm-{$uid} .pb-nm-dditem:hover{color:{$ddHoverColor}!important;background-color:{$ddHoverBg}!important;{$ddBorderHoverCss}{$ddShadowHoverCss}}";

                // فقط برای افقی/عمودی معنی داره — «کشویی» عمداً مستقل از هر
                // breakpoint همیشه جمع‌شده می‌مونه (طبق توضیح دقیق کاربر:
                // «فرقی هم نداره توی موبایل باشه یا دسکت یا تبلت»).
                $mediaCss = '';
                if (!$isDropdownLayout && $breakpointPx > 0) {
                    $mediaCss = "@media(max-width:{$breakpointPx}px){"
                              . "#{$uid}_desktop{display:none!important}"
                              . "#{$uid}_toggle_wrap{display:flex!important}"
                              . '}';
                }

                // «کشویی» — بدون هیچ @media ای، همیشه و بی‌قید‌وشرط toggle
                // رو نشون بده و لیست/فلای‌اوت افقی رو مخفی کن.
                $forceDropdownCss = $isDropdownLayout
                    ? "#{$uid}_desktop{display:none!important}#{$uid}_toggle_wrap{display:flex!important}"
                    : '';

                $html .= "<nav class=\"pb-nm-{$uid}\" id=\"{$uid}\" style=\"direction:rtl;position:relative;display:block;font-family:Vazirmatn,Tahoma,sans-serif\">"
                       . "<style>"
                       . implode('', array_map(static fn ($style, $cls) => "#{$uid} #{$uid}_desktop .{$cls}{{$style}}", array_keys($nmStyleClasses), $nmStyleClasses))
                       // 🐛 رفع باگ واقعی — استایل inline `display:none` روی
                       // خودِ <ul class="pb-nm-fly"> همیشه روی این قانون CSS
                       // (بدون !important) غالب بود؛ inline style همیشه از
                       // هر سلکتور کلاس/ترکیبی، فارغ از specificity، برنده‌ست
                       // مگر !important داشته باشه — دقیقاً همون کلاس باگ
                       // قدیمی مستندشده‌ی این پروژه (ادامه ۲۱/۲۲). یعنی
                       // زیرمنوهای هاور-محور (چیدمان افقی/عمودی) هیچ‌وقت
                       // واقعاً روی هاور واقعی موس باز نمی‌شدن.
                       . ".pb-nm-{$uid} .pb-nm-fly-item:hover>.pb-nm-fly-bridge{display:block!important}"
                       // 🐛 باگ واقعی پیدا شد حین تست زنده با document.elementFromPoint()
                       // (نه فقط اندازه‌گیری هندسی): هر کانتینر ریشه، از خودِ
                       // pbContainerStyle()، روی .pb-ci اش z-index:2 ثابت
                       // داره (برای این‌که محتوای خودِ همون کانتینر بالای
                       // لایه‌های پس‌زمینه/روکش خودش بمونه) — ولی چون این
                       // z-index یک stacking context جدید می‌سازه، و همه‌ی
                       // کانتینرهای ریشه دقیقاً همون z-index:2 رو دارن،
                       // ترتیب چیدمان بین دو کانتینر ریشه‌ی متفاوت (مثلاً
                       // منو در هدر در برابر فوتر) فقط با DOM order تعیین
                       // می‌شه — یعنی هر کانتینری که دیرتر توی DOM بیاد
                       // (فوتر همیشه بعد از محتوای صفحه‌ست) همیشه روی
                       // زیرمنوی بازشده‌ی یک کانتینر قبلی‌تر می‌شینه، حتی با
                       // z-index:50 داخلی خودِ زیرمنو (چون اون z-index فقط
                       // داخل stacking context خودِ همون کانتینره، بیرون
                       // ازش هیچ اثری نداره). تأیید شد: روی صفحه‌ی واقعی
                       // (که منو نزدیک فوتر بود)، کلیک روی ۲ از ۳ آیتم
                       // زیرمنو واقعاً به یک div از فوتر می‌خورد، نه به خودِ
                       // لینک. ادامه ۱۵۸ — رفعِ اولیه با `:has()` جایگزین
                       // شد با mouseenter/mouseleave خام (رجوع کن به
                       // «z-index هاور» در اسکریپت انتهای همین ویجت) چون
                       // `:has(:hover)` احتمالاً باعث کندی/جاماندن مرورگر
                       // از رویدادهای واقعی هاور می‌شد — دقیقاً همون «قطع
                       // شدن وسط راه» که کاربر گزارش داد.
                       // ادامه ۱۶۰ — 🐛🔴 ریشه‌ی واقعیِ «هاور اصلاً کار
                       // نمی‌کنه» (روی خودِ سایت منتشرشده، نه فقط کانواس):
                       // خودِ `<a class="pb-nm-link">` همیشه `color:...`
                       // رو inline داره (چه عادی چه فعال — این پراپرتی
                       // هیچ‌وقت از style attribute غایب نیست). طبق همون
                       // کلاس باگ قدیمیِ مستندشده‌ی این پروژه (ادامه ۲۱/۲۲:
                       // یک مقدار inline همیشه روی هر قانون CSS خارجی
                       // غالبه، فارغ از specificity، مگر `!important`
                       // داشته باشه)، این قانون بدون `!important` هیچ‌وقت
                       // امکان غالب‌شدن روی رنگ inline نداشت — دقیقاً همون
                       // چیزی که خطِ بالاش (`.pb-nm-fly-item:hover>
                       // .pb-nm-fly-bridge`) از قبل درست با `!important`
                       // رفع کرده بود، ولی این خط جا مونده بود.
                       // ادامه ۱۶۷ — این قانون فقط وقتی کاربر واقعاً یک
                       // رنگ هاور انتخاب کرده تولید می‌شه؛ وگرنه (پیش‌فرض
                       // جدید، $linkColorHover خالی) هیچ قانونی تولید
                       // نمی‌شه — یعنی هیچ تغییر رنگی روی هاور اتفاق
                       // نمی‌افته (رنگ inline عادی دست‌نخورده می‌مونه).
                       . ($linkColorHover ? ".pb-nm-{$uid} .pb-nm-link:hover{color:{$linkColorHover}!important}" : '')
                       . $ddHoverCss
                       . $dividerRule
                       . $ddDividerRule
                       . $pointerCss
                       . "#{$uid}_toggle_wrap{display:none;align-items:center;justify-content:{$toggleJustify}}"
                       // ادامه ۱۶۳ — هاور پس‌زمینه/حاشیه‌ی خودِ دکمه (نه فقط
                       // رنگ آیکون `<i>`) — چون خودِ `<button>` الان
                       // background-color/border رو inline داره، بدون
                       // !important قانون هاور هیچ‌وقت واقعی نمی‌شه (همون
                       // درسِ ادامه ۱۶۰/۱۶۱: مقدار inline همیشه روی هر
                       // قانون خارجی بدون !important غالبه).
                       . (($toggleBgHover || $toggleBorderHoverCss) ? "#{$uid}_toggle:hover{" . ($toggleBgHover ? "background-color:{$toggleBgHover}!important;" : '') . $toggleBorderHoverCss . "}" : '')
                       . ($toggleColorHover ? "#{$uid}_toggle:hover i{color:{$toggleColorHover}}" : '')
                       . $mediaCss
                       . $forceDropdownCss
                       . '</style>'
                       . "<div id=\"{$uid}_desktop\">{$desktopHtml}</div>"
                       . "<div id=\"{$uid}_toggle_wrap\">"
                       . "<button type=\"button\" id=\"{$uid}_toggle\" class=\"{$toggleHoverAnimClass}\" style=\"display:flex;align-items:center;justify-content:center;width:" . ($toggleSize + 14) . 'px;height:' . ($toggleSize + 14) . "px;background-color:{$toggleBg};{$toggleBorderCss}{$toggleRadiusCss}cursor:pointer;color:{$toggleColor}\" aria-label=\"باز کردن منو\">"
                       // 🐛 بازسازی «کشویی» — دو attribute جدید
                       // (data-icon-open/data-icon-close) به خودِ آیکون
                       // اضافه شد تا اسکریپت پایین بتونه با کلیک، بین آیکون
                       // همبرگر و ضربدر واقعاً className رو عوض کنه، نه فقط
                       // رنگش رو — دقیقاً همون رفتاری که کاربر توصیف کرد.
                       // ادامه ۱۵۴ — data-icon-hover اختیاریه (فقط وقتی
                       // toggleIconHover واقعاً ست شده)؛ روی mouseenter/
                       // mouseleave واقعی (نه :hover خام CSS، چون این‌بار
                       // «شکل» آیکون عوض می‌شه نه فقط رنگ) سوییچ می‌شه.
                       . "<i class=\"{$toggleIcon}\" id=\"{$uid}_toggle_icon\" data-icon-open=\"" . htmlspecialchars($toggleIcon, ENT_QUOTES) . "\" data-icon-close=\"" . htmlspecialchars($toggleIconClose, ENT_QUOTES) . "\"" . ($toggleIconHover ? " data-icon-hover=\"" . htmlspecialchars($toggleIconHover, ENT_QUOTES) . "\"" : '') . " style=\"font-size:{$toggleSizeCss}\"></i>"
                       . '</button>'
                       . '</div>'
                       // ۲۰۲۶-۱۱-۰۸ — حالت موبایل «کشوی کناری» (فایل مستقل widgets/nav-menu-drawer.blade.php)
                       . ((($content['mobileMode'] ?? 'dropdown') === 'drawer')
                           ? view('artmentor::widgets.nav-menu-drawer', ['uid' => $uid, 'items' => $menuItems, 'isActiveUrl' => $isActiveUrl, 'content' => $content])->render()
                           : "<div id=\"{$uid}_mobile_panel\" style=\"display:none;position:absolute;top:100%;" . ($toggleFullWidth ? 'right:0;left:0;' : 'left:0;min-width:220px;') . "background:{$mobileBg};z-index:60;box-shadow:0 8px 24px rgba(0,0,0,.12);border-radius:0 0 8px 8px;max-height:60vh;overflow:auto\">{$mobileHtml}</div>")
                       . '<script>'
                       . '(function(){'
                       . 'var root=document.getElementById(' . json_encode($uid) . ');if(!root)return;'
                       // z-index هاور (ادامه ۱۵۸، قبلاً onmouseenter/onmouseleave روی هر <li>)
                       . 'root.querySelectorAll(".pb-nm-fly-item").forEach(function(li){'
                       . 'li.addEventListener("mouseenter",function(){for(var e=li;e;e=e.parentElement){if(e.classList&&e.classList.contains("pb-ci"))e.style.setProperty("z-index","99999","important")}});'
                       . 'li.addEventListener("mouseleave",function(){for(var e=li;e;e=e.parentElement){if(e.classList&&e.classList.contains("pb-ci"))e.style.removeProperty("z-index")}});'
                       . '});'
                       . 'var toggleBtn=document.getElementById(' . json_encode("{$uid}_toggle") . ');'
                       . 'var panel=document.getElementById(' . json_encode("{$uid}_mobile_panel") . ');'
                       // «کشوی کناری»: باز/بستن با کلاس is-open، بستن با پس‌زمینه/دکمه/Esc/کلیک لینک، قفل اسکرول بدنه
                       . 'var drawer=document.getElementById(' . json_encode("{$uid}_drawer") . ');'
                       . 'if(drawer&&toggleBtn){document.body.appendChild(drawer);var dPanel=drawer.querySelector(".pb-nm-drawer__panel");'
                       . 'var setD=function(on){drawer.classList.toggle("is-open",on);drawer.setAttribute("aria-hidden",on?"false":"true");document.body.classList.toggle("pb-nm-locked",on);toggleBtn.setAttribute("aria-expanded",on?"true":"false");if(on)setTimeout(function(){dPanel.focus({preventScroll:true});},50);else toggleBtn.focus({preventScroll:true});};'
                       . 'toggleBtn.addEventListener("click",function(){setD(!drawer.classList.contains("is-open"));});'
                       . 'drawer.querySelectorAll("[data-nm-close],.pb-nm-drawer__link,.pb-nm-drawer__cta").forEach(function(n){n.addEventListener("click",function(){setD(false);});});'
                       . 'document.addEventListener("keydown",function(e){if(e.key==="Escape"&&drawer.classList.contains("is-open"))setD(false);});'
                       . 'window.matchMedia("(min-width:' . ($breakpointPx ?: 1024) . 'px)").addEventListener("change",function(m){if(m.matches)setD(false);});'
                       . 'return;}'
                       . 'var icon=document.getElementById(' . json_encode("{$uid}_toggle_icon") . ');'
                       . "var activeColor=" . json_encode($toggleColorActive) . ';'
                       . "var normalColor=" . json_encode($toggleColor) . ';'
                       . 'if(toggleBtn&&panel){toggleBtn.addEventListener("click",function(){'
                       . 'var open=panel.style.display==="block";'
                       . 'panel.style.display=open?"none":"block";'
                       . 'if(icon){icon.style.color=open?normalColor:activeColor;icon.className=open?icon.getAttribute("data-icon-open"):icon.getAttribute("data-icon-close");}'
                       . '});'
                       // ادامه ۱۵۴ — آیکون مستقل حالت هاور (data-icon-hover،
                       // فقط وقتی صریح ست شده)؛ فقط وقتی پنل بسته‌ست swap
                       // می‌شه (تا با آیکون «فعال/باز» تداخل نکنه)، و روی
                       // mouseleave دقیقاً به همون چیزی برمی‌گرده که کلیک
                       // فعلاً باید نشون بده (باز/بسته).
                       . 'if(icon&&icon.getAttribute("data-icon-hover")){'
                       . 'toggleBtn.addEventListener("mouseenter",function(){'
                       . 'if(panel.style.display!=="block")icon.className=icon.getAttribute("data-icon-hover");'
                       . '});'
                       . 'toggleBtn.addEventListener("mouseleave",function(){'
                       . 'icon.className=panel.style.display==="block"?icon.getAttribute("data-icon-close"):icon.getAttribute("data-icon-open");'
                       . '});'
                       . '}'
                       . '}'
                       . 'root.querySelectorAll("[data-nm-toggle]").forEach(function(a){'
                       . 'a.addEventListener("click",function(e){'
                       . 'e.preventDefault();'
                       . 'var id=a.getAttribute("data-nm-toggle");'
                       . 'var p=root.querySelectorAll(\'[data-nm-panel="\'+id+\'"]\');'
                       . 'p.forEach(function(el){'
                       . 'var open=el.style.display==="block";'
                       . 'el.style.display=open?"none":"block";'
                       . 'var caret=a.querySelector("[data-nm-caret]");'
                       . 'if(caret)caret.style.transform=open?"rotate(0deg)":"rotate(180deg)";'
                       . '});'
                       . '});'
                       . '});'
                       . '})();'
                       . '</script>'
                       . '</nav>';
                break;

            case 'search-bar':
                $placeholder  = htmlspecialchars($content['placeholder'] ?? 'جستجو کنید...', ENT_QUOTES);
                $action       = htmlspecialchars($content['action']      ?? '/search',       ENT_QUOTES);
                $paramName    = htmlspecialchars($content['paramName']   ?? 'q',             ENT_QUOTES);
                $sbBg         = $content['bgColor']      ?? '#f1f5f9';
                $sbIconColor  = $content['iconColor']    ?? '#6366f1';
                $sbWidth      = $content['width']        ?? '100%';
                $sbRadius     = (int)($content['borderRadius'] ?? 8);

                $html .= "<form action=\"{$action}\" method=\"GET\" style=\"display:flex;align-items:center;background:{$sbBg};border-radius:{$sbRadius}px;padding:8px 12px;width:{$sbWidth};border:1px solid #e2e8f0\">"
                       . "<button type=\"submit\" style=\"background:none;border:none;padding:0;margin-left:8px;cursor:pointer;flex-shrink:0\">"
                       . "<i class=\"fa-solid fa-magnifying-glass\" style=\"color:{$sbIconColor};font-size:16px\"></i>"
                       . "</button>"
                       . "<input type=\"text\" name=\"{$paramName}\" placeholder=\"{$placeholder}\""
                       . " style=\"border:none;background:transparent;outline:none;font-size:14px;color:#374151;flex:1;font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl\">"
                       . "</form>";
                break;

            case 'header-cart':
                $cartUrl   = htmlspecialchars($content['cartUrl']   ?? '/cart', ENT_QUOTES);
                $iconColor = $content['iconColor']  ?? '#1e293b';
                $badgeColor= $content['badgeColor'] ?? '#6366f1';
                $iconSize  = (int)($content['iconSize'] ?? 22);
                $showLabel = !empty($content['showLabel']);

                // try to get real cart count
                $cartCount = 0;
                try {
                    $cartSvc   = app(\Modules\Shop\Services\CartService::class);
                    $cartCount = $cartSvc->count();
                } catch (\Throwable $e) {}

                $labelHtml  = $showLabel ? "<span style=\"font-size:13px;font-weight:500;color:{$iconColor}\">سبد خرید</span>" : '';
                $badgeHtml  = "<span class=\"js-cart-count\" style=\"position:absolute;top:-4px;right:-6px;background:{$badgeColor};color:#fff;border-radius:50%;min-width:18px;height:18px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700;padding:0 3px\">"
                            . ($cartCount ?: '') . "</span>";

                $html .= "<a href=\"{$cartUrl}\" style=\"display:inline-flex;align-items:center;gap:6px;text-decoration:none;position:relative;padding:4px\">"
                       . $labelHtml
                       . "<span style=\"position:relative\">"
                       . "<i class=\"fa-solid fa-cart-shopping\" style=\"font-size:{$iconSize}px;color:{$iconColor}\"></i>"
                       . $badgeHtml
                       . "</span>"
                       . "</a>";
                break;

            case 'header-button':
                $btnText    = htmlspecialchars($content['text']   ?? 'تماس با ما', ENT_QUOTES);
                $btnUrl     = htmlspecialchars($content['url']    ?? '#',           ENT_QUOTES);
                $btnTarget  = htmlspecialchars($content['target'] ?? '_self',       ENT_QUOTES);
                $btnBg      = $content['bgColor']    ?? '#6366f1';
                $btnTc      = $content['textColor']  ?? '#ffffff';
                $btnFs      = (int)($content['fontSize']     ?? 14);
                $btnRadius  = (int)($content['borderRadius'] ?? 8);
                $btnPx      = (int)($content['paddingX']     ?? 20);
                $btnPy      = (int)($content['paddingY']     ?? 10);
                $btnIcon    = $content['icon'] ?? '';
                $iconHtml   = $btnIcon ? "<i class=\"" . htmlspecialchars($btnIcon, ENT_QUOTES) . "\" style=\"margin-left:6px\"></i>" : '';

                $html .= "<a href=\"{$btnUrl}\" target=\"{$btnTarget}\""
                       . " style=\"display:inline-flex;align-items:center;justify-content:center;background:{$btnBg};color:{$btnTc};padding:{$btnPy}px {$btnPx}px;border-radius:{$btnRadius}px;font-size:{$btnFs}px;font-weight:600;text-decoration:none;transition:opacity .2s\""
                       . " onmouseover=\"this.style.opacity='.85'\" onmouseout=\"this.style.opacity='1'\">"
                       . $iconHtml . $btnText . "</a>";
                break;

            // «صفحه‌های فروشگاه» — دراپ‌داون «برگه» با ۶ حالت. ادامه
            // ۲۰۲۶-۰۹-۲۶: بازطراحی کامل بعد از گزارش کاربر — «منوی بازشو»
            // اصلاً رفتاری نداره (فقط راهنمای پیش‌فرضِ «هنوز انتخاب
            // نشده»، فقط توی ادیتور دیده می‌شه، اینجا/روی سایت هیچی رندر
            // نمی‌شه)؛ هر کدوم از ۵ گزینه‌ی دیگه باید **همون صفحه‌ی واقعی
            // رو زنده** نشون بدن، نه یک لینک کوچیک. طبق پاسخ صریح کاربر
            // به سؤال fork، این با یک <iframe> واقعی از همون آدرس واقعی
            // سایت پیاده شد (نه بازسازی مستقل محتوای هر صفحه) — دقیقاً
            // همون فرم/جدول/گالری با CSS+JS خودشون، بدون هیچ ریسک تداخل
            // ID/JS با بقیه‌ی صفحه؛ همون آدرس‌ها هم سمت کانواس (canvas-
            // live-parity رایگان) استفاده می‌شن.
            case 'shop-pages':
                $spType = $content['pageType'] ?? 'dropdown';
                $spPaths = [
                    'cart'        => route('shop.cart.index'),
                    'checkout'    => route('shop.checkout.address'),
                    'track-order' => route('shop.track-order.show'),
                    'account'     => route('shop.account.dashboard'),
                ];
                if ($spType === 'single-product') {
                    // «صفحه محصول تکی» — این پروژه صفحه‌ی ثابت محصول نداره
                    // (هر محصول URL خودشو داره: shop/{slug})؛ طبق پاسخ
                    // صریح کاربر به سؤال fork، همون محصول واقعی که ادمین
                    // از باکس جستجو انتخاب کرده، **زنده** از دیتابیس خونده
                    // می‌شه (نه فقط id/label ذخیره‌شده‌ی لحظه‌ی انتخاب) —
                    // اگه اون محصول دیگه وجود نداشته باشه/منتشر نشده باشه،
                    // صادقانه چیزی رندر نمی‌شه (بدون iframe شکسته).
                    $spProduct = null;
                    if (!empty($content['singleProductId'])) {
                        try {
                            $spProduct = \Modules\Shop\Models\Product::published()->find($content['singleProductId']);
                        } catch (\Throwable $e) {}
                    }
                    $html .= $spProduct
                        ? '<iframe src="' . htmlspecialchars(route('shop.show', $spProduct->slug)) . '" style="width:100%;height:640px;border:0;display:block" loading="lazy"></iframe>'
                        : '<span style="display:inline-flex;align-items:center;gap:8px;color:#94a3b8;font-size:13px;padding:8px 4px"><i class="ti ti-shopping-bag" style="font-size:16px"></i>محصولی انتخاب نشده</span>';
                } elseif (isset($spPaths[$spType])) {
                    $html .= '<iframe src="' . htmlspecialchars($spPaths[$spType]) . '" style="width:100%;height:640px;border:0;display:block" loading="lazy"></iframe>';
                }
                // $spType === 'dropdown' (یا هر مقدار نامعتبر دیگه) عمداً
                // هیچی اضافه نمی‌کنه — طبق پاسخ صریح کاربر، حالت پیش‌فرض
                // روی سایت واقعی کاملاً خالیه.
                break;
        }

        $html .= "</div>\n";
        return $html;
    }
}

// ── MAIN RECURSIVE CONTAINER RENDERER ────────────────────────────────────
if (!function_exists('renderContainer')) {
    /**
     * data-attributeهای جلوه‌های حرکتی کانتینر که runtime سایت می‌خواند (۲۰۲۶-۱۱-۰۷):
     * افکت ماوس (🐛 قبلاً فقط در کانواس اجرا می‌شد، روی سایت هیچ خروجی نداشت) + بازتاب نور،
     * پس‌زمینه بعد از اسکرول، خط پیشرفت اسکرول، متغیر اسکرول، کلاس وسط صفحه.
     * runtime: partials/widget-runtime/scripts.blade.php
     *
     * @param  array<string, mixed>  $me  advanced.motionEffects
     */
    function pbContainerScrollFxAttrs(array $me): string {
        $a = '';
        $j = fn (array $v) => htmlspecialchars(json_encode($v, JSON_UNESCAPED_UNICODE), ENT_QUOTES);
        $mouse = $me['mouse'] ?? [];
        if (!empty($mouse['enabled'])) {
            $a .= " data-pb-mouse='" . $j([
                'effect' => in_array($mouse['effect'] ?? 'tilt', ['tilt', 'move', 'scale'], true) ? ($mouse['effect'] ?? 'tilt') : 'tilt',
                'speed' => (float) ($mouse['speed'] ?? 1),
                'hover' => !empty($mouse['hoverOnly']),
                'glare' => !empty($mouse['glare']) ? (string) ($mouse['glareColor'] ?? 'rgba(255,200,150,.14)') : '',
            ]) . "'";
        }
        $sb = $me['scrollBg'] ?? [];
        if (!empty($sb['enabled'])) {
            $a .= ' data-pb-scrollbg="' . (int) ($sb['offset'] ?? 40) . '"';
            $a .= " data-pb-scrollbg-v='" . $j(['color' => (string) ($sb['color'] ?? ''), 'blur' => (float) ($sb['blur'] ?? 0)]) . "'";
        }
        $sp = $me['scrollProgress'] ?? [];
        if (!empty($sp['enabled'])) {
            $a .= " data-pb-progress='" . $j([
                'side' => ($sp['side'] ?? 'right') === 'left' ? 'left' : 'right',
                'offset' => (float) ($sp['offset'] ?? 28), 'width' => max(1, (float) ($sp['width'] ?? 1)),
                'color' => (string) ($sp['color'] ?? '#ff6a00'), 'track' => (string) ($sp['trackColor'] ?? 'rgba(255,255,255,.08)'),
            ]) . "'";
        }
        if (!empty(($me['scrollVar'] ?? [])['enabled'])) $a .= ' data-pb-scrollvar="1"';
        if (!empty(($me['centerClass'] ?? [])['enabled'])) $a .= ' data-pb-center="1"';
        return $a;
    }

    function renderContainer(array $container, int $depth = 0, array $parentCtx = [], $parentAlign = null, ?array $loopRecord = null): string {
        $maxDepth = config('builder.max_nesting_depth', 10);
        if ($depth > $maxDepth) {
            return '<!-- max nesting depth (' . $maxDepth . ') reached -->';
        }

        // Conditional display
        $condDisplay = $container['advanced']['conditionalDisplay'] ?? [];
        if (!empty($condDisplay['enabled'])) {
            foreach ($condDisplay['rules'] ?? [] as $rule) {
                if (($rule['type'] ?? '') === 'auth') {
                    $wantAuth = filter_var($rule['value'] ?? true, FILTER_VALIDATE_BOOLEAN);
                    if (auth()->check() !== $wantAuth) return '';
                }
            }
        }

        // Widget short-circuit
        if (($container['type'] ?? 'container') === 'widget') {
            return pbRenderWidget($container, $parentAlign, $loopRecord);
        }

        $id       = $container['id']       ?? '';
        $adv      = $container['advanced'] ?? [];
        $s        = $container['style']    ?? [];
        $l        = $container['layout']   ?? [];
        $cssId    = $adv['cssId']          ?? '';
        $cssClass = $adv['cssClass']       ?? '';

        // Responsive hide classes
        $hideClasses = pbHideClasses($adv);

        $inlineStyle = 'position:relative;' . pbContainerStyle($container, $parentCtx, $depth);

        // Custom attributes (Phase 7.3): the designer types the full
        // attribute name themselves (one `key|value` per line in the
        // textarea), so the stored key is used verbatim — no `data-` prefix
        // added here.
        $customDataAttrs = '';
        foreach ($adv['customAttributes'] ?? [] as $attr) {
            if (!empty($attr['key'])) {
                $customDataAttrs .= ' ' . htmlspecialchars($attr['key'])
                                 . '="' . htmlspecialchars($attr['value'] ?? '') . '"';
            }
        }

        // Entrance animation data attributes
        $entranceAttrs = '';
        $entrance = ($adv['motionEffects'] ?? [])['entrance'] ?? [];
        if (!empty($entrance['animation']) && $entrance['animation'] !== 'none') {
            $entranceAttrs  = ' data-entrance="' . htmlspecialchars($entrance['animation']) . '"';
            $entranceAttrs .= ' data-entrance-duration="' . (int)($entrance['duration'] ?? 1000) . '"';
            $entranceAttrs .= ' data-entrance-delay="' . (int)($entrance['delay'] ?? 0) . '"';
        }

        // Scroll parallax data attribute
        $parallaxAttrs = '';
        $scroll = ($adv['motionEffects'] ?? [])['scroll'] ?? [];
        if (!empty($scroll['enabled'])) {
            $pJson         = json_encode(['speed' => $scroll['speed'] ?? 4, 'direction' => $scroll['direction'] ?? 'vertical']);
            $parallaxAttrs = " data-parallax='" . htmlspecialchars($pJson, ENT_QUOTES) . "'";
        }

        // Build opening tag — use htmlTag (Elementor-parity)
        $validTags = ['div', 'section', 'article', 'main', 'header', 'footer', 'aside'];
        $htmlTag   = in_array($l['htmlTag'] ?? 'div', $validTags, true) ? ($l['htmlTag'] ?? 'div') : 'div';
        $allClass  = trim('pb-c ' . $cssClass . $hideClasses);
        $html      = pbHideCssOnce($hideClasses) . '<' . $htmlTag;
        if ($cssId) $html .= ' id="' . htmlspecialchars($cssId) . '"';
        $html .= ' data-container-id="' . htmlspecialchars($id) . '"';
        $html .= ' class="' . $allClass . '"';
        $html .= ' style="' . $inlineStyle . '"';
        $html .= $customDataAttrs . $entranceAttrs . $parallaxAttrs . pbContainerScrollFxAttrs($adv['motionEffects'] ?? []);
        $html .= ">\n";

        // Video background
        $bg = $s['background'] ?? [];
        if (($bg['type'] ?? '') === 'video' && !empty($bg['video']['url'])) {
            $poster = htmlspecialchars($bg['video']['fallbackImage'] ?? '');
            $src    = htmlspecialchars($bg['video']['url']);
            $html  .= "<video autoplay muted loop playsinline poster=\"{$poster}\""
                    . " style=\"position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0\">"
                    . "<source src=\"{$src}\" type=\"video/mp4\"></video>\n";
        }

        // Overlay
        $overlay = $s['overlay'] ?? [];
        if (!empty($overlay['enabled'])) {
            $oOpacity = number_format((float)($overlay['opacity'] ?? 50) / 100, 2);
            $oType    = $overlay['type'] ?? 'color';
            if ($oType === 'gradient') {
                $og    = $overlay['gradient'] ?? [];
                $stops = implode(', ', array_map(
                    fn ($st) => ($st['color'] ?? '#000') . ' ' . ($st['position'] ?? 0) . '%',
                    $og['stops'] ?? []
                ));
                $obg = (($og['type'] ?? 'linear') === 'linear')
                    ? "linear-gradient(" . ($og['angle'] ?? 135) . "deg,{$stops})"
                    : "radial-gradient(circle,{$stops})";
                $overlayStyle = "background:{$obg};opacity:{$oOpacity}";
            } elseif ($oType === 'image' && !empty($overlay['image']['src'])) {
                $oImg         = $overlay['image'];
                $oImgSrc      = htmlspecialchars($oImg['src']);
                $oImgPosition = htmlspecialchars($oImg['position']   ?? 'center center');
                $oImgSize     = htmlspecialchars($oImg['size']       ?? 'cover');
                $oImgRepeat   = htmlspecialchars($oImg['repeat']     ?? 'no-repeat');
                $oImgAttach   = htmlspecialchars($oImg['attachment'] ?? 'scroll');
                $overlayStyle = "background-image:url('{$oImgSrc}');background-position:{$oImgPosition};"
                              . "background-size:{$oImgSize};background-repeat:{$oImgRepeat};"
                              . "background-attachment:{$oImgAttach};opacity:{$oOpacity}";
            } else {
                $oColor       = htmlspecialchars($overlay['color'] ?? 'rgba(0,0,0,0.5)');
                $overlayStyle = "background:{$oColor};opacity:{$oOpacity}";
            }
            $html .= "<div style=\"position:absolute;inset:0;pointer-events:none;z-index:1;{$overlayStyle}\"></div>\n";
        }

        // Shape dividers
        $html .= pbShapeDividers($container);

        // Block reveal
        $blockReveal = $adv['blockReveal'] ?? [];
        if (!empty($blockReveal['enabled'])) {
            $revealType  = htmlspecialchars($blockReveal['type']  ?? 'reveal-left');
            $revealColor = htmlspecialchars($blockReveal['color'] ?? '#6366f1');
            $html .= "<div class=\"{$revealType}\" data-reveal"
                   . " style=\"background-color:{$revealColor}\"></div>\n";
        }

        // Particles
        $particles = $adv['particles'] ?? [];
        if (!empty($particles['enabled'])) {
            $pData = htmlspecialchars(json_encode($particles), ENT_QUOTES);
            $html .= "<div id=\"particles-" . htmlspecialchars($id) . "\""
                   . " data-particles='{$pData}'"
                   . " style=\"position:absolute;inset:0;z-index:0;pointer-events:none;overflow:hidden\"></div>\n";
        }

        // Inner children wrapper — carries the flex/grid layout
        $isGrid         = ($l['containerType'] ?? 'flex') === 'grid';
        $isLoopGrid     = ($l['containerType'] ?? 'flex') === 'loop-grid';
        $isLoopCarousel = ($l['containerType'] ?? 'flex') === 'loop-carousel';
        $innerStyle = 'position:relative;z-index:2;width:100%';
        // .pb-c (the outer container div) gets stretched to match its row
        // siblings just fine — it's a direct flex item of ITS OWN parent's
        // .pb-ci, which has align-items:stretch. But .pb-c itself is
        // display:block, so ITS child (.pb-ci here) never inherited that
        // full height back — a block parent has no align-items concept, so
        // .pb-ci just shrink-wrapped to its own content (e.g. a single
        // shorter image widget) even though .pb-c had real leftover height
        // whenever a taller sibling column stretched the row. That leftover
        // space is exactly why a background color behind a shorter image
        // only ever showed up as a strip below it, never split evenly
        // top+bottom, no matter how the widget's own
        // display:flex;align-items:center centered ITS content — there was
        // nothing for it to center within. Mirrors the identical fix already
        // applied to .pb-children-area in the canvas editor's CSS
        // (index.blade.php) — scoped to depth>0 for the same reason: the
        // root container is naturally content-sized, nothing stretches it.
        if ($depth > 0) $innerStyle .= ';height:100%';
        if ($isGrid) {
            // Mirrors childrenAreaStyle()'s grid branch in pagebuilder.js
            // (canvas editor) — this was previously just 'display:contents'
            // (no grid CSS at all), so any grid container looked right in
            // the editor but rendered with zero grid layout on the live site.
            $gCols        = $l['gridCols'] ?? 3;
            $gRows        = $l['gridRowsCount'] ?? 2;
            $gRowGap      = $l['gridRowGap'] ?? '' ?: '0px';
            $gColGap      = $l['gridColGap'] ?? '' ?: '0px';
            $gColTemplate = $l['gridColTemplate'] ?? '' ?: ('repeat(' . $gCols . ',1fr)');
            $innerStyle .= ';display:grid';
            $innerStyle .= ";grid-template-columns:{$gColTemplate}";
            $innerStyle .= ";grid-template-rows:repeat({$gRows},1fr)";
            $innerStyle .= ";gap:{$gRowGap} {$gColGap}";
            if (!empty($l['gridAutoFlow']))     $innerStyle .= ";grid-auto-flow:{$l['gridAutoFlow']}";
            if (!empty($l['gridJustifyItems'])) $innerStyle .= ";justify-items:{$l['gridJustifyItems']}";
            if (!empty($l['gridAlignItems']))   $innerStyle .= ";align-items:{$l['gridAlignItems']}";
        } elseif ($isLoopGrid) {
            // Mirrors childrenAreaStyle()'s loop-grid branch in pagebuilder.js
            // (canvas) — desktop value only here; tablet/mobile overrides come
            // from pbBuildResponsiveCss()'s loop-grid branch as real @media
            // rules, since a plain inline style can't be breakpoint-aware.
            $lgCols   = (int) ($l['gridCols'] ?? 3);
            $lgRowGap = (($l['gridRowGap'] ?? '') !== '') ? ($l['gridRowGap'] ?? '') : '0';
            $lgColGap = (($l['gridColGap'] ?? '') !== '') ? ($l['gridColGap'] ?? '') : '0';
            $lgLoopGrid = $container['loopGrid'] ?? [];
            // ادامه ۱۸۲ — همون محدودیت/توضیح CSS-columns masonry که در
            // childrenAreaStyle() (pagebuilder.js) مستند شده.
            if (!empty($lgLoopGrid['masonry'])) {
                $innerStyle .= ';column-count:' . max(1, $lgCols) . ";column-gap:{$lgColGap}px";
            } else {
                $innerStyle .= ';display:grid';
                $innerStyle .= ';grid-template-columns:repeat(' . max(1, $lgCols) . ',1fr)';
                $innerStyle .= ";gap:{$lgRowGap}px {$lgColGap}px";
                $innerStyle .= ';align-items:' . (!empty($lgLoopGrid['equalHeight']) ? 'stretch' : 'start');
            }
        } elseif ($isLoopCarousel) {
            // برخلاف loop-grid، این wrapper هیچ چیدمانی از خودش تحمیل
            // نمی‌کنه — کل HTML کاروسل (viewport>track>اسلایدها+فلش+نقاط)
            // یک بلوک کاملاً خودمختاره که pbRenderLoopCarouselItems() پایین
            // می‌سازه؛ فقط position:relative لازمه که فلش/نقاط (اگه به این
            // سطح absolute می‌شدن) رفرنس درستی داشته باشن.
            $innerStyle .= ';position:relative';
        } else {
            $innerStyle .= ';display:flex';
            $innerStyle .= ';flex-direction:'  . ((($l['direction'] ?? '') ?: 'row'));
            $innerStyle .= ';justify-content:' . ($l['justify']   ?? 'flex-start');
            $innerStyle .= ';align-items:'     . ($l['align']     ?? 'stretch');
            // Real Elementor's default is No Wrap (mirrors childrenAreaStyle()
            // in pagebuilder.js — see the note there).
            $innerStyle .= ';flex-wrap:'       . (($l['wrap'] ?? false) ? 'wrap' : 'nowrap');
            $gUnit = $l['gap']['unit'] ?? 'px';
            $gR    = $l['gap']['row']  ?? 0;
            $gC    = $l['gap']['col']  ?? 0;
            $innerStyle .= ";gap:{$gR}{$gUnit} {$gC}{$gUnit}";
            // Align content (when wrap=true, Elementor-parity)
            $ac = $l['alignContent'] ?? 'normal';
            if ($ac && $ac !== 'normal') $innerStyle .= ";align-content:{$ac}";
        }
        if (!empty($l['stretchRows']) && ($l['contentWidth'] ?? 'full') === 'boxed') {
            $maxW = $l['boxedMaxWidth'] ?? 1140;
            $innerStyle .= ";max-width:{$maxW}px;margin-left:auto;margin-right:auto";
        }
        // «سرعت و عملکرد ‹ عناصر سازنده صفحه بدون سئو»: فرزندان (.pb-ci + صفحه‌بندی)
        // داخل <template> — خودِ کانتینر بالا زنده می‌مونه (App\Support\BuilderLazyContainers)
        $lazy = \App\Support\BuilderLazyContainers::deferred($container);
        if ($lazy) $html .= \App\Support\BuilderLazyContainers::open();
        $html      .= "<div class=\"pb-ci\" style=\"{$innerStyle}\">\n";
        $childCtx = [];
        if (!$isGrid && !$isLoopGrid && !$isLoopCarousel && (($l['direction'] ?? '') ?: 'row') === 'row') {
            $gapCol   = (int)($l['gap']['col'] ?? 0);
            $gapUnit  = $l['gap']['unit'] ?? 'px';
            $siblings = count($container['children'] ?? []);
            if ($siblings > 1 && $gapCol > 0 && $gapUnit === 'px') {
                $childCtx = ['gapCol' => $gapCol, 'siblings' => $siblings];
            }
        }
        // parentAlign: threaded as its own dedicated param (NOT folded into
        // $childCtx) because $childCtx's emptiness is a load-bearing signal
        // elsewhere (pbContainerStyle()'s empty($parentCtx) root-detection
        // for margin-inline:auto) — always populating it here would have
        // silently broken that unrelated check for every nested container.
        $parentAlignForChildren = $l['align'] ?? null;
        $loopPaginationHtml = '';
        if ($isLoopGrid) {
            [$loopItemsHtml, $loopPaginationHtml] = pbRenderLoopGridItems($container, $depth, $childCtx, $parentAlignForChildren, $id);
            $html .= $loopItemsHtml;
        } elseif ($isLoopCarousel) {
            $html .= pbRenderLoopCarouselItems($container, $depth, $childCtx, $parentAlignForChildren, $id);
        } else {
            // $loopRecord threads straight through: a plain (non-loop-grid)
            // container's children still need the ancestor loop-grid's
            // current record — this is exactly how a nested container INSIDE
            // a loop-grid's single item-template can hold widgets several
            // levels deep and still resolve their dynamic tags correctly.
            foreach ($container['children'] ?? [] as $child) {
                $html .= renderContainer($child, $depth + 1, $childCtx, $parentAlignForChildren, $loopRecord);
            }
        }
        $html .= "</div>\n";
        if ($loopPaginationHtml !== '') $html .= $loopPaginationHtml;
        if ($lazy) $html .= \App\Support\BuilderLazyContainers::close();
        $html .= "</{$htmlTag}>\n";
        if ($lazy) $html .= \App\Support\BuilderLazyContainers::script();

        return $html;
    }
}

if (!function_exists('pbCollectLoopTemplateContainers')) {
    // ادامه ۱۷۱ — برای تولید صحیح CSS ریسپانسیو/هاور در render.blade.php:
    // pbBuildResponsiveCss()/pbBuildCustomCss() فقط کانتینرهای خودِ صفحه‌ی
    // اصلی رو می‌بینن — هیچ‌وقت داخل یک Page جدای دیگه (که یک loop-grid
    // بهش اشاره می‌کنه) نگاه نمی‌کنن. بدون این تابع، هر override
    // ریسپانسیو/رنگ‌هاور که *داخل* یک صفحه‌ی الگو تعریف بشه، بی‌صدا هیچ‌وقت
    // تولید نمی‌شه. این تابع بازگشتی روی یک آرایه از کانتینرهای ریشه
    // می‌گرده (هم روی فرزندان معمولی، هم داخل هر loop-grid که پیدا کنه)،
    // و کانتینرهای ریشه‌ی هر صفحه‌ی الگوی مرتبط رو برمی‌گردونه — فقط برای
    // مصرف در تولید CSS، نه رندر مستقیم HTML.
    // $visitedTemplateIds جلوی حلقه‌ی بی‌نهایت رو می‌گیره (مثلاً یک الگو
    // که به‌طور مستقیم/غیرمستقیم به خودش اشاره کنه).
    function pbCollectLoopTemplateContainers(array $containers, array &$visitedTemplateIds = []): array {
        $collected = [];
        foreach ($containers as $container) {
            $containerType = $container['layout']['containerType'] ?? 'flex';
            if ($containerType === 'loop-grid' || $containerType === 'loop-carousel') {
                $templatePageId = $container['loopGrid']['templatePageId'] ?? null;
                if ($templatePageId && !in_array($templatePageId, $visitedTemplateIds, true)) {
                    $visitedTemplateIds[] = $templatePageId;
                    $templatePage = \App\Models\Page::find($templatePageId);
                    if ($templatePage) {
                        $templateContainers = $templatePage->config['containers'] ?? [];
                        $collected = array_merge(
                            $collected,
                            $templateContainers,
                            pbCollectLoopTemplateContainers($templateContainers, $visitedTemplateIds)
                        );
                    }
                }
            }
            if (!empty($container['children'])) {
                $collected = array_merge($collected, pbCollectLoopTemplateContainers($container['children'], $visitedTemplateIds));
            }
        }
        return $collected;
    }
}

if (!function_exists('pbRenderContainerList')) {
    // ادامه ۱۷۱ — تا امروز هیچ هلپری برای «رندر یک آرایه از کانتینرهای
    // ریشه» (دقیقاً شکل `Page::config['containers']`) وجود نداشت —
    // render.blade.php این کارو با یک @foreach خام برای صفحه‌ی اصلی انجام
    // می‌ده. این تابع همون یک خط رو به‌عنوان یک هلپر مشترک بیرون می‌کشه تا
    // pbRenderLoopGridItems() هم بتونه محتوای یک صفحه‌ی الگو رو دقیقاً به
    // همون شکل رندر کنه — بدون تغییری در منطق بازگشتیِ خودِ renderContainer().
    function pbRenderContainerList(array $containers, int $depth = 0, array $parentCtx = [], $parentAlign = null, ?array $loopRecord = null): string {
        $html = '';
        foreach ($containers as $rootContainer) {
            $html .= renderContainer($rootContainer, $depth, $parentCtx, $parentAlign, $loopRecord);
        }
        return $html;
    }
}

if (!function_exists('pbLoopPaginationUrl')) {
    // href واقعیِ یک شماره صفحه — پارامترهای فعلیِ URL رو نگه می‌داره، فقط
    // $pageParam رو عوض می‌کنه (دقیقاً همون چیزی که نسخه‌ی قبلیِ numbers
    // ساده از قبل می‌ساخت).
    function pbLoopPaginationUrl(string $pageParam, int $p): string {
        $qs = array_merge(request()->query(), [$pageParam => $p]);
        return htmlspecialchars(request()->url() . '?' . http_build_query($qs));
    }
}

if (!function_exists('pbRenderLoopPagination')) {
    // ادامه ۱۸۳ — فاز ۳ «صفحه‌گذاری»، ۶ حالت تأییدشده‌ی کاربر از پنل واقعی
    // المنتور. فیلدهای هر حالت دقیقاً از اسکرین‌شات‌های مرجع (نه حدس):
    // شماره/شماره+قبلی‌بعدی/قبلی‌بعدی مشترک «محدودیت صفحه»/ترازبندی/
    // «نوع بارگذاری»/«صفحه‌بندی فردی»؛ شماره‌دارها هم «کوتاه شدن»؛ غیر-
    // «شماره» هم برچسب قبلی/بعدی؛ روی‌کلیک/اسکرول‌بی‌نهایت مشترک اسپینر+
    // پیام «موردی دیگر نیست»؛ فقط روی‌کلیک هم دکمه (متن/آیکون/شناسه).
    function pbRenderLoopPagination(array $loopGrid, string $id, int $page, int $total, int $perPage, string $pageParam): string {
        $type = $loopGrid['paginationType'] ?? 'none';
        if ($type === 'none') return '';
        $hasMore = ($page * $perPage) < $total;
        $p = (array) ($loopGrid['pagination'] ?? []);
        $align = in_array($p['align'] ?? '', ['right', 'center', 'left'], true) ? ($p['align'] ?? '') : 'center';

        if ($type === 'load-more' || $type === 'infinite-scroll') {
            return pbRenderLoopAjaxPagination($type, $p, $id, $page, $perPage, $align, $hasMore);
        }

        // حالت‌های شماره‌دار — اگه همه‌چیز توی همین یک صفحه جا شد، چیزی لازم نیست.
        if ($total <= $perPage) return '';
        $totalPages = (int) ceil($total / $perPage);
        $pageLimit  = max(1, (int) ($p['pageLimit'] ?? 5));
        $shorten    = !empty($p['shorten']) && $type !== 'prev-next';
        $loadType   = (($p['loadType'] ?? 'reload') === 'ajax') ? 'ajax' : 'reload';
        $perInstanceJs = !empty($p['perInstance']) ? '1' : '0';

        $linkAttrs = function (int $target) use ($loadType, $id, $pageParam, $perInstanceJs): string {
            if ($loadType === 'ajax') {
                return ' href="#" onclick="return pbLoopGridGoPage(\'' . htmlspecialchars($id) . '\',\'' . htmlspecialchars($pageParam) . '\',' . $target . ',' . $perInstanceJs . ');"';
            }
            return ' href="' . pbLoopPaginationUrl($pageParam, $target) . '"';
        };

        $items = '';
        $numStyle = function (bool $active): string {
            return 'display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;'
                . 'border-radius:6px;text-decoration:none;font-size:13px;' . ($active
                    ? 'background:#1967d2;color:#fff'
                    : 'background:#f1f5f9;color:#334155');
        };

        if ($type === 'prev-next' || $type === 'numbers-prev-next') {
            $prevLabel = htmlspecialchars($p['prevLabel'] ?? 'قبلی');
            $nextLabel = htmlspecialchars($p['nextLabel'] ?? 'بعد');
            if ($page > 1) {
                $items .= '<a' . $linkAttrs($page - 1) . ' style="' . $numStyle(false) . ';padding:0 14px;width:auto">' . $prevLabel . '</a>';
            }
        }

        if ($type === 'numbers' || $type === 'numbers-prev-next') {
            $pagesToShow = range(1, $totalPages);
            if ($shorten && $totalPages > $pageLimit) {
                // الگوی استاندارد کوتاه‌سازی: ۱، احتمالاً «…»، بازه‌ی اطراف
                // صفحه‌ی فعلی، احتمالاً «…»، آخرین صفحه — طوری که تعداد کل
                // شماره‌های نشون‌داده‌شده از pageLimit بیشتر نشه.
                $window = max(1, (int) floor(($pageLimit - 2) / 2));
                $set = [1, $totalPages];
                for ($i = $page - $window; $i <= $page + $window; $i++) {
                    if ($i >= 1 && $i <= $totalPages) $set[] = $i;
                }
                $set = array_values(array_unique($set));
                sort($set);
                $pagesToShow = $set;
            }
            $prevP = 0;
            foreach ($pagesToShow as $p2) {
                if ($prevP && $p2 - $prevP > 1) {
                    $items .= '<span style="display:inline-flex;align-items:center;justify-content:center;min-width:20px;color:#94a3b8;font-size:13px">…</span>';
                }
                $items .= '<a' . $linkAttrs($p2) . ' style="' . $numStyle($p2 === $page) . '">' . $p2 . '</a>';
                $prevP = $p2;
            }
        }

        if ($type === 'prev-next' || $type === 'numbers-prev-next') {
            if ($page < $totalPages) {
                $items .= '<a' . $linkAttrs($page + 1) . ' style="' . $numStyle(false) . ';padding:0 14px;width:auto">' . $nextLabel . '</a>';
            }
        }

        return '<div class="pb-loop-pagination" data-loop-pagination="' . htmlspecialchars($id) . '" style="display:flex;justify-content:' . $align . ';align-items:center;gap:6px;margin-top:20px;position:relative;z-index:2">' . $items . '</div>';
    }
}

if (!function_exists('pbRenderLoopAjaxPagination')) {
    // «روی کلیک بارگذاری کنید» و «اسکرول بی‌نهایت» — هر دو AJAX، هر دو
    // «اسپینر»+پیام «موردی دیگر نیست» مشترک دارن؛ فقط روی‌کلیک یک دکمه‌ی
    // واقعی هم داره، اسکرول‌بی‌نهایت یک sentinel نامرئی (IntersectionObserver).
    function pbRenderLoopAjaxPagination(string $type, array $p, string $id, int $page, int $perPage, string $align, bool $hasMore): string {
        $spinner = !empty($p['spinner'] ?? true);
        $noMoreAlign = in_array($p['noMoreAlign'] ?? '', ['right', 'center', 'left'], true) ? ($p['noMoreAlign'] ?? '') : 'center';
        $noMoreMsg  = !empty($p['noMoreCustomEnabled'])
            ? htmlspecialchars($p['noMoreMessage'] ?? 'پست دیگری برای نمایش وجود ندارد')
            : 'پست دیگری برای نمایش وجود ندارد';
        $idAttr = htmlspecialchars($id);

        $spinnerHtml = $spinner
            ? '<div class="pb-loop-ajax-spinner" style="display:none;text-align:center;padding:16px"><i class="ti ti-loader-2" style="font-size:22px;color:#1967d2;animation:pbSpin 0.8s linear infinite"></i></div>'
            : '';
        $noMoreHtml = '<div class="pb-loop-ajax-nomore" style="display:none;text-align:' . $noMoreAlign . ';padding:16px;color:#94a3b8;font-size:13px">' . $noMoreMsg . '</div>';

        if ($type === 'load-more') {
            if (!$hasMore) return '';
            $btnId = trim((string) ($p['buttonId'] ?? ''));
            $btnIdAttr = $btnId !== '' ? ' id="' . htmlspecialchars($btnId) . '"' : '';
            $btnText = htmlspecialchars($p['buttonText'] ?? 'بارگذاری بیشتر');
            $btnIcon = !empty($p['showIcon']) ? '<i class="ti ti-reload" style="margin-left:6px"></i>' : '';
            $wrapAlign = $align === 'right' ? 'right' : ($align === 'left' ? 'left' : 'center');
            return '<div class="pb-loop-loadmore-wrap" data-loop-pagination="' . $idAttr . '" style="text-align:' . $wrapAlign . ';margin-top:20px;position:relative;z-index:2">'
                . '<button type="button" class="pb-loop-loadmore-btn"' . $btnIdAttr . ' data-container="' . $idAttr . '" data-page="' . $page . '" data-per-page="' . $perPage . '"'
                . ' onclick="pbLoopGridLoadMore(this)" style="padding:10px 22px;border:1px solid #1967d2;background:#fff;color:#1967d2;border-radius:6px;cursor:pointer;font-size:13px">' . $btnIcon . $btnText . '</button>'
                . $spinnerHtml . $noMoreHtml
                . '</div>';
        }

        // infinite-scroll
        if (!$hasMore) return '';
        return '<div class="pb-loop-infinite-wrap" data-loop-pagination="' . $idAttr . '">'
            . '<div class="pb-loop-infinite-sentinel" data-container="' . $idAttr . '" data-page="' . $page . '" data-per-page="' . $perPage . '" style="height:1px"></div>'
            . $spinnerHtml . $noMoreHtml
            . '</div>';
    }
}

if (!function_exists('pbRenderLoopGridItems')) {
    // ادامه ۱۷۱ (بازسازی کامل معماری) — برخلاف نسخه‌ی قبلی (که قالب رو از
    // `children[0]` همین کانتینر می‌خوند)، الان قالب یک `Page` کاملاً
    // مستقله (`loopGrid.templatePageId`) — دقیقاً همون چیزی که کاربر با
    // «یک الگو ایجاد کنید» در پنل تنظیمات ساخته و در یک نشست جداگانه‌ی
    // builder طراحی کرده. محتوای واقعیِ اون صفحه (config['containers'])
    // به‌ازای هر رکورد واقعی، داخل یک <div> (دقیقاً یک آیتم گرید) رندر
    // می‌شه. حالت «بدون نتیجه»/«الگو انتخاب نشده» و صفحه‌بندی شماره‌ای هم
    // همینجا مدیریت می‌شن. خروجی: [$itemsHtml, $paginationHtml] —
    // pagination جدا برگردونده می‌شه چون باید بیرونِ خودِ `.pb-ci` (گرید)
    // قرار بگیره، نه یک آیتم گرید دیگه باشه.
    function pbRenderLoopGridItems(array $container, int $depth, array $childCtx, $parentAlign, string $id): array {
        $loopGrid = $container['loopGrid'] ?? [];
        $templatePageId = $loopGrid['templatePageId'] ?? null;
        if (!$templatePageId) {
            return ['<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#94a3b8">هنوز الگویی برای این شبکه حلقه انتخاب نشده است</div>', ''];
        }

        // ⚠️ چک null قبل از هر دسترسی به property (نه بعدش) — دقیقاً همون
        // کلاس باگی که این پروژه چندبار (BUG-06 و مشابه) بهش برخورده: این
        // پروژه warning های PHP رو exception حساب می‌کنه، پس خوندن
        // `->config` روی یک نتیجه‌ی احتمالاً null باعث ۵۰۰ واقعی می‌شه.
        $templatePage = \App\Models\Page::find($templatePageId);
        if (!$templatePage) {
            return ['<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#94a3b8">الگوی انتخاب‌شده دیگر موجود نیست</div>', ''];
        }
        $templateContainers = $templatePage->config['containers'] ?? [];
        if (empty($templateContainers)) {
            return ['<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#94a3b8">الگوی انتخاب‌شده هنوز خالی است — ابتدا آن را طراحی کنید</div>', ''];
        }

        $perPage = max(1, min(100, (int) ($loopGrid['postsPerPage'] ?? 6)));
        $rows    = max(0, (int) ($loopGrid['rows'] ?? 0));
        $cols    = max(1, (int) ($container['layout']['gridCols'] ?? 3));
        if ($rows > 0) $perPage = min($perPage, $rows * $cols);

        $paginationType = $loopGrid['paginationType'] ?? 'none';
        // ادامه ۱۸۳ — «صفحه‌بندی فردی» (تفسیر گزارش‌شده، RULES.md ۱.۱ — متن
        // راهنمای خودِ پنل: «برای چندین ویجت حلقه در یک صفحه، این را روشن
        // کنید تا هر صفحه‌بندی هر کدام جداگانه کنترل شود»): خاموش (پیش‌فرض)
        // یعنی یک پارامتر مشترک بین همه‌ی شبکه‌های حلقه‌ی همون صفحه؛ روشن
        // یعنی هر کدوم پارامتر جدای خودش رو می‌گیره (رفتار قبلیِ این پروژه).
        $perInstancePaging = !empty($loopGrid['pagination']['perInstance']);
        $pageParam = $perInstancePaging ? ('loop_page_' . $id) : 'loop_page';
        // 🐛 رفع باگ واقعی (یافت‌شده با تست واقعیِ کلیک «روی کلیک بارگذاری
        // کنید»، ۲۰۲۶-۱۰-۲۰): این شرط قبلاً فقط حالت‌های شماره‌دار رو
        // می‌پذیرفت ⇒ برای load-more/infinite-scroll، $page همیشه ۱ می‌ماند
        // و loopGridWidgetPage() (که target_page رو به همین پارامتر ست
        // می‌کنه) همیشه صفحه‌ی اول رو دوباره برمی‌گرداند، نه صفحه‌ی بعدی —
        // کلیک واقعی روی دکمه هیچ آیتم تازه‌ای اضافه نمی‌کرد.
        $page = 1;
        if ($paginationType !== 'none') {
            $page = max(1, (int) request()->query($pageParam, 1));
        }

        [$items, $total] = pbLoopGridQuery($loopGrid, $page, $perPage);

        if ($items->isEmpty()) {
            // ادامه ۱۸۳ — «گزینه‌های اضافی»: toggle+متن (نه فقط یک متن ثابت)،
            // دقیقاً مطابق اسکرین‌شات مرجع.
            $msg = !empty($loopGrid['noResultsMessageEnabled'])
                ? htmlspecialchars($loopGrid['noResultsMessage'] ?? 'موردی برای نمایش وجود ندارد')
                : 'موردی برای نمایش وجود ندارد';
            return ['<div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#94a3b8">' . $msg . '</div>', ''];
        }

        // ادامه ۱۸۱ — loopRecord باید نوع واقعیِ مدل رو بگیره، نه source خام
        // (manual/related/current_query خودشون نوع محتوا نیستن، یک «حالت»ن
        // — pbLoopRecordField() بدون این resolve برای این سه حالت همیشه ''
        // برمی‌گردوند).
        $source     = pbLoopGridResolvedSource($loopGrid);
        $masonry    = !empty($loopGrid['masonry']);
        $rowGapPx   = (($container['layout']['gridRowGap'] ?? '') !== '') ? $container['layout']['gridRowGap'] : '0';
        $alternateTemplates = !empty($loopGrid['alternateEnabled']) ? (array) ($loopGrid['alternateTemplates'] ?? []) : [];
        $offsetBase = max(0, (int) ($loopGrid['offset'] ?? 0));
        $itemsHtml  = '';
        $loopIndex  = 0;
        foreach ($items as $record) {
            $loopIndex++;
            $globalIndex = $offsetBase + ($page - 1) * $perPage + $loopIndex; // ۱-پایه، در کل نتایج کوئری

            $itemContainers = $templateContainers;
            $itemColumnSpan = null;
            $altIndex = null;
            if ($alternateTemplates) {
                // ⚠️ چک null قبل از هر دسترسی به property (نه بعدش) — همون
                // کلاس باگی که بالاتر همین فایل (BUG-06 و مشابه) چندبار تکرار
                // شده: $altPage ممکنه null باشه (الگو حذف‌شده/پیدا نشده).
                $alt = pbResolveAlternateLoopTemplate($alternateTemplates, $globalIndex);
                $altPage = $alt ? \App\Models\Page::find($alt['templatePageId'] ?? null) : null;
                if ($altPage) {
                    $altContainers = $altPage->config['containers'] ?? [];
                    if (!empty($altContainers)) {
                        $itemContainers = $altContainers;
                        $itemColumnSpan = max(1, (int) ($alt['columnSpan'] ?? 1));
                        $altIndex = $alt['_altIndex'] ?? null;
                    }
                }
                // الگوی جایگزینِ نامعتبر/خالی → بی‌صدا به الگوی اصلی برمی‌گرده
                // (Honest fallback، نه کرش/خروجی خالی).
            }

            $loopRecord = ['source' => $source, 'model' => $record];
            $itemStyle = 'min-width:0';
            $itemClassAttr = '';
            if ($masonry) {
                // ادامه ۱۸۲ — همون محدودیت صادقانه‌ی CSS-columns masonry:
                // دهانه‌ی ستونیِ الگوی جایگزین در این حالت اثر ندارد.
                $itemStyle .= ';break-inside:avoid-column;display:inline-block;width:100%;margin-bottom:' . $rowGapPx . 'px';
            } elseif ($itemColumnSpan && $itemColumnSpan > 1) {
                $itemStyle .= ';grid-column:span ' . $itemColumnSpan;
                if ($altIndex !== null) {
                    // ⚠️ یافته‌ی بازبینی کد (۲۰۲۶-۱۰-۲۰): پنل «دهانه ستون» رو
                    // ریسپانسیو (getResponsiveField/setResponsiveField) ساخته
                    // بود ولی اینجا فقط مقدار دسکتاپ خونده می‌شد — مقدار
                    // تبلت/موبایل ذخیره می‌شد ولی هیچ اثری نداشت. چون این
                    // div per-record پویاست (نه یک container با id ثابت)،
                    // override تبلت/موبایل از طریق یک کلاس پایدارِ
                    // «اسلات» (نه id هر آیتم) + @media واقعی اعمال می‌شه —
                    // pbBuildResponsiveCss پایین‌تر همین فایل این کلاس رو
                    // برای هر آیتمِ همون اسلات مشترک تولید می‌کنه.
                    $itemClassAttr = ' class="pb-loop-alt-' . htmlspecialchars($id) . '-' . (int) $altIndex . '"';
                }
            }
            // یک <div> واحد به‌ازای هر رکورد — حتی اگه صفحه‌ی الگو چند
            // کانتینر ریشه‌ی جدا داشته باشه (حالت غیرمعمول)، همه‌شون با هم
            // دقیقاً یک آیتم گرید حساب می‌شن، نه چند آیتم پراکنده.
            $itemsHtml .= '<div' . $itemClassAttr . ' style="' . $itemStyle . '">'
                . pbRenderContainerList($itemContainers, $depth + 1, $childCtx, $parentAlign, $loopRecord)
                . '</div>';
        }

        $paginationHtml = pbRenderLoopPagination($loopGrid, $id, $page, $total, $perPage, $pageParam);

        return [$itemsHtml, $paginationHtml];
    }
}

if (!function_exists('pbRenderLoopCarouselItems')) {
    // چرخ و فلک حلقه — دقیقاً همون مکانیزم الگو/کوئریِ pbRenderLoopGridItems()
    // (reuse عمدی برای پلمبینگ داخلی، نه ادغام دو ویجت: پنل/آیکون/containerType
    // هر کدوم کاملاً مستقل و جداگانه‌ان، طبق دستور صریح کاربر). خروجی یک نوار
    // افقی لغزنده (viewport>track>اسلایدها) با کلون‌پدینگ برای حلقه‌ی
    // بی‌نهایتِ واقعی (نه فقط wrap کردن ایندکس) — دقیقاً همون تکنیک
    // استانداردِ carousel هایی مثل Swiper/Slick. عرض واقعیِ هر اسلاید در
    // لحظه‌ی کلیک با getBoundingClientRect() سمت جاوااسکریپت اندازه‌گیری
    // می‌شه (نه یک درصد ثابت محاسبه‌شده‌ی سرور) — یعنی همین یک markup، در هر
    // breakpoint ای (با flex-basis‌ی که pbBuildResponsiveCss() برای
    // tablet/mobile override می‌کنه) خودکار درست کار می‌کنه، بدون نیاز به
    // بازسازی DOM یا محاسبه‌ی جدای کلون‌شمار به‌ازای هر breakpoint — فقط
    // کلون‌شمار سمت سرور بر اساس بزرگ‌ترین spv بین هر ۳ بازه محاسبه می‌شه تا
    // در هیچ breakpoint ای کم نیاره.
    function pbRenderLoopCarouselItems(array $container, int $depth, array $childCtx, $parentAlign, string $id): string {
        $loopGrid = $container['loopGrid'] ?? [];
        $lc       = $container['loopCarousel'] ?? [];
        $templatePageId = $loopGrid['templatePageId'] ?? null;
        if (!$templatePageId) {
            return '<div style="width:100%;text-align:center;padding:40px 20px;color:#94a3b8">هنوز الگویی برای این چرخ و فلک حلقه انتخاب نشده است</div>';
        }

        // ⚠️ چک null قبل از هر دسترسی به property — همون کلاس باگی که این
        // پروژه چندبار (BUG-06 و مشابه) بهش برخورده.
        $templatePage = \App\Models\Page::find($templatePageId);
        if (!$templatePage) {
            return '<div style="width:100%;text-align:center;padding:40px 20px;color:#94a3b8">الگوی انتخاب‌شده دیگر موجود نیست</div>';
        }
        $templateContainers = $templatePage->config['containers'] ?? [];
        if (empty($templateContainers)) {
            return '<div style="width:100%;text-align:center;padding:40px 20px;color:#94a3b8">الگوی انتخاب‌شده هنوز خالی است — ابتدا آن را طراحی کنید</div>';
        }

        // برخلاف شبکه‌حلقه، اینجا مفهوم «صفحه‌بندی» وجود نداره — کاروسل کل
        // postsPerPage آیتم رو یک‌جا بارگذاری و بینشون اسکرول می‌کنه.
        $perPage = max(1, min(50, (int) ($loopGrid['postsPerPage'] ?? 8)));
        [$items] = pbLoopGridQuery($loopGrid, 1, $perPage);

        if ($items->isEmpty()) {
            $msg = htmlspecialchars($loopGrid['noResultsMessage'] ?? 'موردی برای نمایش وجود ندارد');
            return '<div style="width:100%;text-align:center;padding:40px 20px;color:#94a3b8">' . $msg . '</div>';
        }

        $source    = pbLoopGridResolvedSource($loopGrid); // ادامه ۱۸۱ — همون دلیل بالاتر در pbRenderLoopGridItems
        $realCount = $items->count();

        $spv        = max(1, (int) ($lc['slidesPerView'] ?? 3));
        $spvT       = $lc['slidesPerView_tablet'] ?? null;
        $spvM       = $lc['slidesPerView_mobile'] ?? null;
        $sts        = max(1, (int) ($lc['slidesToScroll'] ?? 1));
        $gap        = max(0, (int) ($lc['gap'] ?? 16));
        $autoplay   = ($lc['autoplay']      ?? true) !== false;
        $autoSpeed  = max(500, (int) ($lc['autoplaySpeed'] ?? 4000));
        $pauseHov   = ($lc['pauseOnHover']  ?? true) !== false;
        $infinite   = ($lc['infiniteLoop']  ?? true) !== false && $realCount > $spv;
        $showArrows = ($lc['showArrows']    ?? true) !== false;
        $showDots   = ($lc['showDots']      ?? true) !== false;
        $speed      = max(100, (int) ($lc['transitionSpeed'] ?? 500));

        $maxSpv     = max($spv, (int) ($spvT ?: $spv), (int) ($spvM ?: $spv), $sts);
        $cloneCount = $infinite ? min($realCount, $maxSpv) : 0;

        $basis = 'calc((100% - ' . (($spv - 1) * $gap) . 'px) / ' . $spv . ')';

        $renderSlide = function ($record, bool $isClone) use ($templateContainers, $depth, $childCtx, $parentAlign, $source, $basis) {
            $loopRecord = ['source' => $source, 'model' => $record];
            $ariaHidden = $isClone ? ' aria-hidden="true"' : '';
            return '<div class="pb-loop-carousel-slide"' . $ariaHidden . ' style="flex:0 0 ' . $basis . ';min-width:0">'
                . pbRenderContainerList($templateContainers, $depth + 1, $childCtx, $parentAlign, $loopRecord)
                . '</div>';
        };

        $itemsArr   = $items->all();
        $slidesHtml = '';
        if ($cloneCount > 0) {
            foreach (array_slice($itemsArr, -$cloneCount) as $r) $slidesHtml .= $renderSlide($r, true);
            foreach ($itemsArr as $r) $slidesHtml .= $renderSlide($r, false);
            foreach (array_slice($itemsArr, 0, $cloneCount) as $r) $slidesHtml .= $renderSlide($r, true);
        } else {
            foreach ($itemsArr as $r) $slidesHtml .= $renderSlide($r, false);
        }

        $uid = 'lcar_' . substr($id, 0, 12);

        $arrowsHtml = '';
        if ($showArrows) {
            $arrowsHtml = '<button type="button" onclick="pbLoopCarPrev(\'' . $uid . '\')" class="pb-loop-carousel-arrow pb-loop-carousel-arrow--prev" aria-label="قبلی"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>'
                        . '<button type="button" onclick="pbLoopCarNext(\'' . $uid . '\')" class="pb-loop-carousel-arrow pb-loop-carousel-arrow--next" aria-label="بعدی"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>';
        }

        $dotsHtml = '';
        if ($showDots) {
            $dotCount = (int) ceil($realCount / $sts);
            $dotItems = '';
            for ($di = 0; $di < $dotCount; $di++) {
                $activeCls = $di === 0 ? ' active' : '';
                $dotItems .= '<button type="button" onclick="pbLoopCarGoDot(\'' . $uid . '\',' . $di . ')" class="pb-loop-carousel-dot' . $activeCls . '" aria-label="اسلاید ' . ($di + 1) . '"></button>';
            }
            $dotsHtml = '<div class="pb-loop-carousel-dots">' . $dotItems . '</div>';
        }

        $trackStyle = "display:flex;direction:ltr;gap:{$gap}px;transition:transform {$speed}ms ease;will-change:transform";

        return '<div id="' . $uid . '" class="pb-loop-carousel"'
             . ' data-real-count="' . $realCount . '" data-spv="' . $spv . '" data-sts="' . $sts . '" data-gap="' . $gap . '"'
             . ' data-infinite="' . ($infinite ? '1' : '0') . '" data-leading-clones="' . $cloneCount . '"'
             . ' data-autoplay="' . ($autoplay ? '1' : '0') . '" data-autoplay-speed="' . $autoSpeed . '" data-pause-hover="' . ($pauseHov ? '1' : '0') . '"'
             . ' data-current="' . $cloneCount . '"'
             . ' style="position:relative">'
             . '<div class="pb-loop-carousel-viewport" style="overflow:hidden;position:relative">'
             . '<div class="pb-loop-carousel-track" style="' . $trackStyle . '">' . $slidesHtml . '</div>'
             . '</div>'
             . $arrowsHtml . $dotsHtml
             . '</div>';
    }
}

// ── RESPONSIVE CSS GENERATOR (Part C) ────────────────────────────────────
if (!function_exists('pbBuildResponsiveCss')) {
    function pbBuildResponsiveCss(array $containers): string {
        $css = '';
        // ⚠️ !important on every declaration below, same reason as the
        // hover CSS generator (pbBuildCustomCss): the desktop value of
        // width/min-height/padding/margin/flex-direction/justify-content/
        // align-items/flex-wrap/gap/align-content is always written as an
        // INLINE style="" attribute (pbContainerStyle() / the .pb-ci
        // wrapper below), which unconditionally beats a non-!important
        // external media-query rule regardless of viewport match — so
        // without !important, these breakpoint overrides were syntactically
        // correct but never visually applied at any screen size (confirmed
        // live: at a matching viewport, getComputedStyle() still showed the
        // desktop value). Hoisted above the loop (was previously redefined
        // on every container iteration) so the widget branch below can use
        // the exact same helper.
        // Each $decls entry may itself be a compound "a:1;b:2" string
        // (pbSpacingLonghand returns 4 longhand sides joined by ';' as a
        // single array element) — split before appending !important so
        // every side gets it, not just the last one in the string.
        $important = function (array $decls): string {
            $all = [];
            foreach ($decls as $d) {
                foreach (explode(';', $d) as $piece) {
                    $piece = trim($piece);
                    if ($piece !== '') $all[] = $piece . ' !important';
                }
            }
            return implode(';', $all);
        };
        foreach ($containers as $container) {
            if (($container['type'] ?? 'container') === 'widget') {
                // Widget-level responsive fields (currently: heading's
                // Typography sliders — fontSize/lineHeight/letterSpacing/
                // wordSpacing, the only widget fields wired to
                // getResponsiveField()/setResponsiveField() with _tablet/
                // _mobile siblings right now) were saved correctly and
                // showed correctly in the canvas, but this function used to
                // skip every widget outright — so tablet/mobile visitors on
                // the real published site always saw the desktop value,
                // no matter what was configured. The styled element itself
                // (<h1>-<h6>) is a child of the .pb-widget div that actually
                // carries data-container-id, not the id'd element itself
                // (unlike a container, where the id'd element IS the styled
                // one) — "> *" reaches it without needing to know which
                // heading tag the user picked, since it's always the wrapper's
                // one and only child.
                $wType = $container['widget'] ?? '';
                $wId   = $container['id'] ?? '';
                if ($wType === 'heading' && $wId !== '') {
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $sizeProps = [
                        'fontSize'      => 'font-size',
                        'lineHeight'    => 'line-height',
                        'letterSpacing' => 'letter-spacing',
                        'wordSpacing'   => 'word-spacing',
                    ];

                    $tabDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_tablet', 'px');
                        if ($v !== null) $tabDecls[] = "{$cssProp}:{$v}";
                    }
                    // «تراز دکمه» ریسپانسیو — قبلاً اینجا نبود (فقط تایپوگرافی
                    // پوشش داده می‌شد)، یعنی حتی وقتی UI فیلد تراز ریسپانسیو
                    // شد، مقدار تبلت/موبایل هیچ‌وقت واقعاً به سایت منتشرشده
                    // نمی‌رسید. الگوی دقیقاً همون richtext زیر همین تابع.
                    $alignT = $wContent['align_tablet'] ?? null;
                    if ($alignT !== null && $alignT !== '') $tabDecls[] = 'text-align:' . $alignT;
                    if ($tabDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$wId}\"] > *{" . $important($tabDecls) . "}}\n";
                    }

                    $mobDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_mobile', 'px');
                        if ($v !== null) $mobDecls[] = "{$cssProp}:{$v}";
                    }
                    $alignM = $wContent['align_mobile'] ?? null;
                    if ($alignM !== null && $alignM !== '') $mobDecls[] = 'text-align:' . $alignM;
                    if ($mobDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$wId}\"] > *{" . $important($mobDecls) . "}}\n";
                    }
                } elseif ($wType === 'richtext' && $wId !== '') {
                    // Same Typography sizing fields as heading, same reasons
                    // — but the selector targets .pb-richtext (a descendant,
                    // same as pbRichTextContentStyle()'s desktop selector),
                    // not "> *", since richtext's own wrapper div IS
                    // .pb-richtext directly (no extra nested tag to reach).
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $sizeProps = [
                        'fontSize'      => 'font-size',
                        'lineHeight'    => 'line-height',
                        'letterSpacing' => 'letter-spacing',
                        'wordSpacing'   => 'word-spacing',
                        'columnGap'     => 'column-gap',
                    ];
                    $rtSel = "[data-container-id=\"{$wId}\"] .pb-richtext";

                    $tabDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_tablet', 'px');
                        if ($v !== null) $tabDecls[] = "{$cssProp}:{$v}";
                    }
                    $alignT = $wContent['align_tablet'] ?? null;
                    if ($alignT !== null && $alignT !== '') $tabDecls[] = 'text-align:' . $alignT;
                    $colsT = $wContent['columns_tablet'] ?? null;
                    if ($colsT !== null && $colsT !== '') $tabDecls[] = 'column-count:' . (int)$colsT;
                    if ($tabDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$rtSel}{" . $important($tabDecls) . "}}\n";
                    }

                    $mobDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_mobile', 'px');
                        if ($v !== null) $mobDecls[] = "{$cssProp}:{$v}";
                    }
                    $alignM = $wContent['align_mobile'] ?? null;
                    if ($alignM !== null && $alignM !== '') $mobDecls[] = 'text-align:' . $alignM;
                    $colsM = $wContent['columns_mobile'] ?? null;
                    if ($colsM !== null && $colsM !== '') $mobDecls[] = 'column-count:' . (int)$colsM;
                    if ($mobDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$rtSel}{" . $important($mobDecls) . "}}\n";
                    }
                } elseif ($wType === 'button' && $wId !== '') {
                    // «تراز دکمه» ریسپانسیو — همون selector الگوی heading
                    // («> *» چون تگ استایل‌خور یک فرزند تنهای wrapper هست)،
                    // ولی چون حالت «کشیده» باید هم wrapper هم خودِ <a> رو
                    // عوض کنه (نه فقط text-align)، یک selector دوم هم برای
                    // "> * > a" لازمه. wrapper هم باید صریح width بگیره
                    // (۱۰۰٪ برای کشیده، auto برای بقیه) چون `.pb-widget`
                    // طبق قانون سراسری «هر ویجتی جز متن وسط‌چین بشه»
                    // display:flex;justify-content:center داره — بدون
                    // width صریح روی خودِ wrapper، به‌عنوان یک flex-item
                    // فقط به‌اندازه‌ی محتواش جمع می‌شه و width:100% روی
                    // <a> هم نسبت به همون wrapper جمع‌شده بی‌اثر می‌مونه
                    // (تأیید شد با اندازه‌گیری مستقیم قبل از این رفع).
                    $wContent = $container['content'] ?? [];
                    $wrapSel = "[data-container-id=\"{$wId}\"] > *";
                    $btnSel  = "[data-container-id=\"{$wId}\"] > * > a";

                    $alignT = $wContent['align_tablet'] ?? null;
                    if ($alignT !== null && $alignT !== '') {
                        if ($alignT === 'justify') {
                            $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$wrapSel}{" . $important(['width:100%', 'box-sizing:border-box']) . "}{$btnSel}{" . $important(['display:block', 'width:100%', 'box-sizing:border-box', 'text-align:center']) . "}}\n";
                        } else {
                            $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$wrapSel}{" . $important(["text-align:{$alignT}", 'width:auto']) . "}{$btnSel}{" . $important(['display:inline-block', 'width:auto']) . "}}\n";
                        }
                    }

                    $alignM = $wContent['align_mobile'] ?? null;
                    if ($alignM !== null && $alignM !== '') {
                        if ($alignM === 'justify') {
                            $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$wrapSel}{" . $important(['width:100%', 'box-sizing:border-box']) . "}{$btnSel}{" . $important(['display:block', 'width:100%', 'box-sizing:border-box', 'text-align:center']) . "}}\n";
                        } else {
                            $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$wrapSel}{" . $important(["text-align:{$alignM}", 'width:auto']) . "}{$btnSel}{" . $important(['display:inline-block', 'width:auto']) . "}}\n";
                        }
                    }

                    // Typography (line-height/letter-spacing/word-spacing)
                    // responsive overrides — same {value,unit}_tablet/_mobile
                    // convention as heading/richtext, targeting the actual
                    // <a> tag ($btnSel), not the wrapper, since that's what
                    // carries font styling.
                    $readSizeResp = function (string $field, string $suffix) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : 'px');
                    };
                    $btnSizeProps = ['lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing', 'wordSpacing' => 'word-spacing'];

                    $btnTabDecls = [];
                    foreach ($btnSizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_tablet');
                        if ($v !== null) $btnTabDecls[] = "{$cssProp}:{$v}";
                    }
                    if ($btnTabDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$btnSel}{" . $important($btnTabDecls) . "}}\n";
                    }

                    $btnMobDecls = [];
                    foreach ($btnSizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_mobile');
                        if ($v !== null) $btnMobDecls[] = "{$cssProp}:{$v}";
                    }
                    if ($btnMobDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$btnSel}{" . $important($btnMobDecls) . "}}\n";
                    }
                } elseif ($wType === 'add-to-cart' && $wId !== '') {
                    // «جایگاه» (align) ریسپانسیو — روی خودِ wrapper flex
                    // (.pb-add-to-cart)، نه «> *» مثل heading — این ویجت
                    // یک ردیف flex چندعضوی (باکس‌مقدار/دکمه/آیکون‌ها) داره،
                    // نه یک تگ متنی تنها، پس justify-content درسته نه
                    // text-align. تایپوگرافی/فاصله‌داخلی روی خودِ دکمه
                    // (.pb-cart-add-btn)، جایی که این استایل‌ها واقعاً
                    // اعمال می‌شن.
                    $wContent = $container['content'] ?? [];
                    $wrapSel = "[data-container-id=\"{$wId}\"] .pb-add-to-cart";
                    $btnSel  = "[data-container-id=\"{$wId}\"] .pb-cart-add-btn";
                    $justifyMap = ['right' => 'flex-start', 'center' => 'center', 'left' => 'flex-end', 'justify' => 'space-between'];

                    $alignT = $wContent['align_tablet'] ?? null;
                    if ($alignT !== null && $alignT !== '' && isset($justifyMap[$alignT])) {
                        $decls = ['justify-content:' . $justifyMap[$alignT]];
                        if ($alignT === 'justify') $decls[] = 'width:100%';
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$wrapSel}{" . $important($decls) . "}}\n";
                    }
                    $alignM = $wContent['align_mobile'] ?? null;
                    if ($alignM !== null && $alignM !== '' && isset($justifyMap[$alignM])) {
                        $decls = ['justify-content:' . $justifyMap[$alignM]];
                        if ($alignM === 'justify') $decls[] = 'width:100%';
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$wrapSel}{" . $important($decls) . "}}\n";
                    }

                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $sizeProps = ['fontSize' => 'font-size', 'lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing', 'wordSpacing' => 'word-spacing'];

                    $tabDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_tablet', 'px');
                        if ($v !== null) $tabDecls[] = "{$cssProp}:{$v}";
                    }
                    $padT = $wContent['buttonPadding_tablet'] ?? null;
                    if (is_array($padT) && (($padT['top'] ?? '') !== '' || ($padT['right'] ?? '') !== '' || ($padT['bottom'] ?? '') !== '' || ($padT['left'] ?? '') !== '')) {
                        $ptu = $padT['unit'] ?? 'px';
                        $tabDecls[] = 'padding:' . (int) ($padT['top'] ?? 0) . $ptu . ' ' . (int) ($padT['right'] ?? 0) . $ptu . ' ' . (int) ($padT['bottom'] ?? 0) . $ptu . ' ' . (int) ($padT['left'] ?? 0) . $ptu;
                    }
                    if ($tabDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$btnSel}{" . $important($tabDecls) . "}}\n";
                    }

                    $mobDecls = [];
                    foreach ($sizeProps as $field => $cssProp) {
                        $v = $readSizeResp($field, '_mobile', 'px');
                        if ($v !== null) $mobDecls[] = "{$cssProp}:{$v}";
                    }
                    $padM = $wContent['buttonPadding_mobile'] ?? null;
                    if (is_array($padM) && (($padM['top'] ?? '') !== '' || ($padM['right'] ?? '') !== '' || ($padM['bottom'] ?? '') !== '' || ($padM['left'] ?? '') !== '')) {
                        $pmu = $padM['unit'] ?? 'px';
                        $mobDecls[] = 'padding:' . (int) ($padM['top'] ?? 0) . $pmu . ' ' . (int) ($padM['right'] ?? 0) . $pmu . ' ' . (int) ($padM['bottom'] ?? 0) . $pmu . ' ' . (int) ($padM['left'] ?? 0) . $pmu;
                    }
                    if ($mobDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$btnSel}{" . $important($mobDecls) . "}}\n";
                    }
                } elseif ($wType === 'video' && $wId !== '') {
                    // اندازه‌ی آیکون پخش (تب استایل، «پوشش روی تصویر»،
                    // 2026-08-25) — ریسپانسیو، همون الگوی heading/richtext/
                    // button. سلکتور روی خودِ آیکون (i یا img) داخل لایه‌ی
                    // پوشش، نه کل wrapper — چون فقط خودِ آیکون رو کنترل می‌کنه.
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $iconSel = "[data-container-id=\"{$wId}\"] [data-pb-video-overlay] i";
                    $imgSel  = "[data-container-id=\"{$wId}\"] [data-pb-video-overlay] img";

                    $sizeT = $readSizeResp('playIconSize', '_tablet', 'px');
                    if ($sizeT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$iconSel}{" . $important(["font-size:{$sizeT}"]) . "}{$imgSel}{" . $important(["width:{$sizeT}", "height:{$sizeT}"]) . "}}\n";
                    }

                    $sizeM = $readSizeResp('playIconSize', '_mobile', 'px');
                    if ($sizeM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$iconSel}{" . $important(["font-size:{$sizeM}"]) . "}{$imgSel}{" . $important(["width:{$sizeM}", "height:{$sizeM}"]) . "}}\n";
                    }
                } elseif ($wType === 'icon' && $wId !== '') {
                    // تراز/اندازه/چرخش ریسپانسیو — همون الگوی هدینگ/دکمه/ویدیو.
                    // انحنای حاشیه عمداً ریسپانسیو نشد (مطابق تصمیم padding
                    // دکمه، ادامه ۶۰ — یک ساده‌سازی آگاهانه، نه فراموشی).
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $iconWrapSel = "[data-container-id=\"{$wId}\"] > *";
                    $iconBoxSel  = "[data-container-id=\"{$wId}\"] .pb-icon-box";
                    $iconGlyphSel = "[data-container-id=\"{$wId}\"] .pb-icon-box i";

                    $alignT = $wContent['align_tablet'] ?? null;
                    if ($alignT !== null && $alignT !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$iconWrapSel}{" . $important(["text-align:{$alignT}"]) . "}}\n";
                    }
                    $sizeT = $readSizeResp('size', '_tablet', 'px');
                    if ($sizeT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$iconGlyphSel}{" . $important(["font-size:{$sizeT}"]) . "}}\n";
                    }
                    $rotT = $readSizeResp('rotate', '_tablet', 'deg');
                    if ($rotT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$iconBoxSel}{" . $important(["transform:rotate({$rotT})"]) . "}}\n";
                    }

                    $alignM = $wContent['align_mobile'] ?? null;
                    if ($alignM !== null && $alignM !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$iconWrapSel}{" . $important(["text-align:{$alignM}"]) . "}}\n";
                    }
                    $sizeM = $readSizeResp('size', '_mobile', 'px');
                    if ($sizeM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$iconGlyphSel}{" . $important(["font-size:{$sizeM}"]) . "}}\n";
                    }
                    $rotM = $readSizeResp('rotate', '_mobile', 'deg');
                    if ($rotM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$iconBoxSel}{" . $important(["transform:rotate({$rotM})"]) . "}}\n";
                    }
                } elseif ($wType === 'google-map' && $wId !== '') {
                    // ادامه ۱۴۱ — ارتفاع ریسپانسیو نقشه. سلکتور "> *" چون
                    // عنصر واقعاً اندازه‌داده‌شده (دیوِ height دار دور iframe)
                    // تنها فرزند مستقیم .pb-widget است — دقیقاً همون الگوی
                    // heading بالاتر همین تابع.
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    $mapSel = "[data-container-id=\"{$wId}\"] > *";
                    $hT = $readSizeResp('height', '_tablet', 'px');
                    if ($hT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$mapSel}{" . $important(["height:{$hT}"]) . "}}\n";
                    }
                    $hM = $readSizeResp('height', '_mobile', 'px');
                    if ($hM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$mapSel}{" . $important(["height:{$hM}"]) . "}}\n";
                    }
                } elseif ($wType === 'nav-menu' && $wId !== '') {
                    // ادامه ۱۵۶ — «عرض اشاره‌گر»/«فاصله داخلی افقی/عمودی»/
                    // «فاصله بینابینی» (بازسازی «منوی اصلی») حالا واقعاً
                    // ریسپانسیوان. سلکتورها فقط سطح‌بالای حالت flyout رو
                    // هدف می‌گیرن (`.pb-nm-fly>.pb-nm-fly-item>...`، عیناً
                    // همون convention موجود برای Pointer CSS) — چیدمان
                    // آکاردئون/موبایل مفهوم «gap ردیف» نداره. padding با
                    // ۴ خاصیت فیزیکی جدا (left/right/top/bottom) override
                    // می‌شه، نه شورت‌هند/منطقی — تا فقط یک جهت (افقی یا
                    // عمودی) رو دست بزنه، بدون خراب‌کردن اون یکی که شاید
                    // breakpoint دیگه‌ای override شده باشه (پایین‌تر توضیح
                    // داده شده چرا padding-inline/-block رد شدن).
                    $wContent = $container['content'] ?? [];
                    $readSizeResp = function (string $field, string $suffix, string $fallbackUnit) use ($wContent) {
                        $raw = $wContent[$field . $suffix] ?? null;
                        if (!is_array($raw)) return null;
                        $value = $raw['value'] ?? '';
                        if ($value === '' || $value === null) return null;
                        $unit = $raw['unit'] ?? '';
                        return $value . ($unit !== '' ? $unit : $fallbackUnit);
                    };
                    // 🐛 باگ واقعی پیدا شد حین تست زنده (resize واقعی +
                    // getComputedStyle): کلاس واقعی wrapper نه‌`.pb-nm-{$wId}`
                    // بلکه `.pb-nm-nm_{$wId}` است — چون خودِ رندرر پایین‌تر
                    // یک uid با پیشوند `nm_` می‌سازه (`$uid = 'nm_' .
                    // $widget['id']`، دقیقاً همون‌جایی که hover CSS داخل
                    // `<style>` ویجت هم ازش استفاده می‌کنه) و کلاس نهایی
                    // `pb-nm-{$uid}` می‌شه، نه `pb-nm-{$wId}` خام. بدون این
                    // پیشوند، سلکتور هیچ‌وقت match نمی‌شد — قانون CSS تولید
                    // می‌شد ولی هیچ‌وقت واقعاً روی هیچ عنصری اثر نداشت.
                    $navUid = 'nm_' . $wId;
                    $navItemSel = ".pb-nm-{$navUid} .pb-nm-fly>.pb-nm-fly-item>.pb-nm-link";
                    $navGapSel  = ".pb-nm-{$navUid} > ul.pb-nm-fly";
                    $navIndSel  = ".pb-nm-{$navUid} .pb-nm-fly>.pb-nm-fly-item>.pb-nm-link i";

                    $padXT = $readSizeResp('itemPaddingX', '_tablet', 'px');
                    $padYT = $readSizeResp('itemPaddingY', '_tablet', 'px');
                    $navTabDecls = [];
                    // ⚠️ منطقی (padding-inline/-block) عمداً استفاده نشد — با
                    // تست زنده مشخص شد حتی با !important، این خواص منطقی
                    // نمی‌تونن padding فیزیکی inline (که از قبل هر ۴ سمت رو
                    // ست کرده) رو در این مرورگر override کنن؛ خواص فیزیکی
                    // مستقیم (left/right/top/bottom) بدون این مشکل کار می‌کنن.
                    if ($padXT !== null) { $navTabDecls[] = "padding-left:{$padXT}"; $navTabDecls[] = "padding-right:{$padXT}"; }
                    if ($padYT !== null) { $navTabDecls[] = "padding-top:{$padYT}"; $navTabDecls[] = "padding-bottom:{$padYT}"; }
                    if ($navTabDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$navItemSel}{" . $important($navTabDecls) . "}}\n";
                    }
                    $gapT = $readSizeResp('itemGap', '_tablet', 'px');
                    if ($gapT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$navGapSel}{" . $important(["gap:{$gapT}"]) . "}}\n";
                    }
                    $indT = $readSizeResp('indicatorSize', '_tablet', 'px');
                    if ($indT !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$navIndSel}{" . $important(["font-size:{$indT}"]) . "}}\n";
                    }

                    $padXM = $readSizeResp('itemPaddingX', '_mobile', 'px');
                    $padYM = $readSizeResp('itemPaddingY', '_mobile', 'px');
                    $navMobDecls = [];
                    if ($padXM !== null) { $navMobDecls[] = "padding-left:{$padXM}"; $navMobDecls[] = "padding-right:{$padXM}"; }
                    if ($padYM !== null) { $navMobDecls[] = "padding-top:{$padYM}"; $navMobDecls[] = "padding-bottom:{$padYM}"; }
                    if ($navMobDecls) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$navItemSel}{" . $important($navMobDecls) . "}}\n";
                    }
                    $gapM = $readSizeResp('itemGap', '_mobile', 'px');
                    if ($gapM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$navGapSel}{" . $important(["gap:{$gapM}"]) . "}}\n";
                    }
                    $indM = $readSizeResp('indicatorSize', '_mobile', 'px');
                    if ($indM !== null) {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$navIndSel}{" . $important(["font-size:{$indM}"]) . "}}\n";
                    }
                } elseif ($wType === 'products' && $wId !== '') {
                    // «ستون‌ها»ی ویجت «محصولات» ریسپانسیوـه (طبق دستور صریح
                    // کاربر) — همون تکنیک selector-با-کلاس‌اختصاصی که
                    // pbRenderWidget()'s case 'products' برای همین منظور
                    // کلاس .pb-products-grid رو به گرید واقعی اضافه کرد.
                    $wContent = $container['content'] ?? [];
                    $gridSel  = "[data-container-id=\"{$wId}\"] .pb-products-grid";
                    $colsT = $wContent['columns_tablet'] ?? null;
                    if ($colsT !== null && $colsT !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$gridSel}{" . $important(['grid-template-columns:repeat(' . max(1, (int) $colsT) . ',1fr)']) . "}}\n";
                    }
                    $colsM = $wContent['columns_mobile'] ?? null;
                    if ($colsM !== null && $colsM !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$gridSel}{" . $important(['grid-template-columns:repeat(' . max(1, (int) $colsM) . ',1fr)']) . "}}\n";
                    }
                } elseif ($wType === 'product-categories' && $wId !== '') {
                    // «ستون افقی»/«ترازبندی»/«فاصله» (تصویر)/«اندازه»
                    // (عنوان/تعداد) هر ۵ تا ریسپانسیوـن — عیناً همون تکنیک
                    // بالا برای widget «محصولات»، با سلکتورهای اختصاصی خودِ
                    // این ویجت.
                    $wContent = $container['content'] ?? [];
                    $gridSel  = "[data-container-id=\"{$wId}\"] .pb-product-categories-grid";
                    $cardSel  = "[data-container-id=\"{$wId}\"] .pb-product-categories-grid > a";
                    $imgSel   = "[data-container-id=\"{$wId}\"] .pb-product-categories-grid > a > div:first-child";
                    $titleSel = "[data-container-id=\"{$wId}\"] .pb-pc-title";
                    $countSel = "[data-container-id=\"{$wId}\"] .pb-pc-count";
                    foreach ([['_tablet', PB_BREAKPOINT_TABLET], ['_mobile', PB_BREAKPOINT_MOBILE]] as [$suffix, $bp]) {
                        $colsBp = $wContent['columns' . $suffix] ?? null;
                        if ($colsBp !== null && $colsBp !== '') {
                            $css .= "@media (max-width:{$bp}px){{$gridSel}{" . $important(['grid-template-columns:repeat(' . max(1, (int) $colsBp) . ',1fr)']) . "}}\n";
                        }
                        $alignBp = $wContent['align' . $suffix] ?? null;
                        if ($alignBp !== null && $alignBp !== '') {
                            $css .= "@media (max-width:{$bp}px){{$cardSel}{" . $important(['text-align:' . htmlspecialchars($alignBp)]) . "}}\n";
                        }
                        $imgSpBp = ($wContent['imageSpacing' . $suffix]['value'] ?? '');
                        if ($imgSpBp !== '') {
                            $unit = $wContent['imageSpacing' . $suffix]['unit'] ?? ($wContent['imageSpacing']['unit'] ?? 'px');
                            $css .= "@media (max-width:{$bp}px){{$imgSel}{" . $important(['margin-bottom:' . (int) $imgSpBp . $unit]) . "}}\n";
                        }
                        $titleSzBp = ($wContent['titleFontSize' . $suffix]['value'] ?? '');
                        if ($titleSzBp !== '') {
                            $unit = $wContent['titleFontSize' . $suffix]['unit'] ?? ($wContent['titleFontSize']['unit'] ?? 'px');
                            $css .= "@media (max-width:{$bp}px){{$titleSel}{" . $important(['font-size:' . (int) $titleSzBp . $unit]) . "}}\n";
                        }
                        $countSzBp = ($wContent['countFontSize' . $suffix]['value'] ?? '');
                        if ($countSzBp !== '') {
                            $unit = $wContent['countFontSize' . $suffix]['unit'] ?? ($wContent['countFontSize']['unit'] ?? 'px');
                            $css .= "@media (max-width:{$bp}px){{$countSel}{" . $important(['font-size:' . (int) $countSzBp . $unit]) . "}}\n";
                        }
                    }
                } elseif ($wType === 'posts' && $wId !== '') {
                    // «ستون‌ها»ی پوسته‌ی «کلاسیک»/«کارت‌ها»ی ویجت «نوشته‌ها»
                    // ریسپانسیوه — عیناً همون تکنیک ویجت «محصولات» بالا
                    // (کلاس اختصاصی .pb-posts-grid که pbRenderPostsInner()
                    // روی گرید واقعی می‌ذاره).
                    $wContent = $container['content'] ?? [];
                    $gridSel  = "[data-container-id=\"{$wId}\"] .pb-posts-grid";
                    $colsT = $wContent['columns_tablet'] ?? null;
                    if ($colsT !== null && $colsT !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$gridSel}{" . $important(['grid-template-columns:repeat(' . max(1, (int) $colsT) . ',1fr)']) . "}}\n";
                    }
                    $colsM = $wContent['columns_mobile'] ?? null;
                    if ($colsM !== null && $colsM !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$gridSel}{" . $important(['grid-template-columns:repeat(' . max(1, (int) $colsM) . ',1fr)']) . "}}\n";
                    }
                } elseif ($wType === 'products-pro' && $wId !== '') {
                    // ادامه ۱۸۱ — «چرخ و فلک»ِ محصولات حرفه‌ای: عیناً همون
                    // تکنیک flex-basis override که pbBuildResponsiveCss()
                    // برای چرخ‌وفلک حلقه (container-level) داره — این‌بار
                    // روی سلکتور widget، چون این کانتینر نیست، ویجته.
                    $wContent = $container['content'] ?? [];
                    // ادامه ۱۸۶ — «عمودی؟» دیگه basis درصدی نداره
                    // (flex:0 0 auto، اندازه‌ی طبیعیِ کارت — رفع باگ
                    // «ارتفاع ثابت دلخواه»). این override نباید برای
                    // حالت عمودی اجرا بشه، وگرنه دوباره یک flex-basis
                    // درصدی رو روی تبلت/موبایل تحمیل می‌کنه.
                    if (!empty($wContent['carouselEnabled']) && empty(($wContent['carousel'] ?? [])['vertical'])) {
                        $wc  = $wContent['carousel'] ?? [];
                        $gap = max(0, (int) ($wc['gap'] ?? 36));
                        $slideSel = "[data-container-id=\"{$wId}\"] .pb-loop-carousel-slide";
                        $spvT = $wc['slidesPerView_tablet'] ?? null;
                        if ($spvT !== null && $spvT !== '') {
                            $n = max(1, (int) $spvT);
                            $basisT = 'calc((100% - ' . (($n - 1) * $gap) . 'px) / ' . $n . ')';
                            $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){{$slideSel}{" . $important(['flex-basis:' . $basisT]) . "}}\n";
                        }
                        $spvM = $wc['slidesPerView_mobile'] ?? null;
                        if ($spvM !== null && $spvM !== '') {
                            $n = max(1, (int) $spvM);
                            $basisM = 'calc((100% - ' . (($n - 1) * $gap) . 'px) / ' . $n . ')';
                            $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){{$slideSel}{" . $important(['flex-basis:' . $basisM]) . "}}\n";
                        }
                    }
                }
                continue;
            }
            $id  = $container['id'] ?? '';
            $l   = $container['layout']   ?? [];
            $adv = $container['advanced'] ?? [];

            // Tablet overrides — outer container
            $tab = [];
            $wT  = $l['width_tablet'] ?? null;
            if ($wT) $tab[] = "width:{$wT['value']}{$wT['unit']}";
            $mhT = $l['minHeight_tablet'] ?? null;
            if ($mhT && ($mhT['value'] ?? 0) > 0) $tab[] = "min-height:{$mhT['value']}{$mhT['unit']}";
            $pT = pbSpacingLonghand($adv['padding_tablet'] ?? null, 'padding');
            if ($pT !== '') $tab[] = $pT;
            $mT = pbSpacingLonghand($adv['margin_tablet'] ?? null, 'margin');
            if ($mT !== '') $tab[] = $mT;
            if ($tab) $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"]{" . $important($tab) . "}}\n";

            // Tablet overrides — inner flex wrapper (.pb-ci) — Elementor-parity responsive flex
            $tabInner = [];
            $dirT  = $l['direction_tablet']    ?? null;
            if ($dirT !== null)  $tabInner[] = "flex-direction:{$dirT}";
            $jusT  = $l['justify_tablet']      ?? null;
            if ($jusT !== null)  $tabInner[] = "justify-content:{$jusT}";
            $aliT  = $l['align_tablet']        ?? null;
            if ($aliT !== null)  $tabInner[] = "align-items:{$aliT}";
            $wrapT = $l['wrap_tablet']         ?? null;
            if ($wrapT !== null) $tabInner[] = "flex-wrap:" . ($wrapT ? 'wrap' : 'nowrap');
            $gapT  = $l['gap_tablet']          ?? null;
            if ($gapT !== null) {
                $gU = $gapT['unit'] ?? 'px';
                $tabInner[] = "gap:{$gapT['row']}{$gU} {$gapT['col']}{$gU}";
            }
            $acT = $l['alignContent_tablet'] ?? null;
            if ($acT !== null && $acT !== 'normal') $tabInner[] = "align-content:{$acT}";
            if ($tabInner) $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"] .pb-ci{" . $important($tabInner) . "}}\n";

            // Mobile overrides — outer container
            $mob = [];
            $wM  = $l['width_mobile'] ?? null;
            if ($wM) $mob[] = "width:{$wM['value']}{$wM['unit']}";
            $mhM = $l['minHeight_mobile'] ?? null;
            if ($mhM && ($mhM['value'] ?? 0) > 0) $mob[] = "min-height:{$mhM['value']}{$mhM['unit']}";
            $pM = pbSpacingLonghand($adv['padding_mobile'] ?? null, 'padding');
            if ($pM !== '') $mob[] = $pM;
            $mM = pbSpacingLonghand($adv['margin_mobile'] ?? null, 'margin');
            if ($mM !== '') $mob[] = $mM;
            if ($mob) $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"]{" . $important($mob) . "}}\n";

            // Mobile overrides — inner flex wrapper (.pb-ci) — Elementor-parity responsive flex
            $mobInner = [];
            $dirM  = $l['direction_mobile']    ?? null;
            if ($dirM !== null)  $mobInner[] = "flex-direction:{$dirM}";
            $jusM  = $l['justify_mobile']      ?? null;
            if ($jusM !== null)  $mobInner[] = "justify-content:{$jusM}";
            $aliM  = $l['align_mobile']        ?? null;
            if ($aliM !== null)  $mobInner[] = "align-items:{$aliM}";
            $wrapM = $l['wrap_mobile']         ?? null;
            if ($wrapM !== null) $mobInner[] = "flex-wrap:" . ($wrapM ? 'wrap' : 'nowrap');
            $gapM  = $l['gap_mobile']          ?? null;
            if ($gapM !== null) {
                $gU = $gapM['unit'] ?? 'px';
                $mobInner[] = "gap:{$gapM['row']}{$gU} {$gapM['col']}{$gU}";
            }
            $acM = $l['alignContent_mobile'] ?? null;
            if ($acM !== null && $acM !== 'normal') $mobInner[] = "align-content:{$acM}";
            if ($mobInner) $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"] .pb-ci{" . $important($mobInner) . "}}\n";

            // Loop Grid — responsive columns (Elementor-parity). Unlike the
            // plain 'grid' containerType (which has no responsive columns UI
            // at all, desktop-only), this one's UI field is genuinely wired
            // through getResponsiveField()/setResponsiveField(), so it needs
            // a real @media override here or tablet/mobile visitors would
            // always see the desktop column count.
            if (($l['containerType'] ?? 'flex') === 'loop-grid') {
                // ادامه ۱۸۲ — در حالت «یازنی» wrapper از grid-template-columns
                // به column-count عوض می‌شه (بالاتر همین فایل، renderContainer)
                // — این override ریسپانسیو هم باید همون پراپرتی رو هدف بگیره،
                // وگرنه توی تبلت/موبایل اصلاً اثر نداره.
                $lgIsMasonry = !empty($container['loopGrid']['masonry']);
                $lgColsT = $l['gridCols_tablet'] ?? null;
                if ($lgColsT !== null && $lgColsT !== '') {
                    $prop = $lgIsMasonry ? 'column-count:' . max(1, (int)$lgColsT) : 'grid-template-columns:repeat(' . max(1, (int)$lgColsT) . ',1fr)';
                    $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"] .pb-ci{{$prop} !important}}\n";
                }
                $lgColsM = $l['gridCols_mobile'] ?? null;
                if ($lgColsM !== null && $lgColsM !== '') {
                    $prop = $lgIsMasonry ? 'column-count:' . max(1, (int)$lgColsM) : 'grid-template-columns:repeat(' . max(1, (int)$lgColsM) . ',1fr)';
                    $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"] .pb-ci{{$prop} !important}}\n";
                }

                // ⚠️ یافته‌ی بازبینی کد (۲۰۲۶-۱۰-۲۰) — «دهانه ستون»ِ هر اسلاتِ
                // «الگوی جایگزین» هم همین‌قدر ریسپانسیوئه؛ چون هر آیتمِ واقعی
                // یک <div> پویاست (نه container با id ثابت)، pbRenderLoopGridItems
                // (بالاتر همین فایل) به‌جایش یک کلاس پایدار per-اسلات
                // (pb-loop-alt-{id}-{altIndex}) می‌ذاره — اینجا @media واقعی
                // براش تولید می‌شه. در حالت «یازنی» این اصلاً اثر نداره
                // (مستندشده در comment همون تابع).
                foreach ((array) ($container['loopGrid']['alternateTemplates'] ?? []) as $altIdx => $alt) {
                    $cls = "pb-loop-alt-" . $id . "-" . $altIdx;
                    $spanT = $alt['columnSpan_tablet'] ?? null;
                    if ($spanT !== null && $spanT !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){.{$cls}{grid-column:span " . max(1, (int)$spanT) . " !important}}\n";
                    }
                    $spanM = $alt['columnSpan_mobile'] ?? null;
                    if ($spanM !== null && $spanM !== '') {
                        $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){.{$cls}{grid-column:span " . max(1, (int)$spanM) . " !important}}\n";
                    }
                }
            }

            // چرخ و فلک حلقه — «اسلاید در دید» ریسپانسیو. برخلاف loop-grid
            // (که فقط grid-template-columns رو عوض می‌کنه)، اینجا فقط
            // flex-basis خودِ اسلایدها override می‌شه؛ کلون‌شمار/DOM ثابت
            // می‌مونه (بر اساس بزرگ‌ترین spv بین بازه‌ها، سمت
            // pbRenderLoopCarouselItems() محاسبه شده) — عرض واقعی هر بار با
            // getBoundingClientRect() سمت JS دوباره اندازه‌گیری می‌شه، پس
            // این override به‌تنهایی برای هر breakpoint کاملاً کافیه.
            if (($l['containerType'] ?? 'flex') === 'loop-carousel') {
                $lc  = $container['loopCarousel'] ?? [];
                $gap = max(0, (int) ($lc['gap'] ?? 16));
                $spvT = $lc['slidesPerView_tablet'] ?? null;
                if ($spvT !== null && $spvT !== '') {
                    $n = max(1, (int) $spvT);
                    $basisT = 'calc((100% - ' . (($n - 1) * $gap) . 'px) / ' . $n . ')';
                    $css .= "@media (max-width:" . PB_BREAKPOINT_TABLET . "px){[data-container-id=\"{$id}\"] .pb-loop-carousel-slide{flex-basis:{$basisT} !important}}\n";
                }
                $spvM = $lc['slidesPerView_mobile'] ?? null;
                if ($spvM !== null && $spvM !== '') {
                    $n = max(1, (int) $spvM);
                    $basisM = 'calc((100% - ' . (($n - 1) * $gap) . 'px) / ' . $n . ')';
                    $css .= "@media (max-width:" . PB_BREAKPOINT_MOBILE . "px){[data-container-id=\"{$id}\"] .pb-loop-carousel-slide{flex-basis:{$basisM} !important}}\n";
                }
            }

            if (!empty($container['children'])) {
                $css .= pbBuildResponsiveCss($container['children']);
            }
        }
        return $css;
    }
}

// ── HOVER + CUSTOM CSS GENERATOR (Part D) ────────────────────────────────
if (!function_exists('pbBuildCustomCss')) {
    function pbBuildCustomCss(array $containers): string {
        $css = '';
        foreach ($containers as $container) {
            // Widgets used to be skipped entirely here — real :hover CSS for
            // any widget-level hover field (heading's border/shadow hover,
            // Advanced tab item 3) was generated nowhere, so the data saved
            // correctly but nothing ever happened when a visitor's mouse
            // actually moved over the widget. Every field this loop reads is
            // ??-guarded, so a widget (no backgroundHover/transformHover/
            // children) just contributes nothing for whichever fields it
            // doesn't have — safe to process both types the same way.
            $id  = $container['id'] ?? '';
            $adv = $container['advanced'] ?? [];
            $s   = $container['style']    ?? [];
            // button's border/shadow hover target the actual <a> tag, not
            // this wrapper — normal-state border/shadow for button already
            // apply to <a> ($btnStyle in pbRenderWidget()'s case 'button':),
            // not the wrapper (see the skip there), so :hover needs to match
            // where the real border/shadow actually live or it'd just draw
            // a brand-new one on an element that never had one to begin with.
            $isBtn = (($container['type'] ?? 'container') === 'widget') && (($container['widget'] ?? '') === 'button');
            $hoverSel = $isBtn ? "[data-container-id=\"{$id}\"] > * > a" : "[data-container-id=\"{$id}\"]";

            // Button background/text color hover (Style tab, "عادی/هاور"
            // tabs copied a second time for colors — 2026-08-23). No
            // fallback color here (unlike border/shadow hover's #e5e7eb
            // etc.) — bgColorHover/textColorHover default to '' with no
            // hover override at all, per explicit user decision ("رنگ هاور
            // پیش‌فرض ندارند"), so this only emits anything once the user
            // actually picks a hover color. transitionDuration defaults to
            // 100ms (button-specific — see defaultWidget()'s comment), not
            // the 300ms used elsewhere, per explicit "سریع‌تر، مکث نداشته
            // باشه" request.
            if ($isBtn) {
                $btnContent = $container['content'] ?? [];
                $btnColorDur = (int)($btnContent['colorHoverTransitionDuration'] ?? 100);
                $btnColorDecls = [];
                if (($btnContent['bgTypeHover'] ?? 'color') === 'gradient') {
                    $bgH2 = $btnContent['bgGradientHover'] ?? [];
                    if (!empty($bgH2['stops'])) {
                        $stopsH = implode(', ', array_map(fn($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float)($st['position'] ?? 0) . '%', $bgH2['stops']));
                        $gradH  = ($bgH2['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$stopsH})" : 'linear-gradient(' . (float)($bgH2['angle'] ?? 135) . "deg, {$stopsH})";
                        $btnColorDecls[] = "background:{$gradH} !important";
                    }
                } elseif (!empty($btnContent['bgColorHover'])) {
                    $btnColorDecls[] = 'background-color:' . htmlspecialchars($btnContent['bgColorHover']) . ' !important';
                }
                if (!empty($btnContent['textColorHover'])) {
                    $btnColorDecls[] = 'color:' . htmlspecialchars($btnContent['textColorHover']) . ' !important';
                }
                if ($btnColorDecls) {
                    $btnColorDecls[] = "transition:background-color {$btnColorDur}ms ease, background {$btnColorDur}ms ease, color {$btnColorDur}ms ease";
                    $css .= "{$hoverSel}:hover{" . implode(';', $btnColorDecls) . "}\n";
                }
            }

            // add-to-cart hover (Style tab «دکمه»، Capture193 — عیناً همون
            // معماری button بالا، فقط سلکتور کلاس‌محوره چون این ویجت از
            // قبل `.pb-cart-add-btn` روی خودِ <button> داره — نیازی به
            // `> * > a` positional نیست). رنگ متن/پس‌زمینه/بردر/سایه، همه
            // «بدون پیش‌فرض هاور» (فقط وقتی کاربر صریح مقدار هاور بذاره).
            $isCart = (($container['type'] ?? 'container') === 'widget') && (($container['widget'] ?? '') === 'add-to-cart');
            if ($isCart) {
                $cartContent = $container['content'] ?? [];
                $cartSel = "[data-container-id=\"{$id}\"] .pb-cart-add-btn";
                $cartDecls = [];
                if (($cartContent['bgTypeHover'] ?? 'color') === 'gradient') {
                    $cbgH = $cartContent['bgGradientHover'] ?? [];
                    if (!empty($cbgH['stops'])) {
                        $cStopsH = implode(', ', array_map(fn ($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float) ($st['position'] ?? 0) . '%', $cbgH['stops']));
                        $cGradH  = ($cbgH['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$cStopsH})" : 'linear-gradient(' . (float) ($cbgH['angle'] ?? 135) . "deg, {$cStopsH})";
                        $cartDecls[] = "background:{$cGradH} !important";
                    }
                } elseif (!empty($cartContent['bgColorHover'])) {
                    $cartDecls[] = 'background-color:' . htmlspecialchars($cartContent['bgColorHover']) . ' !important';
                }
                if (!empty($cartContent['textColorHover'])) {
                    $cartDecls[] = 'color:' . htmlspecialchars($cartContent['textColorHover']) . ' !important';
                }
                $cartBorderH = $s['borderHover'] ?? [];
                if (($cartBorderH['type'] ?? 'none') !== 'none') {
                    $cbw = $cartBorderH['width'] ?? [];
                    $cartDecls[] = 'border-style:' . htmlspecialchars($cartBorderH['type']) . ' !important';
                    $cartDecls[] = 'border-color:' . htmlspecialchars($cartBorderH['color'] ?? '#e5e7eb') . ' !important';
                    $cartDecls[] = 'border-width:' . (int) ($cbw['top'] ?? 0) . 'px ' . (int) ($cbw['right'] ?? 0) . 'px ' . (int) ($cbw['bottom'] ?? 0) . 'px ' . (int) ($cbw['left'] ?? 0) . 'px !important';
                }
                $cartShadowH = $s['shadowHover'] ?? [];
                if (!empty($cartShadowH['enabled'])) {
                    $cartDecls[] = 'box-shadow:' . (!empty($cartShadowH['inset']) ? 'inset ' : '')
                        . ((($cartShadowH['x'] ?? '') ?: 0)) . 'px ' . ((($cartShadowH['y'] ?? '') ?: 4)) . 'px '
                        . ((($cartShadowH['blur'] ?? '') ?: 16)) . 'px ' . ((($cartShadowH['spread'] ?? '') ?: 0)) . 'px '
                        . htmlspecialchars((($cartShadowH['color'] ?? '') ?: 'rgba(0,0,0,0.1)')) . ' !important';
                }
                if ($cartDecls) {
                    $cartDur = (int) ($cartBorderH['transitionDuration'] ?? 300);
                    $cartDecls[] = "transition:background-color {$cartDur}ms ease, background {$cartDur}ms ease, color {$cartDur}ms ease, border {$cartDur}ms ease";
                    $css .= "{$cartSel}:hover{" . implode(';', $cartDecls) . "}\n";
                }
            }

            // ویجت «نوشته‌ها» — هاور واقعی تب استایل («باکس» ‹ کارت هر پست،
            // «صفحه‌گذاری» ‹ دکمه «بارگذاری بیشتر»، Capture368/371). فقط
            // سایت منتشرشده واقعاً :hover مرورگر داره — کانواس از همون
            // snapshot AJAX (postsPreview()) استفاده می‌کنه که تعامل ماوس
            // رو شبیه‌سازی نمی‌کنه (محدودیت شناخته‌شده، نه باگ).
            $isPosts = (($container['type'] ?? 'container') === 'widget') && (($container['widget'] ?? '') === 'posts');
            if ($isPosts) {
                $postsContent = $container['content'] ?? [];
                $postsPs = (array) ($postsContent['postsStyle'] ?? []);

                $boxH = [];
                if (!empty($postsPs['boxBgColorHover'])) $boxH[] = 'background-color:' . htmlspecialchars($postsPs['boxBgColorHover']) . ' !important';
                if (!empty($postsPs['boxBorderColorHover'])) $boxH[] = 'border-color:' . htmlspecialchars($postsPs['boxBorderColorHover']) . ' !important';
                $boxShH = (array) ($postsPs['boxShadowHover'] ?? []);
                if (!empty($boxShH['enabled'])) {
                    $boxH[] = 'box-shadow:' . (!empty($boxShH['inset']) ? 'inset ' : '') . ((($boxShH['x'] ?? '') ?: 0)) . 'px ' . ((($boxShH['y'] ?? '') ?: 0)) . 'px '
                        . ((($boxShH['blur'] ?? '') ?: 0)) . 'px ' . ((($boxShH['spread'] ?? '') ?: 0)) . 'px ' . htmlspecialchars((($boxShH['color'] ?? '') ?: 'rgba(0,0,0,.2)')) . ' !important';
                }
                if ($boxH) {
                    $boxH[] = 'transition:background-color 200ms ease, border-color 200ms ease, box-shadow 200ms ease';
                    $css .= "[data-container-id=\"{$id}\"] .pb-posts-grid > article:hover{" . implode(';', $boxH) . "}\n";
                }

                $btnH = [];
                if (!empty($postsPs['btnTextColorHover'])) $btnH[] = 'color:' . htmlspecialchars($postsPs['btnTextColorHover']) . ' !important';
                if (($postsPs['btnBgTypeHover'] ?? 'color') === 'gradient') {
                    $bgH3 = (array) ($postsPs['btnBgGradientHover'] ?? []);
                    if (!empty($bgH3['stops'])) {
                        $stopsH3 = implode(', ', array_map(fn ($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float) ($st['position'] ?? 0) . '%', $bgH3['stops']));
                        $gradH3  = ($bgH3['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$stopsH3})" : 'linear-gradient(' . (float) ($bgH3['angle'] ?? 90) . "deg, {$stopsH3})";
                        $btnH[] = "background:{$gradH3} !important";
                    }
                } elseif (!empty($postsPs['btnBgColorHover'])) {
                    $btnH[] = 'background-color:' . htmlspecialchars($postsPs['btnBgColorHover']) . ' !important';
                }
                $btnBorderH = (array) ($postsPs['btnBorderHover'] ?? []);
                if (($btnBorderH['type'] ?? 'none') !== 'none') {
                    $bbwH = (array) ($btnBorderH['width'] ?? []);
                    $bbuH = $bbwH['unit'] ?? 'px';
                    $btnH[] = 'border-style:' . htmlspecialchars($btnBorderH['type']) . ' !important';
                    $btnH[] = 'border-color:' . htmlspecialchars(($btnBorderH['color'] ?? '') ?: '#e5e7eb') . ' !important';
                    $btnH[] = 'border-width:' . (float) ($bbwH['top'] ?? 0) . $bbuH . ' ' . (float) ($bbwH['right'] ?? 0) . $bbuH . ' ' . (float) ($bbwH['bottom'] ?? 0) . $bbuH . ' ' . (float) ($bbwH['left'] ?? 0) . $bbuH . ' !important';
                }
                $btnShH = (array) ($postsPs['btnBoxShadowHover'] ?? []);
                if (!empty($btnShH['enabled'])) {
                    $btnH[] = 'box-shadow:' . (!empty($btnShH['inset']) ? 'inset ' : '') . ((($btnShH['x'] ?? '') ?: 0)) . 'px ' . ((($btnShH['y'] ?? '') ?: 0)) . 'px '
                        . ((($btnShH['blur'] ?? '') ?: 0)) . 'px ' . ((($btnShH['spread'] ?? '') ?: 0)) . 'px ' . htmlspecialchars((($btnShH['color'] ?? '') ?: 'rgba(0,0,0,.2)')) . ' !important';
                }
                if ($btnH) {
                    $btnH[] = 'transition:background-color 200ms ease, background 200ms ease, color 200ms ease, border 200ms ease, box-shadow 200ms ease';
                    $css .= "[data-container-id=\"{$id}\"] .pb-posts-loadmore-btn:hover{" . implode(';', $btnH) . "}\n";
                }
            }

            // Heading text color hover (Style tab, "عادی/هاور" tabs — same
            // pattern as button's colors, 2026-08-25). Same "no default
            // hover" rule: colorHover defaults to '', so this only emits
            // anything once a hover color is actually picked. Selector is
            // "> *" (the heading tag itself, direct child of the wrapper —
            // same convention already used for heading's responsive align/
            // typography CSS), not the button's "> * > a" — heading has no
            // extra <a> wrapper.
            $isHeading = (($container['type'] ?? 'container') === 'widget') && (($container['widget'] ?? '') === 'heading');
            if ($isHeading) {
                $hContent = $container['content'] ?? [];
                if (!empty($hContent['colorHover'])) {
                    $hColorDur = (int)($hContent['colorHoverTransitionDuration'] ?? 300);
                    $css .= "[data-container-id=\"{$id}\"] > *:hover{color:" . htmlspecialchars($hContent['colorHover']) . " !important;transition:color {$hColorDur}ms ease}\n";
                }
            }

            // Icon primary/secondary color hover (Style tab, "عادی/هاور"
            // tabs — 2026-08-26). View-aware: framed maps primary→border-
            // color/secondary→background-color, stacked maps primary→
            // background-color/secondary→glyph color, default maps
            // primary→glyph color only (no secondary). Same "no default
            // hover" rule as button/heading — *Hover fields default to ''
            // and only emit CSS once the user actually picks a value.
            $isIcon = (($container['type'] ?? 'container') === 'widget') && (($container['widget'] ?? '') === 'icon');
            if ($isIcon) {
                $iContent = $container['content'] ?? [];
                $iView       = $iContent['view'] ?? 'default';
                $iPrimaryH   = $iContent['primaryColorHover'] ?? '';
                $iSecondaryH = $iContent['secondaryColorHover'] ?? '';
                $iBoxSel   = "[data-container-id=\"{$id}\"] .pb-icon-box";
                $iBoxDecls = [];
                $iGlyphDecls = [];
                if ($iPrimaryH !== '') {
                    if ($iView === 'stacked') {
                        $iBoxDecls[] = 'background-color:' . htmlspecialchars($iPrimaryH) . ' !important';
                    } else {
                        // default و framed هر دو: رنگ گلیف همیشه از primary میاد
                        // (دقیقاً مثل حالت عادی — iconGlyphColor در JS/PHP)؛
                        // framed علاوه‌براین border-color هم می‌گیره.
                        if ($iView === 'framed') $iBoxDecls[] = 'border-color:' . htmlspecialchars($iPrimaryH) . ' !important';
                        $iGlyphDecls[] = 'color:' . htmlspecialchars($iPrimaryH) . ' !important';
                    }
                }
                if ($iSecondaryH !== '' && $iView !== 'default') {
                    if ($iView === 'framed') $iBoxDecls[] = 'background-color:' . htmlspecialchars($iSecondaryH) . ' !important';
                    elseif ($iView === 'stacked') $iGlyphDecls[] = 'color:' . htmlspecialchars($iSecondaryH) . ' !important';
                }
                if ($iBoxDecls) $css .= "{$iBoxSel}:hover{" . implode(';', $iBoxDecls) . "}\n";
                if ($iGlyphDecls) $css .= "{$iBoxSel}:hover i{" . implode(';', $iGlyphDecls) . "}\n";
            }

            // Background hover
            // ⚠️ !important is required on every declaration below: the
            // NORMAL state of these same properties (background-color,
            // border-*, box-shadow, transform) is always written as an
            // INLINE style="" attribute on this same element (pbContainerStyle()
            // / pbRenderWidget()). Per CSS cascade rules, an inline style
            // always wins over a non-!important external stylesheet rule —
            // regardless of selector specificity or :hover matching — so
            // without !important here, hover CSS was syntactically correct
            // but visually inert (confirmed live: an external, non-!important
            // rule targeting this exact element left getComputedStyle()
            // completely unchanged; adding !important to the same rule made
            // it apply immediately).
            // Widget background hover (Advanced tab "پس‌زمینه", universal,
            // 2026-08-25) reuses this exact same generic block — $s is read
            // off $container['style'] regardless of whether $container is
            // actually a container or a widget, and widget.style.backgroundHover
            // has the identical shape, so no separate branch was needed
            // here — just gradient support (containers already had this
            // via their own Style-tab background gradient editor, but this
            // hover-CSS generator never read it) and a configurable
            // duration for widgets specifically (backgroundHoverTransitionDuration
            // only exists on widget.style, so containers keep their
            // original hardcoded 0.3s unchanged).
            $bgH = $s['backgroundHover'] ?? [];
            $bgHType = $bgH['type'] ?? ($bgH['color'] ?? null ? 'color' : null);
            $isWidget = ($container['type'] ?? 'container') === 'widget';
            $bgHDurMs = $isWidget ? (int)(($container['style']['backgroundHoverTransitionDuration'] ?? 300)) : 300;
            if ($bgHType === 'gradient' && !empty($bgH['gradient']['stops'])) {
                $bgHStops = implode(', ', array_map(fn($st) => htmlspecialchars($st['color'] ?? '#ccc') . ' ' . (float)($st['position'] ?? 0) . '%', $bgH['gradient']['stops']));
                $bgHGrad = ($bgH['gradient']['type'] ?? 'linear') === 'radial' ? "radial-gradient(circle, {$bgHStops})" : 'linear-gradient(' . (float)($bgH['gradient']['angle'] ?? 135) . "deg, {$bgHStops})";
                $bgHDurCss = $isWidget ? "{$bgHDurMs}ms" : '0.3s';
                $css .= "[data-container-id=\"{$id}\"]:hover{background:{$bgHGrad} !important;transition:background {$bgHDurCss} ease}\n";
            } elseif (!empty($bgH['color'])) {
                $bgHDurCss = $isWidget ? "{$bgHDurMs}ms" : '0.3s';
                $css .= "[data-container-id=\"{$id}\"]:hover{background-color:{$bgH['color']} !important;transition:background-color {$bgHDurCss} ease}\n";
            }

            // Border hover — two pre-existing gaps fixed here: this rule only
            // ever emitted border-style/border-color, never border-width or
            // border-radius, so a hover border configured with a different
            // thickness OR curvature than the normal state silently kept the
            // normal value on :hover. Longhand per-side, same as the normal
            // border block above.
            $bH = $s['borderHover'] ?? [];
            if (!empty($bH['type']) && $bH['type'] !== 'none') {
                $dur  = (int)($bH['transitionDuration'] ?? 300);
                $bhW  = $bH['width'] ?? [];
                $bStyle = "border-style:{$bH['type']} !important;border-color:" . ($bH['color'] ?? '#e5e7eb') . ' !important'
                        . ";border-top-width:"    . ($bhW['top']    ?? 1) . 'px !important'
                        . ";border-right-width:"  . ($bhW['right']  ?? 1) . 'px !important'
                        . ";border-bottom-width:" . ($bhW['bottom'] ?? 1) . 'px !important'
                        . ";border-left-width:"   . ($bhW['left']   ?? 1) . 'px !important';
                // Radius skipped entirely for button — its "حاشیه" section
                // deliberately has no radius UI (see the exclusion note at
                // that section's markup), so borderHover.radius is always
                // the untouched {tl:'',tr:'',...} default here; without this
                // guard it would emit a hardcoded border-radius:0px
                // !important on :hover, flattening the button's actual
                // rounded corners (content.borderRadius, always applied
                // inline) every time the mouse moves over it.
                $bhR = $isBtn ? [] : ($bH['radius'] ?? []);
                if (!empty($bhR)) {
                    $bhRtl = ($bhR['tl'] ?? '') !== '' ? $bhR['tl'] : 0;
                    $bhRtr = ($bhR['tr'] ?? '') !== '' ? $bhR['tr'] : 0;
                    $bhRbr = ($bhR['br'] ?? '') !== '' ? $bhR['br'] : 0;
                    $bhRbl = ($bhR['bl'] ?? '') !== '' ? $bhR['bl'] : 0;
                    $bhRu  = $bhR['unit'] ?? 'px';
                    $bStyle .= ";border-radius:{$bhRtl}{$bhRu} {$bhRtr}{$bhRu} {$bhRbr}{$bhRu} {$bhRbl}{$bhRu} !important";
                }
                $bStyle .= ";transition:border {$dur}ms ease";
                $css .= "{$hoverSel}:hover{{$bStyle}}\n";
            }

            // Shadow hover — button gets the same faster 100ms transition as
            // its border/color hover (consistency; a 300ms shadow next to
            // instant-feeling border/color would look mismatched).
            $shH = $s['shadowHover'] ?? [];
            if (!empty($shH['enabled'])) {
                $inset  = !empty($shH['inset']) ? 'inset ' : '';
                // ادامه ۱۶۶ — x/y/blur/spread می‌تونن خالی باشن؛ بدون
                // fallback، box-shadow با px خام (بدون عدد) نامعتبر می‌شد.
                $shX      = (($shH['x'] ?? '') ?: 0);
                $shY      = (($shH['y'] ?? '') ?: 4);
                $shBlur   = (($shH['blur'] ?? '') ?: 16);
                $shSpread = (($shH['spread'] ?? '') ?: 0);
                $shColor  = ($shH['color'] ?? '') ?: 'rgba(0,0,0,0.1)';
                $shadow = "{$inset}{$shX}px {$shY}px {$shBlur}px {$shSpread}px {$shColor}";
                $shDur  = $isBtn ? '100ms' : '0.3s';
                $css   .= "{$hoverSel}:hover{box-shadow:{$shadow} !important;transition:box-shadow {$shDur} ease}\n";
            }

            // Global link color
            $gc = $s['globalColors'] ?? [];
            if (!empty($gc['linkColor'])) {
                $css .= "[data-container-id=\"{$id}\"] a{color:{$gc['linkColor']}}\n";
            }

            // Hover transform
            $th = $adv['transformHover'] ?? [];
            $ht = [];
            if (!empty($th['rotate']))                         $ht[] = "rotate({$th['rotate']}deg)";
            if (!empty($th['rotateX']))                        $ht[] = "rotateX({$th['rotateX']}deg)";
            if (!empty($th['rotateY']))                        $ht[] = "rotateY({$th['rotateY']}deg)";
            if (!empty($th['skewX']))                          $ht[] = "skewX({$th['skewX']}deg)";
            if (!empty($th['skewY']))                          $ht[] = "skewY({$th['skewY']}deg)";
            if (($th['scaleX'] ?? 1) != 1 || ($th['scaleY'] ?? 1) != 1) $ht[] = "scale({$th['scaleX']},{$th['scaleY']})";
            if (!empty($th['flipH'])) $ht[] = 'scaleX(-1)';
            if (!empty($th['flipV'])) $ht[] = 'scaleY(-1)';
            if ($ht) {
                $dur = (int)($th['transitionDuration'] ?? 300);
                $css .= "[data-container-id=\"{$id}\"]:hover{transform:" . implode(' ', $ht) . " !important;transition:transform {$dur}ms ease}\n";
            }

            // Custom CSS (selector keyword → data-container-id selector)
            $customCssField = trim($adv['customCss'] ?? '');
            if ($customCssField) {
                $css .= str_replace('selector', "[data-container-id=\"{$id}\"]", $customCssField) . "\n";
            }

            if (!empty($container['children'])) {
                $css .= pbBuildCustomCss($container['children']);
            }
        }
        return $css;
    }
}
@endphp
