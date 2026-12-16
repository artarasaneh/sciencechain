// ── ویجت «اطلاعات تکمیلی» (product-attributes) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-attributes.blade.php
// پنل: views/partials/widget-settings/product-attributes.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showWeight: true,
        showDimensions: true,
        striped: true,
        paStyle: {
            labelColor: '#667085', valueColor: '#101828', borderColor: '#eaecf0', stripeBg: '#f9fafb',
            cellPadding: size(), labelTypography: typographyDefault(), valueTypography: typographyDefault(),
        },
    };
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/** کانواس قدیمی (بدون داده‌ی محصول). @param {object} widget */
// eslint-disable-next-line no-unused-vars
export function renderHTML(widget) {
    return placeholder('اطلاعات تکمیلی');
}
