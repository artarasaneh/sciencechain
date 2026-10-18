// «فروشگاه ‹ تسویه حساب» (بوت‌استرپ کاستومایزر) — کل JS این بخش (۸ فیلد خودش) در یک فایل:
// کلیدهای draft، رفتار پنل، و تابع پیش‌نمایش shop_checkout. bootstrap-customizer.js فقط
// import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-checkout.blade.php
//
// ⚠️ این زیربخش هیچ GSE_TARGETS ندارد (فقط دراپ‌داون/چک‌باکس/select/textarea ساده).
// ⚠️ sendShopCheckoutPreview مشترک چندبخشی است (نه حدس — رفتار قبلی حفظ‌شده): ۴ کلید از
// payload آن (steps/trCheckout/cartRelated/orderNumber) از draft.shop_archive_* («فروشگاه ‹
// تنظیمات بایگانی») می‌آیند، نه این صفحه — sections/shop-archive-settings.js همین تابع را
// به‌عنوان وابستگی پارامتری می‌گیرد و صدا می‌زند (عیناً الگوی sendShopArchivePreview برای
// shop-single-settings.js/shop-catalog.js).
// ⚠️ pbcPageSlugMap/pbcResolvePageUrl فقط برای resolve کردن دو <select> صفحه («سیاست حفظ
// حریم خصوصی»/«شرایط و ضوابط») به href واقعی استفاده می‌شن؛ از window.pbcHeaderPatternPages/
// pbcHeaderPatternPlainPages (مشترک با چند فیلد دیگه‌ی پروژه، دست‌نخورده) ساخته می‌شن.

let pbcPageSlugMap = {};

function pbcResolvePageUrl(ref) {
    const m = /^page:(\d+)$/.exec(ref || '');
    if (!m) return null;
    const slug = pbcPageSlugMap[m[1]];
    return slug ? '/' + slug : null;
}

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopCheckoutDraft() {
    return {
        shop_checkout_field_company: window.pbcInitialShopCheckoutCompany || 'optional',
        shop_checkout_field_address2: window.pbcInitialShopCheckoutAddress2 || 'optional',
        shop_checkout_field_phone: window.pbcInitialShopCheckoutPhone || 'required',
        shop_checkout_highlight_required: document.getElementById('pbcShopCheckoutHighlightRequired').checked,
        shop_checkout_privacy_page: window.pbcInitialShopCheckoutPrivacyPage || 'default',
        shop_checkout_terms_page: window.pbcInitialShopCheckoutTermsPage || 'default',
        shop_checkout_privacy_text: document.getElementById('pbcShopCheckoutPrivacyText').value,
        shop_checkout_terms_text: document.getElementById('pbcShopCheckoutTermsText').value,
    };
}

/** پیش‌نمایش زنده‌ی مشترک shop_checkout — مراحل/تلفن/فیلدهای اجباری/قوانین/برچسب دکمه/محصولات مرتبط سبد. */
function sendShopCheckoutPreview(draft, sendPreview) {
    sendPreview('shop_checkout', {
        steps: draft.shop_archive_checkout_steps,
        phone: draft.shop_checkout_field_phone,
        company: draft.shop_checkout_field_company,
        address2: draft.shop_checkout_field_address2,
        highlight: draft.shop_checkout_highlight_required,
        termsText: draft.shop_checkout_terms_text,
        termsUrl: pbcResolvePageUrl(draft.shop_checkout_terms_page),
        privacyText: draft.shop_checkout_privacy_text,
        privacyUrl: pbcResolvePageUrl(draft.shop_checkout_privacy_page),
        trCheckout: draft.shop_archive_translate_checkout,
        cartRelated: draft.shop_archive_cart_related_products_enabled,
        orderNumber: draft.shop_archive_cart_order_number_enabled,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function,
 *          renderPatternOptionsJs: Function}} deps
 */
export function initShopCheckoutSection({ draft, sendPreview, wireTextGridDropdown, renderPatternOptionsJs }) {
    pbcPageSlugMap = {};
    [].concat(window.pbcHeaderPatternPages || [], window.pbcHeaderPatternPlainPages || []).forEach(p => {
        pbcPageSlugMap[p.id] = p.slug;
    });

    const sendShopCheckoutPreviewNow = () => sendShopCheckoutPreview(draft, sendPreview);

    wireTextGridDropdown('pbcShopCheckoutCompanyBtn', 'pbcShopCheckoutCompanyMenu', 'pbcShopCheckoutCompanyBtnLabel', 'shop-checkout-company', 'shop_checkout_field_company');
    wireTextGridDropdown('pbcShopCheckoutAddress2Btn', 'pbcShopCheckoutAddress2Menu', 'pbcShopCheckoutAddress2BtnLabel', 'shop-checkout-address2', 'shop_checkout_field_address2');
    wireTextGridDropdown('pbcShopCheckoutPhoneBtn', 'pbcShopCheckoutPhoneMenu', 'pbcShopCheckoutPhoneBtnLabel', 'shop-checkout-phone', 'shop_checkout_field_phone');
    document.getElementById('pbcShopCheckoutPhoneMenu').addEventListener('click', () => setTimeout(sendShopCheckoutPreviewNow, 0));
    document.getElementById('pbcShopCheckoutCompanyMenu').addEventListener('click', () => setTimeout(sendShopCheckoutPreviewNow, 0));
    document.getElementById('pbcShopCheckoutAddress2Menu').addEventListener('click', () => setTimeout(sendShopCheckoutPreviewNow, 0));

    document.getElementById('pbcShopCheckoutHighlightRequired').addEventListener('change', function () {
        draft.shop_checkout_highlight_required = this.checked;
    });
    document.getElementById('pbcShopCheckoutHighlightRequired').addEventListener('change', () => setTimeout(sendShopCheckoutPreviewNow, 0));

    // «سیاست حفظ حریم خصوصی صفحه»/«شرایط و ضوابط صفحه»: عیناً همون
    // renderPatternOptionsJs()ی «الگوی دلخواه»/«محتوای کشویی» — چون این
    // دو select استاتیک/غیرِ‌repeater هستن، محتواشون یک‌بار موقع لود
    // پر می‌شه (نه هر بار render مجدد یک آیتم).
    const pbcCheckoutPrivacyPageSelect = document.getElementById('pbcShopCheckoutPrivacyPage');
    pbcCheckoutPrivacyPageSelect.innerHTML = renderPatternOptionsJs(draft.shop_checkout_privacy_page);
    pbcCheckoutPrivacyPageSelect.addEventListener('change', function () {
        draft.shop_checkout_privacy_page = this.value;
        setTimeout(sendShopCheckoutPreviewNow, 0);
    });
    const pbcCheckoutTermsPageSelect = document.getElementById('pbcShopCheckoutTermsPage');
    pbcCheckoutTermsPageSelect.innerHTML = renderPatternOptionsJs(draft.shop_checkout_terms_page);
    pbcCheckoutTermsPageSelect.addEventListener('change', function () {
        draft.shop_checkout_terms_page = this.value;
        setTimeout(sendShopCheckoutPreviewNow, 0);
    });
    document.getElementById('pbcShopCheckoutPrivacyText').addEventListener('input', function () {
        draft.shop_checkout_privacy_text = this.value;
    });
    document.getElementById('pbcShopCheckoutTermsText').addEventListener('input', function () {
        draft.shop_checkout_terms_text = this.value;
    });
    ['pbcShopCheckoutPrivacyText', 'pbcShopCheckoutTermsText'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopCheckoutPreviewNow, 0)));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendShopCheckoutPreview(draft, sendPreview) {
    sendShopCheckoutPreview(draft, sendPreview);
}
