// ── ویجت «امتیاز محصول» (product-rating) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-rating.blade.php
// پنل: views/partials/widget-settings/product-rating.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showCount: true,
        countLabel: 'دیدگاه',
        linkToReviews: true,
        hideEmpty: false,
        align: '', // '' | right | center | left | justify — ریسپانسیو، الگوی ۳.۴
        prStyle: {
            starColor: '#f5a524', emptyColor: '#d9dde3',
            starSize: size(16), starSize_tablet: size(), starSize_mobile: size(), starGap: size(2),
            textColor: '#667085', textTypography: typographyDefault(),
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
    return placeholder('امتیاز محصول');
}
