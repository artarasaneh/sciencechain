// ── ویجت «بازگشت به بالا» (back-to-top) ───────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول ES مستقل. دکمه‌ی دایره‌ای با حلقه‌ی پیشرفت اسکرول صفحه
// (+ خط افقی اختیاری با نور جاروبی، دکمه روی خط). رندرر سایت: views/widgets/back-to-top.blade.php
// runtime: partials/widget-runtime/scripts.blade.php (پر شدن حلقه با اسکرول + کلیک ⇒ بالای صفحه).

import { esc, num } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return {
        size: 48, bg: '#120803', bgHover: '#2a1206', iconColor: '#ffffff',
        ring: true, ringColor: '#ff6a00', trackColor: 'rgba(255,255,255,.12)',
        line: true, lineColor: 'rgba(255,255,255,.08)', sweepColor: '#ff6a00',
        align: 'center',
    };
}

/** @param {object} content */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
}

/**
 * HTML مشترک (کانواس: حلقه با ۳۵٪ پیشرفت نمایشی).
 * @param {object} c
 * @param {number} p
 * @returns {string}
 */
export function markup(c, p) {
    const s = num(c.size, 48);
    const pos = { right: 'right:0', left: 'left:0' }[c.align] || 'left:50%;translate:-50% 0';
    const ring = c.ring ? `<svg class="pb-btt__ring" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="22" style="stroke:${esc(c.trackColor)}"/><circle class="pb-btt__fill" cx="24" cy="24" r="22" style="stroke:${esc(c.ringColor)};--p:${p}"/></svg>` : '';
    const line = c.line ? `<div class="pb-btt__line" style="background:${esc(c.lineColor)};--sweep:${esc(c.sweepColor)}"></div>` : '';
    return `<div class="pb-btt" style="height:${s}px">${line}<button type="button" class="pb-btt__btn" aria-label="بازگشت به بالا" style="${pos};width:${s}px;height:${s}px;--bg:${esc(c.bg)};--bgh:${esc(c.bgHover)};color:${esc(c.iconColor)}">${ring}<svg class="pb-btt__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button></div>`;
}

/** @param {object} widget */
export function renderHTML(widget) {
    return markup(widget.content || {}, 0.35);
}
