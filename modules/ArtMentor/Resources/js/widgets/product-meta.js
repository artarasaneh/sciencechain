// ── ویجت «متای محصول» (product-meta) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-meta.blade.php
// پنل: views/partials/widget-settings/product-meta.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showSku: true, skuLabel: 'شناسه‌ی کالا',
        showCategories: true, categoriesLabel: 'دسته',
        showTags: true, tagsLabel: 'برچسب',
        showBrand: true, brandLabel: 'برند',
        layout: 'stacked', // stacked | inline
        pmStyle: {
            labelColor: '#667085', valueColor: '#101828', linkColor: '#1967d2', dividerColor: '#eaecf0',
            gap: size(8), typography: typographyDefault(),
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
    return placeholder('متای محصول');
}
