// «سربرگ ‹ لوگو» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کاشی‌های GSE، کلیدهای draft، رفتار پنل و ارسال دوباره‌ی پیش‌نمایش بعد از
// لود آیفریم. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/header-logo.blade.php
//
// «لوگو» یک override واقعیه (طبق تصمیم صریح کاربر): وقتی ست بشه، جایگزین
// لوگوی سراسری سایت روی همین قالب می‌شه؛ خالی‌کردنش (×) برمی‌گردونه به لوگوی
// پیش‌فرض. «لوگوی جایگزین» تصویر المان «لوگوی جایگزین»ی نوار بالاست (رندر
// واقعی + پیش‌نمایش زنده). «افکت شیب» فقط UI+ذخیره (Honest Gap).

// GSE_TARGETS['logo'|'logo-alt-text'] — بخش «طرح»، دو کاشی با سلکتور واقعی و
// بی‌ابهام (تگ <img> واقعی لوگو، و خودِ <a> برای حالت متنیِ جایگزین وقتی
// تصویری تنظیم نشده). «اندازه/وزن فونت» «لوگوی جایگزین» از audit ۲۰۲۶-۱۰-۰۶
// واقعاً اثر داره (قبلاً fw-bold/fs-4 با !important خنثی‌ش می‌کرد — .bsc-brand).
export const HEADER_LOGO_GSE_TARGETS = {
    'logo':          { label: 'لوگو',           hasHover: false, hasDisplay: true, selector: '.navbar-brand img', draftKey: 'logo_style' },
    'logo-alt-text': { label: 'لوگوی جایگزین', hasHover: false, hasDisplay: true, selector: '.navbar-brand',     draftKey: 'logo_alt_text_style' },
};

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function headerLogoDraft() {
    return {
        header_logo_override: document.getElementById('pbcHeaderLogoUrl').value,
        header_logo_alt_image: document.getElementById('pbcHeaderLogoAltUrl').value,
        header_logo_shape_effect_enabled: document.getElementById('pbcHeaderLogoShapeEnabled').checked,
        header_logo_shape_resize: document.getElementById('pbcHeaderLogoShapeResize').value,
        header_logo_shape_tayesh: document.getElementById('pbcHeaderLogoShapeTayesh').value,
    };
}

/**
 * سیم‌کشی رفتار پنل (آپلود/آدرس/حذف لوگو، لوگوی جایگزین، افکت شیب).
 * @param {{draft: Object, sendPreview: Function, wireImageUploadField: Function}} deps
 */
export function initHeaderLogoSection({ draft, sendPreview, wireImageUploadField }) {
    function syncHeaderLogoPreview(val) {
        const wrap = document.getElementById('pbcHeaderLogoPreview');
        const img = document.getElementById('pbcHeaderLogoPreviewImg');
        if (val) { img.src = val; wrap.style.display = ''; } else { wrap.style.display = 'none'; }
        sendPreview('header_logo_override', val);
    }
    wireImageUploadField('pbcHeaderLogoPick', 'pbcHeaderLogoFile', 'pbcHeaderLogoUrl', 'header_logo_override', syncHeaderLogoPreview);
    document.getElementById('pbcHeaderLogoRemove').addEventListener('click', () => {
        document.getElementById('pbcHeaderLogoUrl').value = '';
        draft.header_logo_override = '';
        syncHeaderLogoPreview('');
    });
    wireImageUploadField('pbcHeaderLogoAltPick', 'pbcHeaderLogoAltFile', 'pbcHeaderLogoAltUrl', 'header_logo_alt_image', val => sendPreview('header_logo_alt_image', val));
    const headerLogoShapeFields = document.getElementById('pbcHeaderLogoShapeFields');
    const headerLogoShapeStateText = document.getElementById('pbcHeaderLogoShapeStateText');
    document.getElementById('pbcHeaderLogoShapeEnabled').addEventListener('change', function () {
        draft.header_logo_shape_effect_enabled = this.checked;
        headerLogoShapeFields.style.display = this.checked ? '' : 'none';
        headerLogoShapeStateText.textContent = this.checked ? 'فعال' : 'غیرفعال';
    });
    document.getElementById('pbcHeaderLogoShapeResize').addEventListener('change', function () {
        draft.header_logo_shape_resize = this.value;
    });
    document.getElementById('pbcHeaderLogoShapeTayesh').addEventListener('change', function () {
        draft.header_logo_shape_tayesh = this.value;
    });
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendHeaderLogoPreview(draft, sendPreview) {
    sendPreview('header_logo_override', draft.header_logo_override);
    sendPreview('header_logo_alt_image', draft.header_logo_alt_image);
}
