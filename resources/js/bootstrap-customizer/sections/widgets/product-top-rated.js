// «ابزارک‌ها» ‹ نوع «محصولات بر اساس لیست امتیاز» (type=product-top-rated)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/recently-viewed.js، به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductTopRatedFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireProductTopRatedEvents)
// ③ منطق واقعی:          app/Support/WidgetTopRatedProducts.php (پرامتیازترین
//                        محصولات منتشرشده، عیناً subquery ِ sort=top-rated ِ
//                        ShopController::index())
// ④ رندر سایت:          resources/views/widgets/types/product-top-rated.blade.php
// فراخوانی از ../widgets.js (dispatch + parse content-JSON + contentPayload).
//
// طبق عکس ۱۶۰: «عنوان» و «تعداد محصولات برای نمایش» (پیش‌فرض ۵) هر دو تک‌خطی
// (تصریح کاربر) + ۴ سوییچ مشترک. پیش‌نمایش زنده: ذخیره (اجرا/انجام شد) از
// menusApiFetch رد می‌شه ⇒ iframe reload.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderProductTopRatedFields(w) {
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
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">تعداد محصولات برای نمایش:</label>'
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-ptr-field="count" value="' + (Number(c.count) || 5) + '" style="width:70px;text-align:center;margin-right:8px">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireProductTopRatedEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-ptr-field]').forEach((el) => {
        el.addEventListener('input', () => {
            c[el.dataset.widgetPtrField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
