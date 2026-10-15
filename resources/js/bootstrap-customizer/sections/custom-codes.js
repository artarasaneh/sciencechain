// «عمومی ‹ کدهای دلخواه» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/custom-codes.blade.php

/** کلیدهای draft — spread در همون جای قبلی. */
export function customCodesDraft() {
    return {
        custom_codes_css: window.pbcInitialCustomCodesCss || '',
        custom_codes_js: window.pbcInitialCustomCodesJs || '',
        custom_codes_before_head: window.pbcInitialCustomCodesBeforeHead || '',
        custom_codes_before_body: window.pbcInitialCustomCodesBeforeBody || '',
    };
}

/**
 * ۴ textarea؛ فقط CSS پیش‌نمایش زنده دارد (JS/HTML خام عمداً نه — RULES.md ۴.۱ استثنا، دلیل در کامنت بدنه).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initCustomCodesSection({ draft, sendPreview }) {
    /* ───────────── «عمومی ‹ کدهای دلخواه» — ۴ فیلد جدا از «CSS اضافی» ─────────────
       فقط «کد CSS دلخواه» پیش‌نمایش زنده می‌گیره — CSS همیشه امن و
       بی‌ضرره برای اجرای مکرر روی هر keystroke (فقط جایگزینی یک تگ
       <style>). «کد JS دلخواه»/«قبل از بسته‌شدن head/body» عمداً پیش‌نمایش
       زنده نگرفتن: اجرای مکرر و تکراری اسکریپت دلخواه (یا تزریق HTML
       خام) روی هر keystroke می‌تونه اثرات جانبی جمع‌شونده/غیرقابل‌برگشت
       داشته باشه (event listener تکراری، بار جاوااسکریپت چندباره) —
       برخلاف CSS که هر بار کامل جایگزین می‌شه بدون اثر جانبی. */
    let customCodesCssDebounceTimer = null;
    [
        ['pbcCustomCodesCss', 'custom_codes_css'],
        ['pbcCustomCodesJs', 'custom_codes_js'],
        ['pbcCustomCodesBeforeHead', 'custom_codes_before_head'],
        ['pbcCustomCodesBeforeBody', 'custom_codes_before_body'],
    ].forEach(([elId, key]) => {
        document.getElementById(elId).addEventListener('input', function () {
            draft[key] = this.value;
            if (key === 'custom_codes_css') {
                clearTimeout(customCodesCssDebounceTimer);
                customCodesCssDebounceTimer = setTimeout(() => sendPreview('custom_codes_css', this.value), 250);
            }
        });
    });
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendCustomCodesPreview(draft, sendPreview) {
    sendPreview('custom_codes_css', draft.custom_codes_css);
}
