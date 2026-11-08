// ── ویجت «نوار پیشرفت مطالعه» (reading-progress) — ۲۰۲۶-۱۱-۰۸ ───────────────
// طبق قانون ۴.۷ RULES.md — ماژول مستقل. نوار ثابت بالای صفحه که با پیشرفت خواندن (کل صفحه یا
// المان «انتخابگر هدف») پر می‌شود. رندرر سایت: views/widgets/reading-progress.blade.php؛
// runtime: [data-pb-rp] در widget-runtime/scripts.blade.php
import { esc, num } from './_util.js';

/** @returns {object} */
export function defaultContent() {
    return { height: 3, colorFrom: '#ffb26b', colorTo: '#ff6a00', target: '', zIndex: 60 };
}

/** @param {object} content */
export function backfillContent(content) {
    const d = defaultContent();
    Object.keys(d).forEach((k) => { if (content[k] === undefined) content[k] = d[k]; });
}

/** @param {object} widget */
export function renderHTML(widget) {
    const c = widget.content || {};
    return `<div style="position:relative;height:${num(c.height, 3)}px;background:rgba(148,163,184,.25)"><span style="display:block;height:100%;width:45%;background:linear-gradient(90deg,${esc(c.colorFrom)},${esc(c.colorTo)});margin-right:0"></span></div>`
        + `<div style="font-size:11px;color:#94a3b8;margin-top:4px">نوار پیشرفت مطالعه — روی سایت ثابت بالای صفحه</div>`;
}
