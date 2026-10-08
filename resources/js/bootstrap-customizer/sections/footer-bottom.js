// «پاورقی ‹ پاورقی (نوار پائین)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// این بخش «نمونه‌ی 'footbtm'» از موتور مشترک نوارهاست: سازنده‌ی ناحیه‌ها
// (createElementZoneRepeater)، فیلدهای ۲۰ نوع المان، کلون خودکار GSE_TARGETS
// 'topbar-*' → 'footbtm-*' و حلقه‌ی resend بلوک iframe load همه مشترک‌ان و در
// bootstrap-customizer.js می‌مونن. کلیدهای draft (footer_bottom_*) رو خودِ سازنده‌ی
// ناحیه موقع ساخت ست می‌کنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-bottom.blade.php

/**
 * سه ناحیه‌ی چپ/وسط/راست «پاورقی (نوار پائین)» — طبق تصریح دقیق کاربر ۱۰۰٪ منطبق با
 * «سربرگ (نوار بالا)»، عیناً همون الگوی main/bottombar/foottop، با zonePrefix مستقل 'footbtm'.
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initFooterBottomSection({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcFooterBottomLeftList', 'pbcFooterBottomLeftAddBtn', window.pbcInitialFooterBottomLeft, 'افزودن المان به سمت چپ', 'footer_bottom_left', 'footbtm_left', 'footbtm');
    createElementZoneRepeater('pbcFooterBottomCenterList', 'pbcFooterBottomCenterAddBtn', window.pbcInitialFooterBottomCenter, 'افزودن المان به ناحیه وسط', 'footer_bottom_center', 'footbtm_center', 'footbtm');
    createElementZoneRepeater('pbcFooterBottomRightList', 'pbcFooterBottomRightAddBtn', window.pbcInitialFooterBottomRight, 'افزودن المان به سمت راست', 'footer_bottom_right', 'footbtm_right', 'footbtm');
}
