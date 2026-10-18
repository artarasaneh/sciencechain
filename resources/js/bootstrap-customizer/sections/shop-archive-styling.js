// «فروشگاه ‹ استایل دهی آرشیوی» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۲۴ کاشی GSE است (۱۸ کاشی گروه اصلی + ۶ کاشی «استایل‌های
// بیشتر»)، بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE عمومی (gse-popup.js،
// طبق ۴.۹ قبلاً جدا شده) — پس هیچ draft()/init{Name}Section() لازم نیست،
// فقط همین یک ثابت. bootstrap-customizer.js با Object.assign در همون
// نقطه‌ی قبلی داخل GSE_TARGETS ادغامش می‌کند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-archive-styling.blade.php
//
// هر ۲۴ سلکتور با audit واقعی (۲۰۲۶-۱۰-۱۸) تأیید شد که در مارک‌آپ واقعی
// resources/themes/bootstrap-classic/views/vendor/shop/front/shop/index.blade.php
// وجود دارند (شامل هر ۵ طرح نوار دسته‌بندی type-1..type-5، و پاپ‌آپ‌های
// «نمایش سریع»/«سبد خرید کوچک» که همون فایل تعریف می‌شن) — بدون Honest Gap.
export const SHOP_ARCHIVE_STYLING_GSE_TARGETS = {
    'shop-archive-products': { label: 'محصولات', hasHover: true, hasDisplay: true, selector: '.bs-arch-product', draftKey: 'shop_archive_products_style' },
    'shop-archive-container': { label: 'کانتینر', hasHover: false, hasDisplay: true, selector: '.bs-arch-container', draftKey: 'shop_archive_container_style' },
    'shop-archive-title': { label: 'عنوان', hasHover: true, hasDisplay: true, selector: '.bs-arch-title', draftKey: 'shop_archive_title_style' },
    'shop-archive-image': { label: 'تصویر', hasHover: true, hasDisplay: true, selector: '.bs-arch-image', draftKey: 'shop_archive_image_style' },
    'shop-archive-sale-badge': { label: 'نشان حراجی', hasHover: true, hasDisplay: true, selector: '.bs-arch-sale-badge', draftKey: 'shop_archive_sale_badge_style' },
    'shop-archive-category': { label: 'دسته‌بندی', hasHover: false, hasDisplay: true, selector: '.bs-arch-category', draftKey: 'shop_archive_category_style' },
    'shop-archive-short-description': { label: 'توضیحات کوتاه', hasHover: false, hasDisplay: true, selector: '.bs-arch-short-desc', draftKey: 'shop_archive_short_description_style' },
    'shop-archive-new-badge': { label: 'نشان جدید', hasHover: true, hasDisplay: true, selector: '.bs-arch-new-badge', draftKey: 'shop_archive_new_badge_style' },
    'shop-archive-price': { label: 'قیمت', hasHover: false, hasDisplay: true, selector: '.bs-arch-price', draftKey: 'shop_archive_price_style' },
    'shop-archive-rating': { label: 'ستاره‌ها', hasHover: true, hasDisplay: true, selector: '.bs-arch-rating', draftKey: 'shop_archive_rating_style' },
    'shop-archive-add-to-cart': { label: 'افزودن به سبد', hasHover: true, hasDisplay: true, selector: '.bs-arch-add', draftKey: 'shop_archive_add_to_cart_style' },
    'shop-archive-sale-price': { label: 'قیمت - حراج', hasHover: false, hasDisplay: true, selector: '.bs-arch-sale-price', draftKey: 'shop_archive_sale_price_style' },
    'shop-archive-view-toggle': { label: 'تغییر نمایش به حالت شبکه‌ای', hasHover: true, hasDisplay: true, selector: '.bs-arch-view-toggle', draftKey: 'shop_archive_view_toggle_style' },
    'shop-archive-result-count': { label: 'تعداد نتایج', hasHover: false, hasDisplay: true, selector: '.bs-arch-result-count', draftKey: 'shop_archive_result_count_style' },
    'shop-archive-wishlist': { label: 'علاقمندی‌ها', hasHover: true, hasDisplay: true, selector: '.bs-arch-wishlist', draftKey: 'shop_archive_wishlist_style' },
    'shop-archive-icons': { label: 'آیکون‌ها', hasHover: true, hasDisplay: true, selector: '.bs-arch-icon', draftKey: 'shop_archive_icons_style' },
    'shop-archive-quickview': { label: 'نمایش سریع', hasHover: true, hasDisplay: true, selector: '.bs-arch-quickview', draftKey: 'shop_archive_quickview_style' },
    'shop-archive-compare': { label: 'مقایسه', hasHover: true, hasDisplay: true, selector: '.bs-arch-compare', draftKey: 'shop_archive_compare_style' },
    'shop-archive-category-bar-icon': { label: 'آیکون نوار دسته‌بندی', hasHover: true, hasDisplay: true, selector: '.bs-arch-catbar-icon', draftKey: 'shop_archive_category_bar_icon_style' },
    'shop-archive-category-bar-items': { label: 'موارد نوار دسته‌بندی', hasHover: true, hasDisplay: true, selector: '.bs-arch-catbar-item', draftKey: 'shop_archive_category_bar_items_style' },
    'shop-archive-sale-animation': { label: 'متحرک فروش', hasHover: false, hasDisplay: true, selector: '.bs-arch-sale-anim', draftKey: 'shop_archive_sale_animation_style' },
    'shop-archive-popup': { label: 'پاپ آپ', hasHover: false, hasDisplay: true, selector: '.bs-arch-popup', draftKey: 'shop_archive_popup_style' },
    'shop-archive-cart-mini-popup': { label: 'سبد خرید کوچک پاپ‌آپ', hasHover: false, hasDisplay: true, selector: '.bs-arch-cart-mini', draftKey: 'shop_archive_cart_mini_popup_style' },
    'shop-archive-cart-notice': { label: 'اعلان سبد خرید', hasHover: false, hasDisplay: true, selector: '.bs-arch-cart-notice', draftKey: 'shop_archive_cart_notice_style' },
};
