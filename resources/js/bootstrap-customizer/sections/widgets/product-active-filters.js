// «ابزارک‌ها» ‹ نوع «فیلترهای فعال محصول» (type=product-active-filters)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون
// الگوی sections/widgets/product-rating-filter.js، به دستور صریح
// کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductActiveFiltersFields)
// ② وایرینگ پنل:        لازم نیست — تنها فیلد همین نوع «عنوان»ه که
//                        wiring سراسری‌ش (data-widget-field="title")
//                        از قبل در dispatcher مشترک widgetsWireEditorEvents
//                        هست؛ هیچ content-JSON‌ای در کار نیست (عیناً «اطلاعات»/
//                        «فیلتر محصولات بر اساس امتیاز»/«... قیمت»).
// ③ منطق واقعی:          app/Support/WidgetActiveProductFilters.php (فیلترهای
//                        واقعاً اعمال‌شده‌ی ShopController::index() روی همین
//                        درخواست: attr / price_min / price_max / min_rating /
//                        in_stock — هرکدوم لینکِ برداشتن همون فیلتر)
// ④ رندر سایت:          resources/views/widgets/types/product-active-filters.blade.php
// ⑤ کش ابزارک‌ها:        app/Support/WidgetCache.php (REQUEST_DEPENDENT_TYPES —
//                        خروجی به پارامترهای همین درخواست بستگی داره)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۸ (مرجع «فیلتر محصولات بر اساس امتیاز»، به تصریح کاربر «به
// نوعی راهنمای ساخت این ابزارک هم است»): فقط «عنوان» (تک‌خطی) + ۴ سوییچ
// مشترک؛ «کانتینر»، «حذف»/«انجام شد»/«اجرا» از پوسته‌ی مشترک widgets.js.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderProductActiveFiltersFields(w) {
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
