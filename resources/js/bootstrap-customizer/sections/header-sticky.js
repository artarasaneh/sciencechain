// «سربرگ ‹ سربرگ (چسبان)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-sticky.blade.php

/**
 * پنج کاشی «طرح» این بخش (Capture245) — طبق تصریح دقیق کاربر، فقط «منوها» تب شناور داره.
 * با spread در همون جای قبلی literal اصلی GSE_TARGETS (ترتیب کلیدهای *_style در payload ثابت).
 */
export const HEADER_STICKY_GSE_TARGETS = {
    // «سربرگ (چسبان)» (Capture245) — طبق تصریح دقیق کاربر، فقط «منوها»
    // تب شناور داره.
    // سلکتورها فقط در حالت «چسبیده» (کلاس‌های body bsc-st-stuck*) — آینه‌ی HeaderSticky::gseSelectors()
    // (همون منبع رندر سایت و BSC_GSE_SELECTORS پیش‌نمایش)؛ این‌جا فقط برای ارسال پیش‌نمایش زنده (selector ≠ null).
    'sticky-container':         { label: 'کانتینر',            hasHover: false, hasDisplay: true, selector: 'body.bsc-st-stuck-d .bsc-main-header', draftKey: 'sticky_container_style' },
    'sticky-inner-row':         { label: 'ردیف داخلی',         hasHover: false, hasDisplay: true, selector: 'body.bsc-st-stuck-d .bsc-main-header > nav.navbar > .container, body.bsc-st-stuck-d .bsc-main-header > .bsc-bar-main', draftKey: 'sticky_inner_row_style' },
    'sticky-mobile-container':  { label: 'کانتینر موبایل',      hasHover: false, hasDisplay: true, selector: 'body.bsc-st-stuck-m .bsc-main-header', draftKey: 'sticky_mobile_container_style' },
    'sticky-mobile-inner-row':  { label: 'ردیف داخلی موبایل',   hasHover: false, hasDisplay: true, selector: 'body.bsc-st-stuck-m .bsc-main-header > .d-lg-none.d-flex, body.bsc-st-stuck-m .bsc-main-header > nav.navbar > .container, body.bsc-st-stuck-m .bsc-main-header > .bsc-bar-main', draftKey: 'sticky_mobile_inner_row_style' },
    'sticky-menus':             { label: 'منوها',               hasHover: true,  hasDisplay: true, selector: 'body.bsc-st-stuck .bsc-main-header .navbar-nav .nav-link', draftKey: 'sticky_menus_style' },
};

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerStickyDraft() {
    return {
        sticky_page_type: document.getElementById('pbcStickyPageType').value,
        sticky_page_smart_enabled: document.getElementById('pbcStickyPageSmartEnabled').classList.contains('is-active'),
        sticky_page_mobile_type: document.getElementById('pbcStickyPageMobileType').value,
    };
}

/**
 * پیش‌نمایش زنده‌ی «نوع» و «چسبان هوشمند» (پیام 'sticky_header') — در همون نقطه‌ی قبلی
 * صدا زده می‌شه (کنار پیش‌نمایش «پاورقی ‹ تنظیمات بیشتر»)، تا ترتیب ثبت listenerها ثابت بمونه.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderStickyLivePreview({ draft, sendPreview }) {
    function sendStickyPreview() { resendHeaderStickyPreview(draft, sendPreview); }
    document.getElementById('pbcStickyPageType').addEventListener('change', () => setTimeout(sendStickyPreview, 0));
    document.getElementById('pbcStickyPageSmartEnabled').addEventListener('click', () => setTimeout(sendStickyPreview, 0));
    document.getElementById('pbcStickyPageMobileType').addEventListener('change', () => setTimeout(sendStickyPreview, 0));
}

/**
 * listenerهای draft پنل (نوع / چسبان هوشمند / موبایل چسبان).
 * @param {{draft: Object}} deps
 */
export function initHeaderStickySection({ draft }) {
    document.getElementById('pbcStickyPageType').addEventListener('change', function () {
        draft.sticky_page_type = this.value;
        // «ساخت سربرگ چسبان دلخواه» → برگه‌اش در «الگوی دلخواه» انتخاب می‌شه: راهنما + نمایش فیلدهای اون‌جا
        const custom = this.value === 'custom';
        document.getElementById('pbcStickyPageCustomHint').style.display = custom ? '' : 'none';
        document.getElementById('pbcHeaderStickyFields').style.display = (custom || draft.header_sticky_enabled) ? '' : 'none';
    });
    document.getElementById('pbcStickyPageSmartEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.sticky_page_smart_enabled = active;
    });
    document.getElementById('pbcStickyPageMobileType').addEventListener('change', function () {
        draft.sticky_page_mobile_type = this.value;
    });
}

/**
 * پیام پیش‌نمایش زنده‌ی 'sticky_header' از روی draft — هم برای تغییر فیلدها، هم در بلوک
 * iframe load (bootstrap-customizer.js) تا با ناوبری داخل آیفریم گم نشه (قانون ۴.۱).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderStickyPreview(draft, sendPreview) {
    sendPreview('sticky_header', { type: draft.sticky_page_type, smart: draft.sticky_page_smart_enabled, mobile: draft.sticky_page_mobile_type });
}
