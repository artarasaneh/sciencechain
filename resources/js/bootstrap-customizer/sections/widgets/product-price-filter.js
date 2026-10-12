// «ابزارک‌ها» ‹ نوع «فیلتر محصولات بر اساس قیمت» (type=product-price-filter)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون
// الگوی sections/widgets/product-rating-filter.js، به دستور صریح
// کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductPriceFilterFields)
// ② وایرینگ پنل:        لازم نیست — تنها فیلد همین نوع «عنوان»ه که
//                        wiring سراسری‌ش (data-widget-field="title")
//                        از قبل در dispatcher مشترک widgetsWireEditorEvents
//                        هست؛ هیچ content-JSON‌ای در کار نیست (عیناً «اطلاعات»/
//                        «فیلتر محصولات بر اساس امتیاز»).
// ③ منطق واقعی:          app/Support/WidgetProductPriceFilter.php (بازه‌ی
//                        واقعی قیمت، فیلتر واقعی سمت ShopController::index()
//                        با ?price_min=/?price_max=)
// ④ رندر سایت:          resources/views/widgets/types/product-price-filter.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۸ (همون مرجع «فیلتر محصولات بر اساس امتیاز»، به تصریح
// کاربر «به نوعی راهنمای ساخت این ابزارک هم است») — ساده‌ترین ابزارک‌های
// این خانواده: فقط «عنوان» (تک‌خطی) + ۴ سوییچ مشترک؛ بدون هیچ فیلد
// تنظیماتی دیگه.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderProductPriceFilterFields(w) {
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
