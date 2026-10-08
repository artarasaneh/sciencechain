// «پاورقی ‹ پاورقی (نوار بالا)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// این بخش «نمونه‌ی 'foottop'» از موتور مشترک نوارهاست: سازنده‌ی ناحیه‌ها
// (createElementZoneRepeater)، فیلدهای ۲۰ نوع المان، کلون خودکار GSE_TARGETS
// 'topbar-*' → 'foottop-*' و حلقه‌ی resend بلوک iframe load همه مشترک‌ان و در
// bootstrap-customizer.js می‌مونن. کلیدهای draft (footer_top_*) رو خودِ سازنده‌ی
// ناحیه موقع ساخت ست می‌کنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-top.blade.php

/**
 * سه ناحیه‌ی چپ/وسط/راست «پاورقی (نوار بالا)» — طبق تصریح دقیق کاربر ۱۰۰٪ منطبق با
 * «سربرگ (نوار بالا)»، عیناً همون الگوی main/bottombar، با zonePrefix مستقل 'foottop'.
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initFooterTopSection({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcFooterTopLeftList', 'pbcFooterTopLeftAddBtn', window.pbcInitialFooterTopLeft, 'افزودن المان به سمت چپ', 'footer_top_left', 'foottop_left', 'foottop');
    createElementZoneRepeater('pbcFooterTopCenterList', 'pbcFooterTopCenterAddBtn', window.pbcInitialFooterTopCenter, 'افزودن المان به ناحیه وسط', 'footer_top_center', 'foottop_center', 'foottop');
    createElementZoneRepeater('pbcFooterTopRightList', 'pbcFooterTopRightAddBtn', window.pbcInitialFooterTopRight, 'افزودن المان به سمت راست', 'footer_top_right', 'foottop_right', 'foottop');
}
