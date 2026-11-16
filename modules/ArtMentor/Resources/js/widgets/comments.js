// ── ویجت «دیدگاه‌ها» (comments) — ۲۰۲۶-۱۱-۱۶ ────────────────────────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. فقط داخل «قالب تک‌نوشته» معنا دارد: روی سایت
// دیدگاه‌های تأییدشده‌ی نوشته‌ی جاری + فرم ارسال را نشان می‌دهد؛ در کانواس دو دیدگاه
// نمونه (هم‌ارز $pbCmList نمونه در نسخه‌ی PHP) تا چیدمان/استایل دیده شود.
//
// چرا این ویجت لازم شد: همه‌ی نوشته‌ها از «قالب تک‌نوشته» رندر می‌شوند، نه از
// frontend/posts/show.blade.php — پس بخش دیدگاه‌های قالب روی سایت اصلاً دیده نمی‌شد.
//
// رندرر سایت: views/widgets/comments.blade.php (طرح واقعی با کلاس‌های بوت‌استرپ).
// اینجا عمداً استایل inline است، چون کانواس ویرایشگر CSS قالب سایت را ندارد.
import { esc } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return {
        title: 'دیدگاه‌ها',
        showTitle: true,
        showCount: true,
        limit: 0,
        order: 'newest',
        showAvatar: true,
        showReplies: true,
    };
}

/** @param {object} content */
export function backfillContent(content) {
    const d = defaultContent();
    for (const k of Object.keys(d)) {
        if (content[k] === undefined) content[k] = d[k];
    }
}

/** ارقام لاتین ⇒ فارسی (هم‌ارز JalaliDate::faDigits) */
function faDigits(s) {
    return String(s).replace(/[0-9]/g, (c) => '۰۱۲۳۴۵۶۷۸۹'[+c]);
}

/** تاریخ شمسی با ارقام فارسی (هم‌ارز JalaliDate::format + ساعت) */
function jDate(d) {
    try {
        return new Intl.DateTimeFormat('fa-IR', {
            year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false,
        }).format(d);
    } catch {
        return faDigits(d.toISOString().slice(0, 10));
    }
}

/** دیدگاه‌های نمونه‌ی کانواس — هم‌ارز بلوک else در comments.blade.php */
const DAY = 86400000;
export const SAMPLE = [
    {
        name: 'شهاب موسوی',
        at: new Date(Date.now() - 9 * DAY),
        text: 'این یک دیدگاه نمونه است؛ روی سایت، دیدگاه‌های واقعی همین نوشته اینجا می‌آیند.',
        replies: [{ name: 'آیدا رضایی', at: new Date(Date.now() - 8 * DAY), text: 'و این هم یک پاسخ نمونه است.' }],
    },
    { name: 'رضا صادقی', at: new Date(Date.now() - 21 * DAY), text: 'دیدگاه نمونه‌ی دوم برای دیدن فاصله‌ها و اندازه‌ی فونت.', replies: [] },
];

/** آواتار دایره‌ای ۴۴px با حرف اول نام (هم‌ارز span آواتارِ blade) */
function avatar(name, size) {
    const px = size || 44;
    return `<span style="width:${px}px;height:${px}px;border-radius:50%;background:#f1f5f9;color:#64748b;font-weight:700;`
        + `display:inline-flex;align-items:center;justify-content:center;flex-shrink:0">${esc((name || '?').trim().charAt(0) || '?')}</span>`;
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    const showAvatar = c.showAvatar !== false;
    const showReplies = c.showReplies !== false;
    const limit = Math.max(0, parseInt(c.limit, 10) || 0);

    let items = SAMPLE.slice();
    if (c.order === 'oldest') items = items.slice().reverse();
    if (limit > 0) items = items.slice(0, limit);

    const head = (c.showTitle !== false && String(c.title ?? '').trim() !== '')
        ? `<h2 style="font-size:17px;font-weight:700;border-bottom:1px solid #e2e8f0;padding-bottom:8px;margin:0 0 16px">`
          + `${esc(c.title)}${c.showCount !== false ? ` (${faDigits(SAMPLE.length)})` : ''}</h2>`
        : '';

    const one = (it, small) => {
        const fs = small ? 13 : 15;
        return `<div style="display:flex;gap:12px;margin-bottom:16px">`
            + (showAvatar && !small ? avatar(it.name) : '')
            + `<div style="flex:1 1 auto;min-width:0">`
            + `<div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">`
            + `<strong style="font-size:${fs}px">${esc(it.name)}</strong>`
            + `<span style="font-size:12px;color:#94a3b8">${esc(jDate(it.at))}</span></div>`
            + `<p style="margin:0;font-size:${fs}px;line-height:1.9">${esc(it.text)}</p>`
            + (showReplies && (it.replies || []).length
                ? `<div style="margin-top:12px;margin-right:16px;border-right:2px solid #e2e8f0;padding-right:12px">`
                  + it.replies.map((r) => one(r, true)).join('') + `</div>`
                : '')
            + `</div></div>`;
    };

    const list = items.length
        ? items.map((it) => one(it, false)).join('')
        : `<p style="color:#94a3b8;margin:0">هنوز دیدگاهی ثبت نشده — اولین نفر باشید.</p>`;

    // فرم همیشه روی سایت هست (تصمیم کاربر: لیست + فرم)؛ در کانواس فقط شکلش نشان داده می‌شود
    const form = `<div style="margin-top:16px">`
        + `<label style="display:block;font-size:12px;color:#64748b;margin-bottom:6px">دیدگاه شما</label>`
        + `<div style="border:1px solid #cbd5e1;border-radius:6px;height:84px;background:#fff"></div>`
        + `<button type="button" disabled style="margin-top:10px;background:#1967d2;color:#fff;border:0;border-radius:6px;padding:7px 16px;font-size:13px">ارسال دیدگاه</button>`
        + `</div>`;

    const note = `<div style="font-size:11px;color:#94a3b8;margin-bottom:8px">دیدگاه‌ها — نمونه (روی سایت: دیدگاه‌های واقعی همین نوشته)</div>`;

    return `${note}<div class="pb-comments" dir="rtl">${head}${list}${form}</div>`;
}
