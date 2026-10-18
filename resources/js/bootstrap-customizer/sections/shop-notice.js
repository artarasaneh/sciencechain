// «فروشگاه ‹ اطلاعیه فروشگاه» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل: کلیدهای
// draft، رفتار پنل (متن اعلان + toggle فعال‌سازی) و ارسال دوباره‌ی پیش‌نمایش بعد از لود
// آیفریم. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-notice.blade.php
//
// این بخش هیچ GSE_TARGETS ندارد (برخلاف سیبلینگ‌های فروشگاه) — یک بنر سراسری ساده است.

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopNoticeDraft() {
    return {
        shop_notice_enabled: document.getElementById('pbcShopNoticeEnabled').classList.contains('is-active'),
        shop_notice_text: document.getElementById('pbcShopNoticeText').value,
    };
}

/** پیش‌نمایش زنده‌ی «فروشگاه ‹ اطلاعیه فروشگاه» — نوار اعلان سراسری. */
function sendShopNoticePreview(draft, sendPreview) {
    sendPreview('shop_notice', { enabled: draft.shop_notice_enabled, text: draft.shop_notice_text });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wirePillToggle: Function}} deps
 */
export function initShopNoticeSection({ draft, sendPreview, wirePillToggle }) {
    const sendShopNoticePreviewNow = () => sendShopNoticePreview(draft, sendPreview);

    document.getElementById('pbcShopNoticeText').addEventListener('input', function () {
        draft.shop_notice_text = this.value;
    });
    wirePillToggle('pbcShopNoticeEnabled', 'shop_notice_enabled');
    document.getElementById('pbcShopNoticeText').addEventListener('input', () => setTimeout(sendShopNoticePreviewNow, 0));
    document.getElementById('pbcShopNoticeEnabled').addEventListener('click', () => setTimeout(sendShopNoticePreviewNow, 0));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendShopNoticePreview(draft, sendPreview) {
    sendShopNoticePreview(draft, sendPreview);
}
