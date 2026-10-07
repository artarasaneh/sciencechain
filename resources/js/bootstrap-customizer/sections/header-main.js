// «سربرگ ‹ سربرگ (اصلی)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// این بخش «نمونه‌ی 'main'» از موتور مشترک نوارهاست: سازنده‌ی ناحیه‌ها
// (createElementZoneRepeater)، فیلدهای ۲۰ نوع المان و کلون خودکار GSE_TARGETS
// 'topbar-*' → 'main-*' همه مشترک‌ان و در bootstrap-customizer.js می‌مونن. کلیدهای
// draft (header_main_*) رو خودِ سازنده‌ی ناحیه موقع ساخت ست می‌کنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-main.blade.php

/**
 * سه ناحیه‌ی چپ/وسط/راست «سربرگ (اصلی)» — طبق درخواست صریح کاربر («کلیه
 * آیتم‌های سربرگ (نوار بالا) ... را به سربرگ اصلی و سربرگ نوار پائین کپی کن ...
 * محتویات داخلی ۱۰۰٪ شبیه به هم است»)، عیناً همون سه ناحیه‌ی «نوار بالا»، همون ۲۰
 * نوع المان، فقط با Setting/GSE-key مستقل (zonePrefix 'main').
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initHeaderMainSection({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcHeaderMainLeftList', 'pbcHeaderMainLeftAddBtn', window.pbcInitialHeaderMainLeft, 'افزودن المان به سمت چپ', 'header_main_left', 'main_left', 'main');
    createElementZoneRepeater('pbcHeaderMainCenterList', 'pbcHeaderMainCenterAddBtn', window.pbcInitialHeaderMainCenter, 'افزودن المان به ناحیه وسط', 'header_main_center', 'main_center', 'main');
    createElementZoneRepeater('pbcHeaderMainRightList', 'pbcHeaderMainRightAddBtn', window.pbcInitialHeaderMainRight, 'افزودن المان به سمت راست', 'header_main_right', 'main_right', 'main');
}
