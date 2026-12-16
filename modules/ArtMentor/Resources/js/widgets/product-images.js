// ── ویجت «تصاویر محصول» (product-images) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-images.blade.php
// پنل: views/partials/widget-settings/product-images.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        thumbsPosition: 'bottom', // bottom | side | none
        thumbsColumns: 5,
        thumbsColumns_mobile: 4,
        // main = نسبت تصویر اصلی (۲۰۲۶-۱۲-۰۸) + contain ⇒ عکس محصول بریده نمی‌شود
        imageRatio: 'main', // main | 1/1 | 4/5 | 3/4 | 4/3 | auto
        imageFit: 'contain', // cover | contain
        showArrows: true,
        zoom: true,
        lightbox: true,
        showBadge: true,
        pimgStyle: {
            radius: size(8), gap: size(10), thumbRadius: size(6),
            stageBg: '', thumbBorder: '#eaecf0', thumbActive: '#1967d2',
            badgeBg: '#d92d20', badgeColor: '#ffffff',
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
    return placeholder('تصاویر محصول');
}
