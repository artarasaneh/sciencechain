// GSE_TARGETS['shop-single-*'] — طبق قانون ۴.۸ RULES.md، جدا شده از
// bootstrap-customizer.js (که GSE_TARGETS اصلی رو تعریف می‌کنه) و اونجا
// با Object.assign(GSE_TARGETS, SHOP_SINGLE_GSE_TARGETS) merge می‌شه.
//
// «فروشگاه ‹ طرح‌ها برای هر نوشته» — عیناً معماری «فروشگاه ‹ استایل دهی
// آرشیوی»، هر ۱۹ کاشی از همون پاپ‌آپ عمومی GSE استفاده می‌کنن، با کلیدهای
// کاملاً مستقل (shop-single-*).
export const SHOP_SINGLE_GSE_TARGETS = {
    'shop-single-inner-column':       { label: 'ستون داخلی',      hasHover: false, hasDisplay: true, selector: '.bs-single-info', draftKey: 'shop_single_inner_column_style' },
    'shop-single-style-container':    { label: 'کانتینر',         hasHover: false, hasDisplay: true, selector: '.bs-single-container', draftKey: 'shop_single_style_container_style' },
    'shop-single-style-title':        { label: 'عنوان',           hasHover: true,  hasDisplay: true, selector: '.bs-single-title', draftKey: 'shop_single_style_title_style' },
    'shop-single-style-image':        { label: 'تصویر',           hasHover: true,  hasDisplay: true, selector: '.bs-single-image', draftKey: 'shop_single_style_image_style' },
    'shop-single-sale-price':         { label: 'قیمت - حراج',     hasHover: false, hasDisplay: true, selector: '.bs-single-sale-price', draftKey: 'shop_single_sale_price_style' },
    'shop-single-style-price':        { label: 'قیمت',            hasHover: false, hasDisplay: true, selector: '.bs-single-price', draftKey: 'shop_single_style_price_style' },
    'shop-single-style-add-to-cart':  { label: 'افزودن به سبد',   hasHover: true,  hasDisplay: true, selector: '.bs-single-add-to-cart', draftKey: 'shop_single_style_add_to_cart_style' },
    'shop-single-variations':         { label: 'متغیرها',         hasHover: true,  hasDisplay: true, selector: '.bs-single-variations', draftKey: 'shop_single_variations_style' },
    'shop-single-meta-links':         { label: 'لینک های متا',    hasHover: true,  hasDisplay: true, selector: '.bs-single-meta a', draftKey: 'shop_single_meta_links_style' },
    'shop-single-right-text':         { label: 'متن راست',        hasHover: false, hasDisplay: true, selector: '.bs-single-right-text', draftKey: 'shop_single_right_text_style' },
    'shop-single-positive':           { label: 'مثبت',            hasHover: false, hasDisplay: true, selector: '.bs-single-positive', draftKey: 'shop_single_positive_style' },
    'shop-single-negative':           { label: 'منفی',            hasHover: false, hasDisplay: true, selector: '.bs-single-negative', draftKey: 'shop_single_negative_style' },
    'shop-single-quantity-input':     { label: 'ورودی تعداد',     hasHover: false, hasDisplay: true, selector: '.bs-single-qty', draftKey: 'shop_single_quantity_input_style' },
    'shop-single-style-compare':      { label: 'مقایسه',          hasHover: true,  hasDisplay: true, selector: '.bs-single-compare', draftKey: 'shop_single_style_compare_style' },
    'shop-single-style-wishlist':     { label: 'علاقمندی ها',     hasHover: true,  hasDisplay: true, selector: '.bs-single-wishlist', draftKey: 'shop_single_style_wishlist_style' },
    'shop-single-tabs-active':        { label: 'زبانه فعال',      hasHover: false, hasDisplay: true, selector: '.bs-single-tabs .nav-link.active', draftKey: 'shop_single_tabs_active_style' },
    'shop-single-tabs':               { label: 'زبانه ها',        hasHover: true,  hasDisplay: true, selector: '.bs-single-tabs .nav-link', draftKey: 'shop_single_tabs_style' },
    'shop-single-tab-content':        { label: 'محتوا زبانه',     hasHover: false, hasDisplay: true, selector: '.bs-single-tab-content', draftKey: 'shop_single_tab_content_style' },
    'shop-single-sticky-add-to-cart': { label: 'افزودن به سبد خرید', hasHover: true, hasDisplay: true, selector: '.bs-single-sticky-cart', draftKey: 'shop_single_sticky_add_to_cart_style' },
};
