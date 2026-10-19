// آپلود واقعی تصاویر کوچکِ قالب (لوگوی سربرگ، «تصویر» شبکه‌های اجتماعی) — به‌جای data-URI داخل DB با
// سقف ~۳۰KB (pbcImageTooBig مشترک بقیه‌ی بخش‌های تبدیل‌نشده). سمت سرور:
// App\Support\BrandingImageUpload (از طریق uploadHeaderLogo/uploadHeaderSocialImage کنترلر).
// مصرف‌کننده‌ها: sections/header-logo.js، sections/header-social.js، sections/header-mobile-nav.js، sections/header-title-breadcrumb.js،
// sections/blog-archive-settings.js، sections/site-identity.js، sections/white-label.js، sections/page-loading.js،
// «فروشگاه ‹ تنظیمات بایگانی» (bootstrap-customizer.js)

/** بیشترین حجمی که بی‌دردسر از upload_max_filesize پیش‌فرض هاست‌ها (۲MB در cPanel/PHP) رد می‌شه. */
const SAFE_UPLOAD_BYTES = 1.5 * 1024 * 1024;

/**
 * تصویر بیت‌مپی بزرگ رو قبل از ارسال در خودِ مرورگر کوچک می‌کنه (canvas) تا فایل‌های چند
 * مگابایتی به سقف upload_max_filesize هاست (معمولاً ۲MB در cPanel) نخورن. SVG/GIF (متحرک)
 * و تصویری که هم ابعاد و هم حجمش زیر سقفه دست نمی‌خوره؛ هر خطا ⇒ همون فایل اصلی (سرور هم کوچکش می‌کنه).
 * 🐛 ۲۰۲۶-۱۰-۱۶: PNG عکس‌گونه حتی بعد از کوچک‌سازی تا ۱۹۲۰px (تصویر نوار عنوان) بالای ۲MB می‌موند و سرور ردش می‌کرد ⇒
 * خروجیِ بالای SAFE_UPLOAD_BYTES به WebP (شفافیت حفظ می‌شه) با کیفیت ۰٫۸۵ و در صورت نیاز ۰٫۷.
 * @param {File} file
 * @param {number} maxSide بلندترین ضلع (آینه‌ی ثابت سمت سرور)
 * @returns {Promise<Blob|File>}
 */
function shrinkImageFile(file, maxSide) {
    if (!/^image\/(png|jpeg|webp)$/.test(file.type)) return Promise.resolve(file);
    return new Promise(resolve => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
            if (scale === 1 && file.size <= SAFE_UPLOAD_BYTES) { resolve(file); return; }
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            const encode = (type, q) => new Promise(done => canvas.toBlob(b => done(b), type, q));
            encode(file.type, 0.9)
                .then(b => (b && b.size <= SAFE_UPLOAD_BYTES) ? b : encode('image/webp', 0.85).then(w => (w && w.size <= SAFE_UPLOAD_BYTES) ? w : encode('image/webp', 0.7)))
                .then(b => resolve(b || file), () => resolve(file));
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
    });
}

/**
 * کوچک‌سازی + ارسال به سرور؛ آدرس ذخیره‌شده رو برمی‌گردونه یا با پیام فارسی reject می‌شه.
 * @param {File} file
 * @param {string} uploadUrl
 * @param {number} maxSide
 * @returns {Promise<string>}
 */
export function uploadBrandingImage(file, uploadUrl, maxSide) {
    return shrinkImageFile(file, maxSide).then(blob => {
        const fd = new FormData();
        // نام فایل با نوع واقعی خروجی (ممکنه WebP شده باشه)
        const ext = { 'image/webp': 'webp', 'image/png': 'png', 'image/jpeg': 'jpg' }[blob.type];
        fd.append('file', blob, ext ? file.name.replace(/\.[^.]*$/, '') + '.' + ext : file.name);
        return fetch(uploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' }, body: fd });
    })
        .then(r => r.json().catch(() => ({ message: r.status === 413 ? 'حجم فایل از سقف مجاز سرور بیشتر است.' : 'بارگذاری ناموفق بود.' })).then(j => ({ ok: r.ok, j })))
        .then(({ ok, j }) => {
            if (!ok || !j.url) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'بارگذاری ناموفق بود.');
            return j.url;
        });
}
