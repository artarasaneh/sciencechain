// «عمومی ‹ بارگذاری صفحه» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-loading.blade.php

// GSE_TARGETS['page-loading-loader'|'page-loading-bg'] — طبق قانون ۴.۸
// RULES.md، جدا شده از bootstrap-customizer.js (که GSE_TARGETS اصلی رو
// تعریف می‌کنه) و اونجا با Object.assign(GSE_TARGETS, PAGE_LOADING_GSE_TARGETS)
// merge می‌شه.
//
// صفحه‌ی «عمومی ‹ بارگذاری صفحه» — بخش «طرح»، دو کاشی: بارگذاری صفحه
// (خودِ loader/آیکون داخل overlay) و پس‌زمینه (خودِ overlay تمام‌صفحه).
export const PAGE_LOADING_GSE_TARGETS = {
    'page-loading-loader': { label: 'بارگذاری صفحه', hasHover: false, hasDisplay: true, selector: '.bsc-pl-loader', draftKey: 'page_loading_loader_style' },
    'page-loading-bg':     { label: 'پس‌زمینه',       hasHover: false, hasDisplay: true, selector: '.bsc-pl', draftKey: 'page_loading_bg_style' },
};

/** کلیدهای draft — spread در همون جای قبلی. */
export function pageLoadingDraft() {
    return {
        page_loading_enabled: !!window.pbcInitialPageLoadingEnabled,
        page_loading_effect: window.pbcInitialPageLoadingEffect || 'fade',
        page_loading_type: window.pbcInitialPageLoadingType || 'image',
        page_loading_image: window.pbcInitialPageLoadingImage || '',
    };
}

/**
 * سوییچ/افکت/نوع/تصویر + پیش‌نمایش زنده (نمایش کوتاه پوشش). عمداً resend آیفریم ندارد (همان رفتار قبلی: هر ناوبری پوشش را دوباره نشان نمی‌دهد).
 * @param {{draft: Object, sendPreview: Function, wireImageUploadField: Function}} deps
 */
export function initPageLoadingSection({ draft, sendPreview, wireImageUploadField }) {
    /* ═════════════════════ «عمومی ‹ بارگذاری صفحه» (Capture #196/#197) ═════════════════════
       سوییچ اصلی نمایش/عدم‌نمایش بقیه‌ی فیلدها رو کنترل می‌کنه؛ فیلد
       «تصویر» فقط وقتی «نوع» روی «تصویر»ه نشون داده می‌شه. */
    const pageLoadingFields = document.getElementById('pbcPageLoadingFields');
    const pageLoadingEnabled = document.getElementById('pbcPageLoadingEnabled');
    pageLoadingFields.style.display = draft.page_loading_enabled ? '' : 'none';
    pageLoadingEnabled.addEventListener('change', function () {
        draft.page_loading_enabled = this.checked;
        pageLoadingFields.style.display = this.checked ? '' : 'none';
    });

    document.getElementById('pbcPageLoadingEffect').addEventListener('change', function () {
        draft.page_loading_effect = this.value;
    });

    const pageLoadingImageField = document.getElementById('pbcPageLoadingImageField');
    document.getElementById('pbcPageLoadingType').addEventListener('change', function () {
        draft.page_loading_type = this.value;
        pageLoadingImageField.style.display = this.value === 'image' ? '' : 'none';
    });

    // پیش‌نمایش زنده‌ی «بارگذاری صفحه» (نمایش کوتاه پوشش + افکت خروج)
    function sendPageLoadingPreview() {
        sendPreview('page_loading', { enabled: draft.page_loading_enabled, effect: draft.page_loading_effect, type: draft.page_loading_type, image: draft.page_loading_image });
    }
    pageLoadingEnabled.addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    document.getElementById('pbcPageLoadingEffect').addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    document.getElementById('pbcPageLoadingType').addEventListener('change', () => setTimeout(sendPageLoadingPreview, 0));
    wireImageUploadField('pbcPageLoadingImagePick', 'pbcPageLoadingImageFile', 'pbcPageLoadingImageUrl', 'page_loading_image', () => sendPageLoadingPreview());
}
