// «هویت سایت» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل: کلیدهای draft، رفتار پنل
// (عنوان/معرفی/آیکون) و ارسال پیش‌نمایش (debounce روی کل صفحه، همون الگوی قبل از جداسازی —
// این صفحه GSE_TARGETS ندارد). bootstrap-customizer.js فقط import و صدا می‌زند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/site-identity.blade.php
import { uploadBrandingImage } from '../branding-image-upload.js';

// بلندترین ضلع آیکون — آینه‌ی App\Support\SiteIdentity::storeIcon (طبق متن راهنمای خودِ پنل:
// «باید مربع شکل باشد، حداقل ۵۱۲ در ۵۱۲ پیکسل باشد» — تفسیر گزارش‌شده نه حدس: همان عدد مرجع پنل).
const SITE_IDENTITY_ICON_MAX_SIDE = 512;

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
 * عنوان/معرفی: input های ساده. نمادک سایت: آپلود واقعی (uploadBrandingImage — نه data-URI با سقف
 * ~۳۰–۴۰KB؛ audit دوم ۲۰۲۶-۱۰-۱۷) + الگوی پیش‌نمایش/حذف «سربرگ ‹ لوگو» — با یک تفاوت: برچسب دکمه‌ی
 * انتخاب («انتخاب آیکون سایت» ↔ «تغییر تصویر») طبق تصریح دقیق کاربر با وجود/عدم‌وجود تصویر عوض می‌شه.
 * کادر آدرس مخفی (`pbcSiteIdentityIconUrl`) همچنان آدرس دستی/data-URI قدیمی را قبول می‌کند.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initSiteIdentitySection({ draft, sendPreview }) {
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
    const urlEl = document.getElementById('pbcSiteIdentityIconUrl');
    const fileEl = document.getElementById('pbcSiteIdentityIconFile');
    const pickEl = document.getElementById('pbcSiteIdentityIconPick');
    urlEl.addEventListener('input', () => { draft.site_identity_icon = urlEl.value; syncSiteIdentityIconPreview(urlEl.value); });
    pickEl.addEventListener('click', () => { fileEl.value = ''; fileEl.click(); });
    fileEl.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const label = pickEl.textContent;
        pickEl.textContent = '…'; pickEl.disabled = true;
        uploadBrandingImage(file, window.pbcSiteIdentityIconUploadUrl, SITE_IDENTITY_ICON_MAX_SIDE)
            .then(url => {
                urlEl.value = url;
                draft.site_identity_icon = url;
                syncSiteIdentityIconPreview(url);
            })
            .catch(err => alert(err.message))
            .finally(() => { pickEl.textContent = label; pickEl.disabled = false; fileEl.value = ''; });
    });
    document.getElementById('pbcSiteIdentityIconRemove').addEventListener('click', () => {
        urlEl.value = '';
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
