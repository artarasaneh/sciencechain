// GSE_TARGETS['shop-more-*'] — طبق قانون ۴.۸ RULES.md، جدا شده از
// bootstrap-customizer.js (که GSE_TARGETS اصلی رو تعریف می‌کنه) و اونجا
// با Object.assign(GSE_TARGETS, SHOP_MORE_STYLING_GSE_TARGETS) merge می‌شه.
//
// «فروشگاه ‹ طرح دهی بیشتر» — عیناً معماری «فروشگاه ‹ صفحه حساب کاربری»،
// هر ۵ کاشی از همون پاپ‌آپ عمومی GSE استفاده می‌کنن، با کلیدهای کاملاً
// مستقل (shop-more-*).
export const SHOP_MORE_STYLING_GSE_TARGETS = {
    'shop-more-messages-icon':  { label: 'آیکون پیام‌ها',      hasHover: true,  hasDisplay: true, selector: '.bs-msg-icon', draftKey: 'shop_more_messages_icon_style' },
    'shop-more-message':        { label: 'پیغام',              hasHover: false, hasDisplay: true, selector: '.bs-msg', draftKey: 'shop_more_message_style' },
    'shop-more-cart-remove':    { label: 'حذف از سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-remove', draftKey: 'shop_more_cart_remove_style' },
    'shop-more-payment-coupon': { label: 'کوپن پرداخت',        hasHover: false, hasDisplay: true, selector: '.bs-pay-coupon', draftKey: 'shop_more_payment_coupon_style' },
    'shop-more-cart-images':    { label: 'تصاویر سبد خرید',    hasHover: true,  hasDisplay: true, selector: '.bs-cart-img', draftKey: 'shop_more_cart_images_style' },
};
