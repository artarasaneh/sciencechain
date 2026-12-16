// ── ویجت‌های تودرتو: «زبانه‌ها» (tabs)، «آکاردئون» (accordion) و «کاروسل» (nested-carousel) — ۲۰۲۶-۱۲-۰۸ ──
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض و عملیات آیتم‌ها اینجاست، نه در pagebuilder.js.
// شکل داده: ویجت با `children` = کانتینرهای «پنل» (هر تب/آیتم/اسلاید یکی)؛ عنوان و آیکون آیتم روی خودِ پنل در
// `nestedItem` است ⇒ حذف/تکثیر/جابه‌جایی پنل با ابزارهای عمومی درخت عنوان را جدا نمی‌کند.
// رندر (سایت + کانواس نسخه‌ی ۲): views/widgets/{tabs,accordion,nested-carousel}.blade.php — پیش‌فرض‌های اینجا
// باید همان fallbackهای آن فایل‌ها باشند. سمت PHP: Modules\ArtMentor\Support\NestedWidgets.

import * as PopupWidget from './popup.js';
import * as OffCanvasWidget from './off-canvas.js';
import * as MegaMenuWidget from './mega-menu.js';

/**
 * نوع‌هایی که پنل‌هایشان کانتینر است (همان NestedWidgets::TYPES). «پاپ‌آپ» (۲۰۲۶-۱۲-۰۹، js/widgets/popup.js) هم همین
 * مدل را دارد با دقیقاً یک پنل (محتوای پاپ‌آپ) و بدون فهرست آیتم؛ «پنل کناری» (off-canvas، ۲۰۲۶-۱۲-۰۹،
 * js/widgets/off-canvas.js) هم. «منو» (mega-menu، ۲۰۲۶-۱۲-۰۹، js/widgets/mega-menu.js): هر «مورد» یک پنل = محتوای کشویی‌اش.
 */
export const TYPES = ['tabs', 'accordion', 'nested-carousel', 'popup', 'off-canvas', 'mega-menu'];

/** ویجت‌های تک‌پنلیِ روی صفحه (پاپ‌آپ، پنل کناری): یک کانتینر محتوا، بی‌فهرست آیتم، حذف پنل = حذف ویجت. */
export const SINGLE_PANE = ['popup', 'off-canvas'];

/**
 * برچسب آیتم در پنل تنظیمات و نام پیش‌فرض آیتم تازه. نام‌ها = ترجمه‌ی رسمی فارسی المنتور (translate.wordpress.org،
 * fa، خوانده‌شده ۲۰۲۶-۱۲-۰۹): Tabs ⇒ «زبانه‌ها»، Tab #%d ⇒ «زبانه #%d»، Add Tab ⇒ «افزودن زبانه»، Slide ⇒ «اسلاید».
 */
export const ITEM_NOUN = { tabs: 'زبانه', accordion: 'آیتم', 'nested-carousel': 'اسلاید', popup: 'پاپ‌آپ', 'off-canvas': 'پنل کناری', 'mega-menu': 'مورد' };

const FA = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
const fa = (n) => String(n).replace(/[0-9]/g, (d) => FA[+d]);

/**
 * @param {object} node
 * @returns {boolean}
 */
export function isNested(node) {
    return !!node && node.type === 'widget' && TYPES.includes(node.widget);
}

const size = (value, unit = 'px') => ({ value, unit });
const box = (top, right, bottom, left, unit = 'px', linked = false) => ({ top, right, bottom, left, unit, linked });

function typography(over = {}) {
    return {
        _open: false,
        fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
        fontSize: size(''), lineHeight: size(''), letterSpacing: size(''), wordSpacing: size(''),
        ...over,
    };
}

/**
 * دیتای پیش‌فرض محتوای یک ویجت تودرتوی تازه.
 * @param {string} type
 * @returns {object}
 */
export function defaultContent(type) {
    if (type === 'popup') return PopupWidget.defaultContent();
    if (type === 'off-canvas') return OffCanvasWidget.defaultContent();
    if (type === 'mega-menu') return MegaMenuWidget.defaultContent();
    if (type === 'tabs') {
        return {
            activeTab: 0,
            position: 'top',          // top | bottom | start | end
            justify: 'start',         // start | center | end | stretch
            titleAlign: 'center',     // start | center | end
            navWidth: size(25, '%'),  // فقط تب‌های عمودی
            scroll: false,            // پیمایش افقی نوار به‌جای شکستن خط
            breakpoint: 'mobile',     // زیر این عرض تب‌ها آکاردئونی می‌شوند: none | mobile | tablet
            iconPosition: 'start',    // start | end | top
            tabsStyle: {
                gap: size(4), distance: size(''),
                titlePadding: box(8, 16, 8, 16), titleRadius: box(8, 8, 0, 0),
                titleBorderWidth: size(''), titleBorderColor: '', titleBorderColorHover: '', titleBorderColorActive: '',
                titleTypography: typography({ fontSize: size(13) }),
                titleBg: '#f1f5f9', titleColor: '#374151',
                titleBgHover: '', titleColorHover: '',
                titleBgActive: '#1967d2', titleColorActive: '#ffffff',
                iconSize: size(14), iconGap: size(8), iconColor: '', iconColorHover: '', iconColorActive: '',
                contentBg: '#ffffff', contentBorderWidth: size(1), contentBorderColor: '',
                contentRadius: box(8, 0, 8, 8), contentPadding: box(14, 14, 14, 14, 'px', true),
            },
        };
    }
    if (type === 'accordion') {
        return {
            defaultState: 'first',    // first | collapsed
            maxExpanded: 'one',       // one | multiple
            duration: 400,
            titleTag: 'div',
            iconClosed: 'fa-solid fa-plus',
            iconOpen: 'fa-solid fa-minus',
            iconPosition: 'end',      // start | end
            faqSchema: false,
            accStyle: {
                itemGap: size(0),
                borderWidth: size(1), borderColor: '#e5e7eb', borderColorActive: '',
                radius: box(8, 8, 8, 8, 'px', true),
                headerPadding: box(12, 16, 12, 16),
                headerBg: '#f8fafc', headerColor: '#1e293b',
                headerBgHover: '', headerColorHover: '',
                headerBgActive: '', headerColorActive: '',
                titleTypography: typography({ fontSize: size(14), fontWeight: 600 }),
                iconSize: size(12), iconGap: size(10), iconColor: '#6b7280', iconColorActive: '',
                contentBg: '#ffffff', contentPadding: box(12, 16, 12, 16), distance: size(''),
            },
        };
    }
    return {
        slidesPerView: 3, slidesPerView_tablet: 2, slidesPerView_mobile: 1,
        slidesToScroll: 1,
        equalHeight: true,
        arrows: true,
        pagination: 'dots',           // dots | fraction | progress | none
        autoplay: true,
        autoplaySpeed: 5000,
        pauseOnHover: true,
        pauseOnInteraction: true,
        infinite: true,
        speed: 500,
        ariaLabel: '',
        carStyle: {
            gap: size(20),
            arrowPosition: 'inside',  // inside | outside
            arrowSize: size(40), arrowIconSize: size(16),
            arrowColor: '#1e293b', arrowColorHover: '', arrowBg: '#ffffff', arrowBgHover: '',
            arrowBorderWidth: size(1), arrowBorderColor: '#e5e7eb', arrowRadius: size(50, '%'), arrowOffset: size(8),
            paginationSpacing: size(16), dotSize: size(8), dotGap: size(8),
            dotColor: '#cbd5e1', dotColorActive: '#1967d2', fractionColor: '#475569', progressTrack: '#e2e8f0',
        },
    };
}

/**
 * یک کانتینر پنل تازه (هم‌شکل NestedWidgets::pane در PHP، روی کانتینر کامل ویرایشگر) — همیشه خالی.
 * محتوای نمونه (متن «محتوای این تب…»/عنوان «اسلاید ۱») عمداً گذاشته نمی‌شود (گزارش کاربر ۲۰۲۶-۱۲-۰۸: متن
 * پیش‌فرض یک ویجت واقعی بود که باید دستی پاک می‌شد)؛ پنل خالی در کانواس همان راهنمای «+» کانتینر خالی را
 * دارد (canvas-frame.js ‹ markEmpties، فقط در ویرایشگر) و روی سایت یک جعبه‌ی خالی است — مثل المنتور.
 * @param {string} type
 * @param {number} i              اندیس (برای عنوان «زبانه ۲» و …)
 * @param {() => object} mkContainer  defaultContainer() ویرایشگر
 * @returns {object}
 */
export function makePane(type, i, mkContainer) {
    if (type === 'popup') return PopupWidget.shapePane(mkContainer());
    if (type === 'off-canvas') return OffCanvasWidget.shapePane(mkContainer());
    if (type === 'mega-menu') return MegaMenuWidget.shapePane(mkContainer(), i);
    const pane = mkContainer();
    pane.nestedItem = { title: ITEM_NOUN[type] + ' ' + fa(i + 1), icon: '' };
    pane.structurePickerDismissed = true;
    pane.layout.direction = 'column';
    pane.layout.width = size(100, '%');
    pane.layout.contentWidth = 'full';
    pane.children = [];
    if (type === 'nested-carousel') {
        // اسلاید: کادر روشن با محتوای وسط‌چین — آماده برای کشیدن هر المانی داخلش
        pane.layout.justify = 'center';
        pane.layout.align = 'center';
        pane.layout.minHeight = size(220);
        pane.style.background.color = '#f1f5f9';
        pane.advanced.padding = box(20, 20, 20, 20, 'px', true);
        return pane;
    }
    // تب/آکاردئون: فاصله‌ی داخلی را جعبه‌ی محتوای خودِ ویجت دارد
    pane.advanced.padding = box(0, 0, 0, 0, 'px', true);
    return pane;
}

/**
 * پنل‌های پیش‌فرض ویجت تازه: ۳ تب، ۳ آیتم، ۳ اسلاید (خالی).
 * @param {string} type
 * @param {() => object} mkContainer
 * @returns {object[]}
 */
export function defaultPanes(type, mkContainer) {
    if (SINGLE_PANE.includes(type)) return [makePane(type, 0, mkContainer)];
    return [0, 1, 2].map((i) => makePane(type, i, mkContainer));
}

/**
 * پر کردن کلیدهای جاافتاده (کلید به کلید، مقدار موجود هرگز عوض نمی‌شود).
 * @param {object} target
 * @param {object} defaults
 */
function fillMissing(target, defaults) {
    Object.keys(defaults).forEach((k) => {
        const d = defaults[k];
        if (target[k] === undefined) {
            target[k] = JSON.parse(JSON.stringify(d));
        } else if (d && typeof d === 'object' && !Array.isArray(d) && target[k] && typeof target[k] === 'object' && !Array.isArray(target[k])) {
            fillMissing(target[k], d);
        }
    });
}

/**
 * داده‌ی قدیمی/ناقص (تبدیل‌شده در PHP یا ذخیره‌شده با نسخه‌ی قبلی): محتوا و شکل کامل هر پنل.
 * @param {object} widget
 * @param {() => object} mkContainer
 */
export function backfill(widget, mkContainer) {
    if (!isNested(widget)) return;
    widget.content = widget.content || {};
    fillMissing(widget.content, defaultContent(widget.widget));
    if (!Array.isArray(widget.children)) widget.children = [];
    // پاپ‌آپ و پنل کناری همیشه دقیقاً یک کانتینر محتوا دارند
    if (SINGLE_PANE.includes(widget.widget) && !widget.children.some((p) => p && p.type !== 'widget')) widget.children.push(makePane(widget.widget, 0, mkContainer));
    widget.children.forEach((pane) => backfillPane(pane, mkContainer));
    backfillMegaMenu(widget);
}

/**
 * @param {object} pane
 * @param {() => object} mkContainer
 */
export function backfillPane(pane, mkContainer) {
    if (!pane || pane.type === 'widget') return;
    const base = mkContainer();
    delete base.id;
    delete base.children;
    fillMissing(pane, base);
    pane.nestedItem = pane.nestedItem || { title: '', icon: '' };
    pane.nestedItem.title ??= '';
    pane.nestedItem.icon ??= '';
    if (!Array.isArray(pane.children)) pane.children = [];
}

/**
 * پر کردن کلیدهای جاافتاده‌ی آیتم‌های «منو» (پیوند/محتوای کشویی/شناسه‌ی CSS) — جدا از backfillPane تا کانتینرهای
 * زبانه/آکاردئون کلید اضافه نگیرند.
 * @param {object} widget
 */
export function backfillMegaMenu(widget) {
    if (!widget || widget.widget !== 'mega-menu') return;
    (widget.children || []).forEach((pane) => MegaMenuWidget.backfillItem(pane));
}
