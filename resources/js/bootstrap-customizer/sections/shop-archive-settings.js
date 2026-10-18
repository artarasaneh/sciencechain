// «فروشگاه ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (دراپ‌داون نوع عنوان/نوارکناری/ستون‌ها، فیلدهای
// متنی/عددی/toggle) و ارسال دوباره‌ی پیش‌نمایش بعد از لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-archive.blade.php
//
// «نوع عنوان»/«نوارکناری»/«ستون‌ها» عیناً همون تابع عمومی `wireTextGridDropdown`
// (سربرگ ‹ عنوان و راهنمای مسیر) — سه Setting کاملاً مستقل، فقط صدا زدن دوباره‌ی
// همون تابع.
// ⚠️ GSE_TARGETS['shop-archive-*'] و shop_archive_*_style سمت PHP/JS به
// «فروشگاه ‹ استایل دهی آرشیوی» (زیربخش خواهر، خارج از scope همین جداسازی)
// تعلق دارن — طبق RULES.md ۴.۱۰.۶ این‌جا منتقل نشدن.
// ⚠️ وابستگی متقابل واقعی (حفظ‌شده، نه حدس): پیش‌نمایش ۴ فیلد «نسخه حساب و
// پرداخت» (cart_order_number_enabled/cart_related_products_enabled/
// checkout_steps/translate_checkout) قبلاً هم با `sendShopCheckoutPreview`
// (متعلق به «فروشگاه ‹ تسویه‌حساب»، هنوز جدا نشده) ارسال می‌شد، نه با
// sendShopArchivePreview خودِ همین بخش — این رفتار عیناً حفظ شده
// (sendShopCheckoutPreview به‌صورت وابستگی پارامتری می‌رسه). همین‌طور
// payload پیش‌نمایش این بخش به shop_single_priced_or_numeric/shop_catalog_*
// (بخش‌های خواهر دیگه) هم نیاز دارد — چون draft یک آبجکت مشترک کل
// کاستومایزره، این‌ها بدون پارامتر اضافه از روی همون draft خونده می‌شن.
// پنج فیلد DOM غیرِ shop_archive_* («تلفن/شرکت/آدرس۲/حریم خصوصی/شرایط» تسویه‌حساب،
// data-shop-checkout در bootstrap-customizer.js) متعلق به همون بخش خواهرِ
// جدانشده‌اند؛ عمداً اینجا منتقل نشدن.

import { uploadBrandingImage } from '../branding-image-upload.js';

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopArchiveSettingsDraft() {
    return {
        shop_archive_title_type: window.pbcInitialShopTitleType || 'default',
        shop_archive_sidebar: window.pbcInitialShopSidebar || 'default',
        shop_archive_title_image: document.getElementById('pbcShopTitleImageUrl').value,
        shop_archive_title_shortcode: document.getElementById('pbcShopTitleShortcode').value,
        shop_archive_title_page: document.getElementById('pbcShopTitlePage').value,
        shop_archive_columns: window.pbcInitialShopColumns || '3',
        shop_archive_products_per_page: +document.getElementById('pbcShopProductsPerPageNum').value,
        shop_archive_title_tag: document.getElementById('pbcShopTitleTag').value,
        shop_archive_category_bar: document.getElementById('pbcShopCategoryBar').value,
        shop_archive_image_hover_effect: document.getElementById('pbcShopImageHoverEffect').value,
        shop_archive_widget_toggle_behavior: document.getElementById('pbcShopWidgetToggleBehavior').value,
        shop_archive_mobile_two_col: document.getElementById('pbcShopMobileTwoCol').classList.contains('is-active'),
        shop_archive_description_below: document.getElementById('pbcShopDescriptionBelow').classList.contains('is-active'),
        shop_archive_accordion_dropdown: document.getElementById('pbcShopAccordionDropdown').classList.contains('is-active'),
        shop_archive_grid_display_change: document.getElementById('pbcShopGridDisplayChange').classList.contains('is-active'),
        shop_archive_new_badge_enabled: document.getElementById('pbcShopNewBadgeEnabled').classList.contains('is-active'),
        shop_archive_new_badge_days: +document.getElementById('pbcShopNewBadgeDaysNum').value,
        shop_archive_short_title_enabled: document.getElementById('pbcShopShortTitleEnabled').classList.contains('is-active'),
        shop_archive_short_description_enabled: document.getElementById('pbcShopShortDescriptionEnabled').classList.contains('is-active'),
        shop_archive_cart_notice_enabled: document.getElementById('pbcShopCartNoticeEnabled').classList.contains('is-active'),
        shop_archive_product_subtitle: document.getElementById('pbcShopProductSubtitle').value,
        shop_archive_add_to_cart_title: document.getElementById('pbcShopAddToCartTitle').value,
        shop_archive_wishlist_icon_enabled: document.getElementById('pbcShopWishlistIconEnabled').classList.contains('is-active'),
        shop_archive_hover_icons_centered: document.getElementById('pbcShopHoverIconsCentered').classList.contains('is-active'),
        shop_archive_compare_icon_enabled: document.getElementById('pbcShopCompareIconEnabled').classList.contains('is-active'),
        shop_archive_quickview_icon_enabled: document.getElementById('pbcShopQuickviewIconEnabled').classList.contains('is-active'),
        shop_archive_sale_animation_enabled: document.getElementById('pbcShopSaleAnimationEnabled').classList.contains('is-active'),
        shop_archive_sale_animation_text: document.getElementById('pbcShopSaleAnimationText').value,
        shop_archive_sale_badge: document.getElementById('pbcShopSaleBadge').value,
        shop_archive_sold_out_badge_enabled: document.getElementById('pbcShopSoldOutBadgeEnabled').classList.contains('is-active'),
        shop_archive_hide_sold_out_purchase: document.getElementById('pbcShopHideSoldOutPurchase').classList.contains('is-active'),
        shop_archive_cart_order_number_enabled: document.getElementById('pbcShopCartOrderNumberEnabled').classList.contains('is-active'),
        shop_archive_cart_related_products_enabled: document.getElementById('pbcShopCartRelatedProductsEnabled').classList.contains('is-active'),
        shop_archive_free_shipping_bar_enabled: document.getElementById('pbcShopFreeShippingBarEnabled').classList.contains('is-active'),
        shop_archive_checkout_steps: document.getElementById('pbcShopCheckoutSteps').value,
        shop_archive_translate_sold_out: document.getElementById('pbcShopTranslateSoldOut').value,
        shop_archive_translate_quickview: document.getElementById('pbcShopTranslateQuickview').value,
        shop_archive_translate_free_shipping: document.getElementById('pbcShopTranslateFreeShipping').value,
        shop_archive_translate_checkout: document.getElementById('pbcShopTranslateCheckout').value,
    };
}

/** پیش‌نمایش زنده‌ی «فروشگاه ‹ تنظیمات بایگانی» — ستون‌ها/تعداد در صفحه/تگ عنوان/... */
function sendShopArchiveSettingsPreview(draft, sendPreview) {
    sendPreview('shop_archive', {
        columns: draft.shop_archive_columns,
        perPage: draft.shop_archive_products_per_page,
        titleTag: draft.shop_archive_title_tag,
        sidebar: draft.shop_archive_sidebar,
        titleType: draft.shop_archive_title_type,
        categoryBar: draft.shop_archive_category_bar,
        imageHover: draft.shop_archive_image_hover_effect,
        priced: draft.shop_single_priced_or_numeric,
        catalog: {
            shopView: draft.shop_catalog_shop_view,
            categoryView: draft.shop_catalog_category_view,
            defaultSort: draft.shop_catalog_default_sort,
        },
        more: {
            widgetToggle: draft.shop_archive_widget_toggle_behavior,
            gridToggle: draft.shop_archive_grid_display_change,
            freeShipOn: draft.shop_archive_free_shipping_bar_enabled,
            freeShipTitle: draft.shop_archive_translate_free_shipping,
            saleAnimOn: draft.shop_archive_sale_animation_enabled,
            saleAnimText: draft.shop_archive_sale_animation_text,
            descBelow: draft.shop_archive_description_below,
            accordionDropdown: draft.shop_archive_accordion_dropdown,
        },
        cardIcons: {
            wishlist: draft.shop_archive_wishlist_icon_enabled,
            compare: draft.shop_archive_compare_icon_enabled,
            quickview: draft.shop_archive_quickview_icon_enabled,
            centered: draft.shop_archive_hover_icons_centered,
            soldOutBadge: draft.shop_archive_sold_out_badge_enabled,
            hideSoldOutBuy: draft.shop_archive_hide_sold_out_purchase,
            addToCartTitle: draft.shop_archive_add_to_cart_title,
            trSoldOut: draft.shop_archive_translate_sold_out,
            trQuick: draft.shop_archive_translate_quickview,
        },
        cardOpts: {
            shortTitle: draft.shop_archive_short_title_enabled,
            shortDesc: draft.shop_archive_short_description_enabled,
            subtitle: draft.shop_archive_product_subtitle,
            mobileTwoCol: draft.shop_archive_mobile_two_col,
        },
        saleBadge: draft.shop_archive_sale_badge,
        newBadgeEnabled: draft.shop_archive_new_badge_enabled,
        newBadgeDays: draft.shop_archive_new_badge_days,
        titleImage: draft.shop_archive_title_image,
        titleShortcode: draft.shop_archive_title_shortcode,
        titlePage: draft.shop_archive_title_page,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wireNumRangePair: Function,
 *          wirePillToggle: Function, sendShopCheckoutPreview: Function}} deps
 *          sendShopCheckoutPreview وابستگی مشترک با «فروشگاه ‹ تسویه‌حساب» (هنوز جدا نشده) است —
 *          ۴ فیلد «نسخه حساب و پرداخت» پیش‌نمایششان را از همونجا می‌گیرند (رفتار قبلی، بدون تغییر).
 */
export function initShopArchiveSettingsSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair, wirePillToggle, sendShopCheckoutPreview }) {
    const sendShopArchivePreview = () => sendShopArchiveSettingsPreview(draft, sendPreview);

    wireTextGridDropdown('pbcShopTitleTypeBtn', 'pbcShopTitleTypeMenu', 'pbcShopTitleTypeBtnLabel', 'shop-title-type', 'shop_archive_title_type');
    wireTextGridDropdown('pbcShopSidebarBtn', 'pbcShopSidebarMenu', 'pbcShopSidebarBtnLabel', 'shop-sidebar', 'shop_archive_sidebar');
    wireTextGridDropdown('pbcShopColumnsBtn', 'pbcShopColumnsMenu', 'pbcShopColumnsBtnLabel', 'shop-columns', 'shop_archive_columns');
    wireNumRangePair('pbcShopProductsPerPageNum', 'pbcShopProductsPerPageRange', 'shop_archive_products_per_page', true);
    document.getElementById('pbcShopTitleTag').addEventListener('change', function () {
        draft.shop_archive_title_tag = this.value;
    });
    // پیش‌نمایش زنده: بعد از هر تغییر ستون‌ها/تعداد/تگ عنوان (draft قبلاً توسط wire* به‌روز شده)
    ['pbcShopColumnsMenu', 'pbcShopSidebarMenu', 'pbcShopTitleTypeMenu'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopProductsPerPageNum', 'pbcShopProductsPerPageRange'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopTitleTag').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    // فیلدهای «نوع عنوان» سفارشی: نمایش فقط برای گزینه‌ی مربوطه + پیش‌نمایش زنده
    function syncShopTitleFields() {
        const t = draft.shop_archive_title_type;
        document.getElementById('pbcShopTitleImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcShopTitleShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcShopTitlePageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcShopTitleTypeMenu').addEventListener('click', () => setTimeout(syncShopTitleFields, 0));
    // «تصویر دلخواه»: فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadShopArchiveTitleImage، بلندترین ضلع ۱۹۲۰) — نه data-URI
    const shopTitleImageUrl = document.getElementById('pbcShopTitleImageUrl');
    shopTitleImageUrl.addEventListener('input', function () {
        draft.shop_archive_title_image = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopTitleImagePick').addEventListener('click', () => document.getElementById('pbcShopTitleImageFile').click());
    document.getElementById('pbcShopTitleImageFile').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const pick = document.getElementById('pbcShopTitleImagePick');
        pick.textContent = '…'; pick.disabled = true;
        uploadBrandingImage(file, window.pbcShopTitleImageUploadUrl, 1920)
            .then(url => { shopTitleImageUrl.value = url; draft.shop_archive_title_image = url; sendShopArchivePreview(); })
            .catch(err => alert(err.message))
            .finally(() => { pick.textContent = 'بارگذاری'; pick.disabled = false; this.value = ''; });
    });
    document.getElementById('pbcShopTitleShortcode').addEventListener('input', function () {
        draft.shop_archive_title_shortcode = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopTitlePage').addEventListener('change', function () {
        draft.shop_archive_title_page = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopCategoryBar').addEventListener('change', function () {
        draft.shop_archive_category_bar = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopImageHoverEffect').addEventListener('change', function () {
        draft.shop_archive_image_hover_effect = this.value;
        sendShopArchivePreview();
    });
    document.getElementById('pbcShopWidgetToggleBehavior').addEventListener('change', function () {
        draft.shop_archive_widget_toggle_behavior = this.value;
    });
    // ۴ توگل بدون section-bar (بین «تغییر وضعیت ابزارک‌ها» و «نشان جدید»)
    wirePillToggle('pbcShopMobileTwoCol', 'shop_archive_mobile_two_col');
    // پیش‌نمایش زنده‌ی گزینه‌های کارت محصول (draft قبلاً توسط wirePillToggle به‌روز شده)
    ['pbcShopMobileTwoCol', 'pbcShopShortTitleEnabled', 'pbcShopShortDescriptionEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopProductSubtitle').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    wirePillToggle('pbcShopDescriptionBelow', 'shop_archive_description_below');
    wirePillToggle('pbcShopAccordionDropdown', 'shop_archive_accordion_dropdown');
    wirePillToggle('pbcShopGridDisplayChange', 'shop_archive_grid_display_change');
    // «نشان جدید»
    wirePillToggle('pbcShopNewBadgeEnabled', 'shop_archive_new_badge_enabled');
    wireNumRangePair('pbcShopNewBadgeDaysNum', 'pbcShopNewBadgeDaysRange', 'shop_archive_new_badge_days', true);
    // «عنوان و توضیحات»
    wirePillToggle('pbcShopShortTitleEnabled', 'shop_archive_short_title_enabled');
    wirePillToggle('pbcShopShortDescriptionEnabled', 'shop_archive_short_description_enabled');
    wirePillToggle('pbcShopCartNoticeEnabled', 'shop_archive_cart_notice_enabled');
    document.getElementById('pbcShopProductSubtitle').addEventListener('change', function () {
        draft.shop_archive_product_subtitle = this.value;
    });
    document.getElementById('pbcShopAddToCartTitle').addEventListener('input', function () {
        draft.shop_archive_add_to_cart_title = this.value;
    });
    // «آیکون‌های هاور»
    wirePillToggle('pbcShopWishlistIconEnabled', 'shop_archive_wishlist_icon_enabled');
    wirePillToggle('pbcShopHoverIconsCentered', 'shop_archive_hover_icons_centered');
    wirePillToggle('pbcShopCompareIconEnabled', 'shop_archive_compare_icon_enabled');
    wirePillToggle('pbcShopQuickviewIconEnabled', 'shop_archive_quickview_icon_enabled');
    // «تنظیمات فروش»
    wirePillToggle('pbcShopSaleAnimationEnabled', 'shop_archive_sale_animation_enabled');
    document.getElementById('pbcShopSaleAnimationText').addEventListener('input', function () {
        draft.shop_archive_sale_animation_text = this.value;
    });
    document.getElementById('pbcShopSaleBadge').addEventListener('change', function () {
        draft.shop_archive_sale_badge = this.value;
        sendShopArchivePreview();
    });
    // پیش‌نمایش زنده‌ی بج «جدید» (draft قبلاً توسط wirePillToggle/wireNumRangePair به‌روز شده)
    document.getElementById('pbcShopNewBadgeEnabled').addEventListener('click', () => setTimeout(sendShopArchivePreview, 0));
    ['pbcShopNewBadgeDaysNum', 'pbcShopNewBadgeDaysRange'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    // «فروخته شده»
    wirePillToggle('pbcShopSoldOutBadgeEnabled', 'shop_archive_sold_out_badge_enabled');
    ['pbcShopWishlistIconEnabled', 'pbcShopHoverIconsCentered', 'pbcShopCompareIconEnabled', 'pbcShopQuickviewIconEnabled', 'pbcShopSoldOutBadgeEnabled', 'pbcShopHideSoldOutPurchase'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopGridDisplayChange', 'pbcShopFreeShippingBarEnabled', 'pbcShopSaleAnimationEnabled', 'pbcShopDescriptionBelow', 'pbcShopAccordionDropdown'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopArchivePreview, 0)));
    document.getElementById('pbcShopWidgetToggleBehavior').addEventListener('change', () => setTimeout(sendShopArchivePreview, 0));
    ['pbcShopSaleAnimationText', 'pbcShopTranslateFreeShipping'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    ['pbcShopAddToCartTitle', 'pbcShopTranslateSoldOut', 'pbcShopTranslateQuickview'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopArchivePreview, 0)));
    wirePillToggle('pbcShopHideSoldOutPurchase', 'shop_archive_hide_sold_out_purchase');
    // «نسخه حساب و پرداخت» — ۴ فیلد shop_archive_* که پیش‌نمایششان با sendShopCheckoutPreview می‌رود (نه این بخش؛ رفتار قبلی، دست‌نخورده)
    wirePillToggle('pbcShopCartOrderNumberEnabled', 'shop_archive_cart_order_number_enabled');
    wirePillToggle('pbcShopCartRelatedProductsEnabled', 'shop_archive_cart_related_products_enabled');
    document.getElementById('pbcShopCartRelatedProductsEnabled').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCartOrderNumberEnabled').addEventListener('click', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopCheckoutSteps').addEventListener('change', () => setTimeout(sendShopCheckoutPreview, 0));
    document.getElementById('pbcShopTranslateCheckout').addEventListener('input', () => setTimeout(sendShopCheckoutPreview, 0));
    wirePillToggle('pbcShopFreeShippingBarEnabled', 'shop_archive_free_shipping_bar_enabled');
    document.getElementById('pbcShopCheckoutSteps').addEventListener('change', function () {
        draft.shop_archive_checkout_steps = this.value;
    });
    // «ترجمه»
    document.getElementById('pbcShopTranslateSoldOut').addEventListener('input', function () {
        draft.shop_archive_translate_sold_out = this.value;
    });
    document.getElementById('pbcShopTranslateQuickview').addEventListener('input', function () {
        draft.shop_archive_translate_quickview = this.value;
    });
    document.getElementById('pbcShopTranslateFreeShipping').addEventListener('input', function () {
        draft.shop_archive_translate_free_shipping = this.value;
    });
    document.getElementById('pbcShopTranslateCheckout').addEventListener('input', function () {
        draft.shop_archive_translate_checkout = this.value;
    });
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendShopArchiveSettingsPreview(draft, sendPreview) {
    sendShopArchiveSettingsPreview(draft, sendPreview);
}
