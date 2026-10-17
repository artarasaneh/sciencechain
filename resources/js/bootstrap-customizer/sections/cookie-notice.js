// «عمومی ‹ پیغام کوکی» (بوت‌استرپ کاستومایزر) — رضایت کوکی GDPR. JS مخصوص این بخش (RULES.md ۴.۱۰).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/cookie-notice.blade.php

/**
 * کلیدهای draft این بخش (مقدار اولیه از window.pbcInitialCookie، ساخته‌شده در bootstrap-customizer.blade.php).
 * @returns {Object}
 */
export function cookieNoticeDraft() {
    const c = window.pbcInitialCookie || {};
    const d = { cookie_notice_position: c.cookie_notice_position || 'disabled' };
    Object.keys(c).forEach(k => { if (k !== 'cookie_notice_position') d[k] = c[k]; });
    return d;
}

/**
 * مقدار پیش‌نمایش زنده = همان شکل App\Support\CookieConsent::config() (بدون پیشوند cookie_).
 * @param {Object} draft
 * @returns {Object}
 */
function cookiePreviewValue(draft) {
    const v = { position: draft.cookie_notice_position };
    Object.keys(draft).forEach(k => {
        if (k.startsWith('cookie_') && k !== 'cookie_notice_position') v[k.slice(7)] = draft[k];
    });
    v.policy_url = (window.pbcCookiePolicyUrls || {})[draft.cookie_policy_page] || '';
    return v;
}

/**
 * listenerهای پنل: موقعیت (+ پنهان کردن بقیه وقتی غیرفعال)، مدت اعتبار، آیکون شناور، برگه‌ی سیاست، همه‌ی متن‌ها،
 * «رضایت دوباره از همه» (فقط یک‌بار در هر انتشار نسخه را بالا می‌برد). همه پیش‌نمایش زنده دارند (RULES.md ۴.۱).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initCookieNoticeSection({ draft, sendPreview }) {
    const send = () => sendPreview('cookie_notice', cookiePreviewValue(draft));
    const fields = document.getElementById('pbcCookieFields');
    document.getElementById('pbcCookieNoticePosition').addEventListener('change', function () {
        draft.cookie_notice_position = this.value;
        fields.style.display = this.value === 'disabled' ? 'none' : '';
        send();
    });
    // 🐛 ۲۰۲۶-۱۰-۱۷: عدد بزرگ‌تر از سقف (CookieConsent::MAX_DAYS) کل «انتشار» رو ۴۲۲ می‌کرد ⇒ محدود به بازه‌ی باکس
    const cookieDays = document.getElementById('pbcCookieDays');
    cookieDays.addEventListener('input', function () {
        const n = Math.round(+this.value);
        if (this.value.trim() === '' || !Number.isFinite(n)) return;
        draft.cookie_days = Math.min(+this.max, Math.max(+this.min || 1, n));
    });
    cookieDays.addEventListener('change', function () { this.value = draft.cookie_days; });
    document.getElementById('pbcCookieFab').addEventListener('change', function () {
        draft.cookie_fab = this.checked;
        send();
    });
    document.getElementById('pbcCookiePolicyPage').addEventListener('change', function () {
        draft.cookie_policy_page = this.value;
        send();
    });
    document.querySelectorAll('[data-cookie-text]').forEach(el => {
        el.addEventListener('input', function () {
            draft['cookie_' + this.dataset.cookieText] = this.value;
            send();
        });
    });
    const initialVersion = draft.cookie_version || 1;
    document.getElementById('pbcCookieRenew').addEventListener('click', function () {
        draft.cookie_version = initialVersion + 1;
        document.getElementById('pbcCookieVersionLabel').textContent = draft.cookie_version;
        this.disabled = true;
        send();
    });
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم (بلوک iframe load).
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendCookieNoticePreview(draft, sendPreview) {
    sendPreview('cookie_notice', cookiePreviewValue(draft));
}
