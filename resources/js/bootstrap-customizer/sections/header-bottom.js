// «سربرگ ‹ سربرگ (نوار پائین)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// این بخش «نمونه‌ی 'bottombar'» از موتور مشترک نوارهاست: سازنده‌ی ناحیه‌ها
// (createElementZoneRepeater)، فیلدهای ۲۰ نوع المان، کلون خودکار GSE_TARGETS
// 'topbar-*' → 'bottombar-*' و حلقه‌ی resend بلوک iframe load همه مشترک‌ان و در
// bootstrap-customizer.js می‌مونن. کلیدهای draft (header_bottom_*) رو خودِ سازنده‌ی
// ناحیه موقع ساخت ست می‌کنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-bottom.blade.php

/**
 * سه ناحیه‌ی چپ/وسط/راست «سربرگ (نوار پائین)» — طبق درخواست صریح کاربر («کلیه
 * آیتم‌های سربرگ (نوار بالا) ... را به سربرگ اصلی و سربرگ نوار پائین کپی کن ...
 * محتویات داخلی ۱۰۰٪ شبیه به هم است»)، عیناً همون سه ناحیه‌ی «نوار بالا»، همون ۲۰
 * نوع المان، فقط با Setting/GSE-key مستقل (zonePrefix 'bottombar').
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initHeaderBottomSection({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcHeaderBottomLeftList', 'pbcHeaderBottomLeftAddBtn', window.pbcInitialHeaderBottomLeft, 'افزودن المان به سمت چپ', 'header_bottom_left', 'bottombar_left', 'bottombar');
    createElementZoneRepeater('pbcHeaderBottomCenterList', 'pbcHeaderBottomCenterAddBtn', window.pbcInitialHeaderBottomCenter, 'افزودن المان به ناحیه وسط', 'header_bottom_center', 'bottombar_center', 'bottombar');
    createElementZoneRepeater('pbcHeaderBottomRightList', 'pbcHeaderBottomRightAddBtn', window.pbcInitialHeaderBottomRight, 'افزودن المان به سمت راست', 'header_bottom_right', 'bottombar_right', 'bottombar');
}
