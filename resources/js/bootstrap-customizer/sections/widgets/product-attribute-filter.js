// «ابزارک‌ها» ‹ نوع «فیلتر کردن محصولات بر اساس صفت» (type=product-attribute-filter)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{nav-menu,product-list}.js، به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductAttributeFilterFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireProductAttributeFilterEvents)
// ③ منطق واقعی:          app/Support/WidgetAttributeFilter.php (مقادیر واقعی ویژگی
//                        + شمارش، لینک/URL فیلتر ?attr[id][]= و ?attr_query[id]=and)
//                        + modules/Shop/Http/Controllers/Front/ShopController.php
//                        (حالت «و» ِ attr_query)
// ④ رندر سایت:          resources/views/widgets/types/product-attribute-filter.blade.php
// ⑤ لیست ویژگی‌ها:       window.pbcProductAttributes (BootstrapCustomizerController::edit()
//                        ← جدول product_attributes) در bootstrap-customizer.blade.php
// ⑥ کش ابزارک‌ها:        app/Support/WidgetCache.php (REQUEST_DEPENDENT_TYPES)
// فراخوانی از ../widgets.js (dispatch + parse content-JSON + contentPayload).
//
// طبق عکس ۱۵۹: «عنوان» تک‌خطی (تصریح کاربر)؛ «خاصیت»/«نوع نمایش»/«نوع جستجو»
// دراپ‌داونِ استک‌شده عیناً عکس مرجع (همون الگوی دراپ‌داون‌های «فهرست محصولات»)؛
// ۴ سوییچ مشترک. «خاصیت» = ویژگی‌های واقعی «ویژگی‌های محصول» (تصمیم صریح کاربر).
// پیش‌نمایش زنده: ذخیره (اجرا/انجام شد) از menusApiFetch رد می‌شه ⇒ iframe reload.

import { menusEscapeHtml } from '../menus.js';

const ATTRIBUTE_FILTER_DISPLAY_OPTIONS = [['list', 'فهرست'], ['dropdown', 'کشویی']];
const ATTRIBUTE_FILTER_QUERY_OPTIONS = [['and', 'و'], ['or', 'یا']];

/** مقدار پیش‌فرض‌ها روی همون آبجکت content (تا UI و داده‌ی ذخیره‌شده یکی باشن) */
export function widgetsBackfillProductAttributeFilter(w) {
    const c = w.content;
    const attrs = window.pbcProductAttributes || [];
    if (!attrs.some(a => String(a.id) === String(c.attribute)) && attrs.length) c.attribute = String(attrs[0].id);
    c.display ??= 'list';
    c.queryType ??= 'and';
}

export function widgetsRenderProductAttributeFilterFields(w) {
    const c = w.content;
    const s = w.settings;
    const attrs = window.pbcProductAttributes || [];
    const select = (key, label, options) => (
        '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<select class="pbc-select" data-widget-paf-field="' + key + '" style="width:100%">'
        + options.map(([v, l]) => '<option value="' + menusEscapeHtml(String(v)) + '"' + (String(c[key]) === String(v) ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
        + '</select></div>'
    );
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
        + (attrs.length
            ? select('attribute', 'خاصیت', attrs.map(a => [a.id, a.name]))
            : '<p class="pbc-info-note">هنوز هیچ ویژگی‌ای در «ویژگی‌های محصول» ساخته نشده.</p>')
        + select('display', 'نوع نمایش', ATTRIBUTE_FILTER_DISPLAY_OPTIONS)
        + select('queryType', 'نوع جستجو', ATTRIBUTE_FILTER_QUERY_OPTIONS)
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireProductAttributeFilterEvents(w, node, { widgetsMarkDirty }) {
    node.querySelectorAll('[data-widget-paf-field]').forEach((el) => {
        el.addEventListener('change', () => {
            w.content[el.dataset.widgetPafField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
