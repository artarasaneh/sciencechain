// ── ویجت «پاپ‌آپ» (popup) — گام ۵ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹ ─────────────────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض، شناسه‌ی یکتا و پیش‌نمایش کانواس قدیمی همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/popup.blade.php — منطق: Support/Popup.php — پنل: partials/widget-settings/popup.blade.php —
// runtime سایت: public/js/artmentor/popup.js. پیش‌فرض‌های این‌جا همان fallbackهای رندرر PHP‌اند.
// شکل داده: مثل ویجت‌های تودرتو (nested.js، TYPES شامل popup)، `children` = یک کانتینر «محتوای پاپ‌آپ».
import { size, fillDefaults } from './_product.js';
import { esc } from './_util.js';

const box = (top, right, bottom, left, unit = 'px', linked = true) => ({ top, right, bottom, left, unit, linked });

/** @returns {object} */
export function defaultContent() {
    return {
        popupId: 'popup-1',       // «شناسه واحد»: لینک ‎#popup-1‎ یا کلاس popup-1 بازش می‌کند (uniqueId هنگام افزودن)
        mode: '',                 // «حالت نمایش؟» (پنل XTRA): '' («انتخاب») | open-once | open-always | load-once | load-always
        delay: '',                // «نمایش پاپ‌آپ پس از مدت زمان مشخص» — ثانیه، مستقل از حالت نمایش
        scroll: '',               // «نمایش پاپ‌آپ پس از اسکرول ٪ مشخصی از صفحه» — مستقل از حالت نمایش
        exitIntent: false,        // هنگام ترک صفحه (افزوده‌ی ما، از Elementor Pro) — مستقل از حالت نمایش
        closeIcon: 'fa-solid fa-xmark', // '' = بدون دکمه‌ی بستن
        overlayClose: true,       // بستن با کلیک روی روکش صفحه
        escClose: true,           // بستن با Esc
        scrollLock: true,         // جلوگیری از اسکرول صفحه
        popupStyle: {
            // «طرح»
            backdrop: 'rgba(0,0,0,0.6)', blur: size(''),
            position: 'center',   // center | top | bottom | right | left | top-right | top-left | bottom-right | bottom-left
            animation: 'zoom',    // none | fade | zoom | from-bottom | from-top | from-right | from-left
            duration: 300,
            // «پاپ‌آپ» (عرض/ارتفاع/فاصله‌ها ریسپانسیو: key_tablet / key_mobile)
            width: size(600), heightMode: 'auto', height: size(''),
            padding: box(30, 30, 30, 30), edge: size(20),
            // «آیکون بستن»
            closePosition: 'in-left', // in-left | in-right | out-left | out-right
            closeSize: size(36), closeIconSize: size(16), closeTop: size(12), closeSide: size(12),
            closeRadius: size(50, '%'),
            closeColor: '', closeColorHover: '', closeBg: '', closeBgHover: '',
        },
    };
}

/**
 * ظاهر پیش‌فرض کادر (همان popup.css: سفید، گوشه‌ی ۱۲px، سایه‌ی نرم) در آکاردئون‌های مشترک «پس‌زمینه» و «حاشیه»
 * — فقط هنگام افزودن ویجت — تا پنل همان را نشان دهد که روی صفحه است و «گوشه‌ی ۰»/«سایه‌ی خاموش» واقعاً اثر کنند
 * (Support\Popup::borderCss).
 * @param {object} style  widget.style تازه
 */
export function boxStyleDefaults(style) {
    style.background ??= { type: 'color', color: '' };
    if (!style.background.color) style.background.color = '#ffffff';
    style.border ??= { type: 'none', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true }, color: '#e5e7eb' };
    style.border.radius = { ...(style.border.radius || {}), tl: 12, tr: 12, br: 12, bl: 12, unit: 'px', linked: true };
    style.shadow = { ...(style.shadow || {}), enabled: true, x: 0, y: 24, blur: 64, spread: 0, color: 'rgba(15,23,42,0.24)', inset: false };
}

/**
 * شناسه‌ی واحدی که هنوز در این برگه استفاده نشده: popup-1، popup-2، …
 * @param {object[]} tree  config.containers
 * @returns {string}
 */
export function uniqueId(tree) {
    const used = new Set(usedIds(tree));
    let i = 1;
    while (used.has('popup-' + i)) i++;
    return 'popup-' + i;
}

/**
 * شناسه‌ی همه‌ی پاپ‌آپ‌های درخت (برای هشدار «تکراری» در پنل).
 * @param {object[]} tree
 * @param {object|null} [skip]  ویجتی که حساب نشود (خودِ انتخاب‌شده)
 * @returns {string[]}
 */
export function usedIds(tree, skip = null) {
    const out = [];
    const walk = (list) => (list || []).forEach((n) => {
        if (n && n.type === 'widget' && n.widget === 'popup' && n !== skip) out.push(String((n.content || {}).popupId || ''));
        if (n && Array.isArray(n.children)) walk(n.children);
    });
    walk(tree);
    return out;
}

/**
 * شناسه‌ی واحد امن (همان Support\Popup::popupId): فقط حرف/عدد لاتین، خط تیره و زیرخط.
 * @param {string} v
 * @returns {string}
 */
export function cleanId(v) {
    return String(v || '').replace(/[^A-Za-z0-9_-]/g, '');
}

/**
 * کانتینر «محتوای پاپ‌آپ» (ستونی، تمام‌عرض، بی‌فاصله‌ی داخلی — فاصله را کادر پاپ‌آپ دارد). همیشه خالی؛ در کانواس
 * همان راهنمای «+» کانتینر خالی.
 * @param {object} pane  defaultContainer() ویرایشگر
 * @returns {object}
 */
export function shapePane(pane) {
    pane.nestedItem = { title: '', icon: '' };
    pane.structurePickerDismissed = true;
    pane.layout.direction = 'column';
    pane.layout.width = size(100, '%');
    pane.layout.contentWidth = 'full';
    pane.advanced.padding = box(0, 0, 0, 0);
    pane.children = [];
    return pane;
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/** کانواس قدیمی (?canvas=v1): نوار عنوان ساده بالای محتوای پاپ‌آپ. @param {object} widget @returns {string} */
export function title(widget) {
    return 'پاپ‌آپ ‹ ' + (cleanId((widget.content || {}).popupId) || '—');
}

/** @param {object} widget */
export function renderHTML(widget) {
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">${esc(title(widget))}</div>`;
}
