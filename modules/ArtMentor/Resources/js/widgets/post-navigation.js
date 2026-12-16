// ── ویجت «ناوبری نوشته» (post-navigation) — گام ۴ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹ ─────────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس نسخه‌ی ۲): views/widgets/post-navigation.blade.php
// منطق قبلی/بعدی: Support/PostNavigation.php — پنل: partials/widget-settings/post-navigation.blade.php
import { typographyDefault, size, fillDefaults } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showLabel: true, prevLabel: 'قبلی', nextLabel: 'بعد', // پیش‌فرض‌های المنتور فارسی
        // قبلی سمت راست است (راست‌به‌چپ) ⇒ پیکانش به راست؛ خالی = بدون پیکان آن سمت
        showArrow: true, prevIcon: 'fa-solid fa-angle-right', nextIcon: 'fa-solid fa-angle-left',
        showTitle: true,
        showBorders: true,
        sameTerm: '', // '' | category | tag — «در همان طبقه‌بندی»
        pnStyle: {
            labelColor: '', labelColorHover: '', labelTypography: typographyDefault(),
            titleColor: '', titleColorHover: '', titleTypography: typographyDefault(),
            arrowColor: '', arrowColorHover: '', arrowSize: size(''), arrowGap: size(''),
            borderColor: '', borderWidth: size(''), borderSpacing: size(''),
        },
    };
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/** کانواس قدیمی (?canvas=v1): بدون داده‌ی نوشته ⇒ جای‌نگه‌دار صادق. */
export function renderHTML() {
    return '<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">ناوبری نوشته — با نوشته‌ی قبلی/بعدی واقعی در کانواس جدید و سایت نمایش داده می‌شود.</div>';
}
