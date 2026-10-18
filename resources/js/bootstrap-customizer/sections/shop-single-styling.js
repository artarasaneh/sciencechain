// «فروشگاه ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۱۹ کاشی GSE است (۱۵ کاشی گروه اصلی + ۴ کاشی «استایل‌دهی بیشتر»)،
// بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE عمومی (gse-popup.js، طبق ۴.۹ قبلاً
// جدا شده) — پس هیچ draft()/init{Name}Section() لازم نیست، فقط همین یک ثابت.
// bootstrap-customizer.js با Object.assign در همون نقطه‌ی قبلی داخل GSE_TARGETS
// ادغامش می‌کند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-single-styling.blade.php
//
// هر ۱۹ سلکتور با audit واقعی (۲۰۲۶-۱۰-۱۸) تأیید شد که در مارک‌آپ واقعی
// resources/themes/bootstrap-classic/views/vendor/shop/front/shop/show.blade.php
// وجود دارند — بدون Honest Gap.
export const SHOP_SINGLE_STYLING_GSE_TARGETS = {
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
