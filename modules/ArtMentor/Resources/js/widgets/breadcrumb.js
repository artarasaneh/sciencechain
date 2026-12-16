// ── ویجت «بردکرامب» (breadcrumb) — ۲۰۲۶-۱۱-۲۵ ────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. روی سایت مسیر واقعی صفحه را **سمت سرور** می‌سازد
// (App\Support\SeoSchema::crumbs — همان منبع BreadcrumbList)؛ در کانواس یک مسیر نمونه.
// رفع CLS: نسخه‌ی قبلی این مسیر را با اسکریپت درون‌خطی از JSON-LD می‌ساخت و ارتفاع nav بعد از
// نمایش اول عوض می‌شد. رندرر سایت: views/widgets/breadcrumb.blade.php
import { esc } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    // styled (۲۰۲۶-۱۲-۰۸): ظاهر پایه‌ی افقی (runtime.css ‹ .ar-crumbs--styled)؛ ویجت قدیمی بدون این کلید = بدون CSS پایه
    return { skipUrls: '/blog', showCurrent: true, styled: true };
}

/** @param {object} content */
export function backfillContent(content) {
    if (content.skipUrls === undefined) content.skipUrls = '/blog';
    if (content.showCurrent === undefined) content.showCurrent = true;
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    const items = [
        ['خانه', '/'],
        ['دسته‌ی نمونه', '#'],
    ];
    if (c.showCurrent !== false) items.push(['عنوان صفحه‌ی جاری', null]);
    const li = items.map(([label, url], i) => (url && i < items.length - 1)
        ? `<li><a href="${esc(url)}" title="${esc(label)}">${esc(label)}</a></li>`
        : `<li aria-current="page">${esc(label)}</li>`).join('');

    return `<nav class="ar-crumbs${c.styled ? ' ar-crumbs--styled' : ''}" aria-label="مسیر راهنما"><ol>${li}</ol></nav>`;
}
