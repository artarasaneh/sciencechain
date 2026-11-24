// ── ویجت «ویدیوی آپارات» (aparat-video) — ۲۰۲۶-۱۱-۲۴ ──────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. رندرر سایت: views/widgets/aparat-video.blade.php
// (پخش‌کننده‌ی iframe آپارات از App\Support\AparatEmbed). استخراج شناسه این‌جا آینه‌ی AparatEmbed::hash است
// (قانون ۴.۲: کانواس = سایت). در کانواس iframe واقعی نشان داده می‌شود ولی pointer-events خاموش است تا کلیک
// ویجت را انتخاب کند نه پخش‌کننده را.
import { esc, num } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return { url: '', title: '', showTitle: true, maxWidth: 0 };
}

/** @param {object} content */
export function backfillContent(content) {
    const d = defaultContent();
    for (const k of Object.keys(d)) {
        if (content[k] === undefined) content[k] = d[k];
    }
}

/**
 * شناسه‌ی ویدیو — هم‌ارز AparatEmbed::hash.
 * @param {string} input
 * @returns {string|null}
 */
export function aparatHash(input) {
    const ta = document.createElement('textarea');
    ta.innerHTML = String(input ?? '');
    const s = ta.value.trim();
    if (!s) return null;
    const m = s.match(/aparat\.com\/(?:v|embed|video\/video\/embed\/videohash)\/([A-Za-z0-9]{3,32})/i);
    if (m) return m[1];
    return /^[A-Za-z0-9]{3,32}$/.test(s) ? s : null;
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    const hash = aparatHash(c.url);
    const max = num(c.maxWidth, 0);
    const wrap = `width:100%;${max > 0 ? `max-width:${max}px;margin-inline:auto;` : ''}`;
    if (!hash) {
        return `<div style="${wrap}"><div style="position:relative;padding-top:56.25%;border:2px dashed #cbd5e1;border-radius:8px;background:#f8fafc">`
            + `<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;color:#64748b;font-size:13px">`
            + `<i class="ti ti-brand-youtube" style="font-size:32px;color:#ed145b"></i><span>ویدیوی آپارات</span>`
            + `<span style="font-size:11px">لینک یا کد آپارات را در تنظیمات وارد کنید</span></div></div></div>`;
    }
    const src = `https://www.aparat.com/video/video/embed/videohash/${encodeURIComponent(hash)}/vt/frame${c.showTitle ? '?titleShow=true' : ''}`;
    return `<div style="${wrap}"><div style="position:relative;width:100%;padding-top:56.25%;overflow:hidden;border-radius:8px;background:#000">`
        + `<iframe src="${esc(src)}" title="${esc(c.title || 'ویدیوی آپارات')}" loading="lazy" style="position:absolute;inset:0;width:100%;height:100%;border:0;pointer-events:none"></iframe></div></div>`;
}
