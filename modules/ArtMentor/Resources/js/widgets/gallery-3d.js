// ── ویجت «گالری سه‌بعدی» (gallery-3d) ─────────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول ES مستقل.
//
// دو چیدمان، یک ویجت (تصمیم کاربر ۲۰۲۶-۱۱-۰۷):
//   - ring   «حلقه‌ی سه‌بعدی»: تصاویر روی یک حلقه؛ با اسکرول و کشیدن می‌چرخد.
//   - tunnel «پرواز در عمق»: تصاویر روی یک مارپیچ؛ با اسکرول از عمق جلو می‌آیند.
// هر دو با نمایشگر تمام‌صفحه (lightbox) مشترک.
//
// رندرر سایت: .../views/widgets/gallery-3d.blade.php
// runtime سایت: .../views/partials/widget-runtime/gallery-3d.blade.php
// کانواس: نمای ثابت (بدون چرخش با اسکرول).

import { esc, num, liveBadge } from './_util.js';

/**
 * @returns {object}
 */
export function defaultContent() {
    return {
        layout: 'ring',
        images: [],
        title: 'گالری',
        titleTag: 'h2',
        titleColor: '#ff6a00',
        titleSize: 24,
        scrollLength: 420,
        stickyHeight: 100,
        stickyMax: 0,
        topOffset: 0,
        itemSize: 22,
        itemMin: 200,
        itemMax: 330,
        radius: 18,
        reflection: true,
        glowColor: 'rgba(255,106,0,.10)',
        accentColor: '#ff6a00',
        lightbox: true,
    };
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
    if (!Array.isArray(content.images)) content.images = [];
}

/**
 * پیش‌نمایش کانواس: عنوان + ردیف تصاویر با پرسپکتیو ثابت.
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const imgs = (c.images || []).map((i) => (typeof i === 'string' ? { src: i, alt: '' } : i)).filter((i) => i && i.src);
    const tag = /^h[1-6]$|^div$|^p$/.test(c.titleTag) ? c.titleTag : 'h2';
    const title = c.title ? `<${tag} style="margin:0 0 18px;font-size:${num(c.titleSize, 24)}px;font-weight:800;color:${esc(c.titleColor || 'inherit')}">${esc(c.title)}</${tag}>` : '';
    const r = num(c.radius, 18);
    const shown = imgs.slice(0, 5);
    const mid = (shown.length - 1) / 2;
    const tiles = shown.length
        ? shown.map((im, k) => {
            const d = k - mid;
            const rot = c.layout === 'tunnel' ? 0 : -d * 28;
            const sc = c.layout === 'tunnel' ? (1 - Math.abs(d) * 0.18) : 1;
            const br = 1 - Math.abs(d) * 0.22;
            return `<div style="flex:0 0 auto;width:130px;aspect-ratio:1;border-radius:${r}px;overflow:hidden;transform:rotateY(${rot}deg) scale(${sc});filter:brightness(${br});box-shadow:0 20px 40px -20px rgba(0,0,0,.9)"><img src="${esc(im.src)}" alt="" style="width:100%;height:100%;object-fit:cover;display:block"></div>`;
        }).join('')
        : '<div style="color:#94a3b8;font-size:13px">از تنظیمات تصاویر را اضافه کنید</div>';
    const label = (c.layout === 'tunnel' ? 'پرواز در عمق' : 'حلقه‌ی سه‌بعدی') + ' · ' + imgs.length + ' تصویر — حرکت با اسکرول فقط روی سایت';
    return `<div style="position:relative;padding:24px clamp(20px,5vw,72px) 40px;background:radial-gradient(60% 60% at 50% 55%, ${esc(c.glowColor || 'transparent')}, transparent 70%)">
        ${liveBadge(label)}${title}
        <div style="display:flex;justify-content:center;align-items:center;gap:14px;perspective:900px;min-height:200px">${tiles}</div>
    </div>`;
}
