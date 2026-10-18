// «فروشگاه ‹ طرح دهی بیشتر» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۵ کاشی GSE است، بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE
// عمومی (gse-popup.js، طبق ۴.۹ قبلاً جدا شده) — پس هیچ draft()/init{Name}Section()
// لازم نیست، فقط همین یک ثابت. bootstrap-customizer.js با Object.assign در
// همون نقطه‌ی قبلی داخل GSE_TARGETS ادغامش می‌کند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-more-styling.blade.php
//
// هر ۵ سلکتور با audit واقعی (۲۰۲۶-۱۰-۱۸) تأیید شد که در مارک‌آپ واقعی
// resources/themes/bootstrap-classic/views/vendor/shop/front/cart/index.blade.php
// (همه‌ی ۵ تا) و resources/themes/bootstrap-classic/views/vendor/shop/front/checkout/step-coupon.blade.php
// (کوپن پرداخت) وجود دارند — بدون Honest Gap.
export const SHOP_MORE_STYLING_GSE_TARGETS = {
    'shop-more-messages-icon':  { label: 'آیکون پیام‌ها',      hasHover: true,  hasDisplay: true, selector: '.bs-msg-icon', draftKey: 'shop_more_messages_icon_style' },
    'shop-more-message':        { label: 'پیغام',              hasHover: false, hasDisplay: true, selector: '.bs-msg', draftKey: 'shop_more_message_style' },
    'shop-more-cart-remove':    { label: 'حذف از سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-remove', draftKey: 'shop_more_cart_remove_style' },
    'shop-more-payment-coupon': { label: 'کوپن پرداخت',        hasHover: false, hasDisplay: true, selector: '.bs-pay-coupon', draftKey: 'shop_more_payment_coupon_style' },
    'shop-more-cart-images':    { label: 'تصاویر سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-img', draftKey: 'shop_more_cart_images_style' },
};
