// ── ویجت «جستجو» (search-bar؛ ارتقای «نوار جستجو» به Search المنتور پرو با نتایج زنده) — گام ۶ نقشه‌ی راه، ویجت ۵ از ۱۱،
// ۲۰۲۶-۱۲-۰۹. قانون ۴.۷ RULES.md: دیتای پیش‌فرض و نگاشت داده‌ی قدیمی همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/search-bar.blade.php — منطق PHP: Support/SearchWidget.php (normalize/fromLegacy همین نگاشت را دارد) —
// پنل: partials/widget-settings/search-bar.blade.php — runtime: public/js/artmentor/search.js.
import { size, typographyDefault, fillDefaults } from './_product.js';
import { esc } from './_util.js';

/** نسخه‌ی داده (بدون آن = نوار جستجوی قدیمی؛ همان SearchWidget::VERSION) */
export const VERSION = 2;

const box = (v = '', unit = 'px') => ({ top: v, right: v, bottom: v, left: v, unit, linked: true });
/** «نوع پس‌زمینه»: '' (هیچ) | classic (رنگ) | gradient */
const bg = () => ({ type: '', color: '', color2: '', loc: 0, loc2: 100, gType: 'linear', angle: 180 });
/** «نوع حاشیه»: '' (پیش فرض) | none | solid | double | dotted | dashed | groove */
const border = () => ({ type: '', width: box(), color: '' });
/** «سایه جعبه» */
const shadow = () => ({ enabled: false, color: 'rgba(15,23,42,0.12)', x: 0, y: 4, blur: 12, spread: 0, inset: false });

export const NO_RESULTS_MSG = 'به نظر می‌رسد نمی‌توانیم آنچه را به دنبالش هستید پیدا کنیم.';

/** @returns {object} */
export function defaultContent() {
    return {
        sv: VERSION,
        // «فیلد جستجو» ‹ ورودی / پاک کردن / ثبت
        placeholder: 'برای جستجو تایپ کنید...',
        inputIcon: '',
        autocomplete: false,
        clearIcon: 'fa-solid fa-xmark',
        trigger: 'both',                 // button | enter | both («ارسال با»)
        buttonText: 'جستجو',
        buttonIcon: '',
        // «نتایج»
        liveResults: false,
        templatePageId: null,
        templateName: '',
        minChars: 3,
        columns: 1,                      // ریسپانسیو
        perPage: 6,                      // ریسپانسیو («آیتم‌ها»)
        equalHeight: false,
        loader: false,
        noResults: true,
        noResultsMsg: NO_RESULTS_MSG,
        noResultsTag: 'div',
        // «کوئری» (همان نام‌های کوئری شبکه حلقه/نوشته‌ها)
        source: 'all',                   // all | posts | products | pages | projects
        includeExclude: 'include',
        includeBy: [],
        excludeItems: [],                // «انتخاب دستی» زیر «محروم کردن»
        dateFilter: 'all',
        dateFrom: '',
        dateTo: '',
        orderBy: 'date',
        order: 'desc',
        queryId: '',
        // «تنظیمات اضافی» ‹ صفحه‌گذاری
        paginationType: 'none',          // none | numbers | prev_next | numbers_prev_next
        pageLimit: 5,
        shorten: false,
        prevLabel: 'قبلی',
        nextLabel: 'بعدی',
        swStyle: {
            // «فیلد جستجو»
            widgetWidth: size(''),
            fieldTypo: typographyDefault(),
            placeholderColor: '',
            fieldBg: bg(), fieldBgFocus: bg(),
            fieldColor: '', fieldColorFocus: '',
            fieldIconColor: '', fieldIconColorFocus: '',
            fieldBorder: border(), fieldBorderFocus: border(),
            fieldShadow: shadow(), fieldShadowFocus: shadow(),
            fieldTransition: '',
            fieldRadius: box(), fieldPadding: box(),
            gap: size(''),
            // «پاک کردن»
            clearSize: size(''), clearColor: '', clearColorHover: '', clearTransition: '',
            // «دکمه ثبت»
            btnTypo: typographyDefault(),
            btnColor: '', btnColorHover: '',
            btnBg: bg(), btnBgHover: bg(),
            btnBorder: border(), btnBorderHover: border(),
            btnShadow: shadow(), btnShadowHover: shadow(),
            btnHoverAnim: '', btnTransition: '',
            btnRadius: box(), btnPadding: box(),
            // «نتایج»
            resBg: bg(), resBorder: border(), resShadow: shadow(),
            resRadius: box(), resPadding: box(),
            resDistance: size(''),
            dropdownWidth: 'field',          // field | widget («عرض کشو»)
            resCustomWidth: false, resWidth: size(''),
            resMaxHeight: size(''),
            colGap: size(''), rowGap: size(''),
        },
    };
}

/**
 * نوار جستجوی قدیمی ⇒ فیلدهای تازه با همان ظاهر (عیناً SearchWidget::fromLegacy): ذره‌بین در ابتدای فیلد با رنگ iconColor،
 * بدون دکمه (ارسال با Enter)، پس‌زمینه/گوشه/عرض/حاشیه‌ی ۱px، فاصله‌ی داخلی ۸×۱۲، متن ۱۴px و نگهدارنده‌ی خاکستری همان قبلی؛
 * action/paramName دست نمی‌خورند.
 * @param {object} c
 */
export function fromLegacy(c) {
    const st = c.swStyle && typeof c.swStyle === 'object' ? c.swStyle : (c.swStyle = {});
    const setIf = (k, v) => { if (st[k] === undefined) st[k] = v; };
    const bgc = String(c.bgColor ?? '#f1f5f9').trim();
    setIf('fieldBg', { ...bg(), type: 'classic', color: bgc || '#f1f5f9' });
    setIf('fieldBorder', { type: 'solid', width: box(1), color: '#e2e8f0' });
    const r = Number.isFinite(+c.borderRadius) && c.borderRadius !== '' && c.borderRadius !== null ? parseInt(c.borderRadius, 10) : 8;
    setIf('fieldRadius', box(r));
    setIf('fieldPadding', { top: 8, right: 12, bottom: 8, left: 12, unit: 'px', linked: false });
    setIf('fieldIconColor', String(c.iconColor ?? '').trim() || '#6366f1');
    setIf('fieldColor', '#374151');
    // نوار قدیمی: متن ۱۴px و رنگ پیش‌فرض نگهدارنده‌ی مرورگر
    setIf('fieldTypo', { ...typographyDefault(), fontSize: { value: 14, unit: 'px' }, lineHeight: { value: 24, unit: 'px' } });
    setIf('placeholderColor', '#757575');
    const m = /^(\d+(?:\.\d+)?)(px|%|em|rem|vw)?$/.exec(String(c.width ?? '').trim());
    if (m && st.widgetWidth === undefined) st.widgetWidth = { value: +m[1], unit: m[2] || 'px' };
    if (c.placeholder === undefined) c.placeholder = 'جستجو کنید...';
    if (c.inputIcon === undefined) c.inputIcon = 'fa-solid fa-magnifying-glass';
    if (c.trigger === undefined) c.trigger = 'enter';
    if (c.source === undefined) c.source = 'posts';
    c.sv = VERSION;
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    if (!(+content.sv >= VERSION)) fromLegacy(content);
    fillDefaults(content, defaultContent());
    if (!Array.isArray(content.includeBy)) content.includeBy = [];
    if (!Array.isArray(content.excludeItems)) content.excludeItems = [];
}

/** «مرتب سازی بر اساس» بسته به منبع (ترتیب منو فقط برگه/پروژه، دیدگاه فقط نوشته؛ «همه» فقط مشترک‌ها) */
export function orderOptions(source) {
    const all = [['date', 'تاریخ'], ['title', 'عنوان'], ['menu_order', 'ترتیب منو'], ['modified', 'آخرین ویرایش'], ['comment_count', 'شمارش دیدگاه'], ['random', 'تصادفی']];
    return all.filter(([v]) => {
        if (v === 'menu_order') return source === 'pages' || source === 'projects';
        if (v === 'comment_count') return source === 'posts';
        return true;
    }).map(([value, label]) => ({ value, label }));
}

/**
 * کانواس قدیمی (?canvas=v1): فقط ظاهر ایستای فیلد و دکمه (نتایج زنده در کانواس جدید و سایت).
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const st = c.swStyle || {};
    const fbg = st.fieldBg && st.fieldBg.type === 'classic' && st.fieldBg.color ? st.fieldBg.color : '#fff';
    const ic = c.inputIcon ? `<i class="${esc(c.inputIcon)}" style="color:${esc(st.fieldIconColor || '#667085')}"></i>` : '';
    const btn = c.trigger === 'enter' ? '' : `<span style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;border-radius:4px;background:#1d2939;color:#fff;font-size:14px;white-space:nowrap">${c.buttonIcon ? `<i class="${esc(c.buttonIcon)}"></i>` : ''}${esc(c.buttonText || '')}</span>`;
    return `<div style="display:flex;gap:8px;width:100%"><div style="flex:1;display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid #d0d5dd;border-radius:4px;background:${esc(fbg)}">${ic}<span style="color:#98a2b3;font-size:14px">${esc(c.placeholder || '')}</span></div>${btn}</div>`;
}
