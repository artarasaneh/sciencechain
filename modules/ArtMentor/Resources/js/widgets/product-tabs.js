// ── ویجت «زبانه‌های محصول» (product-tabs) — قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸ ───────────────────────────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض همین‌جاست. رندرر (سایت + کانواس): views/widgets/product-tabs.blade.php
// پنل: views/partials/widget-settings/product-tabs.blade.php — ابزار مشترک: ./_product.js
import { typographyDefault, size, fillDefaults, placeholder } from './_product.js';

/** @returns {object} */
export function defaultContent() {
    return {
        showDescription: true, descriptionTitle: '',
        showAdditional: true, additionalTitle: '',
        showReviews: true, reviewsTitle: '', reviewsLimit: 10, reviewsCtaText: '',
        // زبانه‌های سراسری کاستومایزر «فروشگاه ‹ تنظیمات برای هر نوشته» (فقط وقتی آن‌جا محتوا دارند)
        showShipping: true, showSizeGuide: true, showFaq: true,
        tabsAlign: '', // '' | right | center | left | justify — ریسپانسیو، الگوی ۳.۴
        mobileLayout: 'accordion', // accordion | tabs — زیر ۷۶۸px (۲۰۲۶-۱۲-۰۸)
        ptStyle: {
            tabColor: '#667085', tabActiveColor: '#101828', indicatorColor: '#1967d2', borderColor: '#eaecf0',
            tabTypography: typographyDefault(), panelColor: '#344054', panelTypography: typographyDefault(),
            panelPadding: size(24), panelPadding_tablet: size(), panelPadding_mobile: size(),
            starColor: '#f5a524',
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
    return placeholder('زبانه‌های محصول');
}
