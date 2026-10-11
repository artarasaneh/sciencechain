// «ابزارک‌ها» ‹ نوع «آخرین دیدگاه‌ها» (type=recent_comments) — جداسازی طبق
// RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss}.js، به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderRecentCommentsFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireRecentCommentsEvents)
// ③ رندر سایت:          resources/views/widgets/types/recent_comments.blade.php
//                        (مستقیم روی App\Models\Comment::approved() واقعی)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۴۶ (مرجع کاربر): برخلاف «RSS»/«لیست نوشته‌ها»، «عنوان» و
// «تعداد دیدگاه‌ها برای نمایش» هر دو صریحاً «در یک خط» خواسته شدن — همون
// فرمت هم‌خطِ معمولِ sendPreview-دار (نه استک‌شده‌ی posts-list/rss).
//
// پیش‌نمایش زنده (RULES.md ۴.۱): محتوا از یک کوئری واقعی DB میاد (نه
// قالب استاتیک قابل‌شبیه‌سازی کلاینت) — عیناً همون استثنای پذیرفته‌شده‌ی
// «لیست نوشته‌ها»/«RSS»/«نمونه کارها»/«پست‌ها و چرخ‌وفلک».

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderRecentCommentsFields(w) {
    const c = w.content;
    const s = w.settings;
    const toggle = (fld, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[fld] ? ' is-active' : '') + '" data-widget-toggle="' + fld + '">' + (s[fld] ? 'فعال' : 'غیرفعال') + '</button>'
        + '</div>'
    );
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">تعداد دیدگاه‌ها برای نمایش:</label>'
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-rc-field="count" value="' + (Number(c.count) || 5) + '" style="width:70px;text-align:center;margin-right:8px">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireRecentCommentsEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    const countEl = node.querySelector('[data-widget-rc-field="count"]');
    if (!countEl) return;
    countEl.addEventListener('input', () => {
        c.count = Number(countEl.value) || 5;
        widgetsMarkDirty(w.id);
    });
}
