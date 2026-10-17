// «هویت سایت» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل: کلیدهای draft، رفتار پنل
// (عنوان/معرفی/آیکون) و ارسال پیش‌نمایش (debounce روی کل صفحه، همون الگوی قبل از جداسازی —
// این صفحه GSE_TARGETS ندارد). bootstrap-customizer.js فقط import و صدا می‌زند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/site-identity.blade.php

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft با spread،
 * دقیقاً همون جای قبلی.
 */
export function siteIdentityDraft() {
    return {
        site_identity_title: document.getElementById('pbcSiteIdentityTitle').value,
        site_identity_tagline: document.getElementById('pbcSiteIdentityTagline').value,
        site_identity_icon: document.getElementById('pbcSiteIdentityIconUrl').value,
    };
}

/** پیش‌نمایش زنده‌ی «هویت سایت» — هم به‌عنوان send (debounce روی کل صفحه) هم resend بعد از لود آیفریم. */
function sendSiteIdentityPreview(draft, sendPreview) {
    sendPreview('site_identity', { title: draft.site_identity_title, tagline: draft.site_identity_tagline, icon: draft.site_identity_icon });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * عنوان/معرفی: input های ساده. نمادک سایت: عیناً همون `wireImageUploadField` (data-URI، مشترک
 * بوت‌استرپ-کاستومایزر.js) + الگوی پیش‌نمایش/حذف «سربرگ ‹ لوگو» — با یک تفاوت: برچسب دکمه‌ی
 * انتخاب («انتخاب آیکون سایت» ↔ «تغییر تصویر») طبق تصریح دقیق کاربر با وجود/عدم‌وجود تصویر عوض می‌شه.
 * @param {{draft: Object, sendPreview: Function, wireImageUploadField: Function}} deps
 */
export function initSiteIdentitySection({ draft, sendPreview, wireImageUploadField }) {
    document.getElementById('pbcSiteIdentityTitle').addEventListener('input', function () {
        draft.site_identity_title = this.value;
    });
    document.getElementById('pbcSiteIdentityTagline').addEventListener('input', function () {
        draft.site_identity_tagline = this.value;
    });
    function syncSiteIdentityIconPreview(val) {
        const wrap = document.getElementById('pbcSiteIdentityIconPreview');
        const img = document.getElementById('pbcSiteIdentityIconPreviewImg');
        const pickBtn = document.getElementById('pbcSiteIdentityIconPick');
        if (val) { img.src = val; wrap.style.display = ''; pickBtn.textContent = 'تغییر تصویر'; }
        else { wrap.style.display = 'none'; pickBtn.textContent = 'انتخاب آیکون سایت'; }
    }
    wireImageUploadField('pbcSiteIdentityIconPick', 'pbcSiteIdentityIconFile', 'pbcSiteIdentityIconUrl', 'site_identity_icon', syncSiteIdentityIconPreview);
    document.getElementById('pbcSiteIdentityIconRemove').addEventListener('click', () => {
        document.getElementById('pbcSiteIdentityIconUrl').value = '';
        draft.site_identity_icon = '';
        syncSiteIdentityIconPreview('');
    });

    // پیش‌نمایش زنده: دلگیشن روی کل صفحه‌ی پنل (الگوی قدیمی‌تر این بخش، قبل از جداسازی؛ عیناً
    // دست‌نخورده نگه داشته شد — ۲۰۰ms debounce روی هر click/input/change داخل پنل).
    const send = () => sendSiteIdentityPreview(draft, sendPreview);
    ['click', 'input', 'change'].forEach(ev => document.querySelector('[data-page="site-identity"]').addEventListener(ev, () => setTimeout(send, 200)));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md).
 */
export function resendSiteIdentityPreview(draft, sendPreview) {
    sendSiteIdentityPreview(draft, sendPreview);
}
