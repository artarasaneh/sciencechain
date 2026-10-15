// «عمومی ‹ صفحه خطا ۴۰۴» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/page-404.blade.php

/** کلیدهای draft — spread در همون جای قبلی. */
export function page404Draft() {
    return {
        page_404_description: window.pbcInitialPage404Description || '',
        page_404_button_text: window.pbcInitialPage404ButtonText || '',
        page_404_page: window.pbcInitialPage404Page || '',
    };
}

/**
 * آدرس ۴۰۴ واقعیِ آیفریم پیش‌نمایش + «برگه ۴۰۴» انتخاب‌شده‌ی منتشرنشده (App\Support\Page404::PREVIEW_PARAM).
 * @param {Object} draft
 * @returns {string}
 */
export function page404PreviewUrl(draft) {
    return '/__bsc-404-preview__?bsc_404_page=' + encodeURIComponent(draft.page_404_page || '');
}

/**
 * توضیحات/دکمه (پیش‌نمایش زنده) + «برگه ۴۰۴» (بارگذاری دوباره‌ی آیفریم ۴۰۴).
 * @param {{draft: Object, sendPreview: Function, iframe: HTMLIFrameElement}} deps
 */
export function initPage404Section({ draft, sendPreview, iframe }) {
    // آدرس ۴۰۴ واقعیِ آیفریم پیش‌نمایش + «برگه ۴۰۴» انتخاب‌شده‌ی منتشرنشده (App\Support\Page404::PREVIEW_PARAM)
    /* ═════════════════════ «عمومی ‹ صفحه خطا ۴۰۴» (Capture #198) ═════════════════════
       برخلاف بقیه‌ی این پنل، این دو فیلد واقعاً به errors/404.blade.php
       همین قالب وصلن (نه فقط UI+ذخیره). */
    document.getElementById('pbc404Description').addEventListener('input', function () {
        draft.page_404_description = this.value;
        sendPreview('page_404_description', this.value);
    });
    document.getElementById('pbc404ButtonText').addEventListener('input', function () {
        draft.page_404_button_text = this.value;
        sendPreview('page_404_button_text', this.value);
    });
    // «برگه ۴۰۴» (App\Support\Page404): محتوا سمت سرور رندر می‌شه، پس پیش‌نمایش زنده = بارگذاری دوباره‌ی
    // همون ۴۰۴ آیفریم با انتخاب منتشرنشده (پارامتر bsc_404_page — فقط برای ادمین معتبره).
    // توضیحات/دکمه فقط مال ۴۰۴ پیش‌فرض قالب‌ان ⇒ با انتخاب یک برگه پنهان می‌شن.
    const page404DefaultFields = document.getElementById('pbc404DefaultFields');
    document.getElementById('pbc404PageSelect').addEventListener('change', function () {
        draft.page_404_page = this.value;
        page404DefaultFields.style.display = this.value === '' ? '' : 'none';
        iframe.src = page404PreviewUrl(draft);
    });
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendPage404Preview(draft, sendPreview) {
    sendPreview('page_404_description', draft.page_404_description);
    sendPreview('page_404_button_text', draft.page_404_button_text);
}
