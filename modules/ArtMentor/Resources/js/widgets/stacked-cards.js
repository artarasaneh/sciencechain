// ── ویجت «کارت‌های پشته‌ای» (stacked-cards) ───────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول ES مستقل.
//
// کارت‌های شیشه‌ای روی هم (بخش چسبان): با اسکرول کارت جلویی با چرخش سه‌بعدی
// بالا می‌رود و کارت بعدی از عمق جلو می‌آید؛ نشانگر خطی مراحل کنار عنوان.
// هر کارت: عنوان + فهرست بندها (هر خط یک بند) + «تصویر» به‌صورت کد HTML/SVG
// (تصمیم کاربر: اشیای سه‌بعدی طرح با کد SVG/CSS؛ CSS شیء در «CSS سفارشی»).
//
// رندرر سایت: .../views/widgets/stacked-cards.blade.php
// runtime سایت: .../views/partials/widget-runtime/stacked-cards.blade.php
// کانواس: فقط کارت اول (یا کارت انتخاب‌شده با «کارت پیش‌نمایش») ثابت.

import { esc, num, liveBadge } from './_util.js';

/**
 * @returns {object}
 */
export function defaultItem(n = 1) {
    return { title: 'عنوان کارت ' + n, list: 'بند اول\nبند دوم\nبند سوم', visual: '' };
}

/**
 * @returns {object}
 */
export function defaultContent() {
    return {
        title: 'عنوان بخش',
        titleTag: 'h2',
        titleColor: '#ff6a00',
        titleSize: 24,
        showSteps: true,
        accentColor: '#ff6a00',
        items: [defaultItem(1), defaultItem(2), defaultItem(3)],
        scrollLength: 420,
        topOffset: 0,
        cardMaxWidth: 1100,
        cardHeight: 520,
        cardRadius: 30,
        cardColor: '#150a04',
        cardGlow: 'rgba(255,106,0,.16)',
        cardTitleColor: '#ffffff',
        cardTextColor: 'rgba(245,243,239,.72)',
        sectionGlow: true,
        tilt: true,
        previewIndex: 0,
    };
}

/**
 * @param {object} content
 */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
    if (!Array.isArray(content.items)) content.items = [];
    content.items.forEach((it) => { it.title ??= ''; it.list ??= ''; it.visual ??= ''; });
}

/**
 * HTML یک کارت (مشترک کانواس؛ هم‌ارز نسخه‌ی PHP).
 * @param {object} it
 * @returns {string}
 */
export function cardInnerHTML(it) {
    const lis = String(it.list || '').split('\n').map((s) => s.trim()).filter(Boolean).map((s) => `<li>${esc(s)}</li>`).join('');
    return `<div class="pb-deck__copy"><h3 class="pb-deck__title">${esc(it.title)}</h3><ul class="pb-deck__list">${lis}</ul></div>`
        + `<div class="pb-deck__visual" aria-hidden="true">${it.visual || ''}</div><span class="pb-deck__sweep" aria-hidden="true"></span>`;
}

/**
 * متغیرهای CSS ویجت (مشترک کانواس/سایت).
 * @param {object} c
 * @returns {string}
 */
export function cssVars(c) {
    return `--pb-deck-accent:${c.accentColor || '#ff6a00'};--pb-deck-card:${c.cardColor || '#150a04'};--pb-deck-glow:${c.cardGlow || 'transparent'};`
        + `--pb-deck-r:${num(c.cardRadius, 30)}px;--pb-deck-w:${num(c.cardMaxWidth, 1100)}px;--pb-deck-h:${num(c.cardHeight, 520)}px;`
        + `--pb-deck-tc:${c.cardTitleColor || '#fff'};--pb-deck-xc:${c.cardTextColor || 'rgba(245,243,239,.72)'};`;
}

/**
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const items = c.items || [];
    const idx = Math.min(Math.max(0, parseInt(c.previewIndex, 10) || 0), Math.max(0, items.length - 1));
    const tag = /^h[1-6]$|^div$|^p$/.test(c.titleTag) ? c.titleTag : 'h2';
    const steps = c.showSteps
        ? `<ol class="pb-deck__steps">${items.map((_, k) => `<li><span class="pb-deck__step"><span style="--fill:${k <= idx ? 1 : 0}"></span></span></li>`).join('')}</ol>`
        : '';
    const card = items.length
        ? `<div class="pb-deck__card is-front" style="position:relative;inset:auto;margin:0 auto"><div class="pb-deck__inner">${cardInnerHTML(items[idx])}</div></div>`
        : '<div style="color:#94a3b8;font-size:13px;text-align:center">کارتی اضافه نشده</div>';
    return `<div class="pb-deck pb-deck--canvas" style="${esc(cssVars(c))}position:relative;padding:24px 0 30px">
        ${liveBadge('کارت‌های پشته‌ای · ' + items.length + ' کارت — ورق خوردن با اسکرول فقط روی سایت')}
        <div class="pb-deck__head">${c.title ? `<${tag} class="pb-deck__heading" style="font-size:${num(c.titleSize, 24)}px;color:${esc(c.titleColor || 'inherit')}">${esc(c.title)}</${tag}>` : '<span></span>'}${steps}</div>
        <div style="height:${Math.min(num(c.cardHeight, 520), 560)}px;display:flex;align-items:center;justify-content:center;padding:0 clamp(20px,5vw,72px)">${card}</div>
    </div>`;
}
