// ── ویجت «منو» (mega-menu؛ «Menu»ی تودرتوی المنتور، قبلاً Mega Menu) — گام ۶ نقشه‌ی راه، ویجت ۳ از ۱۱، ۲۰۲۶-۱۲-۰۹ ──
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض و شکل پنل‌ها همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲):
// views/widgets/mega-menu.blade.php — منطق PHP: Support/MegaMenuWidget.php — پنل: partials/widget-settings/mega-menu.blade.php
// — runtime: public/js/artmentor/mega-menu.js. پیش‌فرض‌های این‌جا همان fallbackهای رندرر PHP‌اند.
// شکل داده: مثل زبانه‌ها (nested.js، TYPES شامل mega-menu)، `children` = یک کانتینر برای هر «مورد» = محتوای کشویی آن؛
// عنوان/پیوند/آیکون/«محتوای کشویی»/شناسه‌ی CSS روی خودِ پنل در `nestedItem`.
import { size, typographyDefault, fillDefaults } from './_product.js';

const box = (unit = 'px') => ({ top: '', right: '', bottom: '', left: '', unit, linked: true });
/** «نوع پس‌زمینه»: '' (هیچ) | classic (رنگ) | gradient */
const bg = (type = '', color = '') => ({ type, color, color2: '', loc: 0, loc2: 100, gType: 'linear', angle: 180 });
/** «نوع حاشیه»: '' (پیش فرض) | none | solid | double | dotted | dashed | groove */
const border = () => ({ type: '', width: box(), color: '' });
/** «سایه جعبه» */
const shadow = (enabled = false, over = {}) => ({ enabled, color: 'rgba(15,23,42,0.12)', x: 0, y: 12, blur: 32, spread: 0, inset: false, ...over });
/** «سایه» (متن) */
const tshadow = () => ({ enabled: false, color: 'rgba(0,0,0,0.3)', x: 0, y: 1, blur: 2 });

/** @returns {object} */
export function defaultContent() {
    return {
        menuName: '',              // «Menu Name» ⇒ aria-label نوار
        // «طرح بندی»
        contentWidth: 'full',      // full («تمام عرض») | fit («متناسب با محتوا»)
        itemLayout: 'horizontal',  // horizontal | dropdown («کرکره‌ای»: همیشه دکمه‌ی منو)
        itemPosition: 'start',     // start | center | end | stretch — ریسپانسیو
        indicatorIcon: 'fa-solid fa-chevron-down',
        indicatorIconActive: 'fa-solid fa-chevron-up',
        // «افکت کشویی»
        openOn: 'hover',           // hover | click
        animation: 'none',         // none | fadeIn («محو به داخل»)
        // «تنظیم منو» (دکمه‌ی منو در حالت کرکره‌ای)
        toggleAlign: 'center',     // start | center | end — ریسپانسیو
        toggleIcon: 'fa-solid fa-bars',
        toggleIconActive: 'fa-solid fa-xmark',
        toggleHoverAnimation: '',
        // «تنظیمات اضافی»
        scroll: 'off',             // off | on («اسکرول افقی») — ریسپانسیو
        breakpoint: 'tablet',      // none | mobile | tablet — زیر آن طرح مورد کرکره‌ای می‌شود
        mmStyle: {
            // «موارد منو»
            itemGap: size(''), contentDistance: size(''),
            itemTypo: typographyDefault(),
            itemColor: '', itemColorHover: '', itemColorActive: '',
            itemTShadow: tshadow(), itemTShadowHover: tshadow(), itemTShadowActive: tshadow(),
            itemBg: bg(), itemBgHover: bg(), itemBgActive: bg(),
            itemBorder: border(), itemBorderHover: border(), itemBorderActive: border(),
            itemShadow: shadow(), itemShadowHover: shadow(), itemShadowActive: shadow(),
            itemHoverAnimation: '', itemTransition: 300,
            divider: false, dividerStyle: 'solid', dividerWidth: size(1), dividerHeight: size('', '%'), dividerColor: '',
            itemRadius: box(), itemPadding: box(),
            // «آیکون»
            iconPosition: 'start', // start | top | end | bottom — ریسپانسیو
            iconSize: size(16), iconGap: size(''),
            iconColor: '', iconColorHover: '', iconColorActive: '',
            // «نشانگر کشویی»
            indSize: size(''), indRotate: size('', 'deg'), indGap: size(''),
            indColor: '', indColorHover: '', indColorActive: '',
            // «تنظیم منو» ‹ «آیکون تغییر وضعیت»
            toggleSize: size(20),
            toggleColor: '', toggleColorHover: '', toggleColorActive: '',
            toggleBg: bg(), toggleBgHover: bg(), toggleBgActive: bg(),
            toggleBorder: border(), toggleBorderHover: border(), toggleBorderActive: border(),
            toggleShadow: shadow(), toggleShadowHover: shadow(), toggleShadowActive: shadow(),
            toggleRadius: box(), togglePadding: box(), toggleDistance: size(''),
            // «محتوا» (کادر محتوای کشویی)
            contentBg: bg('classic', '#ffffff'), contentBorder: border(), contentRadius: box(),
            contentShadow: shadow(true), contentPadding: box(),
            // «منو کشویی» ‹ «موارد منو» (فقط در طرح کرکره‌ای) و «جعبه کشویی»
            ddItemColor: '', ddItemColorActive: '',
            ddItemBg: bg('classic', '#ffffff'), ddItemBgActive: bg(),
            ddItemShadow: shadow(), ddItemShadowActive: shadow(),
            ddBoxBorder: border(), ddBoxRadius: box(), ddBoxShadow: shadow(true),
        },
    };
}

const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
const fa = (n) => String(n).replace(/[0-9]/g, (d) => FA[+d]);

/**
 * کانتینر محتوای کشویی یک مورد (روی کانتینر کامل ویرایشگر): جعبه‌دار (هم‌تراز محتوای سایت در «تمام عرض»)، ردیفی با
 * فاصله‌ی ستون‌ها — جای ستون‌های لینک/تصویر مگامنو. خالی؛ راهنمای «+» کانتینر خالی فقط در ویرایشگر است.
 * @param {object} pane  defaultContainer() تازه
 * @param {number} i
 * @returns {object}
 */
export function shapePane(pane, i) {
    pane.nestedItem = { title: 'مورد #' + fa(i + 1), icon: '', url: '', target: '_self', nofollow: false, dropdown: i === 0, cssId: '' };
    pane.structurePickerDismissed = true;
    pane.layout.direction = 'row';
    pane.layout.width = size(100, '%');
    pane.layout.contentWidth = 'boxed';
    pane.layout.gap = { row: 24, col: 24, unit: 'px', linked: true };
    pane.advanced.padding = { top: 24, right: 20, bottom: 24, left: 20, unit: 'px', linked: false };
    pane.children = [];
    return pane;
}

/**
 * کلیدهای جاافتاده‌ی هر مورد (داده‌ی ساخته‌شده با نسخه‌ی قبلی یا تکثیر/چسباندن).
 * @param {object} pane
 */
export function backfillItem(pane) {
    if (!pane || pane.type === 'widget') return;
    pane.nestedItem = pane.nestedItem || {};
    fillDefaults(pane.nestedItem, { title: '', icon: '', url: '', target: '_self', nofollow: false, dropdown: false, cssId: '' });
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}
