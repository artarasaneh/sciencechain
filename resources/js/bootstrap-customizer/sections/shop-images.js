// «فروشگاه ‹ تصاویر محصول» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل: کلیدهای
// draft، رفتار پنل (۳ رادیوی toggle + ۲ باکس عدد وابسته) و ارسال دوباره‌ی پیش‌نمایش بعد
// از لود آیفریم. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/shop-images.blade.php
//
// این بخش هیچ GSE_TARGETS ندارد (فقط ۳ رادیو + ۲ باکس عدد settings).
//
// ⚠️ رفتار toggle (طبق درخواست صریح کاربر، نه حدس): کلیک اول روی یک رادیو تیک می‌خوره،
// کلیک دوم روی همون گزینه‌ی از‌قبل‌انتخاب‌شده تیکش رو پاک می‌کنه (هیچ گزینه‌ای انتخاب
// نمی‌مونه). چون HTML رادیوی استاندارد این رفتار رو ذاتاً نداره، با `mousedown` وضعیت
// *قبل از* کلیک ذخیره می‌شه، بعد توی `click` اگه قبلاً تیک‌خورده بوده، دستی
// `checked=false` می‌کنیم.
// ⚠️ 🐛 ۲۰۲۶-۱۰-۱۷ (رفع‌شده، اینجا فقط جابه‌جا): باکس‌های عرض/ارتفاع نسبت بدون clamp
// سمت کلاینت، عدد بیرون از ۱–۲۰ یا اعشاری کل «انتشار» را ۴۲۲ می‌کرد.

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function shopImagesDraft() {
    return {
        shop_images_crop_mode: (document.querySelector('input[name="pbcShopImagesCropRadio"]:checked') || {}).value || '',
        shop_images_crop_ratio_width: Number(document.getElementById('pbcShopImagesCropWidth').value) || 3,
        shop_images_crop_ratio_height: Number(document.getElementById('pbcShopImagesCropHeight').value) || 4,
    };
}

/** پیش‌نمایش زنده‌ی «فروشگاه ‹ تصاویر محصول» — نسبت/برش بندانگشتی تصاویر. */
function sendShopImagesPreview(draft, sendPreview) {
    sendPreview('shop_images', {
        mode: draft.shop_images_crop_mode,
        w: draft.shop_images_crop_ratio_width,
        h: draft.shop_images_crop_ratio_height,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initShopImagesSection({ draft, sendPreview }) {
    const sendShopImagesPreviewNow = () => sendShopImagesPreview(draft, sendPreview);

    const pbcCropWidthInput = document.getElementById('pbcShopImagesCropWidth');
    const pbcCropHeightInput = document.getElementById('pbcShopImagesCropHeight');
    document.querySelectorAll('input[name="pbcShopImagesCropRadio"]').forEach(function (radio) {
        radio.addEventListener('mousedown', function () {
            this._pbcWasChecked = this.checked;
        });
        radio.addEventListener('click', function () {
            if (this._pbcWasChecked) {
                this.checked = false;
                draft.shop_images_crop_mode = '';
                pbcCropWidthInput.disabled = true;
                pbcCropHeightInput.disabled = true;
                return;
            }
            draft.shop_images_crop_mode = this.value;
            const isCustom = this.value === 'custom';
            pbcCropWidthInput.disabled = !isCustom;
            pbcCropHeightInput.disabled = !isCustom;
        });
    });
    // 🐛 ۲۰۲۶-۱۰-۱۷: عدد بیرون از ۱–۲۰ یا اعشاری کل «انتشار» رو ۴۲۲ می‌کرد ⇒ محدود به بازه‌ی باکس (= قانون سرور)
    [[pbcCropWidthInput, 'shop_images_crop_ratio_width'], [pbcCropHeightInput, 'shop_images_crop_ratio_height']].forEach(([el, field]) => {
        el.addEventListener('input', function () {
            if (this.value.trim() === '' || !Number.isFinite(+this.value)) return;
            draft[field] = Math.min(+this.max, Math.max(+this.min, Math.round(+this.value)));
        });
        el.addEventListener('change', function () { this.value = draft[field]; });
    });
    // پیش‌نمایش زنده (draft قبلاً توسط هندلرهای بالا به‌روز شده)
    document.querySelectorAll('input[name="pbcShopImagesCropRadio"]').forEach(r => r.addEventListener('click', () => setTimeout(sendShopImagesPreviewNow, 0)));
    [pbcCropWidthInput, pbcCropHeightInput].forEach(el => el.addEventListener('input', () => setTimeout(sendShopImagesPreviewNow, 0)));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendShopImagesPreview(draft, sendPreview) {
    sendShopImagesPreview(draft, sendPreview);
}
