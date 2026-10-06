// ── ویجت «جدول قیمت» (price-table) ──────────────────────────────────────
// طبق قانون ۴.۷ RULES.md — اولین ویجت آرت‌منتور که منطق JS‌ش از
// pagebuilder.js مونولیتیک به یک ماژول ES مستقل منتقل شده.
//
// بازطراحی کامل ۲۰۲۶-۰۹-۲۹: از «یک ویجت = چند پلن (آرایه‌ی plans)» به
// «یک ویجت = یک کارت قیمت» — دقیقاً مثل ویجت واقعی Price Table المنتور؛
// یک جدول مقایسه‌ای با گذاشتن چند نمونه از همین ویجت کنار هم (داخل یک
// کانتینر فلکس) ساخته می‌شه، نه با یک آرایه‌ی داخلی چندپلنی.
//
// طبق تصمیم صریح کاربر، دیتای قدیمیِ چندپلنی (`content.plans[]`) migrate
// یا حفظ نمی‌شه — فقط با `??`/دسترسی امن خونده می‌شه (طبق قانون ۴.۳) تا
// صفحاتی که این شکل قدیمی رو دارن کرش نکنن، ولی دیگه به شکل قبلی رندر
// نمی‌شن؛ ویجت‌های قدیمی با مقادیر پیش‌فرض این شکل جدید نمایش داده می‌شن.
//
// ادامه (تب استایل، همون prompt بعدی): ۵ آکاردئون استایل طبق عکس‌های
// مرجع (سربرگ/قیمت/ویژگی‌ها/پانوشت/روبان) اضافه شد؛ همه‌شون زیر
// content.style تودرتو ذخیره می‌شن (نه widget.style که مخصوص تب
// «پیشرفته»ی همه‌ی ویجت‌هاست) تا کاملاً مستقل و self-contained بمونه.

function typographyDefault() {
    return {
        // _open — حالت باز/بسته‌ی پنل تایپوگرافی (الگوی pencil-toggle
        // اثبات‌شده)؛ داخل خودِ شیء تایپوگرافی نگه‌داری می‌شه تا نیازی به
        // یک فیلد خواهر جدا (مثل الگوی قدیمیِ labelTypographyOpen) نباشه
        // — چون این‌جا هر تایپوگرافی از قبل توی یک مسیر تودرتوی خودش زندگی
        // می‌کنه (content.style.X.Y)، نه سطح تخت.
        _open: false,
        fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
        fontSize: { value: '', unit: 'px' },
        lineHeight: { value: '', unit: 'px' },
        letterSpacing: { value: '', unit: 'px' },
        wordSpacing: { value: '', unit: 'px' },
    };
}

function spacingDefault() {
    return { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
}

function radiusDefault() {
    return { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true };
}

function bgDefault() {
    return { type: 'color', color: '', gradient: { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] } };
}

function borderDefault() {
    return { type: 'none', color: '#e5e7eb', width: { top: 1, right: 1, bottom: 1, left: 1, unit: 'px', linked: true }, radius: radiusDefault() };
}

export function defaultContent() {
    return {
        header: { title: '', description: '', titleTag: 'h3' },
        price: { currencySymbol: '$', price: '39.99', onSale: false, originalPrice: '', period: 'ماهانه' },
        features: [
            { text: 'مورد شماره ۱ در لیست', ok: true, icon: '', iconColor: '', _open: false },
            { text: 'مورد شماره ۲ در لیست', ok: true, icon: '', iconColor: '', _open: false },
            { text: 'مورد شماره ۳ در لیست', ok: true, icon: '', iconColor: '', _open: false },
        ],
        footer: { buttonText: '', link: '#', extraInfo: '' },
        ribbon: { show: false, title: 'محبوب', position: 'left' },
        style: {
            // «پس‌زمینه» (قبلاً «کارت») — ظاهر کلی خودِ کارت (نه یکی از ۴
            // زیربخش محتوایی) — قبلاً کاملاً hardcode بود (background:#fff،
            // padding:24px، بدون هیچ فیلدی)؛ طبق گزارش کاربر (۲۰۲۶-۱۰-۰۳)
            // این‌جا به یک زیربخش واقعی تبدیل شد، و بعد (همون روز، طبق
            // دستور صریح کاربر) به‌جای یک رنگ ساده، همون bgDefault() غنی
            // (رنگ/گرادیانت) که قبلاً برای buttonBg این ویجت استفاده شده
            // بود، اینجا هم به‌کار رفت — فاصله داخلی (padding) دست‌نخورده
            // موند (حالت/رفتارش عوض نشد، فقط اسم آکاردئون تغییر کرد).
            card: {
                bg: bgDefault(), padding: spacingDefault(),
            },
            header: {
                bg: '', padding: spacingDefault(),
                titleColor: '', titleTypography: typographyDefault(),
                descriptionColor: '', descriptionTypography: typographyDefault(),
            },
            // ادامه — «رنگ»/«تایپوگرافی» که بلافاصله بعد از «فاصله داخلی»
            // و قبل از زیربخش «علامت ارز» در عکس مرجع ظاهر می‌شن، به
            // «علامت ارز» نسبت داده شدن (نه یک زیربخش سراسریِ جدا) — یک
            // تفسیرِ گزارش‌شده (نه حدس کورکورانه): این باعث می‌شه هر
            // زیربخش («علامت ارز»/«قسمت جزئی»/«قیمت اصلی»/«دوره زمانی»)
            // یک مجموعه‌ی کامل و مستقل از فیلدهای مالکیتش داشته باشه.
            price: {
                bg: '', padding: spacingDefault(),
                currencyColor: '', currencyTypography: typographyDefault(),
                currencySize: { value: '', unit: 'px' },
                currencyGap: { value: '', unit: 'px' }, // فاصله‌ی علامت ارز با عدد قیمت (قبلاً gap:2px ثابت بود)
                currencyPosition: 'before', // before|after — قبل/بعد از قیمت
                currencyVAlign: 'middle', // bottom|middle|top
                fractionSize: { value: '', unit: 'px' },
                fractionVAlign: 'middle',
                priceColor: '', priceTypography: typographyDefault(),
                priceVAlign: 'middle',
                periodColor: '', periodTypography: typographyDefault(),
                periodPosition: 'below', // below|inline
            },
            features: {
                bg: '', padding: spacingDefault(),
                textColor: '', textTypography: typographyDefault(),
                align: '', // right|center|left
                width: { value: '', unit: '%' },
                dividerEnabled: false,
                dividerStyle: 'solid', // ساده=solid|دو‌برابر=double|نقطه‌چین=dotted
                dividerColor: '',
                dividerWeight: { value: 2, unit: 'px' },
                dividerWidth: { value: '', unit: '%' },
                dividerSpacing: { value: 15, unit: 'px' },
            },
            footer: {
                bg: '', padding: spacingDefault(),
                buttonSize: 'md', // xs|sm|md|lg|xl
                buttonTypography: typographyDefault(),
                buttonTextColor: '', buttonTextColorHover: '',
                buttonBg: bgDefault(), buttonBgHover: bgDefault(),
                buttonBorder: borderDefault(), buttonBorderHover: borderDefault(),
                buttonTextPadding: spacingDefault(),
                extraInfoColor: '', extraInfoTypography: typographyDefault(),
                extraInfoMargin: spacingDefault(),
            },
            ribbon: {
                bg: '',
                // «فاصله» = اندازه‌ی ناحیه‌ی گوشه‌ای که روبان می‌پوشونه (نه
                // یک آفست خامِ CSS) — طول واقعیِ روبان از همین مقدار به‌صورت
                // نسبی محاسبه می‌شه (renderHTML) تا در هر مقداری، روبان از
                // هر دو طرف به کارت بچسبه و هیچ‌وقت نصفه/بریده دیده نشه.
                spacing: { value: '', unit: 'px' },
                textColor: '', typography: typographyDefault(),
                textAlign: 'center', // right|center|left — تراز متن داخل روبان
                // شیء مستقل — نه widget.style.shadow مشترک (که برای تب
                // «پیشرفته»ی کل ویجته، یک مفهوم متفاوت طبق قانون ۴.۶).
                shadow: { _open: false, enabled: false, x: 0, y: 2, blur: 8, spread: 0, color: 'rgba(0,0,0,0.15)' },
            },
        },
    };
}

function backfillTypography(t) {
    if (typeof t._open !== 'boolean') t._open = false;
    t.fontFamily ??= ''; t.fontWeight ??= ''; t.textTransform ??= ''; t.fontStyle ??= ''; t.textDecoration ??= '';
    t.fontSize ??= { value: '', unit: 'px' };
    t.lineHeight ??= { value: '', unit: 'px' };
    t.letterSpacing ??= { value: '', unit: 'px' };
    t.wordSpacing ??= { value: '', unit: 'px' };
}

function backfillSpacing(s) {
    s.top ??= ''; s.right ??= ''; s.bottom ??= ''; s.left ??= ''; s.unit ??= 'px';
    if (typeof s.linked !== 'boolean') s.linked = true;
}

function backfillBg(bg) {
    bg.type ??= 'color';
    bg.color ??= '';
    bg.gradient ??= { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] };
}

function backfillBorder(b) {
    b.type ??= 'none';
    b.color ??= '#e5e7eb';
    b.width ??= { top: 1, right: 1, bottom: 1, left: 1, unit: 'px', linked: true };
    b.radius ??= radiusDefault();
}

// روی خودِ widget.content کار می‌کنه (mutate می‌کنه)، عیناً همون قرارداد
// backfillWidgetFields() سراسری پروژه — چون content قدیمی (چندپلنی یا
// حتی کاملاً خالی) هیچ‌کدوم از این کلیدهای تودرتو رو نداره، هر سطح با
// `??=` جدا backfill می‌شه تا یک x-model روی یک شیء نبود، کرش نکنه.
export function backfillContent(content) {
    content.header ??= {};
    content.header.title ??= '';
    content.header.description ??= '';
    content.header.titleTag ??= 'h3';

    content.price ??= {};
    content.price.currencySymbol ??= '';
    content.price.price ??= '';
    if (typeof content.price.onSale !== 'boolean') content.price.onSale = false;
    content.price.originalPrice ??= '';
    content.price.period ??= '';

    content.features ??= [];
    content.features.forEach((f) => {
        f.text ??= '';
        if (typeof f.ok !== 'boolean') f.ok = true;
        f.icon ??= '';
        f.iconColor ??= '';
        if (typeof f._open !== 'boolean') f._open = false;
    });

    content.footer ??= {};
    content.footer.buttonText ??= '';
    content.footer.link ??= '#';
    content.footer.extraInfo ??= '';

    content.ribbon ??= {};
    if (typeof content.ribbon.show !== 'boolean') content.ribbon.show = false;
    content.ribbon.title ??= 'محبوب';
    content.ribbon.position ??= 'left';

    const s = (content.style ??= {});

    s.card ??= {};
    // مهاجرت دیتای قدیمی: نسخه‌ی اول «کارت» یک رنگ ساده (string) بود؛
    // اگه کاربر قبل از ارتقا به شیء غنی (type/color/gradient) یک رنگ
    // ذخیره کرده باشه، همون رنگ عیناً به .color شیء جدید منتقل می‌شه —
    // نه بازنشانی به پیش‌فرض.
    if (typeof s.card.bg === 'string') {
        const oldColor = s.card.bg;
        s.card.bg = bgDefault();
        s.card.bg.color = oldColor;
    }
    s.card.bg ??= bgDefault();
    backfillBg(s.card.bg);
    s.card.padding ??= spacingDefault();
    backfillSpacing(s.card.padding);

    s.header ??= {};
    s.header.bg ??= '';
    s.header.padding ??= spacingDefault();
    backfillSpacing(s.header.padding);
    s.header.titleColor ??= '';
    s.header.titleTypography ??= typographyDefault();
    backfillTypography(s.header.titleTypography);
    s.header.descriptionColor ??= '';
    s.header.descriptionTypography ??= typographyDefault();
    backfillTypography(s.header.descriptionTypography);

    s.price ??= {};
    s.price.bg ??= '';
    s.price.padding ??= spacingDefault();
    backfillSpacing(s.price.padding);
    s.price.currencyColor ??= '';
    s.price.currencyTypography ??= typographyDefault();
    backfillTypography(s.price.currencyTypography);
    s.price.currencySize ??= { value: '', unit: 'px' };
    s.price.currencyGap ??= { value: '', unit: 'px' };
    s.price.currencyPosition ??= 'before';
    s.price.currencyVAlign ??= 'middle';
    s.price.fractionSize ??= { value: '', unit: 'px' };
    s.price.fractionVAlign ??= 'middle';
    s.price.priceColor ??= '';
    s.price.priceTypography ??= typographyDefault();
    backfillTypography(s.price.priceTypography);
    s.price.priceVAlign ??= 'middle';
    s.price.periodColor ??= '';
    s.price.periodTypography ??= typographyDefault();
    backfillTypography(s.price.periodTypography);
    s.price.periodPosition ??= 'below';

    s.features ??= {};
    s.features.bg ??= '';
    s.features.padding ??= spacingDefault();
    backfillSpacing(s.features.padding);
    s.features.textColor ??= '';
    s.features.textTypography ??= typographyDefault();
    backfillTypography(s.features.textTypography);
    s.features.align ??= '';
    s.features.width ??= { value: '', unit: '%' };
    if (typeof s.features.dividerEnabled !== 'boolean') s.features.dividerEnabled = false;
    s.features.dividerStyle ??= 'solid';
    s.features.dividerColor ??= '';
    s.features.dividerWeight ??= { value: 2, unit: 'px' };
    s.features.dividerWidth ??= { value: '', unit: '%' };
    s.features.dividerSpacing ??= { value: 15, unit: 'px' };

    s.footer ??= {};
    s.footer.bg ??= '';
    s.footer.padding ??= spacingDefault();
    backfillSpacing(s.footer.padding);
    s.footer.buttonSize ??= 'md';
    s.footer.buttonTypography ??= typographyDefault();
    backfillTypography(s.footer.buttonTypography);
    s.footer.buttonTextColor ??= '';
    s.footer.buttonTextColorHover ??= '';
    s.footer.buttonBg ??= bgDefault();
    backfillBg(s.footer.buttonBg);
    s.footer.buttonBgHover ??= bgDefault();
    backfillBg(s.footer.buttonBgHover);
    s.footer.buttonBorder ??= borderDefault();
    backfillBorder(s.footer.buttonBorder);
    s.footer.buttonBorderHover ??= borderDefault();
    backfillBorder(s.footer.buttonBorderHover);
    s.footer.buttonTextPadding ??= spacingDefault();
    backfillSpacing(s.footer.buttonTextPadding);
    s.footer.extraInfoColor ??= '';
    s.footer.extraInfoTypography ??= typographyDefault();
    backfillTypography(s.footer.extraInfoTypography);
    s.footer.extraInfoMargin ??= spacingDefault();
    backfillSpacing(s.footer.extraInfoMargin);

    s.ribbon ??= {};
    s.ribbon.bg ??= '';
    s.ribbon.spacing ??= { value: '', unit: 'px' };
    s.ribbon.textColor ??= '';
    s.ribbon.typography ??= typographyDefault();
    backfillTypography(s.ribbon.typography);
    s.ribbon.textAlign ??= 'center';
    s.ribbon.shadow ??= { _open: false, enabled: false, x: 0, y: 2, blur: 8, spread: 0, color: 'rgba(0,0,0,0.15)' };
    if (typeof s.ribbon.shadow._open !== 'boolean') s.ribbon.shadow._open = false;
    if (typeof s.ribbon.shadow.enabled !== 'boolean') s.ribbon.shadow.enabled = false;
    s.ribbon.shadow.x ??= 0; s.ribbon.shadow.y ??= 2; s.ribbon.shadow.blur ??= 8; s.ribbon.shadow.spread ??= 0;
    s.ribbon.shadow.color ??= 'rgba(0,0,0,0.15)';
}

// ── تولید CSS از اشیاء استایل — دقیقاً هم‌ارزِ نسخه‌ی PHP
// (modules/ArtMentor/Resources/views/widgets/price-table.blade.php) —
// مقادیر خالی/تنظیم‌نشده هیچ property ای تولید نمی‌کنن (طبق همون قرارداد
// pbSpacingLonghand سمت PHP: خالی = بدون این property، نه صفر اجباری).
function typographyCss(t) {
    if (!t) return '';
    const parts = [];
    if (t.fontFamily) parts.push(`font-family:${t.fontFamily}`);
    if (t.fontWeight) parts.push(`font-weight:${t.fontWeight}`);
    if (t.textTransform) parts.push(`text-transform:${t.textTransform}`);
    if (t.fontStyle) parts.push(`font-style:${t.fontStyle}`);
    if (t.textDecoration) parts.push(`text-decoration:${t.textDecoration}`);
    if (hasVal(t.fontSize)) parts.push(`font-size:${t.fontSize.value}${t.fontSize.unit || 'px'}`);
    if (hasVal(t.lineHeight)) parts.push(`line-height:${t.lineHeight.value}${t.lineHeight.unit || 'px'}`);
    if (hasVal(t.letterSpacing)) parts.push(`letter-spacing:${t.letterSpacing.value}${t.letterSpacing.unit || 'px'}`);
    if (hasVal(t.wordSpacing)) parts.push(`word-spacing:${t.wordSpacing.value}${t.wordSpacing.unit || 'px'}`);
    return parts.join(';');
}

// {value,unit} تنظیم‌شده حساب می‌شه فقط وقتی value واقعاً یک عدد/رشته‌ی
// غیرخالیه — نه '' (پیش‌فرض) و نه null/undefined (طبق قانون ۴.۳، همیشه
// هر دو حالت «خالی» رو با هم چک کن، نه فقط رشته‌ی خالی؛ یک بار دیده شد
// که یک {value,unit} از طریق تعامل واقعی UI به‌جای '' با null منتهی شد —
// این چک هر دو حالت رو یکسان «تنظیم‌نشده» می‌دونه، صرف‌نظر از منشأش).
function hasVal(obj) {
    return !!obj && obj.value !== '' && obj.value != null;
}

function spacingCss(s, prop) {
    if (!s) return '';
    const unit = s.unit || 'px';
    const parts = [];
    if (s.top !== '' && s.top != null) parts.push(`${prop}-top:${s.top}${unit}`);
    if (s.right !== '' && s.right != null) parts.push(`${prop}-right:${s.right}${unit}`);
    if (s.bottom !== '' && s.bottom != null) parts.push(`${prop}-bottom:${s.bottom}${unit}`);
    if (s.left !== '' && s.left != null) parts.push(`${prop}-left:${s.left}${unit}`);
    return parts.join(';');
}

function radiusCss(r) {
    if (!r) return '';
    const unit = r.unit || 'px';
    const has = ['tl', 'tr', 'br', 'bl'].some(k => r[k] !== '' && r[k] != null);
    if (!has) return '';
    const v = (k) => (r[k] !== '' && r[k] != null) ? r[k] : 0;
    return `border-radius:${v('tl')}${unit} ${v('tr')}${unit} ${v('br')}${unit} ${v('bl')}${unit}`;
}

function bgCss(bg) {
    if (!bg) return '';
    if (bg.type === 'gradient' && bg.gradient) {
        const g = bg.gradient;
        const stops = (g.stops || []).map(st => `${st.color} ${st.position}%`).join(', ');
        if (!stops) return '';
        return g.type === 'radial' ? `background:radial-gradient(circle, ${stops})` : `background:linear-gradient(${g.angle ?? 135}deg, ${stops})`;
    }
    return bg.color ? `background:${bg.color}` : '';
}

function borderCss(b) {
    if (!b || !b.type || b.type === 'none') return '';
    const w = b.width || {};
    const unit = w.unit || 'px';
    const parts = [`border-style:${b.type}`, `border-color:${b.color || '#000'}`];
    parts.push(`border-top-width:${w.top ?? 0}${unit}`);
    parts.push(`border-right-width:${w.right ?? 0}${unit}`);
    parts.push(`border-bottom-width:${w.bottom ?? 0}${unit}`);
    parts.push(`border-left-width:${w.left ?? 0}${unit}`);
    const rc = radiusCss(b.radius);
    if (rc) parts.push(rc);
    return parts.join(';');
}

const BUTTON_SIZE_PX = { xs: 30, sm: 36, md: 42, lg: 48, xl: 54 };

// پیش‌نمایش زنده‌ی کانواس — باید دقیقاً هم‌ارزِ بصریِ رندرر واقعی PHP
// (modules/ArtMentor/Resources/views/widgets/price-table.blade.php) بمونه،
// طبق قانون ۴.۱ RULES.md (پیش‌نمایش زنده‌ی اجباری).
export function renderHTML(widget) {
    const c = widget.content || {};
    const h = c.header || {};
    const p = c.price || {};
    const features = c.features || [];
    const f = c.footer || {};
    const r = c.ribbon || {};
    const st = c.style || {};
    const sh = st.header || {}, sp = st.price || {}, sf = st.features || {}, sft = st.footer || {}, sr = st.ribbon || {};
    const sc = st.card || {};
    // ایمن برای دیتای قدیمی (رنگ ساده‌ی string، قبل از ارتقا به شیء
    // غنیِ type/color/gradient) — بدون backfill هم کرش نکنه.
    const cardBg = typeof sc.bg === 'string' ? (sc.bg ? { type: 'color', color: sc.bg } : null) : sc.bg;
    const cardStyle = [
        'position:relative;overflow:hidden;border:1px solid #e5e7eb;border-radius:12px',
        bgCss(cardBg) || 'background:#fff',
        spacingCss(sc.padding, 'padding') || 'padding:24px',
        'font-family:Vazirmatn,Tahoma,sans-serif;direction:rtl',
    ].filter(Boolean).join(';');

    // ── سربرگ ──
    const headerStyle = [sh.bg ? `background:${sh.bg}` : '', spacingCss(sh.padding, 'padding')].filter(Boolean).join(';');
    const titleStyle = [`margin:0 0 6px`, sh.titleColor ? `color:${sh.titleColor}` : 'color:#1e293b', typographyCss(sh.titleTypography) || 'font-size:18px;font-weight:700'].filter(Boolean).join(';');
    const descStyle = [`margin-bottom:14px`, sh.descriptionColor ? `color:${sh.descriptionColor}` : 'color:#6b7280', typographyCss(sh.descriptionTypography) || 'font-size:13px'].filter(Boolean).join(';');

    // ── قیمت ──
    const priceWrapStyle = [sp.bg ? `background:${sp.bg}` : '', spacingCss(sp.padding, 'padding')].filter(Boolean).join(';');
    const VALIGN = { bottom: 'flex-end', middle: 'center', top: 'flex-start' };
    const currencyStyle = [
        sp.currencyColor ? `color:${sp.currencyColor}` : '',
        typographyCss(sp.currencyTypography),
        hasVal(sp.currencySize) ? `font-size:${sp.currencySize.value}${sp.currencySize.unit || 'px'}` : '',
        `align-self:${VALIGN[sp.currencyVAlign] || 'center'}`,
    ].filter(Boolean).join(';');
    const priceValRaw = p.price || '';
    const dotIdx = priceValRaw.lastIndexOf('.');
    const wholePart = dotIdx > -1 ? priceValRaw.slice(0, dotIdx) : priceValRaw;
    const fractionPart = dotIdx > -1 ? priceValRaw.slice(dotIdx) : '';
    const priceStyle = [
        sp.priceColor ? `color:${sp.priceColor}` : 'color:#1967d2',
        typographyCss(sp.priceTypography) || 'font-size:30px;font-weight:800',
        `align-self:${VALIGN[sp.priceVAlign] || 'center'}`,
    ].filter(Boolean).join(';');
    const fractionStyle = [
        sp.priceColor ? `color:${sp.priceColor}` : 'color:#1967d2',
        typographyCss(sp.priceTypography),
        hasVal(sp.fractionSize) ? `font-size:${sp.fractionSize.value}${sp.fractionSize.unit || 'px'}` : 'font-size:16px',
        `align-self:${VALIGN[sp.fractionVAlign] || 'center'}`,
    ].filter(Boolean).join(';');
    const periodStyle = [
        sp.periodColor ? `color:${sp.periodColor}` : 'color:#9ca3af',
        typographyCss(sp.periodTypography) || 'font-size:12px',
    ].filter(Boolean).join(';');
    const currencyHtml = c.price && p.currencySymbol ? `<span style="${currencyStyle}">${p.currencySymbol}</span>` : '';
    const periodInline = p.period && sp.periodPosition !== 'below' ? `<span style="${periodStyle}"> / ${p.period}</span>` : '';
    const periodBelow = p.period && sp.periodPosition === 'below' ? `<div style="${periodStyle}">${p.period}</div>` : '';
    const originalPriceHtml = (p.onSale && p.originalPrice)
        ? `<span style="text-decoration:line-through;color:#9ca3af;font-size:14px;margin-inline-start:8px">${(p.currencySymbol || '')}${p.originalPrice}</span>`
        : '';
    const currencyGapVal = hasVal(sp.currencyGap) ? sp.currencyGap.value : 2;
    const currencyGapUnit = (sp.currencyGap && sp.currencyGap.unit) || 'px';
    const priceRowHtml = `<div style="display:flex;align-items:baseline;gap:${currencyGapVal}${currencyGapUnit};flex-wrap:wrap">
        ${sp.currencyPosition !== 'after' ? currencyHtml : ''}
        <span style="${priceStyle}">${wholePart}</span>
        ${fractionPart ? `<span style="${fractionStyle}">${fractionPart}</span>` : ''}
        ${sp.currencyPosition === 'after' ? currencyHtml : ''}
        ${originalPriceHtml}
        ${periodInline}
    </div>${periodBelow}`;

    // ── ویژگی‌ها ──
    const featWrapStyle = [sf.bg ? `background:${sf.bg}` : '', spacingCss(sf.padding, 'padding')].filter(Boolean).join(';');
    const ALIGN = { right: 'flex-end', center: 'center', left: 'flex-start' };
    const featRowJustify = sf.align ? `justify-content:${ALIGN[sf.align] || 'flex-start'}` : '';
    const featWidthStyle = hasVal(sf.width) ? `width:${sf.width.value}${sf.width.unit || '%'}` : '';
    const featTextStyle = [sf.textColor ? `color:${sf.textColor}` : 'color:#374151', typographyCss(sf.textTypography) || 'font-size:13px'].filter(Boolean).join(';');
    const DIVIDER_BORDER = { solid: 'solid', double: 'double', dotted: 'dotted' };
    const dividerBorderStyle = sf.dividerEnabled
        ? `border-bottom:${hasVal(sf.dividerWeight) ? sf.dividerWeight.value : 1}${(sf.dividerWeight && sf.dividerWeight.unit) || 'px'} ${DIVIDER_BORDER[sf.dividerStyle] || 'solid'} ${sf.dividerColor || '#f1f5f9'}`
        : 'border-bottom:1px solid #f1f5f9';
    const dividerWidthStyle = sf.dividerEnabled && hasVal(sf.dividerWidth) ? `width:${sf.dividerWidth.value}${sf.dividerWidth.unit || '%'};margin-inline:auto` : '';
    const dividerSpacingVal = sf.dividerEnabled && hasVal(sf.dividerSpacing) ? sf.dividerSpacing.value : 6;
    const dividerSpacingUnit = (sf.dividerSpacing && sf.dividerSpacing.unit) || 'px';

    const featuresHtml = features.map(feat => {
        const iconClass = feat.icon || (feat.ok ? 'fa-solid fa-check' : 'fa-solid fa-xmark');
        const iconColor = feat.iconColor || (feat.ok ? '#10b981' : '#ef4444');
        return `<div style="display:flex;align-items:center;gap:8px;padding:${dividerSpacingVal}${dividerSpacingUnit} 0;${dividerBorderStyle};${featRowJustify}">
            <div style="display:flex;align-items:center;gap:8px;${featWidthStyle}">
                <i class="${iconClass}" style="color:${iconColor};font-size:13px;min-width:14px;text-align:center"></i><span style="${featTextStyle}">${feat.text || ''}</span>
            </div>
        </div>`;
    }).join('');

    // ── پانوشت ──
    const footerWrapStyle = [sft.bg ? `background:${sft.bg}` : '', spacingCss(sft.padding, 'padding')].filter(Boolean).join(';');
    const btnHeight = BUTTON_SIZE_PX[sft.buttonSize] || BUTTON_SIZE_PX.md;
    const btnBgCss = bgCss(sft.buttonBg) || 'background:#1967d2';
    const btnBorderCss = borderCss(sft.buttonBorder);
    // 🐛 رفع باگ واقعی (۲۰۲۶-۱۰-۰۳): قبلاً انحنای گوشه فقط وقتی نوع حاشیه
    // غیر از «none» بود اعمال می‌شد (چون radiusCss() داخل borderCss() زندگی
    // می‌کرد، و borderCss() برای type==='none' یک خروجی خالی برمی‌گردوند —
    // بدون اینکه حتی radius رو چک کنه)؛ یعنی کاربر هرچی توی «حاشیه گرد»
    // تایپ می‌کرد (حتی ۰ برای کاملاً مربعی‌کردن)، با نوع حاشیه‌ی پیش‌فرض
    // (none) بی‌اثر بود و همیشه fallback ثابت ۸px می‌نشست. حالا شعاع کاملاً
    // مستقل از نوع حاشیه محاسبه می‌شه.
    const btnRadiusCss = radiusCss(sft.buttonBorder.radius) || 'border-radius:8px';
    const btnStyle = [
        `display:flex;align-items:center;justify-content:center;height:${btnHeight}px`,
        sft.buttonTextColor ? `color:${sft.buttonTextColor}` : 'color:#fff',
        typographyCss(sft.buttonTypography) || 'font-size:14px;font-weight:600',
        btnBgCss, btnBorderCss,
        (spacingCss(sft.buttonTextPadding, 'padding') || 'padding:0 20px'),
        btnRadiusCss,
        'text-decoration:none',
    ].filter(Boolean).join(';');
    const extraInfoStyle = [
        sft.extraInfoColor ? `color:${sft.extraInfoColor}` : 'color:#9ca3af',
        typographyCss(sft.extraInfoTypography) || 'font-size:11px',
        (spacingCss(sft.extraInfoMargin, 'margin') || 'margin-top:8px'),
        'text-align:center',
    ].filter(Boolean).join(';');
    const footerHtml = f.buttonText
        ? `<div style="${footerWrapStyle};margin-top:16px">
            <a href="${f.link || '#'}" style="${btnStyle}">${f.buttonText}</a>
            ${f.extraInfo ? `<div style="${extraInfoStyle}">${f.extraInfo}</div>` : ''}
        </div>`
        : '';

    // ── روبان ──
    // «فاصله» (sr.spacing) = اندازه‌ی ناحیه‌ی گوشه‌ای که روبان می‌پوشونه
    // (D)، نه یک آفست خام. روبان یک نوار با عرض نسبت به D (D*1.8، همیشه
    // بزرگ‌تر از قطر D*۱٫۴۱۴) هست که دقیقاً حول مرکز همون ناحیه‌ی
    // گوشه‌ای (D/2, D/2) چرخونده می‌شه — چون rotate با transform-origin
    // پیش‌فرض (مرکز خودِ المان) حول همین نقطه‌ی ثابت می‌چرخه، در هر مقدار D
    // دو انتهای نوار از هر دو طرف (بالا/کنار) از کارت بیرون می‌زنه و با
    // overflow:hidden کارت دقیقاً هم‌تراز با لبه‌ها بریده می‌شه — یعنی
    // هیچ‌وقت «نصفه»/جداافتاده از لبه دیده نمی‌شه، و هر چه D بیشتر شه نوار
    // هم طولانی‌تر می‌شه (دقیقاً خواسته‌ی کاربر).
    const ribbonSide = r.position === 'right' ? 'right' : 'left';
    const ribbonRotate = ribbonSide === 'right' ? '45deg' : '-45deg';
    const ribbonD = hasVal(sr.spacing) ? sr.spacing.value : 70;
    const ribbonW = ribbonD * 1.8;
    const ribbonH = 28;
    const ribbonInset = -(ribbonW - ribbonD) / 2;
    const ribbonTextAlign = sr.textAlign || 'center';
    const rsh = sr.shadow || {};
    const ribbonShadowCss = rsh.enabled ? `box-shadow:${rsh.x ?? 0}px ${rsh.y ?? 2}px ${rsh.blur ?? 8}px ${rsh.spread ?? 0}px ${rsh.color || 'rgba(0,0,0,0.15)'}` : '';
    const ribbonStyle = [
        `position:absolute;top:${ribbonD / 2 - ribbonH / 2}px;${ribbonSide}:${ribbonInset}px`,
        `width:${ribbonW}px;height:${ribbonH}px;line-height:${ribbonH}px;box-sizing:border-box`,
        sr.bg ? `background:${sr.bg}` : 'background:#22c55e',
        sr.textColor ? `color:${sr.textColor}` : 'color:#fff',
        typographyCss(sr.typography) || 'font-size:11px;font-weight:700',
        `text-align:${ribbonTextAlign}`,
        `transform:rotate(${ribbonRotate});white-space:nowrap;overflow:hidden`,
        ribbonShadowCss,
    ].filter(Boolean).join(';');
    const ribbonHtml = r.show ? `<div style="${ribbonStyle}">${r.title || ''}</div>` : '';

    const tag = ['h2', 'h3', 'h4', 'h5', 'h6'].includes(h.titleTag) ? h.titleTag : 'h3';

    return `<div style="${cardStyle}">
        ${ribbonHtml}
        <div style="${headerStyle}">
            <${tag} style="${titleStyle}">${h.title || 'عنوان خود را وارد کنید'}</${tag}>
            ${h.description ? `<div style="${descStyle}">${h.description}</div>` : ''}
        </div>
        <div style="${priceWrapStyle}">${priceRowHtml}</div>
        <div style="${featWrapStyle}">${featuresHtml}</div>
        ${footerHtml}
    </div>`;
}
