// ── ویجت «سوییچر زبان» (language-switcher) — ۲۰۲۶-۱۱-۲۶ ──────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. روی سایت **سمت سرور** رندر می‌شود
// (views/widgets/language-switcher.blade.php ← پارشال مشترک `translation::switcher`)، چون فهرست
// زبان‌ها و آدرس ترجمه‌ی همین صفحه فقط سمت سرور معلوم است. در کانواس یک نمونه‌ی ثابت نشان می‌دهد.
// بدون ماژول «چندزبانگی» (translation) روی سایت هیچ خروجی ندارد (قانون ۴.۵: خروجی جعلی ممنوع).
import { esc } from './_util.js';

// CSS واقعیِ سوییچر با `@push('styles')` فقط روی سایت لود می‌شود و داخل بوم ویرایشگر نیست؛
// پس نمونه‌ی بوم همان فاصله‌گذاری را inline می‌گیرد تا چیزی که می‌بینید همانی باشد که منتشر می‌شود.
const CANVAS_WRAP = 'display:inline-flex;align-items:center;gap:.5rem';
const CANVAS_ITEM = 'display:inline-flex;align-items:center;gap:.35rem;font-size:.875rem;padding:.15rem .5rem;border-radius:.375rem;text-decoration:none;white-space:nowrap';

/** @returns {object} */
export function defaultContent() {
    return { style: 'inline', showFlag: true, labelMode: 'native' };
}

/** @param {object} content */
export function backfillContent(content) {
    if (content.style === undefined) content.style = 'inline';
    if (content.showFlag === undefined) content.showFlag = true;
    if (content.labelMode === undefined) content.labelMode = 'native';
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    // نمونه‌ی کانواس: فهرست واقعی زبان‌ها سمت سرور خوانده می‌شود
    const sample = [
        { flag: '🇮🇷', native: 'فارسی', code: 'fa', active: true },
        { flag: '🇬🇧', native: 'English', code: 'en', active: false },
    ];
    const label = (l) => (c.labelMode === 'code' ? l.code : l.native);
    const piece = (l) => `${c.showFlag !== false ? `<span>${l.flag}</span>` : ''}<span>${esc(label(l))}</span>`;

    if (c.style === 'dropdown') {
        const current = sample[0];
        return `<div class="arta-lang-switcher arta-lang-switcher--dropdown" style="${CANVAS_WRAP}">`
            + `<button type="button" class="arta-lang-switcher__toggle" style="${CANVAS_ITEM};background:none;border:0;cursor:pointer">`
            + `${piece(current)}<span style="opacity:.5">▾</span></button></div>`;
    }

    const items = sample.map((l) => l.active
        ? `<span class="arta-lang-switcher__item is-active" style="${CANVAS_ITEM};font-weight:700;color:#1967d2">${piece(l)}</span>`
        : `<a class="arta-lang-switcher__item" href="#" style="${CANVAS_ITEM}">${piece(l)}</a>`).join('');

    return `<div class="arta-lang-switcher arta-lang-switcher--inline" style="${CANVAS_WRAP}">${items}</div>`;
}
