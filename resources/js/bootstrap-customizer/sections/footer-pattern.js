// «پاورقی ‹ پاورقی (الگوی دلخواه)» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، listenerهای ۲ دراپ‌داون، ارسال پیش‌نمایش زنده‌ی الگو و resend بعد از هر لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه (هر تابع دقیقاً در نقطه‌ی قبلیِ خودش،
// تا ترتیب ثبت listenerها عوض نشه). این بخش GSE_TARGETS نداره.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/footer-pattern.blade.php

/**
 * کلیدهای draft دو دراپ‌داون — داخل literal اصلی draft با spread، دقیقاً همون جای قبلی
 * (بعد از کلیدهای «سربرگ ‹ الگوی دلخواه»، قبل از «سربرگ چسبان»).
 * @returns {Object}
 */
export function footerPatternDraft() {
    return {
        footer_pattern_select: document.getElementById('pbcFooterPatternSelect').value,
        footer_pattern_tablet_mobile: document.getElementById('pbcFooterPatternTabletMobile').value,
    };
}

/**
 * listenerهای draft دو دراپ‌داون — همون نقطه‌ی قبلی (بلافاصله بعد از initHeaderPatternSection).
 * @param {{draft: Object}} deps
 */
export function initFooterPatternSection({ draft }) {
    document.getElementById('pbcFooterPatternSelect').addEventListener('change', function () {
        draft.footer_pattern_select = this.value;
    });
    document.getElementById('pbcFooterPatternTabletMobile').addEventListener('change', function () {
        draft.footer_pattern_tablet_mobile = this.value;
    });
}

/**
 * پیش‌نمایش زنده‌ی «الگوی دلخواه» پاورقی (همون پیام قبلی؛ شاخه‌ی مشترک header_pattern/footer_pattern
 * در listener لایوت قالب) — همون نقطه‌ی قبلی، بعد از listenerهای draft.
 * @param {{sendPreview: Function}} deps
 */
export function initFooterPatternLivePreview({ sendPreview }) {
    [['pbcFooterPatternSelect', 'pbcFooterPatternTabletMobile', 'footer_pattern']].forEach(([a, b, f]) => {
        [a, b].forEach(id => document.getElementById(id).addEventListener('change', () => sendPreview(f, { desktop: document.getElementById(a).value, mobile: document.getElementById(b).value })));
    });
}

/**
 * 🐛 قانون ۴.۱: پیش‌نمایش زنده‌ی دو دراپ‌داون قبلاً در بلوک iframe load دوباره ارسال نمی‌شد، پس با ناوبری
 * داخل آیفریم الگوی انتخاب‌شده‌ی منتشرنشده گم می‌شد. از داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendFooterPatternPreview(draft, sendPreview) {
    sendPreview('footer_pattern', { desktop: draft.footer_pattern_select, mobile: draft.footer_pattern_tablet_mobile });
}
