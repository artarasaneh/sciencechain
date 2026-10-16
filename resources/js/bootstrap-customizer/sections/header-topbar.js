// «سربرگ ‹ سربرگ (نوار بالا)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// این بخش «نمونه‌ی اصلی 'topbar'» از موتور مشترک نوارهاست: سازنده‌ی ناحیه‌ها
// (createElementZoneRepeater)، فیلدهای ۲۰ نوع المان و GSE_TARGETS['topbar-*'] (الگوی
// کلون بقیه‌ی نوارها) همه مشترک‌ان و در bootstrap-customizer.js می‌مونن. کلیدهای draft
// (header_topbar_*) رو خودِ سازنده‌ی ناحیه موقع ساخت ست می‌کنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-topbar.blade.php

/**
 * سه ناحیه‌ی چپ/وسط/راست «نوار بالا» (zonePrefix 'topbar') — از همون نقطه‌ی قبلی
 * bootstrap-customizer.js صدا زده می‌شه (قبل از نوارهای اصلی/پائین؛ ترتیب ساخت ثابت).
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initHeaderTopbarSection({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcTopbarLeftList', 'pbcTopbarLeftAddBtn', window.pbcInitialHeaderTopbarLeft, 'افزودن المان به سمت چپ', 'header_topbar_left', 'topbar_left', 'topbar');
    createElementZoneRepeater('pbcTopbarCenterList', 'pbcTopbarCenterAddBtn', window.pbcInitialHeaderTopbarCenter, 'افزودن المان به ناحیه وسط', 'header_topbar_center', 'topbar_center', 'topbar');
    createElementZoneRepeater('pbcTopbarRightList', 'pbcTopbarRightAddBtn', window.pbcInitialHeaderTopbarRight, 'افزودن المان به سمت راست', 'header_topbar_right', 'topbar_right', 'topbar');
}

/**
 * پیش‌نمایش زنده‌ی سه ناحیه بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از داخل بلوک
 * iframe.addEventListener('load', ...) صدا زده می‌شه، همون نقطه و ترتیب قبلی.
 */
export function resendHeaderTopbarPreview(draft, sendPreview) {
    sendPreview('topbar_left', draft.header_topbar_left);
    sendPreview('topbar_center', draft.header_topbar_center);
    sendPreview('topbar_right', draft.header_topbar_right);
}
