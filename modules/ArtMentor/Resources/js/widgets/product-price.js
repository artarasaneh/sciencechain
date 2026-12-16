// ── ویجت «قیمت محصول» (product-price) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-price.blade.php
// پنل: views/partials/widget-settings/product-price.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showCompare: true,
        showDiscount: true,
        layout: 'inline', // inline | stacked
        align: '', // '' | right | center | left | justify — ریسپانسیو (align_tablet/align_mobile)، الگوی ۳.۴
        ppStyle: {
            priceColor: '#101828', priceTypography: typographyDefault(),
            compareColor: '#98a2b3', compareTypography: typographyDefault(),
            badgeBg: '#fdecec', badgeColor: '#d92d20', gap: size(10),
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
    return placeholder('قیمت محصول');
}
