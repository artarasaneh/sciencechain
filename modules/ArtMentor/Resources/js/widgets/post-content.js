// ── ویجت «محتوای نوشته» (post-content) — ۲۰۲۶-۱۱-۰۸ ─────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. فقط داخل «قالب تک‌نوشته» معنا دارد: روی سایت متن کامل
// نوشته‌ی جاری (post.content) را نشان می‌دهد؛ در کانواس یک متن نمونه با عنوان/فهرست/نقل‌قول تا
// استایل (CSS سفارشی) قابل دیدن باشد. (ویجت «متن» قفل است — RULES.md ۵ — پس ویجت جدا.)
// رندرر سایت: views/widgets/post-content.blade.php
import { esc } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return { placeholderNote: true, productField: 'description' };
}

/** @param {object} content */
export function backfillContent(content) {
    if (content.placeholderNote === undefined) content.placeholderNote = true;
    // قالب تک‌محصول (۲۰۲۶-۱۲-۰۸): در صفحه‌ی محصول کدام متن — 'description' | 'short'
    if (content.productField === undefined) content.productField = 'description';
}

/** متن نمونه‌ی کانواس (هم‌ارز $sample در نسخه‌ی PHP) */
export const SAMPLE = '<p>این متن نمونه است؛ روی سایت، متن کامل هر نوشته همین‌جا نمایش داده می‌شود.</p>'
    + '<h2>یک زیرعنوان نمونه</h2><p>پاراگراف دوم برای دیدن فاصله‌ها و رنگ متن.</p>'
    + '<ul><li>بند اول فهرست</li><li>بند دوم فهرست</li></ul><blockquote>یک نقل‌قول نمونه.</blockquote>';

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    const note = c.placeholderNote ? `<div style="font-size:11px;color:#94a3b8;margin-bottom:8px">${esc('محتوای نوشته — نمونه (روی سایت: متن واقعی هر نوشته)')}</div>` : '';
    return `${note}<div class="pb-post-content">${SAMPLE}</div>`;
}
