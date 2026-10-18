// «فروشگاه ‹ کاتالوگ محصول» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft و رفتار پنل (هر ۳ دراپ‌داون متنی). bootstrap-customizer.js فقط import
// و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-catalog.blade.php
//
// ⚠️ این بخش هیچ GSE_TARGETS و هیچ sendPreview مستقل خودش را ندارد — پیش‌نمایش زنده‌ی
// هر ۳ دراپ‌داون از طریق payload مشترک sendShopArchivePreview (کلید catalog) فرستاده
// می‌شود (ر.ک. sections/shop-archive-settings.js، خط ~۸۸)، پس هیچ resend{Name}Preview
// جدایی لازم نیست؛ sendShopArchivePreview به‌صورت وابستگی پارامتری می‌رسه — وابستگی
// واقعی حفظ‌شده، نه حدس.

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopCatalogDraft() {
    return {
        shop_catalog_shop_view: window.pbcInitialShopCatalogShopView || 'products',
        shop_catalog_category_view: window.pbcInitialShopCatalogCategoryView || 'products',
        shop_catalog_default_sort: window.pbcInitialShopCatalogDefaultSort || 'default',
    };
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{wireTextGridDropdown: Function, sendShopArchivePreview: Function}} deps
 */
export function initShopCatalogSection({ wireTextGridDropdown, sendShopArchivePreview }) {
    wireTextGridDropdown('pbcShopCatalogShopViewBtn', 'pbcShopCatalogShopViewMenu', 'pbcShopCatalogShopViewBtnLabel', 'shop-catalog-shop-view', 'shop_catalog_shop_view');
    wireTextGridDropdown('pbcShopCatalogCategoryViewBtn', 'pbcShopCatalogCategoryViewMenu', 'pbcShopCatalogCategoryViewBtnLabel', 'shop-catalog-category-view', 'shop_catalog_category_view');
    wireTextGridDropdown('pbcShopCatalogDefaultSortBtn', 'pbcShopCatalogDefaultSortMenu', 'pbcShopCatalogDefaultSortBtnLabel', 'shop-catalog-default-sort', 'shop_catalog_default_sort');
    ['pbcShopCatalogShopViewMenu', 'pbcShopCatalogCategoryViewMenu', 'pbcShopCatalogDefaultSortMenu'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
}
