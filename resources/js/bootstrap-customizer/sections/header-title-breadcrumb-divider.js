// «سربرگ ‹ عنوان و راهنمای مسیر (جداکننده)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// موتور انتخاب‌گر/پنل تنظیمات (wireDividerPicker) مشترک با «پاورقی ‹ جداکننده»ست و در bootstrap-customizer.js می‌مونه؛
// به‌صورت پارامتر میاد. فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-title-breadcrumb-divider.blade.php

/**
 * GSE_TARGETS این بخش — همون نقطه‌ی قبلی (بعد از «عنوان و راهنمای مسیر»، قبل از «پاورقی ‹ جداکننده»)، تا ترتیب
 * کلیدهای *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerHeaderTitleDividerGseTargets(GSE_TARGETS) {
    // «عنوان و راهنمای مسیر (جداکننده)» ‹ پنل تنظیمات همون یک جداکننده‌ی
    // انتخاب‌شده (Capture104) — دکمه‌ی «جداکننده» پایین پنل، بدون هاور.
    GSE_TARGETS['title-breadcrumb-divider-style'] = { label: 'جداکننده', hasHover: false, hasDisplay: true, selector: null, draftKey: 'title_breadcrumb_divider_style' };
}

/**
 * کلیدهای draft این بخش — با spread در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerTitleDividerDraft() {
    return {
        title_breadcrumb_divider: window.pbcInitialTitleDivider || 'disabled',
        title_breadcrumb_divider_transform: document.getElementById('pbcTitleDividerTransform').value,
        title_breadcrumb_divider_width: window.pbcInitialTitleDividerWidth || 100,
        title_breadcrumb_divider_height: window.pbcInitialTitleDividerHeight || 100,
        title_breadcrumb_divider_height_tablet: window.pbcInitialTitleDividerHeightTablet ?? '', // '' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
        title_breadcrumb_divider_height_mobile: window.pbcInitialTitleDividerHeightMobile ?? '', // '' = «خودکار» (ارث از اندازه‌ی بزرگ‌تر)
        title_breadcrumb_divider_color_1: window.pbcInitialTitleDividerColor1 || '',
        title_breadcrumb_divider_color_2: window.pbcInitialTitleDividerColor2 || '',
        title_breadcrumb_divider_color_3: window.pbcInitialTitleDividerColor3 || '',
        title_breadcrumb_divider_gap_enabled: document.getElementById('pbcTitleDividerGapEnabled').classList.contains('is-active'),
        title_breadcrumb_divider_priority_top: document.getElementById('pbcTitleDividerPriorityTop').classList.contains('is-active'),
    };
}

/**
 * انتخاب‌گر ۶۶ کاشی + پنل تنظیمات همون یک جداکننده‌ی انتخاب‌شده (Capture104) — با موتور مشترک wireDividerPicker
 * (idPrefix 'TitleDivider'، draftPrefix 'title_breadcrumb_divider')؛ همون نقطه‌ی قبلی.
 * @param {{wireDividerPicker: Function}} deps
 */
export function initHeaderTitleDividerSection({ wireDividerPicker }) {
    wireDividerPicker('TitleDivider', 'title_breadcrumb_divider');
}

/**
 * پیش‌نمایش زنده‌ی جداکننده (با هر click/input/change در صفحه‌ی این بخش) — همون نقطه‌ی قبلی.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderTitleDividerLivePreview({ draft, sendPreview }) {
    function sendTitleDividerPreview() {
        sendPreview('title_divider', titleDividerPayload(draft));
    }
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="header-title-breadcrumb-divider"]').addEventListener(ev, () => setTimeout(sendTitleDividerPreview, 150));
    });
}

/**
 * payload پیام title_divider (مشترک بین پیش‌نمایش زنده و resend).
 * @param {Object} draft
 * @returns {Object}
 */
function titleDividerPayload(draft) {
    return { shape: draft.title_breadcrumb_divider, transform: draft.title_breadcrumb_divider_transform, width: draft.title_breadcrumb_divider_width, height: draft.title_breadcrumb_divider_height, color1: draft.title_breadcrumb_divider_color_1, color2: draft.title_breadcrumb_divider_color_2, color3: draft.title_breadcrumb_divider_color_3, heightTablet: draft.title_breadcrumb_divider_height_tablet, heightMobile: draft.title_breadcrumb_divider_height_mobile, gap: draft.title_breadcrumb_divider_gap_enabled, priorityTop: draft.title_breadcrumb_divider_priority_top };
}

/**
 * resend پیش‌نمایش جداکننده در بلوک iframe load (RULES.md ۴.۱) — وگرنه با ناوبری داخل آیفریم به حالت منتشرشده برمی‌گرده.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderTitleDividerPreview(draft, sendPreview) {
    sendPreview('title_divider', titleDividerPayload(draft));
}
