// ── ابزارهای مشترک ماژول‌های ویجت آرت‌منتور (فقط کانواس ویرایشگر) ──────────
// ویجت‌های «جلوه‌های تعاملی» (scroll-sequence، gallery-3d، stacked-cards،
// dot-globe) پیش‌نمایش کانواس را به‌صورت رشته‌ی HTML می‌سازند (x-html)؛ هر
// متنی که کاربر تایپ می‌کند باید escape شود تا HTML کانواس را نشکند.

/**
 * escape متن برای درج امن داخل HTML/attribute.
 * @param {*} v
 * @returns {string}
 */
export function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
}

/**
 * عدد امن با مقدار پیش‌فرض (رشته‌ی خالی/نامعتبر ⇒ پیش‌فرض).
 * @param {*} v
 * @param {number} def
 * @returns {number}
 */
export function num(v, def) {
    const n = parseFloat(v);
    return Number.isFinite(n) ? n : def;
}

/**
 * hex (#rgb/#rrggbb) ⇒ {r,g,b}؛ نامعتبر ⇒ fallback.
 * @param {string} hex
 * @param {{r:number,g:number,b:number}} fallback
 */
export function hexToRgb(hex, fallback = { r: 255, g: 120, b: 60 }) {
    const m = String(hex || '').trim().match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (!m) return fallback;
    let h = m[1];
    if (h.length === 3) h = h.split('').map((c) => c + c).join('');
    return { r: parseInt(h.slice(0, 2), 16), g: parseInt(h.slice(2, 4), 16), b: parseInt(h.slice(4, 6), 16) };
}

/**
 * نشان کوچک «این جلوه فقط روی سایت با اسکرول اجرا می‌شود» روی پیش‌نمایش کانواس.
 * @param {string} label
 * @returns {string}
 */
export function liveBadge(label) {
    return `<span style="position:absolute;top:10px;left:10px;z-index:5;background:rgba(15,23,42,.78);color:#fff;font-size:11px;line-height:1;padding:6px 9px;border-radius:999px;pointer-events:none;white-space:nowrap">${esc(label)}</span>`;
}
