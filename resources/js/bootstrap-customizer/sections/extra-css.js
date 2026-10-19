// «CSS اضافی» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه. هیچ GSE_TARGETS ندارد (یک textarea ساده با CodeMirror).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/extra-css.blade.php
//
// ⚠️ `customCss`/`customText`/`customIcon` در `gseDefaultData()` (بوت‌استرپ کاستومایزر.js، بخش پاپ‌آپ GSE)
// یک فیلد کاملاً جدا و بی‌ربط است («ویژگی‌های دلخواه»ی per-element، نه این بخش) — عمداً دست نخورد.

import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/mode/css/css.js';

let cssEditor = null;
let cssDebounceTimer = null;

/** کلید draft — spread در همون جای قبلی. */
export function extraCssDraft() {
    return {
        custom_css: window.pbcInitialCustomCss || '',
    };
}

/**
 * نصب CodeMirror روی `pbcCustomCssTextarea` موقع اولین ورود به این صفحه؛ بازگشت‌های بعدی فقط
 * `refresh()` می‌شن (ابعاد اشتباه روی المان قبلاً `display:none`، همون رفع «ابعاد اشتباه روی المان
 * مخفی»ی ArtMentor/`_pbInitCodeMirror`). از `showPage('extra-css')` صدا زده می‌شه.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initExtraCssEditor({ draft, sendPreview }) {
    const textareaEl = document.getElementById('pbcCustomCssTextarea');
    if (!textareaEl) return;
    if (cssEditor) {
        setTimeout(() => cssEditor.refresh(), 30);
        return;
    }
    cssEditor = CodeMirror.fromTextArea(textareaEl, {
        mode: 'css',
        theme: 'default',
        lineNumbers: true,
        lineWrapping: true,
        tabSize: 2,
        indentUnit: 2,
        direction: 'ltr',
    });
    cssEditor.setSize('100%', 260);
    cssEditor.on('change', () => {
        const css = cssEditor.getValue();
        draft.custom_css = css;
        clearTimeout(cssDebounceTimer);
        cssDebounceTimer = setTimeout(() => sendPreview('custom_css', css), 250);
    });
}

/** ارسال دوباره بعد از ناوبری داخل آیفریم. */
export function resendExtraCssPreview(draft, sendPreview) {
    sendPreview('custom_css', draft.custom_css);
}
