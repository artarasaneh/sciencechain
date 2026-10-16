// آپلود واقعی تصاویر کوچکِ قالب (لوگوی سربرگ، «تصویر» شبکه‌های اجتماعی) — به‌جای data-URI داخل DB با
// سقف ~۳۰KB (wireImageUploadField/pbcImageTooBig مشترک بقیه‌ی بخش‌ها). سمت سرور:
// App\Support\BrandingImageUpload (از طریق uploadHeaderLogo/uploadHeaderSocialImage کنترلر).
// مصرف‌کننده‌ها: sections/header-logo.js، sections/header-social.js

/**
 * تصویر بیت‌مپی بزرگ رو قبل از ارسال در خودِ مرورگر کوچک می‌کنه (canvas) تا فایل‌های چند
 * مگابایتی به سقف upload_max_filesize هاست (معمولاً ۲MB در cPanel) نخورن. SVG/GIF (متحرک)
 * و تصویری که کوچک‌تر از سقفه دست نمی‌خوره؛ هر خطا ⇒ همون فایل اصلی (سرور هم کوچکش می‌کنه).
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
 * کوچک‌سازی + ارسال به سرور؛ آدرس ذخیره‌شده رو برمی‌گردونه یا با پیام فارسی reject می‌شه.
 * @param {File} file
 * @param {string} uploadUrl
 * @param {number} maxSide
 * @returns {Promise<string>}
 */
export function uploadBrandingImage(file, uploadUrl, maxSide) {
    return shrinkImageFile(file, maxSide).then(blob => {
        const fd = new FormData();
        fd.append('file', blob, file.name);
        return fetch(uploadUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' }, body: fd });
    })
        .then(r => r.json().catch(() => ({ message: r.status === 413 ? 'حجم فایل از سقف مجاز سرور بیشتر است.' : 'بارگذاری ناموفق بود.' })).then(j => ({ ok: r.ok, j })))
        .then(({ ok, j }) => {
            if (!ok || !j.url) throw new Error((j.errors && Object.values(j.errors)[0][0]) || j.message || 'بارگذاری ناموفق بود.');
            return j.url;
        });
}
