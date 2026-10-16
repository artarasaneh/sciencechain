// «پاورقی ‹ پاورقی (جداکننده)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// موتور انتخاب‌گر/پنل تنظیمات (wireDividerPicker) مشترک با «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)»ست و در
// bootstrap-customizer.js می‌مونه؛ به‌صورت پارامتر میاد. فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-divider.blade.php

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از کاشی «عنوان و راهنمای مسیر (جداکننده)»، قبل از «پاورقی ‹ ابزارک‌ها»)،
 * تا ترتیب کلیدهای *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerFooterDividerGseTargets(GSE_TARGETS) {
    // «پاورقی ‹ جداکننده» — ۱۰۰٪ منطبق با «عنوان و راهنمای مسیر (جداکننده)»، طبق تصریح کاربر.
    GSE_TARGETS['footer-divider-style'] = { label: 'جداکننده', hasHover: false, hasDisplay: true, selector: null, draftKey: 'footer_divider_style' };
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function footerDividerDraft() {
    return {
        footer_divider: window.pbcInitialFooterDivider || 'disabled',
        footer_divider_transform: document.getElementById('pbcFooterDividerTransform').value,
        footer_divider_width: window.pbcInitialFooterDividerWidth || 100,
        footer_divider_height: window.pbcInitialFooterDividerHeight || 100,
        footer_divider_height_tablet: window.pbcInitialFooterDividerHeightTablet ?? '', // '' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
        footer_divider_height_mobile: window.pbcInitialFooterDividerHeightMobile ?? '', // '' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
        footer_divider_color_1: window.pbcInitialFooterDividerColor1 || '',
        footer_divider_color_2: window.pbcInitialFooterDividerColor2 || '',
        footer_divider_color_3: window.pbcInitialFooterDividerColor3 || '',
        footer_divider_gap_enabled: document.getElementById('pbcFooterDividerGapEnabled').classList.contains('is-active'),
        footer_divider_priority_top: document.getElementById('pbcFooterDividerPriorityTop').classList.contains('is-active'),
    };
}

/**
 * انتخاب‌گر ۶۶ کاشی + پنل تنظیمات همون یک جداکننده‌ی انتخاب‌شده — با موتور مشترک wireDividerPicker
 * (idPrefix 'FooterDivider'، draftPrefix 'footer_divider')؛ همون نقطه‌ی قبلی.
 * @param {{wireDividerPicker: Function}} deps
 */
export function initFooterDividerSection({ wireDividerPicker }) {
    wireDividerPicker('FooterDivider', 'footer_divider');
}

/**
 * پیش‌نمایش زنده‌ی جداکننده (با هر click/input/change در صفحه‌ی این بخش) — همون نقطه‌ی قبلی.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initFooterDividerLivePreview({ draft, sendPreview }) {
    function sendFooterDividerPreview() {
        sendPreview('footer_divider', footerDividerPayload(draft));
    }
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="footer-divider"]').addEventListener(ev, () => setTimeout(sendFooterDividerPreview, 150)));
}

/**
 * payload پیام footer_divider — مشترک بین پیش‌نمایش زنده و resend بلوک iframe load.
 * @param {Object} draft
 * @returns {Object}
 */
function footerDividerPayload(draft) {
    return { shape: draft.footer_divider, transform: draft.footer_divider_transform, width: draft.footer_divider_width, height: draft.footer_divider_height, color1: draft.footer_divider_color_1, color2: draft.footer_divider_color_2, color3: draft.footer_divider_color_3, heightTablet: draft.footer_divider_height_tablet, heightMobile: draft.footer_divider_height_mobile, gap: draft.footer_divider_gap_enabled, priorityTop: draft.footer_divider_priority_top };
}

/**
 * resend پیش‌نمایش در بلوک iframe load (RULES.md ۴.۱) — همون نقطه‌ی قبلی.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendFooterDividerPreview(draft, sendPreview) {
    sendPreview('footer_divider', footerDividerPayload(draft));
}
