// ── ویجت «موجودی محصول» (product-stock) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-stock.blade.php
// پنل: views/partials/widget-settings/product-stock.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        inText: 'موجود در انبار',
        lowText: 'تنها {n} عدد در انبار باقی مانده',
        outText: 'ناموجود',
        lowThreshold: 5,
        showQuantity: true,
        showIcon: true,
        psStyle: { inColor: '#067647', lowColor: '#b54708', outColor: '#b42318', typography: typographyDefault() },
    };
}

/** @param {object} content */
export function backfillContent(content) {
    fillDefaults(content, defaultContent());
}

/** کانواس قدیمی (بدون داده‌ی محصول). @param {object} widget */
// eslint-disable-next-line no-unused-vars
export function renderHTML(widget) {
    return placeholder('موجودی محصول');
}
