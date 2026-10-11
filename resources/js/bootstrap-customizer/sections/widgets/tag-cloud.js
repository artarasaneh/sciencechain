// «ابزارک‌ها» ‹ نوع «ابر برچسب» (type=tag_cloud) — جداسازی طبق RULES.md
// ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments}.js، به دستور صریح کاربر،
// ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderTagCloudFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireTagCloudEvents)
// ③ رندر سایت:          resources/views/widgets/types/tag_cloud.blade.php
//                        (نقشه‌ی کامل Honest Gap هر ۱۱ گزینه‌ی «رده» بالای همون فایل)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۴۷ (مرجع کاربر): «عنوان» هم‌خط؛ «رده» استک‌شده (لیبل روی خط،
// دراپ‌داون زیرش — عیناً الگوی RSS/«لیست نوشته‌ها»)؛ یک چک‌باکس «نمایش
// تعداد برچسب‌ها؟» هم‌خط؛ ۴ سوییچ مشترک.
//
// پیش‌نمایش زنده (RULES.md ۴.۱): محتوا از یک کوئری واقعی DB میاد —
// همون استثنای پذیرفته‌شده‌ی «لیست نوشته‌ها»/«RSS»/«آخرین دیدگاه‌ها».

import { menusEscapeHtml } from '../menus.js';

const TAG_CLOUD_TAXONOMY_OPTIONS = [
    ['category', 'دسته ها'],
    ['category_group', 'دسته بندی ها'],
    ['link_category', 'دسته های پیوند'],
    ['tag', 'برچسب ها'],
    ['brand', 'برندها'],
    ['product_category', 'دسته بندی محصولات'],
    ['product_tag', 'برچسب محصولات'],
    ['product_color', 'رنگ محصولات'],
    ['product_material', 'جنس محصولات'],
    ['product_size', 'سایز محصولات'],
    ['font_type', 'انواع فونت'],
];

export function widgetsRenderTagCloudFields(w) {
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
        + '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">رده:</label>'
        + '<select class="pbc-select" data-widget-tc-field="taxonomy" style="width:100%">'
        + TAG_CLOUD_TAXONOMY_OPTIONS.map(([v, l]) => '<option value="' + v + '"' + ((c.taxonomy || 'category') === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
        + '</select></div>'
        + '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">نمایش تعداد برچسب‌ها؟</label>'
        + '<input type="checkbox" class="pbc-checkbox" data-widget-tc-check="showCount"' + (c.showCount ? ' checked' : '') + '>'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireTagCloudEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    const taxonomyEl = node.querySelector('[data-widget-tc-field="taxonomy"]');
    if (taxonomyEl) {
        taxonomyEl.addEventListener('change', () => {
            c.taxonomy = taxonomyEl.value;
            widgetsMarkDirty(w.id);
        });
    }
    const showCountEl = node.querySelector('[data-widget-tc-check="showCount"]');
    if (showCountEl) {
        showCountEl.addEventListener('change', () => {
            c.showCount = showCountEl.checked;
            widgetsMarkDirty(w.id);
        });
    }
}
