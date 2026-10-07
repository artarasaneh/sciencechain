// «سربرگ ‹ سربرگ (موبایل)» (بوت‌استرپ کاستومایزر) — JS مخصوص این بخش.
// سه ناحیه‌ی «اجزای سربرگ موبایل» نمونه‌ی 'mobilehdr' موتور مشترک نوارهاست (createElementZoneRepeater،
// فیلدهای ۲۰ نوع المان و کلون خودکار GSE_TARGETS 'topbar-*' → 'mobilehdr-*' همه مشترک‌ان و در
// bootstrap-customizer.js می‌مونن). wirePillToggle هم کمکی مشترکه و به‌صورت پارامتر میاد.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php

/**
 * GSE_TARGETS این بخش — در همون نقطه‌ی قبلی (بلافاصله بعد از حلقه‌ی کلون خودکار) و به همون ترتیب
 * صدا زده می‌شه تا ترتیب کلیدهای *_style در payload انتشار ثابت بمونه.
 * @param {Object} GSE_TARGETS
 */
export function registerHeaderMobileGseTargets(GSE_TARGETS) {
    // «سربرگ (موبایل)» (Capture98) طبق تصریح کاربر بخش «طرح‌های سطر»ش
    // همون ۵ کاشی رو داره ولی ۳ تای «چپ»/«راست»/«وسط» به «چپ‌چین»/
    // «راست‌چین»/«وسط‌چین» تغییر برچسب دادن (کلید/hasHover همون کلونِ
    // خودکار بالا می‌مونه، فقط این ۳ لیبل override می‌شن).
    GSE_TARGETS['mobilehdr-row-left'].label = 'چپ‌چین';
    GSE_TARGETS['mobilehdr-row-right'].label = 'راست‌چین';
    GSE_TARGETS['mobilehdr-row-center'].label = 'وسط‌چین';
    // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas بالایی» — طبق تصریح دقیق
    // کاربر، هیچ‌کدوم تب شناور ندارن.
    GSE_TARGETS['mobile-above-container']    = { label: 'کانتینر',                          hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_container_style' };
    GSE_TARGETS['mobile-above-account-icon'] = { label: 'تصویر یا آیکون حساب کاربری',        hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_account_icon_style' };
    GSE_TARGETS['mobile-above-search-input'] = { label: 'ورودی جستجو',                       hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_search_input_style' };
    GSE_TARGETS['mobile-above-search-icon']  = { label: 'آیکون جستجو',                       hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_above_search_icon_style' };
    // «سربرگ (موبایل)» ‹ «منوی کشویی Offcanvas زیرین» — طبق تصریح دقیق
    // کاربر، فقط «آیکون‌ها» تب شناور داره.
    GSE_TARGETS['mobile-below-container']  = { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_container_style' };
    GSE_TARGETS['mobile-below-text-style'] = { label: 'طرح متن',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_text_style' };
    GSE_TARGETS['mobile-below-social']     = { label: 'شبکه‌های اجتماعی',  hasHover: false, hasDisplay: true, selector: null, draftKey: 'mobile_below_social_style' };
    GSE_TARGETS['mobile-below-icons']      = { label: 'آیکون‌ها',          hasHover: true,  hasDisplay: true, selector: null, draftKey: 'mobile_below_icons_style' };
}

/**
 * کلیدهای draft این بخش (بدون سه ناحیه — اون‌ها رو خودِ سازنده‌ی ناحیه ست می‌کنه) — با spread
 * در همون جای قبلی literal اصلی draft.
 * @returns {Object}
 */
export function headerMobileDraft() {
    return {
        mobile_header_before: document.getElementById('pbcMobileHeaderBefore').value,
        mobile_header_after: document.getElementById('pbcMobileHeaderAfter').value,
        mobile_above_search_form_enabled: document.getElementById('pbcMobileAboveSearchFormEnabled').classList.contains('is-active'),
        mobile_above_account_enabled: document.getElementById('pbcMobileAboveAccountEnabled').classList.contains('is-active'),
        mobile_below_social_enabled: document.getElementById('pbcMobileBelowSocialEnabled').classList.contains('is-active'),
        mobile_below_color_mode: document.getElementById('pbcMobileBelowColorMode').value,
        mobile_below_custom_text: document.getElementById('pbcMobileBelowCustomText').value,
    };
}

/**
 * listenerهای پنل + پیش‌نمایش زنده — ترتیب ثبت عیناً همون قبلی.
 * @param {{draft: Object, sendPreview: Function, wirePillToggle: Function}} deps
 */
export function initHeaderMobileSection({ draft, sendPreview, wirePillToggle }) {
    document.getElementById('pbcMobileHeaderBefore').addEventListener('change', function () {
        draft.mobile_header_before = this.value;
    });
    document.getElementById('pbcMobileHeaderAfter').addEventListener('change', function () {
        draft.mobile_header_after = this.value;
    });
    wirePillToggle('pbcMobileAboveSearchFormEnabled', 'mobile_above_search_form_enabled');
    wirePillToggle('pbcMobileAboveAccountEnabled', 'mobile_above_account_enabled');
    wirePillToggle('pbcMobileBelowSocialEnabled', 'mobile_below_social_enabled');
    // پیش‌نمایش زنده‌ی «سربرگ ‹ موبایل» (منوی کشویی بالایی/زیرین + برگه‌ی قبل/بعد)
    function sendMobileOffcanvasPreview() { sendHeaderMobileOffcanvasPreview(draft, sendPreview); }
    ['pbcMobileAboveSearchFormEnabled', 'pbcMobileAboveAccountEnabled', 'pbcMobileBelowSocialEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendMobileOffcanvasPreview, 0)));
    document.getElementById('pbcMobileBelowColorMode').addEventListener('change', () => setTimeout(sendMobileOffcanvasPreview, 0));
    document.getElementById('pbcMobileBelowCustomText').addEventListener('input', () => setTimeout(sendMobileOffcanvasPreview, 0));
    document.getElementById('pbcMobileHeaderBefore').addEventListener('change', function () { sendPreview('mobile_header_pattern', { slot: 'before', select: this.value }); });
    document.getElementById('pbcMobileHeaderAfter').addEventListener('change', function () { sendPreview('mobile_header_pattern', { slot: 'after', select: this.value }); });
    document.getElementById('pbcMobileBelowColorMode').addEventListener('change', function () {
        draft.mobile_below_color_mode = this.value;
    });
    document.getElementById('pbcMobileBelowCustomText').addEventListener('input', function () {
        draft.mobile_below_custom_text = this.value;
    });
}

/**
 * «اجزای سربرگ موبایل» — طبق درخواست صریح کاربر («دقیقا شامل موارد و زیرمجموعه‌های ... در بخش
 * سربرگ»)، عیناً همون ۲۰ نوع المان، فقط برچسب دکمه‌های افزودن کوتاه‌تره (طبق عکس) و zonePrefix
 * مستقل `mobilehdr` داره. همون نقطه‌ی قبلی (بعد از نوارهای پاورقی) صدا زده می‌شه.
 * @param {{createElementZoneRepeater: Function}} deps
 */
export function initHeaderMobileZones({ createElementZoneRepeater }) {
    createElementZoneRepeater('pbcMobileHeaderLeftList', 'pbcMobileHeaderLeftAddBtn', window.pbcInitialMobileHeaderLeft, 'افزودن چپ', 'mobile_header_left', 'mobilehdr_left', 'mobilehdr');
    createElementZoneRepeater('pbcMobileHeaderCenterList', 'pbcMobileHeaderCenterAddBtn', window.pbcInitialMobileHeaderCenter, 'افزودن وسط چین', 'mobile_header_center', 'mobilehdr_center', 'mobilehdr');
    createElementZoneRepeater('pbcMobileHeaderRightList', 'pbcMobileHeaderRightAddBtn', window.pbcInitialMobileHeaderRight, 'افزودن راست', 'mobile_header_right', 'mobilehdr_right', 'mobilehdr');
}

/**
 * پیام 'mobile_offcanvas' (۵ تنظیم منوی کشویی) از روی draft.
 */
function sendHeaderMobileOffcanvasPreview(draft, sendPreview) {
    sendPreview('mobile_offcanvas', { aboveSearch: draft.mobile_above_search_form_enabled, aboveAccount: draft.mobile_above_account_enabled, belowSocial: draft.mobile_below_social_enabled, colorMode: draft.mobile_below_color_mode, customText: draft.mobile_below_custom_text });
}

/**
 * 🐛 قانون ۴.۱: پیش‌نمایش زنده‌ی «قبل/بعد از سربرگ» و منوی کشویی قبلاً در بلوک iframe load دوباره
 * ارسال نمی‌شد، پس با ناوبری داخل آیفریم به وضعیت منتشرشده برمی‌گشت. از داخل بلوک
 * iframe.addEventListener('load', ...) صدا زده می‌شه (سه ناحیه با حلقه‌ی مشترک نوارها از قبل ارسال می‌شدن).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendHeaderMobilePreview(draft, sendPreview) {
    sendPreview('mobile_header_pattern', { slot: 'before', select: draft.mobile_header_before });
    sendPreview('mobile_header_pattern', { slot: 'after', select: draft.mobile_header_after });
    sendHeaderMobileOffcanvasPreview(draft, sendPreview);
}
