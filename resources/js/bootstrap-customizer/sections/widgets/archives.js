// «ابزارک‌ها» ‹ نوع «بایگانی‌ها» (type=archives) — جداسازی طبق RULES.md
// ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud,info}.js، به
// دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderArchivesFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireArchivesEvents)
// ③ رندر سایت:          resources/views/widgets/types/archives.blade.php
//                        (بایگانی ماهانه‌ی واقعی بر اساس Post::published_at)
// ④ لینک هر ماه:         App\Http\Controllers\Front\PostController::index()
//                        (پارامتر ?month=YYYY-MM؛ طبق RULES.md 4.5 عمداً
//                        فیلتر جدا از date_from/date_to موجود، چون آن‌ها
//                        created_at هستن نه published_at)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۴۹ (مرجع کاربر): «عنوان» هم‌خط؛ ۲ چک‌باکس هم‌خط («نمایش به
// عنوان فهرست بازشو؟»/«نمایش تعداد نوشته‌ها؟»)؛ ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderArchivesFields(w) {
    const c = w.content;
    const s = w.settings;
    const toggle = (fld, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[fld] ? ' is-active' : '') + '" data-widget-toggle="' + fld + '">' + (s[fld] ? 'فعال' : 'غیرفعال') + '</button>'
        + '</div>'
    );
    const check = (key, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<input type="checkbox" class="pbc-checkbox" data-widget-ar-check="' + key + '"' + (c[key] ? ' checked' : '') + '>'
        + '</div>'
    );
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + check('showAsDropdown', 'نمایش به عنوان فهرست بازشو؟')
        + check('showCount', 'نمایش تعداد نوشته‌ها؟')
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireArchivesEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-ar-check]').forEach(cb => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetArCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
}
