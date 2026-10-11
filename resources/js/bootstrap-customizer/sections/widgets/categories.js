// «ابزارک‌ها» ‹ نوع «دسته‌ها» (type=categories) — جداسازی طبق RULES.md
// ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud,info,archives,pages,image,calendar,search,product-search}.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderCategoriesFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireCategoriesEvents)
// ③ رندر سایت:          resources/views/widgets/types/categories.blade.php
//                        (فهرست واقعی از App\Support\WidgetCategories)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// بدون عکس مرجع («به دلیل سادگی بیش از حد» طبق متن صریح کاربر) — متن
// دقیق کاربر: «عنوان» تک‌خطی؛ زیرش در ۳ خط، ۳ چک‌باکس («نمایش به عنوان
// فهرست بازشو»/«نمایش تعداد نوشته‌ها»/«نمایش سلسله‌مراتب»)، هر کدوم روی
// خط خودش (عیناً الگوی چک‌باکس‌های «بایگانی‌ها»)؛ ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderCategoriesFields(w) {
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
        + '<input type="checkbox" class="pbc-checkbox" data-widget-cat-check="' + key + '"' + (c[key] ? ' checked' : '') + '>'
        + '</div>'
    );
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + check('showAsDropdown', 'نمایش به عنوان فهرست بازشو')
        + check('showCount', 'نمایش تعداد نوشته‌ها')
        + check('showHierarchy', 'نمایش سلسله‌ مراتب')
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireCategoriesEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-cat-check]').forEach(cb => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetCatCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
}
