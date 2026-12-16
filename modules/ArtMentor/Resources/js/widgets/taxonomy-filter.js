// ── ویجت «فیلتر طبقه‌بندی» (taxonomy-filter؛ Taxonomy Filter المنتور پرو) — گام ۶ نقشه‌ی راه، ویجت ۴ از ۱۱، ۲۰۲۶-۱۲-۰۹ ──
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض و فهرست‌های پنل همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/taxonomy-filter.blade.php — منطق PHP: Support/TaxonomyFilter.php — پنل:
// partials/widget-settings/taxonomy-filter.blade.php — runtime: public/js/artmentor/taxonomy-filter.js.
// پیش‌فرض‌های این‌جا همان fallbackهای رندرر PHP‌اند.
import { size, typographyDefault, fillDefaults } from './_product.js';
import { esc } from './_util.js';

const box = (unit = 'px') => ({ top: '', right: '', bottom: '', left: '', unit, linked: true });
/** «نوع پس‌زمینه»: '' (هیچ) | classic (رنگ) | gradient */
const bg = () => ({ type: '', color: '', color2: '', loc: 0, loc2: 100, gType: 'linear', angle: 180 });
/** «نوع حاشیه»: '' (پیش فرض) | none | solid | double | dotted | dashed | groove */
const border = () => ({ type: '', width: box(), color: '' });
/** «سایه جعبه» */
const shadow = () => ({ enabled: false, color: 'rgba(15,23,42,0.12)', x: 0, y: 4, blur: 12, spread: 0, inset: false });
/** «سایه متن» */
const tshadow = () => ({ enabled: false, color: 'rgba(0,0,0,0.3)', x: 0, y: 1, blur: 2 });

/** منابع «شبکه حلقه» که طبقه‌بندی دارند ⇒ برچسب فیلد «طبقه بندی» (همان Support\TaxonomyFilter::taxonomyLabels) */
export const TAXONOMY_LABELS = {
    posts: { category: 'دسته‌ها', tag: 'برچسب‌ها' },
    products: { category: 'دسته‌های محصول', tag: 'برچسب‌های محصول' },
    projects: { category: 'دسته‌های پروژه', tag: 'برچسب‌های پروژه' },
};

/** @returns {object} */
export function defaultContent() {
    return {
        // «طرح بندی»
        targetGrid: '',            // شناسه‌ی کانتینر «شبکه حلقه»ی همین برگه
        taxonomy: '',              // '' | category | tag
        direction: 'horizontal',   // horizontal | vertical — ریسپانسیو
        itemAlign: 'center',       // start | center | end | stretch — ریسپانسیو
        // «تنظیمات» ‹ «منطق فیلتر»
        multiple: false,           // «چند انتخابی»
        logic: 'and',              // and («و») | or («یا») — فقط چند انتخابی
        // «تنظیمات» ‹ «عناصر نمایش داده شده»
        showEmpty: false,          // «موارد خالی»
        showChildren: false,       // «زیرطبقه‌ها» (پنل المنتور: «چیلد طبقه بندی»)
        depth: 1,                  // ۱…۶ — فقط با زیرطبقه‌ها
        showFirst: true,           // «اولین مورد»
        firstTitle: 'همه',         // «عنوان اولین مورد»
        limit: '',                 // «تعداد طبقه بندی ها» (خالی = همه)
        hScroll: 'off',            // off | on («اسکرول افقی») — ریسپانسیو
        tfStyle: {
            // «آیتم‌ها»
            itemGap: size(''),
            itemTypo: typographyDefault(),
            itemColor: '', itemColorHover: '', itemColorActive: '',
            itemTShadow: tshadow(), itemTShadowHover: tshadow(), itemTShadowActive: tshadow(),
            itemBg: bg(), itemBgHover: bg(), itemBgActive: bg(),
            itemBorder: border(), itemBorderHover: border(), itemBorderActive: border(),
            itemShadow: shadow(), itemShadowHover: shadow(), itemShadowActive: shadow(),
            itemRadius: box(), itemPadding: box(),
        },
    };
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/**
 * نوع محتوای یک «شبکه حلقه» (معادل pbLoopGridResolvedSource) ⇒ posts | products | projects | '' (بدون طبقه‌بندی).
 * @param {object} loopGrid
 * @returns {string}
 */
export function gridKind(loopGrid) {
    const lg = loopGrid || {};
    let s = lg.source || 'posts';
    if (s === 'manual' || s === 'related') s = lg.itemType || 'posts';
    if (s === 'current_query') s = 'posts';
    return TAXONOMY_LABELS[s] ? s : '';
}

const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
const fa = (n) => String(n).replace(/[0-9]/g, (d) => FA[+d]);

/**
 * «شبکه حلقه»های برگه به ترتیب درخت ⇒ گزینه‌های فیلد «شبکه حلقه انتخاب شده».
 * @param {object[]} containers
 * @returns {{id: string, label: string, kind: string}[]}
 */
export function grids(containers) {
    const out = [];
    const walk = (list) => (list || []).forEach((n) => {
        if (!n || n.type === 'widget') return;
        if (n.layout && n.layout.containerType === 'loop-grid') {
            out.push({ id: n.id, label: 'شبکه حلقه ' + fa(out.length + 1), kind: gridKind(n.loopGrid) });
        }
        walk(n.children);
    });
    walk(containers);
    return out;
}

/**
 * ویجت تازه: اولین شبکه‌ی طبقه‌بندی‌دار برگه و «دسته‌ها»یش از پیش انتخاب می‌شوند (فیلتر از همان لحظه دیده شود).
 * @param {object} widget
 * @param {object[]} containers
 */
export function autoTarget(widget, containers) {
    const c = widget.content;
    if (c.targetGrid) return;
    const g = grids(containers).find((x) => x.kind);
    if (!g) return;
    c.targetGrid = g.id;
    c.taxonomy = 'category';
}

/**
 * کانواس قدیمی (?canvas=v1) فهرست طبقه‌ها را ندارد ⇒ جای‌نگه‌دار صادق.
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const what = c.taxonomy === 'tag' ? 'برچسب‌ها' : (c.taxonomy === 'category' ? 'دسته‌ها' : '—');
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">فیلتر طبقه‌بندی (${esc(what)}) — ظاهر واقعی در کانواس جدید و سایت.</div>`;
}
