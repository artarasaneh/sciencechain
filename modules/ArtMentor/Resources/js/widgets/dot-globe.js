// ── ویجت «کره‌ی نقطه‌ای» (dot-globe) ───────────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول ES مستقل.
//
// کره‌ی چرخان از نقاط (توزیع فیبوناچی) با چند قوس نورانی و ذره‌ی متحرک روی
// هر قوس؛ با ماوس/انگشت قابل چرخاندن. روی سایت canvas + runtime؛ در کانواس
// ویرایشگر یک SVG ثابت با همان فرمول (تغییر رنگ/تعداد فوراً دیده می‌شود).
//
// رندرر سایت: .../views/widgets/dot-globe.blade.php
// runtime سایت: .../views/partials/widget-runtime/dot-globe.blade.php

import { esc, num, hexToRgb, liveBadge } from './_util.js';

/**
 * @returns {object}
 */
export function defaultContent() {
    return {
        dots: 1100,
        arcs: 8,
        dotColor: '#ff783c',
        arcColor: '#ffaa6e',
        particleColor: '#ffffff',
        glowColor: '#ff6a00',
        size: 500,
        sizeMobile: 380,
        speed: 28,
        draggable: true,
        align: 'center',
    };
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
}

/**
 * نقاط فیبوناچی روی کره‌ی واحد.
 * @param {number} n
 * @returns {number[][]}
 */
export function fibPoints(n) {
    const pts = [], ga = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < n; i++) {
        const y = 1 - (i / Math.max(1, n - 1)) * 2, rr = Math.sqrt(1 - y * y), th = ga * i;
        pts.push([Math.cos(th) * rr, y, Math.sin(th) * rr]);
    }
    return pts;
}

/**
 * پیش‌نمایش SVG ثابت (چرخش ۰، شیب ‎-0.35).
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const n = Math.max(50, Math.min(700, num(c.dots, 1100)));
    const base = hexToRgb(c.dotColor);
    const glow = hexToRgb(c.glowColor, { r: 255, g: 106, b: 0 });
    const tilt = -0.35, ct = Math.cos(tilt), st = Math.sin(tilt);
    const W = 300, R = W * 0.42, cx = W / 2;
    let dots = '';
    fibPoints(n).forEach((p) => {
        const x = p[0], z0 = p[2];
        const y = p[1] * ct - z0 * st, z = p[1] * st + z0 * ct;
        const front = (z + 1) / 2;
        const s = front * 1.3 + 0.35;
        const col = front > 0.5
            ? `rgba(${base.r},${Math.min(255, base.g + Math.round(front * 60))},${base.b},${(0.25 + front * 0.75).toFixed(2)})`
            : `rgba(${base.r},${Math.min(255, base.g + 20)},${Math.min(255, base.b + 20)},${(front * 0.35).toFixed(2)})`;
        dots += `<rect x="${(cx + x * R - s / 2).toFixed(1)}" y="${(cx + y * R - s / 2).toFixed(1)}" width="${s.toFixed(2)}" height="${s.toFixed(2)}" fill="${col}"/>`;
    });
    const justify = { right: 'flex-start', left: 'flex-end' }[c.align] || 'center';
    return `<div style="position:relative;display:flex;justify-content:${justify};padding:10px">
        ${liveBadge('کره‌ی نقطه‌ای — چرخش فقط روی سایت')}
        <svg viewBox="0 0 ${W} ${W}" style="width:min(100%,${num(c.size, 500)}px);aspect-ratio:1;display:block" aria-hidden="true">
            <defs><radialGradient id="pbg${esc(widget.id)}"><stop offset="70%" stop-color="rgb(${glow.r},${glow.g},${glow.b})" stop-opacity="0"/><stop offset="92%" stop-color="rgb(${glow.r},${glow.g},${glow.b})" stop-opacity=".10"/><stop offset="100%" stop-color="rgb(${glow.r},${glow.g},${glow.b})" stop-opacity="0"/></radialGradient></defs>
            <circle cx="${cx}" cy="${cx}" r="${R * 1.08}" fill="url(#pbg${esc(widget.id)})"/>${dots}
        </svg>
    </div>`;
}
