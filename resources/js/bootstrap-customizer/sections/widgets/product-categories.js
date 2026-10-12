// «ابزارک‌ها» ‹ نوع «دسته‌های محصولات» (type=product_categories) — جداسازی
// طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,categories,calendar,search,product-search}.js، به
// دستور صریح کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductCategoriesFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireProductCategoriesEvents)
// ③ رندر سایت:          resources/views/widgets/types/product_categories.blade.php
//                        (فهرست واقعی از App\Support\WidgetProductCategories)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۳ (مرجع کاربر) + متن دقیق کاربر: «عنوان» تک‌خطی؛ «مرتب‌سازی
// بر اساس» استک‌شده (نام/دسته‌بندی سفارشی)؛ ۵ چک‌باکس هرکدوم روی خط
// خودش؛ «بیشترین عمق» تک‌خطی؛ ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

const PRODUCT_CATEGORIES_SORT_OPTIONS = [
    ['name', 'نام'],
    ['custom', 'دسته‌بندی سفارشی'],
];

export function widgetsRenderProductCategoriesFields(w) {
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
        + '<input type="checkbox" class="pbc-checkbox" data-widget-pc-check="' + key + '"' + (c[key] ? ' checked' : '') + '>'
        + '</div>'
    );
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">مرتب‌سازی بر اساس:</label>'
        + '<select class="pbc-select" data-widget-pc-field="sortBy" style="width:100%">'
        + PRODUCT_CATEGORIES_SORT_OPTIONS.map(([v, l]) => '<option value="' + v + '"' + ((c.sortBy || 'name') === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
        + '</select></div>'
        + check('showAsDropdown', 'به صورت دراپ داون نشان بده')
        + check('showCount', 'نمایش شمارگان محصول')
        + check('showHierarchy', 'سلسله مراتب را نشان بده')
        + check('showCurrentChildrenOnly', 'فقط زیرمجموعه‌های دسته فعلی را نمایش بده')
        + check('hideEmpty', 'عدم نمایش دسته‌های خالی')
        + '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">بیشترین عمق:</label>'
        + '<input type="text" class="pbc-input" data-widget-pc-field="maxDepth" value="' + menusEscapeHtml(c.maxDepth || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireProductCategoriesEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-pc-check]').forEach(cb => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetPcCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
    node.querySelectorAll('[data-widget-pc-field]').forEach(el => {
        const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evtName, () => {
            c[el.dataset.widgetPcField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
