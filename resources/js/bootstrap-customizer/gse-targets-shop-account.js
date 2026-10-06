// GSE_TARGETS['shop-account-*'] — طبق قانون ۴.۸ RULES.md، جدا شده از
// bootstrap-customizer.js (که GSE_TARGETS اصلی رو تعریف می‌کنه) و اونجا
// با Object.assign(GSE_TARGETS, SHOP_ACCOUNT_GSE_TARGETS) merge می‌شه.
//
// «فروشگاه ‹ صفحه حساب کاربری» — عیناً معماری «فروشگاه ‹ استایل دهی
// آرشیوی»، هر ۶ کاشی از همون پاپ‌آپ عمومی GSE استفاده می‌کنن، با کلیدهای
// کاملاً مستقل (shop-account-*).
export const SHOP_ACCOUNT_GSE_TARGETS = {
    'shop-account-content':    { label: 'محتوا',          hasHover: false, hasDisplay: true, selector: '.bs-account-content', draftKey: 'shop_account_content_style' },
    'shop-account-container':  { label: 'کانتینر',        hasHover: false, hasDisplay: true, selector: '.bs-account-container', draftKey: 'shop_account_container_style' },
    'shop-account-user-info':  { label: 'اطلاعات کاربر',  hasHover: false, hasDisplay: true, selector: '.bs-account-userinfo', draftKey: 'shop_account_user_info_style' },
    'shop-account-pagination': { label: 'صفحه‌بندی',      hasHover: true,  hasDisplay: true, selector: '.bs-account-content .page-link', draftKey: 'shop_account_pagination_style' },
    'shop-account-icons':      { label: 'آیکون‌ها',        hasHover: true,  hasDisplay: true, selector: '.bs-account-icon', draftKey: 'shop_account_icons_style' },
    'shop-account-menus':      { label: 'منوها',          hasHover: true,  hasDisplay: true, selector: '.bs-account-menu .list-group-item', draftKey: 'shop_account_menus_style' },
};
