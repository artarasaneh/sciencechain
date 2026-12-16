// ── ابزار مشترک ماژول‌های ویجت «محصول» (قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸) ─────────────
// هر ویجت محصول فایل خودش را دارد (قانون ۴.۷): product-images|price|rating|stock|meta|tabs|attributes.js
// رندر واقعی (سایت و کانواس نسخه‌ی ۲ که iframe همان صفحه است) فقط PHP است:
// modules/ArtMentor/Resources/views/widgets/product-*.blade.php. renderHTML این ماژول‌ها فقط برای کانواس قدیمی
// (?canvas=v1) است که داده‌ی محصول ندارد ⇒ یک جای‌نگه‌دار صادق، نه ظاهر ساختگی.
import { esc } from './_util.js';

/** شیء خالی «تایپوگرافی» (شکل _typography_field). @returns {object} */
export function typographyDefault() {
    return {
        _open: false,
        fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
        fontSize: { value: '', unit: 'px' },
        lineHeight: { value: '', unit: 'px' },
        letterSpacing: { value: '', unit: 'px' },
        wordSpacing: { value: '', unit: 'px' },
    };
}

/** مقدار اندازه {value,unit}. @returns {{value: (number|string), unit: string}} */
export function size(value = '', unit = 'px') {
    return { value, unit };
}

/**
 * کلیدهای نبوده را از پیش‌فرض پر می‌کند (تودرتو برای شیءها؛ آرایه و مقدار ساده دست نمی‌خورد).
 * @param {object} target
 * @param {object} defaults
 */
export function fillDefaults(target, defaults) {
    Object.keys(defaults).forEach((k) => {
        const d = defaults[k];
        if (target[k] === undefined) {
            target[k] = (d && typeof d === 'object') ? JSON.parse(JSON.stringify(d)) : d;
        } else if (d && typeof d === 'object' && !Array.isArray(d) && target[k] && typeof target[k] === 'object' && !Array.isArray(target[k])) {
            fillDefaults(target[k], d);
        }
    });
}

/** جای‌نگه‌دار کانواس قدیمی. @param {string} label */
export function placeholder(label) {
    return `<div class="pb-product-empty" style="padding:16px;border:1px dashed #d0d5dd;border-radius:8px;color:#667085;font-size:13px;text-align:center">${esc(label)} — با محصول واقعی در کانواس جدید و صفحه‌ی محصول نمایش داده می‌شود.</div>`;
}
