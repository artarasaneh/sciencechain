// ── ویجت «سکانس اسکرول» (scroll-sequence) ─────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول ES مستقل (نه داخل pagebuilder.js).
//
// یک سری فریم تصویر (مثلاً ۱۰۰ فایل Wom_000.webp…Wom_099.webp) که روی سایت با
// اسکرول روی <canvas> پخش می‌شود (بخش چسبان تمام‌صفحه). دو سری مسیر:
// دسکتاپ (افقی) و موبایل/تبلت ایستاده (عمودی) — هر دستگاه فقط سری خودش را
// دانلود می‌کند. {i} در مسیر با شماره‌ی صفرپرشده جایگزین می‌شود.
//
// رندرر واقعی سایت: modules/ArtMentor/Resources/views/widgets/scroll-sequence.blade.php
// runtime سایت (پخش با اسکرول): .../views/partials/widget-runtime/scroll-sequence.blade.php
// کانواس ویرایشگر فقط فریم شروع را نشان می‌دهد (اسکرول صفحه‌ی کانواس معنا ندارد).

import { esc, num, liveBadge } from './_util.js';

/**
 * دیتای پیش‌فرض ویجت.
 * @returns {object}
 */
export function defaultContent() {
    return {
        frames: 100,
        pathDesktop: '',
        pathMobile: '',
        padDigits: 3,
        startIndex: 0,
        focusX: 50,
        focusY: 50,
        height: 500,
        heightMobile: 420,
        smoothing: 14,
        bgColor: '#0b0b0c',
        grain: true,
        grainOpacity: 6,
        hint: true,
        hintText: 'اسکرول کنید',
        hintColor: '#f5f3ef',
        loader: true,
        loaderText: 'در حال آماده‌سازی تصاویر',
        loaderBg: '#0b0b0c',
        loaderColor: '#f5f3ef',
    };
}

/**
 * تکمیل کلیدهای جاافتاده‌ی دیتای ذخیره‌شده‌ی قدیمی‌تر.
 * @param {object} content
 */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
}

/**
 * مسیر یک فریم: {i} ⇒ شماره‌ی صفرپرشده.
 * @param {string} pattern
 * @param {number} i
 * @param {number} pad
 * @returns {string}
 */
export function frameSrc(pattern, i, pad) {
    const p = Math.max(1, Math.min(6, parseInt(pad, 10) || 3));
    return String(pattern || '').replace('{i}', String(i).padStart(p, '0'));
}

/**
 * پیش‌نمایش کانواس: فریم شروع (cover، نقطه‌ی کانونی) + نویز + راهنمای اسکرول.
 * @param {object} widget
 * @returns {string}
 */
export function renderHTML(widget) {
    const c = widget.content || {};
    const src = c.pathDesktop ? frameSrc(c.pathDesktop, num(c.startIndex, 0), c.padDigits) : '';
    const fx = num(c.focusX, 50), fy = num(c.focusY, 50);
    const img = src
        ? `<img src="${esc(src)}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:${fx}% ${fy}%">`
        : `<div style="position:absolute;inset:0;display:grid;place-items:center;color:#94a3b8;font-size:13px">مسیر فریم‌های دسکتاپ را در تنظیمات وارد کنید</div>`;
    const grain = c.grain
        ? `<div class="pb-seq__grain" style="opacity:${num(c.grainOpacity, 6) / 100}"></div>`
        : '';
    const hint = c.hint
        ? `<div class="pb-seq__hint" style="color:${esc(c.hintColor || '#f5f3ef')}"><span class="pb-seq__mouse"><span></span></span><span class="pb-seq__hint-label">${esc(c.hintText)}</span></div>`
        : '';
    return `<div class="pb-seq pb-seq--canvas" style="position:relative;height:440px;overflow:hidden;background:${esc(c.bgColor || '#0b0b0c')}">
        ${img}${grain}${hint}
        ${liveBadge('سکانس اسکرول · ' + num(c.frames, 0) + ' فریم — پخش با اسکرول فقط روی سایت')}
    </div>`;
}
