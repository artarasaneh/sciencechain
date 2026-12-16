// «فروشگاه ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (چیدمان/تگ عنوان/شمارش معکوس/ویژگی‌ها/سبد خرید/زبانه‌های محصول/
// repeater سوالات متداول/آپلود واقعی تصویر کارت‌های ایمن) و ارسال دوباره‌ی پیش‌نمایش بعد از
// لود آیفریم. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-single-settings.blade.php
//
// ⚠️ GSE_TARGETS['shop-single-*'] (۱۹ کلید *_style) در sections/shop-single-styling.js متعلق
// به زیربخش خواهر «طرح‌ها برای هر نوشته»ست، نه این صفحه — طبق RULES.md ۴.۱۰.۶ این‌جا منتقل نشدن.
// ⚠️ وابستگی متقابل واقعی (حفظ‌شده، نه حدس): toggle «محصول قیمتی یا عددی؟» هم پیش‌نمایش همین
// بخش هم پیش‌نمایش «فروشگاه ‹ تنظیمات بایگانی» (کارت‌های آرشیو هم قیمت/تماس‌بگیرید نشون می‌دن)
// را با هم ارسال می‌کند — sendShopArchivePreview به‌صورت وابستگی پارامتری می‌رسه، رفتار قبلی
// عیناً حفظ شده.

import { uploadBrandingImage } from '../branding-image-upload.js';

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopSingleSettingsDraft() {
    return {
        // «قالب تک‌محصول» — فقط وقتی آرت‌منتور فعال است فیلد وجود دارد؛ وگرنه کلید ارسال نمی‌شود
        ...(document.getElementById('pbcShopSingleTemplate') ? { shop_single_template: document.getElementById('pbcShopSingleTemplate').value } : {}),
        shop_single_sidebar: window.pbcInitialShopSingleSidebar || 'none',
        shop_single_faq_items: JSON.parse(JSON.stringify(window.pbcInitialShopSingleFaqItems || [])),
        shop_single_layout: document.getElementById('pbcShopSingleLayout').value,
        shop_single_title_tag: document.getElementById('pbcShopSingleTitleTag').value,
        shop_single_live_visitors: document.getElementById('pbcShopSingleLiveVisitors').value,
        shop_single_countdown_title: document.getElementById('pbcShopSingleCountdownTitle').value,
        shop_single_disable_features: Array.from(document.querySelectorAll('[data-shop-single-disable-feature]:checked')).map(el => el.dataset.shopSingleDisableFeature),
        shop_single_priced_or_numeric: document.getElementById('pbcShopSinglePricedOrNumeric').classList.contains('is-active'),
        shop_single_flexbox_add_to_cart: document.getElementById('pbcShopSingleFlexboxAddToCart').classList.contains('is-active'),
        shop_single_ajax_add_to_cart: document.getElementById('pbcShopSingleAjaxAddToCart').classList.contains('is-active'),
        shop_single_sticky_add_to_cart: document.getElementById('pbcShopSingleStickyAddToCart').classList.contains('is-active'),
        shop_single_generic_content_after_meta: document.getElementById('pbcShopSingleGenericContentAfterMeta').value,
        shop_single_trust_badges_title: document.getElementById('pbcShopSingleTrustBadgesTitle').value,
        shop_single_trust_badges_image: document.getElementById('pbcShopSingleTrustBadgesImageUrl').value,
        shop_single_phone_help_box: document.getElementById('pbcShopSinglePhoneHelpBox').classList.contains('is-active'),
        shop_single_product_tabs_layout: document.getElementById('pbcShopSingleProductTabsLayout').value,
        shop_single_sticky_tabs: document.getElementById('pbcShopSingleStickyTabs').classList.contains('is-active'),
        shop_single_tab_icon_toggle: document.getElementById('pbcShopSingleTabIconToggle').classList.contains('is-active'),
        shop_single_brand_tab: document.getElementById('pbcShopSingleBrandTab').classList.contains('is-active'),
        shop_single_size_guide_tab: document.getElementById('pbcShopSingleSizeGuideTab').classList.contains('is-active'),
        shop_single_size_guide_tab_title: document.getElementById('pbcShopSingleSizeGuideTabTitle').value,
        shop_single_size_guide_content: document.getElementById('pbcShopSingleSizeGuideContent').value,
        shop_single_size_guide_html: document.getElementById('pbcShopSingleSizeGuideHtml').value,
        shop_single_faq_tab: document.getElementById('pbcShopSingleFaqTab').classList.contains('is-active'),
        shop_single_faq_tab_title: document.getElementById('pbcShopSingleFaqTabTitle').value,
        shop_single_faq_content: document.getElementById('pbcShopSingleFaqContent').value,
        shop_single_shipping_returns_tab: document.getElementById('pbcShopSingleShippingReturnsTab').classList.contains('is-active'),
        shop_single_shipping_returns_tab_title: document.getElementById('pbcShopSingleShippingReturnsTabTitle').value,
        shop_single_shipping_returns_content: document.getElementById('pbcShopSingleShippingReturnsContent').value,
        shop_single_related_items_columns: window.pbcInitialShopSingleRelatedItemsColumns || 'col-4',
        shop_single_recently_viewed: document.getElementById('pbcShopSingleRecentlyViewed').classList.contains('is-active'),
    };
}

/** پیش‌نمایش زنده‌ی «فروشگاه ‹ تنظیمات برای هر نوشته» — چیدمان/تگ عنوان/ستون مشابه‌ها/نوار چسبان/زبانه‌ها. */
function sendShopSingleSettingsPreview(draft, sendPreview) {
    sendPreview('shop_single', {
        layout: draft.shop_single_layout,
        titleTag: draft.shop_single_title_tag,
        relCols: draft.shop_single_related_items_columns,
        sticky: draft.shop_single_sticky_add_to_cart,
        sidebar: draft.shop_single_sidebar,
        countdownTitle: draft.shop_single_countdown_title,
        more: {
            disabledFeatures: draft.shop_single_disable_features || [],
            flexAdd: draft.shop_single_flexbox_add_to_cart,
            ajaxAdd: draft.shop_single_ajax_add_to_cart,
            genericHtml: draft.shop_single_generic_content_after_meta,
            trustTitle: draft.shop_single_trust_badges_title,
            trustImage: draft.shop_single_trust_badges_image,
            phoneBox: draft.shop_single_phone_help_box,
            recent: draft.shop_single_recently_viewed,
            liveVisitors: draft.shop_single_live_visitors,
            priced: draft.shop_single_priced_or_numeric,
        },
        tabs: {
            layout: draft.shop_single_product_tabs_layout,
            sticky: draft.shop_single_sticky_tabs,
            icons: draft.shop_single_tab_icon_toggle,
            brandOn: draft.shop_single_brand_tab,
            shipOn: draft.shop_single_shipping_returns_tab,
            shipTitle: draft.shop_single_shipping_returns_tab_title,
            shipContent: draft.shop_single_shipping_returns_content,
            sizeOn: draft.shop_single_size_guide_tab,
            sizeTitle: draft.shop_single_size_guide_tab_title,
            sizeContent: draft.shop_single_size_guide_content,
            sizeHtml: draft.shop_single_size_guide_html,
            faqOn: draft.shop_single_faq_tab,
            faqTitle: draft.shop_single_faq_tab_title,
            faqContent: draft.shop_single_faq_content,
            faqItems: draft.shop_single_faq_items,
        },
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wirePillToggle: Function,
 *          sendShopArchivePreview: Function}} deps
 *          sendShopArchivePreview وابستگی مشترک با «فروشگاه ‹ تنظیمات بایگانی» است — toggle «محصول
 *          قیمتی یا عددی؟» پیش‌نمایش هر دو بخش را با هم ارسال می‌کند (رفتار قبلی، بدون تغییر).
 */
export function initShopSingleSettingsSection({ draft, sendPreview, wireTextGridDropdown, wirePillToggle, sendShopArchivePreview, iframe }) {
    const sendShopSinglePreview = () => sendShopSingleSettingsPreview(draft, sendPreview);

    // «قالب تک‌محصول»: تغییر کل ساختار صفحه ⇒ پیش‌نمایش با query-reload آیفریم (همان الگوی «قالب تک‌نوشته»)
    const tplSel = document.getElementById('pbcShopSingleTemplate');
    if (tplSel && iframe) {
        tplSel.addEventListener('change', function () {
            draft.shop_single_template = this.value;
            try {
                const u = new URL(iframe.contentWindow.location.href);
                u.searchParams.set('bs_pv_product_tpl', this.value);
                iframe.src = u.pathname + u.search;
            } catch (e) { /* آیفریم روی دامنه‌ی دیگر نیست؛ بی‌اثر */ }
        });
    }
    // «ساخت قالب نمونه»: برگه‌ی پیش‌نویس می‌سازد، در فهرست انتخاب می‌کند (همان پیش‌نمایش بالا) و پیوند ویرایش را نشان می‌دهد.
    // ذخیره‌ی انتخاب مثل هر فیلد دیگر با «انتشار» کاستومایزر است.
    const tplCreate = document.getElementById('pbcShopSingleTemplateCreate');
    const tplEdit = document.getElementById('pbcShopSingleTemplateEdit');
    const showEdit = (val) => {
        const m = /^page:(\d+)$/.exec(val || '');
        if (!tplEdit || !tplCreate) return;
        tplEdit.style.display = m ? '' : 'none';
        if (m) tplEdit.href = tplCreate.dataset.editBase + '/' + m[1];
    };
    if (tplSel) {
        showEdit(tplSel.value);
        tplSel.addEventListener('change', function () { showEdit(this.value); });
    }
    if (tplCreate && tplSel) {
        tplCreate.addEventListener('click', async function () {
            tplCreate.disabled = true;
            try {
                const res = await fetch(tplCreate.dataset.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error('create failed');
                const opt = new Option(data.title, 'page:' + data.id);
                tplSel.add(opt);
                tplSel.value = opt.value;
                tplSel.dispatchEvent(new Event('change'));
            } catch (e) {
                tplCreate.textContent = 'خطا';
                setTimeout(() => { tplCreate.textContent = 'ساخت'; }, 2000);
            } finally {
                tplCreate.disabled = false;
            }
        });
    }

    wireTextGridDropdown('pbcShopSingleSidebarBtn', 'pbcShopSingleSidebarMenu', 'pbcShopSingleSidebarBtnLabel', 'shop-single-sidebar', 'shop_single_sidebar');
    document.getElementById('pbcShopSingleLayout').addEventListener('change', function () {
        draft.shop_single_layout = this.value;
    });
    document.getElementById('pbcShopSingleTitleTag').addEventListener('change', function () {
        draft.shop_single_title_tag = this.value;
    });
    document.getElementById('pbcShopSingleLiveVisitors').addEventListener('change', function () {
        draft.shop_single_live_visitors = this.value;
        this.title = this.options[this.selectedIndex].text;
    });
    document.getElementById('pbcShopSingleCountdownTitle').addEventListener('input', function () {
        draft.shop_single_countdown_title = this.value;
        setTimeout(sendShopSinglePreview, 0);
    });
    document.querySelectorAll('[data-shop-single-disable-feature]').forEach(el => {
        el.addEventListener('change', () => {
            draft.shop_single_disable_features = Array.from(document.querySelectorAll('[data-shop-single-disable-feature]:checked')).map(e => e.dataset.shopSingleDisableFeature);
        });
    });
    wirePillToggle('pbcShopSinglePricedOrNumeric', 'shop_single_priced_or_numeric');
    document.getElementById('pbcShopSinglePricedOrNumeric').addEventListener('click', () => setTimeout(() => { sendShopSinglePreview(); sendShopArchivePreview(); }, 0));
    document.getElementById('pbcShopSingleLiveVisitors').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSidebarMenu').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    // پیش‌نمایش زنده‌ی ویژگی‌های گالری/سبد/بلوک‌های محتوایی صفحه‌ی محصول (draft قبلاً به‌روز شده)
    document.querySelectorAll('[data-shop-single-disable-feature]').forEach(el => el.addEventListener('change', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleFlexboxAddToCart', 'pbcShopSingleAjaxAddToCart', 'pbcShopSinglePhoneHelpBox', 'pbcShopSingleRecentlyViewed'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleGenericContentAfterMeta', 'pbcShopSingleTrustBadgesTitle', 'pbcShopSingleTrustBadgesImageUrl'].forEach(id => { const el = document.getElementById(id); if (el) el.addEventListener('input', () => setTimeout(sendShopSinglePreview, 0)); });
    wirePillToggle('pbcShopSingleFlexboxAddToCart', 'shop_single_flexbox_add_to_cart');
    wirePillToggle('pbcShopSingleAjaxAddToCart', 'shop_single_ajax_add_to_cart');
    wirePillToggle('pbcShopSingleStickyAddToCart', 'shop_single_sticky_add_to_cart');
    // پیش‌نمایش زنده‌ی صفحه‌ی تک محصول (draft قبلاً توسط wire*/change به‌روز شده)
    ['pbcShopSingleLayout', 'pbcShopSingleTitleTag'].forEach(id => document.getElementById(id).addEventListener('change', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleRelatedItemsColumnsMenu').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleStickyAddToCart').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleProductTabsLayout').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    ['pbcShopSingleStickyTabs', 'pbcShopSingleShippingReturnsTab'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    ['pbcShopSingleShippingReturnsTabTitle', 'pbcShopSingleShippingReturnsContent'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleGenericContentAfterMeta').addEventListener('input', function () {
        draft.shop_single_generic_content_after_meta = this.value;
    });
    // «فروشگاه ‹ تنظیمات برای هر نوشته» — ادامه (Capture۱۴۶).
    document.getElementById('pbcShopSingleTrustBadgesTitle').addEventListener('input', function () {
        draft.shop_single_trust_badges_title = this.value;
    });
    // «تصویر کارت‌های ایمن»: فایل واقعی روی سرور با کوچک‌سازی خودکار
    // (uploadShopSingleTrustBadgesImage، بلندترین ضلع ۱۲۰۰) — نه data-URI؛
    // عیناً الگوی «فروشگاه ‹ تنظیمات بایگانی» ‹ «تصویر دلخواه».
    document.getElementById('pbcShopSingleTrustBadgesImagePick').addEventListener('click', () => document.getElementById('pbcShopSingleTrustBadgesImageFile').click());
    document.getElementById('pbcShopSingleTrustBadgesImageFile').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const pick = document.getElementById('pbcShopSingleTrustBadgesImagePick');
        pick.textContent = '…'; pick.disabled = true;
        uploadBrandingImage(file, window.pbcShopSingleTrustBadgesImageUploadUrl, 1200)
            .then(url => {
                document.getElementById('pbcShopSingleTrustBadgesImageUrl').value = url;
                draft.shop_single_trust_badges_image = url;
                sendShopSinglePreview();
            })
            .catch(err => alert(err.message))
            .finally(() => { pick.textContent = 'بارگذاری'; pick.disabled = false; this.value = ''; });
    });
    wirePillToggle('pbcShopSinglePhoneHelpBox', 'shop_single_phone_help_box');
    document.getElementById('pbcShopSingleProductTabsLayout').addEventListener('change', function () {
        draft.shop_single_product_tabs_layout = this.value;
    });
    wirePillToggle('pbcShopSingleStickyTabs', 'shop_single_sticky_tabs');
    document.getElementById('pbcShopSingleTabIconToggle').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleBrandTab').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    wirePillToggle('pbcShopSingleTabIconToggle', 'shop_single_tab_icon_toggle');
    wirePillToggle('pbcShopSingleBrandTab', 'shop_single_brand_tab');
    wirePillToggle('pbcShopSingleSizeGuideTab', 'shop_single_size_guide_tab');
    document.getElementById('pbcShopSingleSizeGuideHtml').addEventListener('input', function () { draft.shop_single_size_guide_html = this.value; setTimeout(sendShopSinglePreview, 0); });
    document.getElementById('pbcShopSingleSizeGuideTab').addEventListener('click', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideTabTitle').addEventListener('input', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideContent').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleSizeGuideTabTitle').addEventListener('input', function () {
        draft.shop_single_size_guide_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleSizeGuideContent').addEventListener('change', function () {
        draft.shop_single_size_guide_content = this.value;
    });
    wirePillToggle('pbcShopSingleFaqTab', 'shop_single_faq_tab');
    // لیست پرسش/پاسخ «سوالات متداول» (repeater)
    function renderFaqItems() {
        const box = document.getElementById('pbcShopSingleFaqItems');
        box.innerHTML = '';
        draft.shop_single_faq_items.forEach((it, i) => {
            const row = document.createElement('div');
            row.style.cssText = 'border:1px solid #333e4d;border-radius:6px;padding:8px;margin-bottom:6px';
            row.innerHTML = '<div style="display:flex;gap:6px;margin-bottom:6px"><input type="text" class="pb-input" data-faq-q maxlength="200" placeholder="پرسش" style="flex:1"><button type="button" class="pbc-btn-small" data-faq-del title="حذف" style="flex:none">✕</button></div><textarea class="pb-input" data-faq-a maxlength="2000" placeholder="پاسخ" style="width:100%;min-height:60px;height:auto"></textarea>';
            row.querySelector('[data-faq-q]').value = it.q || '';
            row.querySelector('[data-faq-a]').value = it.a || '';
            row.querySelector('[data-faq-q]').addEventListener('input', function () { draft.shop_single_faq_items[i].q = this.value; setTimeout(sendShopSinglePreview, 0); });
            row.querySelector('[data-faq-a]').addEventListener('input', function () { draft.shop_single_faq_items[i].a = this.value; setTimeout(sendShopSinglePreview, 0); });
            row.querySelector('[data-faq-del]').addEventListener('click', () => { draft.shop_single_faq_items.splice(i, 1); renderFaqItems(); sendShopSinglePreview(); });
            box.appendChild(row);
        });
    }
    renderFaqItems();
    document.getElementById('pbcShopSingleFaqAdd').addEventListener('click', () => {
        if (draft.shop_single_faq_items.length >= 50) return;
        draft.shop_single_faq_items.push({ q: '', a: '' });
        renderFaqItems();
        sendShopSinglePreview();
    });
    ['pbcShopSingleFaqTab'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendShopSinglePreview, 0)));
    document.getElementById('pbcShopSingleFaqTabTitle').addEventListener('input', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleFaqContent').addEventListener('change', () => setTimeout(sendShopSinglePreview, 0));
    document.getElementById('pbcShopSingleFaqTabTitle').addEventListener('input', function () {
        draft.shop_single_faq_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleFaqContent').addEventListener('change', function () {
        draft.shop_single_faq_content = this.value;
    });
    wirePillToggle('pbcShopSingleShippingReturnsTab', 'shop_single_shipping_returns_tab');
    document.getElementById('pbcShopSingleShippingReturnsTabTitle').addEventListener('input', function () {
        draft.shop_single_shipping_returns_tab_title = this.value;
    });
    document.getElementById('pbcShopSingleShippingReturnsContent').addEventListener('input', function () {
        draft.shop_single_shipping_returns_content = this.value;
    });
    wireTextGridDropdown('pbcShopSingleRelatedItemsColumnsBtn', 'pbcShopSingleRelatedItemsColumnsMenu', 'pbcShopSingleRelatedItemsColumnsBtnLabel', 'shop-single-related-items-columns', 'shop_single_related_items_columns');
    wirePillToggle('pbcShopSingleRecentlyViewed', 'shop_single_recently_viewed');
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendShopSingleSettingsPreview(draft, sendPreview) {
    sendShopSingleSettingsPreview(draft, sendPreview);
}
