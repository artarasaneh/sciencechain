// «ابزارک‌ها» ‹ نوع «اطلاعات» (type=info) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud}.js، به دستور
// صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderInfoFields)
// ② وایرینگ پنل:        لازم نیست — تنها فیلد همین نوع «عنوان»ه که
//                        wiring سراسری‌ش (data-widget-field="title")
//                        از قبل در dispatcher مشترک widgetsWireEditorEvents
//                        هست؛ هیچ content-JSON‌ای در کار نیست.
// ③ رندر سایت:          resources/views/widgets/types/info.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۴۸ (مرجع کاربر): ساده‌ترین ابزارک تا این‌جا — فقط «عنوان»
// (هم‌خط) + ۴ سوییچ مشترک؛ بدون هیچ فیلد محتوایی دیگه.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderInfoFields(w) {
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
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}
