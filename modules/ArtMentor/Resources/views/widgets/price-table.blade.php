{{--
    ویجت «جدول قیمت» (price-table) — رندرر PHP واقعی سایت منتشرشده.

    طبق قانون ۴.۷ RULES.md، اولین ویجت آرت‌منتور که از فایل مونولیتیکِ
    _render_functions.blade.php جدا شده — از اونجا با
    view('artmentor::widgets.price-table', [...])->render() صدا زده می‌شه
    (نه دایرکتیو include، چون pbRenderWidget() یک تابع خام PHP داخل یک
    بلوک php است، نه یک Blade view که آن دایرکتیو توش کار کنه).

    بازطراحی کامل ۲۰۲۶-۰۹-۲۹: یک کارت قیمت تکی (نه چند پلن) — دقیقاً مثل
    ویجت واقعی Price Table المنتور. جدول مقایسه‌ای با چند نمونه از همین
    ویجت کنار هم ساخته می‌شه. تب استایل (۵ آکاردئون: سربرگ/قیمت/
    ویژگی‌ها/پانوشت/روبان) در همون prompt بعدی اضافه شد — منطق تولید CSS
    این‌جا باید دقیقاً هم‌ارزِ نسخه‌ی JS (renderHTML در
    modules/ArtMentor/Resources/js/widgets/price-table.js) بمونه.

    همیشه با `??` (نه `?:`) خونده می‌شه — طبق قانون ۴.۳، تا دیتای قدیمیِ
    چندپلنی (`content.plans[]`، از قبل از این بازطراحی) که هیچ‌کدوم از
    این کلیدهای جدید رو نداره، Undefined-array-key پرت نکنه؛ طبق تصمیم
    صریح کاربر migrate/حفظ نمی‌شه، فقط با مقادیر پیش‌فرض این شکل جدید
    (خالی) امن رندر می‌شه.
--}}
@php
    if (!function_exists('pbPriceTableTypographyCss')) {
        function pbPriceTableTypographyCss(array $t): string {
            $parts = [];
            if (($t['fontFamily'] ?? '') !== '') $parts[] = 'font-family:' . $t['fontFamily'];
            if (($t['fontWeight'] ?? '') !== '') $parts[] = 'font-weight:' . $t['fontWeight'];
            if (($t['textTransform'] ?? '') !== '') $parts[] = 'text-transform:' . $t['textTransform'];
            if (($t['fontStyle'] ?? '') !== '') $parts[] = 'font-style:' . $t['fontStyle'];
            if (($t['textDecoration'] ?? '') !== '') $parts[] = 'text-decoration:' . $t['textDecoration'];
            $fs = $t['fontSize'] ?? []; if (($fs['value'] ?? '') !== '') $parts[] = 'font-size:' . $fs['value'] . ($fs['unit'] ?? 'px');
            $lh = $t['lineHeight'] ?? []; if (($lh['value'] ?? '') !== '') $parts[] = 'line-height:' . $lh['value'] . ($lh['unit'] ?? 'px');
            $ls = $t['letterSpacing'] ?? []; if (($ls['value'] ?? '') !== '') $parts[] = 'letter-spacing:' . $ls['value'] . ($ls['unit'] ?? 'px');
            $ws = $t['wordSpacing'] ?? []; if (($ws['value'] ?? '') !== '') $parts[] = 'word-spacing:' . $ws['value'] . ($ws['unit'] ?? 'px');
            return implode(';', $parts);
        }
    }
    if (!function_exists('pbPriceTableSpacingCss')) {
        function pbPriceTableSpacingCss(array $s, string $prop): string {
            $unit = $s['unit'] ?? 'px';
            $parts = [];
            foreach (['top', 'right', 'bottom', 'left'] as $side) {
                if (($s[$side] ?? '') !== '') $parts[] = "{$prop}-{$side}:{$s[$side]}{$unit}";
            }
            return implode(';', $parts);
        }
    }
    if (!function_exists('pbPriceTableRadiusCss')) {
        function pbPriceTableRadiusCss(array $r): string {
            $unit = $r['unit'] ?? 'px';
            $has = false;
            foreach (['tl', 'tr', 'br', 'bl'] as $k) { if (($r[$k] ?? '') !== '') $has = true; }
            if (!$has) return '';
            $v = fn($k) => ($r[$k] ?? '') !== '' ? $r[$k] : 0;
            return 'border-radius:' . $v('tl') . $unit . ' ' . $v('tr') . $unit . ' ' . $v('br') . $unit . ' ' . $v('bl') . $unit;
        }
    }
    if (!function_exists('pbPriceTableBgCss')) {
        function pbPriceTableBgCss(array $bg): string {
            if (($bg['type'] ?? 'color') === 'gradient' && !empty($bg['gradient'])) {
                $g = $bg['gradient'];
                $stops = array_map(fn($s) => ($s['color'] ?? '') . ' ' . ($s['position'] ?? 0) . '%', $g['stops'] ?? []);
                $stopsStr = implode(', ', $stops);
                if ($stopsStr === '') return '';
                return (($g['type'] ?? 'linear') === 'radial')
                    ? "background:radial-gradient(circle, {$stopsStr})"
                    : 'background:linear-gradient(' . ($g['angle'] ?? 135) . "deg, {$stopsStr})";
            }
            return ($bg['color'] ?? '') !== '' ? 'background:' . $bg['color'] : '';
        }
    }
    if (!function_exists('pbPriceTableBorderCss')) {
        function pbPriceTableBorderCss(array $b): string {
            $type = $b['type'] ?? 'none';
            if ($type === 'none' || $type === '') return '';
            $w = $b['width'] ?? [];
            $unit = $w['unit'] ?? 'px';
            $parts = ['border-style:' . $type, 'border-color:' . ($b['color'] ?? '#000')];
            $parts[] = 'border-top-width:' . ($w['top'] ?? 0) . $unit;
            $parts[] = 'border-right-width:' . ($w['right'] ?? 0) . $unit;
            $parts[] = 'border-bottom-width:' . ($w['bottom'] ?? 0) . $unit;
            $parts[] = 'border-left-width:' . ($w['left'] ?? 0) . $unit;
            $rc = pbPriceTableRadiusCss($b['radius'] ?? []);
            if ($rc !== '') $parts[] = $rc;
            return implode(';', $parts);
        }
    }

    $BUTTON_SIZE_PX = ['xs' => 30, 'sm' => 36, 'md' => 42, 'lg' => 48, 'xl' => 54];
    $VALIGN = ['bottom' => 'flex-end', 'middle' => 'center', 'top' => 'flex-start'];
    $ALIGN = ['right' => 'flex-end', 'center' => 'center', 'left' => 'flex-start'];
    $DIVIDER_BORDER = ['solid' => 'solid', 'double' => 'double', 'dotted' => 'dotted'];

    $h = $content['header'] ?? [];
    $p = $content['price'] ?? [];
    $features = $content['features'] ?? [];
    $f = $content['footer'] ?? [];
    $r = $content['ribbon'] ?? [];
    $st = $content['style'] ?? [];
    $sh = $st['header'] ?? [];
    $sp = $st['price'] ?? [];
    $sf = $st['features'] ?? [];
    $sft = $st['footer'] ?? [];
    $sr = $st['ribbon'] ?? [];
    $sc = $st['card'] ?? [];
    // ایمن برای دیتای قدیمی (رنگ ساده‌ی string، قبل از ارتقا به شیء
    // غنیِ type/color/gradient) — تابع pbPriceTableBgCss فقط array قبول
    // می‌کند، پس رشته‌ی خام باید اول به همون شکل تبدیل شود.
    $cardBgRaw = $sc['bg'] ?? [];
    $cardBg = is_string($cardBgRaw) ? ($cardBgRaw !== '' ? ['type' => 'color', 'color' => $cardBgRaw] : []) : $cardBgRaw;

    // 🐛 ۲۰۲۶-۱۲-۰۹ — «روکش پس‌زمینه»، «حاشیه» و سایه‌ی تب استایل (widget.style، آکاردئون‌های مشترک) روی wrapper
    // بیرونی رندر می‌شدند: روکش پشت پس‌زمینه‌ی کارت پنهان بود (فقط گوشه‌های گرد قرمز/رنگی دیده می‌شد) و حاشیه یک
    // کادر دوم با گوشه‌ی تیز دور کارت می‌کشید. حالا همه روی خودِ کارت؛ pbRenderWidget برای این ویجت روی wrapper نمی‌گذارد.
    $ws = $widget['style'] ?? [];
    $cb = $ws['border'] ?? [];
    $cardBorderCss = 'border:1px solid #e5e7eb';
    if (($cb['type'] ?? 'none') !== 'none') {
        $cbw = $cb['width'] ?? [];
        $cardBorderCss = 'border-style:' . $cb['type'] . ';border-color:' . ($cb['color'] ?? '#e5e7eb')
            . ';border-width:' . (float) ($cbw['top'] ?? 0) . 'px ' . (float) ($cbw['right'] ?? 0) . 'px '
            . (float) ($cbw['bottom'] ?? 0) . 'px ' . (float) ($cbw['left'] ?? 0) . 'px';
    }
    // همان قاعده‌ی wrapper: شعاع فقط وقتی جمعش > ۰ است (داده‌ی قدیمی با ۰ گوشه‌ی ۱۲px کارت را صاف نکند)
    $cr = $cb['radius'] ?? [];
    $crv = array_map(fn ($k) => (float) (($cr[$k] ?? '') !== '' ? $cr[$k] : 0), ['tl', 'tr', 'br', 'bl']);
    $cru = $cr['unit'] ?? 'px';
    $cardRadiusCss = array_sum($crv) > 0
        ? 'border-radius:' . implode(' ', array_map(fn ($v) => $v . $cru, $crv))
        : 'border-radius:12px';
    $csh = $ws['shadow'] ?? [];
    $cardShadowCss = !empty($csh['enabled'])
        ? 'box-shadow:' . (!empty($csh['inset']) ? 'inset ' : '') . (($csh['x'] ?? '') ?: 0) . 'px ' . (($csh['y'] ?? '') ?: 4) . 'px '
            . (($csh['blur'] ?? '') ?: 16) . 'px ' . (($csh['spread'] ?? '') ?: 0) . 'px ' . (($csh['color'] ?? '') ?: 'rgba(0,0,0,0.1)')
        : '';
    $cardOverlay = function_exists('pbOverlayStyle') ? pbOverlayStyle($ws['overlay'] ?? []) : '';

    $cardStyle = implode(';', array_filter([
        'position:relative;overflow:hidden',
        $cardBorderCss,
        $cardRadiusCss,
        $cardShadowCss,
        $cardOverlay !== '' ? 'isolation:isolate' : '',
        pbPriceTableBgCss($cardBg) ?: 'background:#fff',
        pbPriceTableSpacingCss($sc['padding'] ?? [], 'padding') ?: 'padding:24px',
        'font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl',
    ]));

    $title = $h['title'] ?? '';
    $description = $h['description'] ?? '';
    $allowedTags = ['h2', 'h3', 'h4', 'h5', 'h6'];
    // 🐛 ۲۰۲۶-۱۱-۱۶ — شرط `??` داشت ولی شاخه‌ی درستِ ternary نه: با نبودِ کلید،
    // `in_array('h3', …)` درست می‌شد و بعد `$h['titleTag']` یک Undefined-array-key
    // واقعی پرت می‌کرد (قانون ۴.۳ RULES.md). یک‌بار خوانده و بعد استفاده می‌شود.
    $titleTagRaw = $h['titleTag'] ?? 'h3';
    $titleTag    = in_array($titleTagRaw, $allowedTags, true) ? $titleTagRaw : 'h3';

    $headerStyle = implode(';', array_filter([
        ($sh['bg'] ?? '') !== '' ? 'background:' . $sh['bg'] : '',
        pbPriceTableSpacingCss($sh['padding'] ?? [], 'padding'),
    ]));
    $titleStyle = implode(';', array_filter([
        'margin:0 0 6px',
        ($sh['titleColor'] ?? '') !== '' ? 'color:' . $sh['titleColor'] : 'color:#1e293b',
        pbPriceTableTypographyCss($sh['titleTypography'] ?? []) ?: 'font-size:18px;font-weight:700',
    ]));
    $descStyle = implode(';', array_filter([
        'margin-bottom:14px',
        ($sh['descriptionColor'] ?? '') !== '' ? 'color:' . $sh['descriptionColor'] : 'color:#6b7280',
        pbPriceTableTypographyCss($sh['descriptionTypography'] ?? []) ?: 'font-size:13px',
    ]));

    $currencySymbol = $p['currencySymbol'] ?? '';
    $priceVal = $p['price'] ?? '';
    $onSale = !empty($p['onSale']);
    $originalPrice = $p['originalPrice'] ?? '';
    $period = $p['period'] ?? '';

    $priceWrapStyle = implode(';', array_filter([
        ($sp['bg'] ?? '') !== '' ? 'background:' . $sp['bg'] : '',
        pbPriceTableSpacingCss($sp['padding'] ?? [], 'padding'),
    ]));
    $currencyStyle = implode(';', array_filter([
        ($sp['currencyColor'] ?? '') !== '' ? 'color:' . $sp['currencyColor'] : '',
        pbPriceTableTypographyCss($sp['currencyTypography'] ?? []),
        (($sp['currencySize']['value'] ?? '') !== '') ? 'font-size:' . $sp['currencySize']['value'] . ($sp['currencySize']['unit'] ?? 'px') : '',
        'align-self:' . ($VALIGN[$sp['currencyVAlign'] ?? 'middle'] ?? 'center'),
    ]));
    $currencyGapVal = (($sp['currencyGap']['value'] ?? '') !== '') ? $sp['currencyGap']['value'] : 2;
    $currencyGapUnit = $sp['currencyGap']['unit'] ?? 'px';
    $dotPos = strrpos($priceVal, '.');
    $wholePart = $dotPos !== false ? substr($priceVal, 0, $dotPos) : $priceVal;
    $fractionPart = $dotPos !== false ? substr($priceVal, $dotPos) : '';
    $priceStyle = implode(';', array_filter([
        ($sp['priceColor'] ?? '') !== '' ? 'color:' . $sp['priceColor'] : 'color:#1967d2',
        pbPriceTableTypographyCss($sp['priceTypography'] ?? []) ?: 'font-size:30px;font-weight:800',
        'align-self:' . ($VALIGN[$sp['priceVAlign'] ?? 'middle'] ?? 'center'),
    ]));
    $fractionStyle = implode(';', array_filter([
        ($sp['priceColor'] ?? '') !== '' ? 'color:' . $sp['priceColor'] : 'color:#1967d2',
        pbPriceTableTypographyCss($sp['priceTypography'] ?? []),
        (($sp['fractionSize']['value'] ?? '') !== '') ? 'font-size:' . $sp['fractionSize']['value'] . ($sp['fractionSize']['unit'] ?? 'px') : 'font-size:16px',
        'align-self:' . ($VALIGN[$sp['fractionVAlign'] ?? 'middle'] ?? 'center'),
    ]));
    $periodStyle = implode(';', array_filter([
        ($sp['periodColor'] ?? '') !== '' ? 'color:' . $sp['periodColor'] : 'color:#9ca3af',
        pbPriceTableTypographyCss($sp['periodTypography'] ?? []) ?: 'font-size:12px',
    ]));
    $currencyPosition = $sp['currencyPosition'] ?? 'before';
    $periodPosition = $sp['periodPosition'] ?? 'below';

    $buttonText = $f['buttonText'] ?? '';
    $link = $f['link'] ?? '#';
    $extraInfo = $f['extraInfo'] ?? '';

    $featWrapStyle = implode(';', array_filter([
        ($sf['bg'] ?? '') !== '' ? 'background:' . $sf['bg'] : '',
        pbPriceTableSpacingCss($sf['padding'] ?? [], 'padding'),
    ]));
    $featRowJustify = ($sf['align'] ?? '') !== '' ? 'justify-content:' . ($ALIGN[$sf['align']] ?? 'flex-start') : '';
    $featWidthStyle = (($sf['width']['value'] ?? '') !== '') ? 'width:' . $sf['width']['value'] . ($sf['width']['unit'] ?? '%') : '';
    $featTextStyle = implode(';', array_filter([
        ($sf['textColor'] ?? '') !== '' ? 'color:' . $sf['textColor'] : 'color:#374151',
        pbPriceTableTypographyCss($sf['textTypography'] ?? []) ?: 'font-size:13px',
    ]));
    $dividerEnabled = !empty($sf['dividerEnabled']);
    $dividerWeight = $sf['dividerWeight'] ?? [];
    $dividerBorderStyle = $dividerEnabled
        ? 'border-bottom:' . (($dividerWeight['value'] ?? '') !== '' ? $dividerWeight['value'] : 1) . ($dividerWeight['unit'] ?? 'px') . ' ' . ($DIVIDER_BORDER[$sf['dividerStyle'] ?? 'solid'] ?? 'solid') . ' ' . ($sf['dividerColor'] ?? '#f1f5f9')
        : 'border-bottom:1px solid #f1f5f9';
    $dividerSpacingVal = $dividerEnabled && (($sf['dividerSpacing']['value'] ?? '') !== '') ? $sf['dividerSpacing']['value'] : 6;
    $dividerSpacingUnit = $sf['dividerSpacing']['unit'] ?? 'px';

    $btnHeight = $BUTTON_SIZE_PX[$sft['buttonSize'] ?? 'md'] ?? 42;
    $btnBgCss = pbPriceTableBgCss($sft['buttonBg'] ?? []) ?: 'background:#1967d2';
    $btnBorderCss = pbPriceTableBorderCss($sft['buttonBorder'] ?? []);
    $btnTextPaddingCss = pbPriceTableSpacingCss($sft['buttonTextPadding'] ?? [], 'padding') ?: 'padding:0 20px';
    // 🐛 رفع باگ واقعی (۲۰۲۶-۱۰-۰۳، آینه‌ی دقیق price-table.js): قبلاً شعاع
    // گوشه فقط وقتی نوع حاشیه غیر از «none» بود اعمال می‌شد — مستقل از
    // نوع حاشیه محاسبه می‌شه تا «حاشیه گرد» همیشه (حتی با نوع none/پیش‌فرض) اثر کند.
    $btnRadiusCss = pbPriceTableRadiusCss($sft['buttonBorder']['radius'] ?? []) ?: 'border-radius:8px';
    $btnStyle = implode(';', array_filter([
        "display:flex;align-items:center;justify-content:center;height:{$btnHeight}px",
        ($sft['buttonTextColor'] ?? '') !== '' ? 'color:' . $sft['buttonTextColor'] : 'color:#fff',
        pbPriceTableTypographyCss($sft['buttonTypography'] ?? []) ?: 'font-size:14px;font-weight:600',
        $btnBgCss, $btnBorderCss, $btnTextPaddingCss,
        $btnRadiusCss,
        'text-decoration:none',
    ]));
    $extraInfoStyle = implode(';', array_filter([
        ($sft['extraInfoColor'] ?? '') !== '' ? 'color:' . $sft['extraInfoColor'] : 'color:#9ca3af',
        pbPriceTableTypographyCss($sft['extraInfoTypography'] ?? []) ?: 'font-size:11px',
        pbPriceTableSpacingCss($sft['extraInfoMargin'] ?? [], 'margin') ?: 'margin-top:8px',
        'text-align:center',
    ]));
    $footerWrapStyle = implode(';', array_filter([
        ($sft['bg'] ?? '') !== '' ? 'background:' . $sft['bg'] : '',
        pbPriceTableSpacingCss($sft['padding'] ?? [], 'padding'),
    ]));

    // «فاصله» (sr.spacing) = اندازه‌ی ناحیه‌ی گوشه‌ای (D) که روبان می‌پوشونه
    // — نه یک آفست خام. طول واقعیِ روبان نسبت به D محاسبه می‌شه (D*1.8،
    // همیشه بزرگ‌تر از قطر D*۱٫۴۱۴) و حول مرکز همون ناحیه (D/2,D/2) چرخونده
    // می‌شه تا در هر مقدار D، دو انتهای نوار از کارت بیرون بزنه و با
    // overflow:hidden کارت دقیقاً هم‌تراز با لبه‌ها بریده بشه — عیناً مطابق
    // منطق renderHTML در price-table.js (باید همیشه هم‌زمان با هم تغییر کنن).
    $ribbonShow = !empty($r['show']);
    $ribbonTitle = $r['title'] ?? '';
    $ribbonSide = ($r['position'] ?? 'left') === 'right' ? 'right' : 'left';
    $ribbonRotate = $ribbonSide === 'right' ? '45deg' : '-45deg';
    $ribbonD = (($sr['spacing']['value'] ?? '') !== '') ? $sr['spacing']['value'] : 70;
    $ribbonW = $ribbonD * 1.8;
    $ribbonH = 28;
    $ribbonInset = -($ribbonW - $ribbonD) / 2;
    $ribbonTextAlign = $sr['textAlign'] ?? 'center';
    $rsh = $sr['shadow'] ?? [];
    $ribbonShadowCss = !empty($rsh['enabled'])
        ? 'box-shadow:' . ($rsh['x'] ?? 0) . 'px ' . ($rsh['y'] ?? 2) . 'px ' . ($rsh['blur'] ?? 8) . 'px ' . ($rsh['spread'] ?? 0) . 'px ' . ($rsh['color'] ?? 'rgba(0,0,0,0.15)')
        : '';
    $ribbonStyle = implode(';', array_filter([
        "position:absolute;top:" . ($ribbonD / 2 - $ribbonH / 2) . "px;{$ribbonSide}:{$ribbonInset}px",
        "width:{$ribbonW}px;height:{$ribbonH}px;line-height:{$ribbonH}px;box-sizing:border-box",
        ($sr['bg'] ?? '') !== '' ? 'background:' . $sr['bg'] : 'background:#22c55e',
        ($sr['textColor'] ?? '') !== '' ? 'color:' . $sr['textColor'] : 'color:#fff',
        pbPriceTableTypographyCss($sr['typography'] ?? []) ?: 'font-size:11px;font-weight:700',
        "text-align:{$ribbonTextAlign}",
        'transform:rotate(' . $ribbonRotate . ');white-space:nowrap;overflow:hidden',
        $ribbonShadowCss,
    ]));
@endphp
<div class="pb-widget-price-table" style="{{ $cardStyle }}">
    @if($cardOverlay !== '')
        <div class="pb-widget-overlay" aria-hidden="true" style="position:absolute;inset:0;pointer-events:none;z-index:-1;border-radius:inherit;{{ $cardOverlay }}"></div>
    @endif
    @if ($ribbonShow)
        <div style="{{ $ribbonStyle }}">{{ $ribbonTitle }}</div>
    @endif

    <div style="{{ $headerStyle }}">
        <{{ $titleTag }} style="{{ $titleStyle }}">{{ $title !== '' ? $title : 'عنوان خود را وارد کنید' }}</{{ $titleTag }}>
        @if ($description !== '')
            <div style="{{ $descStyle }}">{{ $description }}</div>
        @endif
    </div>

    <div style="{{ $priceWrapStyle }}">
        <div style="display:flex;align-items:baseline;gap:{{ $currencyGapVal }}{{ $currencyGapUnit }};flex-wrap:wrap">
            @if ($currencySymbol !== '' && $currencyPosition !== 'after')
                <span style="{{ $currencyStyle }}">{{ $currencySymbol }}</span>
            @endif
            <span style="{{ $priceStyle }}">{{ $wholePart }}</span>
            @if ($fractionPart !== '')
                <span style="{{ $fractionStyle }}">{{ $fractionPart }}</span>
            @endif
            @if ($currencySymbol !== '' && $currencyPosition === 'after')
                <span style="{{ $currencyStyle }}">{{ $currencySymbol }}</span>
            @endif
            @if ($onSale && $originalPrice !== '')
                <span style="text-decoration:line-through;color:#9ca3af;font-size:14px;margin-inline-start:8px">{{ $currencySymbol }}{{ $originalPrice }}</span>
            @endif
            @if ($period !== '' && $periodPosition !== 'below')
                <span style="{{ $periodStyle }}"> / {{ $period }}</span>
            @endif
        </div>
        @if ($period !== '' && $periodPosition === 'below')
            <div style="{{ $periodStyle }}">{{ $period }}</div>
        @endif
    </div>

    <div style="{{ $featWrapStyle }}">
        @foreach ($features as $feat)
            @php
                $featOk = !empty($feat['ok']);
                $featIcon = $feat['icon'] ?? '';
                $iconClass = $featIcon !== '' ? $featIcon : ($featOk ? 'fa-solid fa-check' : 'fa-solid fa-xmark');
                $featIconColor = $feat['iconColor'] ?? '';
                $iconColor = $featIconColor !== '' ? $featIconColor : ($featOk ? '#10b981' : '#ef4444');
            @endphp
            <div style="display:flex;align-items:center;gap:8px;padding:{{ $dividerSpacingVal }}{{ $dividerSpacingUnit }} 0;{{ $dividerBorderStyle }};{{ $featRowJustify }}">
                <div style="display:flex;align-items:center;gap:8px;{{ $featWidthStyle }}">
                    <i class="{{ $iconClass }}" style="color:{{ $iconColor }};font-size:13px;min-width:14px;text-align:center"></i><span style="{{ $featTextStyle }}">{{ $feat['text'] ?? '' }}</span>
                </div>
            </div>
        @endforeach
    </div>

    @if ($buttonText !== '')
        <div style="{{ $footerWrapStyle }};margin-top:16px">
            <a href="{{ $link }}" style="{{ $btnStyle }}">{{ $buttonText }}</a>
            @if ($extraInfo !== '')
                <div style="{{ $extraInfoStyle }}">{{ $extraInfo }}</div>
            @endif
        </div>
    @endif
</div>
