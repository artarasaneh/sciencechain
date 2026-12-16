// ── ویجت «پنل کناری» (off-canvas؛ Off-Canvas المنتور) — گام ۶ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹ ───────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض، نام یکتا و پیش‌نمایش کانواس قدیمی همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/off-canvas.blade.php — منطق و منشأ برچسب‌ها: Support/OffCanvas.php — پنل:
// partials/widget-settings/off-canvas.blade.php — runtime: همان public/js/artmentor/popup.js. پیش‌فرض‌های این‌جا همان
// fallbackهای رندرر PHP‌اند (پیش‌فرض‌های خود المنتور: عرض ۴۰۰px، ارتفاع «دلخواه» خالی = ۱۰۰vh، راست و بالا، پوشش
// ۵۰٪ سیاه، بی‌انیمیشن، هر سه Interaction «خیر»، تگ div).
// شکل داده: مثل پاپ‌آپ (nested.js، TYPES شامل off-canvas)، `children` = یک کانتینر «محتوای پنل».
import { size, fillDefaults } from './_product.js';
import { esc } from './_util.js';
import * as PopupWidget from './popup.js';

/** @returns {object} */
export function defaultContent() {
    return {
        ocName: 'offcanvas-1',   // «Off-Canvas Name»: لینک ‎#offcanvas-1‎ پنل را باز/بسته می‌کند (uniqueName هنگام افزودن)
        // «طرح‌بندی» — همه ریسپانسیو (key_tablet / key_mobile)
        hPos: 'right',           // right | center | left («جایگاه افقی»)
        vPos: 'top',             // top | center | bottom («موقعیت عمودی»)
        width: size(400),
        heightMode: 'custom',    // fit | custom («ارتفاع»)
        height: size('', 'vh'),  // «ارتفاع دلخواه» — خالی ⇒ ۱۰۰vh
        // «تنظیمات»
        entrance: '',            // '' پیش‌فرض (بی‌جلوه) | none | کلیدهای OffCanvas::ENTRANCE
        exit: '',                // '' پیش‌فرض (برعکسِ ورود) | none | کلیدهای OffCanvas::EXIT
        duration: size(1.5, 's'), // «مدت زمان انیمیشن» (ثانیه، ریسپانسیو؛ پیش‌فرض المنتور ۱.۵) — فقط وقتی انیمیشنی هست
        preventOverlayClose: false,
        preventEscClose: false,
        disableScroll: false,
        htmlTag: 'div',
        // تب استایل ‹ «پوشش»
        ocStyle: {
            overlay: true,
            overlayType: 'classic',  // classic | gradient
            overlayColor: 'rgba(0,0,0,0.5)',
            overlayImage: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat' },
            overlayGradient: { type: 'linear', angle: 180, color: 'rgba(0,0,0,0.6)', location: 0, color2: 'rgba(0,0,0,0.2)', location2: 100 },
        },
    };
}

// برچسب‌های دراپ‌داون «ورود»/«خروج»: Support\OffCanvas::entranceOptions()/exitOptions() (در Blade رندر می‌شوند).

/**
 * ظاهر پیش‌فرض پنل (همان off-canvas.css: سفید، بی‌گوشه، سایه‌ی المنتور) در آکاردئون‌های مشترک «پس‌زمینه» و «حاشیه»
 * — فقط هنگام افزودن — تا پنل همان را نشان دهد که روی صفحه است و «سایه‌ی خاموش» واقعاً اثر کند.
 * @param {object} style  widget.style تازه
 */
export function boxStyleDefaults(style) {
    style.background ??= { type: 'color', color: '' };
    if (!style.background.color) style.background.color = '#ffffff';
    style.border ??= { type: 'none', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true }, color: '#e5e7eb' };
    style.border.radius = { ...(style.border.radius || {}), tl: 0, tr: 0, br: 0, bl: 0, unit: 'px', linked: true };
    style.shadow = { ...(style.shadow || {}), enabled: true, x: 2, y: 8, blur: 23, spread: 3, color: 'rgba(0,0,0,0.2)', inset: false };
}

/**
 * نام همه‌ی پنل‌های کناری درخت (برای هشدار «تکراری» در پنل).
 * @param {object[]} tree
 * @param {object|null} [skip]
 * @returns {string[]}
 */
export function usedNames(tree, skip = null) {
    const out = [];
    const walk = (list) => (list || []).forEach((n) => {
        if (n && n.type === 'widget' && n.widget === 'off-canvas' && n !== skip) out.push(String((n.content || {}).ocName || ''));
        if (n && Array.isArray(n.children)) walk(n.children);
    });
    walk(tree);
    return out;
}

/**
 * نامی که نه پنل کناری دیگری و نه پاپ‌آپی در این برگه دارد (هر دو با همان لینک ‎#…‎ باز می‌شوند): offcanvas-1، …
 * @param {object[]} tree
 * @returns {string}
 */
export function uniqueName(tree) {
    const used = new Set([...usedNames(tree), ...PopupWidget.usedIds(tree)]);
    let i = 1;
    while (used.has('offcanvas-' + i)) i++;
    return 'offcanvas-' + i;
}

/** نام امن (همان Support\OffCanvas::name): فقط حرف/عدد لاتین، خط تیره و زیرخط. */
export const cleanName = PopupWidget.cleanId;

/**
 * کانتینر «محتوای پنل» — مثل کانتینر معمولی (فاصله‌ی داخلی پیش‌فرض خودش را نگه می‌دارد؛ پنل المنتور هم همین را دارد)،
 * ستونی و تمام‌عرض، همیشه خالی.
 * @param {object} pane  defaultContainer() ویرایشگر
 * @returns {object}
 */
export function shapePane(pane) {
    pane.nestedItem = { title: '', icon: '' };
    pane.structurePickerDismissed = true;
    pane.layout.direction = 'column';
    pane.layout.width = size(100, '%');
    pane.layout.contentWidth = 'full';
    pane.children = [];
    return pane;
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/**
 * شکل داده‌ای که آکاردئون «پیش زمینه» (partials/widget-settings/off-canvas) لازم دارد — همان widget.style مشترک:
 * واحد عرض حاشیه/حاشیه گرد و دو ایستگاه گرادیان. مقادیر موجود دست نمی‌خورند.
 * @param {object} style
 */
export function backfillStyle(style) {
    style.border ??= { type: 'none', color: '#e5e7eb' };
    style.border.width ??= { top: 1, right: 1, bottom: 1, left: 1, linked: true };
    style.border.width.unit ??= 'px';
    style.border.radius ??= { tl: 0, tr: 0, br: 0, bl: 0, unit: 'px', linked: true };
    style.border.radius.unit ??= 'px';
    style.shadow ??= { enabled: false, x: 2, y: 8, blur: 23, spread: 3, color: 'rgba(0,0,0,0.2)', inset: false };
    const g = style.background && style.background.gradient;
    if (g) {
        if (!Array.isArray(g.stops)) g.stops = [];
        while (g.stops.length < 2) g.stops.push(g.stops.length ? { color: '#ffffff', position: 100 } : { color: '#000000', position: 0 });
    }
}

/** کانواس قدیمی (?canvas=v1): نوار عنوان ساده. @param {object} widget @returns {string} */
export function title(widget) {
    return 'پنل کناری ‹ ' + (cleanName((widget.content || {}).ocName) || '—');
}

/** @param {object} widget */
export function renderHTML(widget) {
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">${esc(title(widget))}</div>`;
}

// ── «عملیات» لینک (معادل Actions ‹ Off-Canvas/Popup المنتور) ─────────────────────────────────────────────────
// آرت‌منتور تگ پویای «Actions» ندارد؛ به‌جایش دکمه‌ی ⚡ کنار فیلدهای لینک (partials/widget-settings/_link_action)
// پنل‌های کناری و پاپ‌آپ‌های همین برگه را با عملیاتشان فهرست می‌کند و همان لنگر ساده را در فیلد می‌نویسد:
// ‎#نام‎ (پیش‌فرض)، ‎#نام:open‎، ‎#نام:close‎، ‎#نام:toggle‎ — runtime: public/js/artmentor/popup.js ‹ linkAction.

/** عملیات هر نوع: [پسوند لنگر، برچسب]؛ اولی = همان ‎#نام‎ خالی (پیش‌فرض آن ویجت). */
const ACTIONS = {
    'off-canvas': [['', 'باز/بسته کردن'], [':open', 'باز کردن'], [':close', 'بستن']],
    popup: [['', 'باز کردن'], [':close', 'بستن'], [':toggle', 'باز/بسته کردن']],
};
const KIND_LABEL = { 'off-canvas': 'پنل کناری', popup: 'پاپ‌آپ' };

/**
 * پنل‌های کناری و پاپ‌آپ‌های درخت با عملیاتشان (به ترتیب جای‌شان در برگه).
 * @param {object[]} tree  config.containers
 * @returns {Array<{kind: string, name: string, label: string, actions: Array<{suffix: string, label: string}>}>}
 */
export function overlaysIn(tree) {
    const out = [];
    const walk = (list) => (list || []).forEach((n) => {
        if (n && n.type === 'widget' && ACTIONS[n.widget]) {
            const c = n.content || {};
            const raw = n.widget === 'popup' ? c.popupId : c.ocName;
            const name = PopupWidget.cleanId(raw) || (n.widget === 'popup' ? 'popup-' : 'offcanvas-') + PopupWidget.cleanId(n.id);
            out.push({ kind: n.widget, name, label: KIND_LABEL[n.widget], actions: ACTIONS[n.widget].map(([suffix, label]) => ({ suffix, label })) });
        }
        if (n && Array.isArray(n.children)) walk(n.children);
    });
    walk(tree);
    return out;
}

/**
 * برچسب فارسی عملیاتی که یک مقدار لینک انجام می‌دهد («باز/بسته کردن پنل کناری offcanvas-1»)؛ لینک معمولی ⇒ ''.
 * @param {string} value
 * @param {object[]} tree
 * @returns {string}
 */
export function actionLabel(value, tree) {
    const m = /^#([A-Za-z0-9_-]+)(:(?:open|close|toggle))?$/.exec(String(value || '').trim());
    if (!m) return '';
    const o = overlaysIn(tree).find((x) => x.name === m[1]);
    if (!o) return '';
    const a = o.actions.find((x) => x.suffix === (m[2] || ''));
    return a ? a.label + ' ' + o.label + ' ' + o.name : '';
}
