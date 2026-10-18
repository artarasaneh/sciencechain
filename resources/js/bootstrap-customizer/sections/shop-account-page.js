// «فروشگاه ‹ صفحه حساب کاربری» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۶ کاشی GSE است، بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE
// عمومی (gse-popup.js، طبق ۴.۹ قبلاً جدا شده) — پس هیچ draft()/init{Name}Section()
// لازم نیست، فقط همین یک ثابت. bootstrap-customizer.js با Object.assign در
// همون نقطه‌ی قبلی داخل GSE_TARGETS ادغامش می‌کند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-account-page.blade.php
//
// هر ۶ سلکتور با audit واقعی (۲۰۲۶-۱۰-۱۸) تأیید شد که در مارک‌آپ واقعی
// resources/themes/bootstrap-classic/views/vendor/shop/front/account/_sidebar.blade.php
// (اطلاعات کاربر/منوها/آیکون‌ها، shared توی هر صفحه‌ی حساب کاربری)،
// resources/themes/bootstrap-classic/views/vendor/shop/front/account/dashboard.blade.php
// (محتوا/کانتینر) و resources/themes/bootstrap-classic/views/vendor/shop/front/orders/index.blade.php
// (صفحه‌بندی، از pagination::bootstrap-5) وجود دارند — بدون Honest Gap.
export const SHOP_ACCOUNT_PAGE_GSE_TARGETS = {
    'shop-account-content':    { label: 'محتوا',          hasHover: false, hasDisplay: true, selector: '.bs-account-content', draftKey: 'shop_account_content_style' },
    'shop-account-container':  { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: '.bs-account-container', draftKey: 'shop_account_container_style' },
    'shop-account-user-info':  { label: 'اطلاعات کاربر',  hasHover: false, hasDisplay: true, selector: '.bs-account-userinfo', draftKey: 'shop_account_user_info_style' },
    'shop-account-pagination': { label: 'صفحه‌بندی',      hasHover: true,  hasDisplay: true, selector: '.bs-account-content .page-link', draftKey: 'shop_account_pagination_style' },
    'shop-account-icons':      { label: 'آیکون‌ها',        hasHover: true,  hasDisplay: true, selector: '.bs-account-icon', draftKey: 'shop_account_icons_style' },
    'shop-account-menus':      { label: 'منوها',          hasHover: true,  hasDisplay: true, selector: '.bs-account-menu .list-group-item', draftKey: 'shop_account_menus_style' },
};
