// «سربرگ ‹ لوگو» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کاشی‌های GSE، کلیدهای draft، رفتار پنل و ارسال دوباره‌ی پیش‌نمایش بعد از
// لود آیفریم. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php
//
// «لوگو» یک override واقعیه (طبق تصمیم صریح کاربر): وقتی ست بشه، جایگزین
// لوگوی سراسری سایت روی همین قالب می‌شه؛ خالی‌کردنش (×) برمی‌گردونه به لوگوی
// پیش‌فرض. «لوگوی جایگزین» تصویر المان «لوگوی جایگزین»ی نوار بالاست (رندر
// واقعی + پیش‌نمایش زنده).

// GSE_TARGETS['logo'|'logo-alt-text'] — بخش «طرح»، دو کاشی (تصمیم صریح کاربر،
// ۲۰۲۶-۱۰-۱۶): «لوگو» = تصویر لوگوی navbar-brand + تصویر المان «لوگو» در همه‌ی
// نوارها (بالا/اصلی/پائین/موبایل/پاورقی)؛ «لوگوی جایگزین» = تصویر المان «لوگوی
// جایگزین» در همه‌ی نوارها (لوگوی دوم، همون منطق لوگوی اول). قبلاً «لوگو» فقط
// navbar-brand (که با نوار اصلی مخفیه) و «لوگوی جایگزین» متن navbar-brand بود.
// کلید draft (logo_alt_text_style) عمداً عوض نشده تا داده‌ی ذخیره‌شده گم نشه.
// آینه‌ی سلکتورها: $bsGseSelectors/BSC_GSE_SELECTORS در layouts/app.blade.php قالب.
export const HEADER_LOGO_GSE_TARGETS = {
    'logo':          { label: 'لوگو',           hasHover: false, hasDisplay: true, selector: '.navbar-brand img, .bsc-topbar-el-logo img', draftKey: 'logo_style' },
    'logo-alt-text': { label: 'لوگوی جایگزین', hasHover: false, hasDisplay: true, selector: '.bsc-topbar-el-logo-alt img',                draftKey: 'logo_alt_text_style' },
};

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function headerLogoDraft() {
    return {
        header_logo_override: document.getElementById('pbcHeaderLogoUrl').value,
        header_logo_alt_image: document.getElementById('pbcHeaderLogoAltUrl').value,
    };
}

/**
 * «لوگوی جایگزین» (تصمیم صریح کاربر، ۲۰۲۶-۱۰-۱۶) تا تصویری براش آپلود/وارد نشه هیچ اثری نداره: روی سایت
 * المانش هیچی رندر نمی‌کنه (نه نام سایت، نه شعار — bs_render_topbar_element/bscRenderTopbarElement) و در
 * پنل همه‌ی بخش‌های مرتبطش غیرفعالن: کاشی «طرح ‹ لوگوی جایگزین»، گزینه‌ی «لوگوی جایگزین» دراپ‌داون «المان»
 * نوارها و فیلدهای المان‌های «لوگوی جایگزین» ازقبل‌گذاشته‌شده (fieldset.pbc-logo-alt-fields در
 * bootstrap-customizer.js). ظاهر غیرفعال = opacity .6، همون قرارداد .pbc-btn-publish:disabled.
 */
export function logoAltEnabled(draft) {
    return String(draft.header_logo_alt_image ?? '').trim() !== '';
}

/** اعمال وضعیت فعال/غیرفعال «لوگوی جایگزین» روی همه‌ی بخش‌های مرتبط پنل (بعد از هر تغییر آدرس). */
export function syncLogoAltAvailability(draft) {
    const on = logoAltEnabled(draft);
    document.querySelectorAll('.pbc-tile[data-gse-open="logo-alt-text"]').forEach(t => {
        t.classList.toggle('is-disabled', !on);
        t.title = on ? 'لوگوی جایگزین' : 'اول «لوگوی جایگزین» را بارگذاری کنید';
    });
    document.querySelectorAll('select[data-tb-field="type"] option[value="logo-alt"]').forEach(o => { o.disabled = !on; });
    document.querySelectorAll('fieldset.pbc-logo-alt-fields').forEach(f => { f.disabled = !on; });
}

// بلندترین ضلع لوگو — آینه‌ی App\Support\HeaderLogo::MAX_SIDE (سرور هم دوباره همین رو اعمال می‌کنه)
const LOGO_MAX_SIDE = 800;

/**
 * تصویر بیت‌مپی بزرگ رو قبل از ارسال در خودِ مرورگر کوچک می‌کنه (canvas) تا فایل‌های چند
 * مگابایتی به سقف upload_max_filesize هاست (معمولاً ۲MB در cPanel) نخورن. SVG/GIF (متحرک)
 * و تصویری که کوچک‌تر از سقفه دست نمی‌خوره؛ هر خطا ⇒ همون فایل اصلی (سرور هم کوچکش می‌کنه).
 * @param {File} file
 * @returns {Promise<Blob|File>}
 */
function shrinkLogoFile(file) {
    if (!/^image\/(png|jpeg|webp)$/.test(file.type)) return Promise.resolve(file);
    return new Promise(resolve => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            const scale = Math.min(1, LOGO_MAX_SIDE / Math.max(img.naturalWidth, img.naturalHeight));
            if (scale === 1) { resolve(file); return; }
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => resolve(blob || file), file.type, 0.9);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });
}

/**
 * دکمه‌ی «بارگذاری» لوگو: فایل واقعی به سرور (uploadHeaderLogo) — نه data-URI داخل DB با سقف
 * ~۳۰KB (wireImageUploadField مشترک). کادر آدرس همچنان آدرس دستی/قدیمی رو قبول می‌کنه.
 */
function wireLogoUploadField(draft, pickId, fileId, urlId, draftKey, onChange) {
    const urlEl = document.getElementById(urlId);
    const fileEl = document.getElementById(fileId);
    const pickEl = document.getElementById(pickId);
    urlEl.addEventListener('input', () => { draft[draftKey] = urlEl.value; onChange(urlEl.value); });
    // مقدار رو قبل از باز کردن دیالوگ خالی می‌کنیم تا انتخاب دوباره‌ی همون فایل هم change بده
    pickEl.addEventListener('click', () => { fileEl.value = ''; fileEl.click(); });
    fileEl.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const label = pickEl.textContent;
        pickEl.textContent = '…'; pickEl.disabled = true;
        shrinkLogoFile(file).then(blob => {
            const fd = new FormData();
            fd.append('file', blob, file.name);
            return fetch(window.pbcHeaderLogoUploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' }, body: fd });
        })
            .then(r => r.json().catch(() => ({ message: r.status === 413 ? 'حجم فایل از سقف مجاز سرور بیشتر است.' : 'بارگذاری ناموفق بود.' })).then(j => ({ ok: r.ok, j })))
            .then(({ ok, j }) => {
                if (!ok || !j.url) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'بارگذاری ناموفق بود.');
                urlEl.value = j.url;
                draft[draftKey] = j.url;
                onChange(j.url);
            })
            .catch(err => alert(err.message))
            .finally(() => { pickEl.textContent = label; pickEl.disabled = false; fileEl.value = ''; });
    });
}
/**
 * سیم‌کشی رفتار پنل (آپلود/آدرس/حذف لوگو، لوگوی جایگزین).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initHeaderLogoSection({ draft, sendPreview }) {
    function syncHeaderLogoPreview(val) {
        const wrap = document.getElementById('pbcHeaderLogoPreview');
        const img = document.getElementById('pbcHeaderLogoPreviewImg');
        if (val) { img.src = val; wrap.style.display = ''; } else { wrap.style.display = 'none'; }
        sendPreview('header_logo_override', val);
    }
    wireLogoUploadField(draft, 'pbcHeaderLogoPick', 'pbcHeaderLogoFile', 'pbcHeaderLogoUrl', 'header_logo_override', syncHeaderLogoPreview);
    document.getElementById('pbcHeaderLogoRemove').addEventListener('click', () => {
        document.getElementById('pbcHeaderLogoUrl').value = '';
        draft.header_logo_override = '';
        syncHeaderLogoPreview('');
    });
    wireLogoUploadField(draft, 'pbcHeaderLogoAltPick', 'pbcHeaderLogoAltFile', 'pbcHeaderLogoAltUrl', 'header_logo_alt_image', val => { sendPreview('header_logo_alt_image', val); syncLogoAltAvailability(draft); });
    syncLogoAltAvailability(draft);
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendHeaderLogoPreview(draft, sendPreview) {
    sendPreview('header_logo_override', draft.header_logo_override);
    sendPreview('header_logo_alt_image', draft.header_logo_alt_image);
}
