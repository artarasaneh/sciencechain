// ── ویجت «مشخصات نوشته» (post-meta) — ۲۰۲۶-۱۱-۲۵ ─────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. فقط داخل «قالب تک‌نوشته» معنا دارد: روی سایت نویسنده،
// دسته، تاریخ انتشار/به‌روزرسانی (شمسی) و زمان خواندنِ نوشته‌ی جاری را **سمت سرور** می‌سازد؛
// در کانواس نمونه. رفع CLS (گزارش سئو بند ۵): نسخه‌ی قبلی این فهرست را با اسکریپت درون‌خطی از
// JSON-LD پر می‌کرد و ul از صفر به ۱۸۶px می‌رسید. رندرر سایت: views/widgets/post-meta.blade.php
import { esc } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return { showAuthor: true, showCategory: true, showPublished: true, showUpdated: true, showReadingTime: true };
}

/** @param {object} content */
export function backfillContent(content) {
    ['showAuthor', 'showCategory', 'showPublished', 'showUpdated', 'showReadingTime'].forEach((k) => {
        if (content[k] === undefined) content[k] = true;
    });
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    const items = [];
    if (c.showAuthor !== false) items.push(['ar-m-author', `توسط <strong>${esc('نویسنده‌ی نمونه')}</strong>`]);
    if (c.showCategory !== false) items.push(['ar-m-cat', `<a href="#">${esc('دسته‌ی نمونه')}</a>`]);
    if (c.showPublished !== false) items.push(['ar-m-date', esc('منتشرشده ۴ آذر ۱۴۰۵')]);
    if (c.showUpdated !== false) items.push(['ar-m-date', esc('به‌روزرسانی ۵ آذر ۱۴۰۵')]);
    if (c.showReadingTime !== false) items.push(['ar-m-read', esc('۵ دقیقه زمان خواندن')]);

    return `<ul class="ar-meta-list">${items.map(([cls, html]) => `<li class="${cls}">${html}</li>`).join('')}</ul>`;
}
