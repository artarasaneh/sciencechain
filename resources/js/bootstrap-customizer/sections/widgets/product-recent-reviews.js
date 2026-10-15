// «ابزارک‌ها» ‹ نوع «نقدهای محصول اخیر» (type=product-recent-reviews)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/recently-viewed.js، به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductRecentReviewsFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireProductRecentReviewsEvents)
// ③ منطق واقعی:          app/Support/WidgetRecentReviews.php (آخرین نظرهای
//                        تأییدشده روی محصولات منتشرشده، مدل ProductReview ماژول Shop)
// ④ رندر سایت:          resources/views/widgets/types/product-recent-reviews.blade.php
// فراخوانی از ../widgets.js (dispatch + parse content-JSON + contentPayload).
//
// طبق عکس ۱۶۱: «عنوان» تک‌خطی (تصریح کاربر)؛ «تعداد نقد و بررسی‌ها (دیدگاه‌ها) برای
// نمایش» (باکس عددی، پیش‌فرض ۱۰): استک‌شده عیناً عکس ۱۶۱ (لیبل بالا، باکس تمام‌عرض —
// همون الگوی دراپ‌داون‌های «فهرست محصولات»)؛ تفسیر گزارش‌شده: کاربر «در یک خط» رو فقط
// برای «عنوان» گفت و نسخه‌ی تک‌خطی این لیبل بلند در عرض پنل دوخطی می‌شکست (اندازه‌گیری
// E2E: ارتفاع ردیف ۴۹px در برابر ۴۷px). + ۴ سوییچ مشترک. پیش‌نمایش زنده: ذخیره (اجرا/انجام شد) از menusApiFetch
// رد می‌شه ⇒ iframe reload.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderProductRecentReviewsFields(w) {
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
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">تعداد نقد و بررسی‌ها (دیدگاه‌ها) برای نمایش</label>'
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-prr-field="count" value="' + (Number(c.count) || 10) + '" style="width:100%">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireProductRecentReviewsEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-prr-field]').forEach((el) => {
        el.addEventListener('input', () => {
            c[el.dataset.widgetPrrField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
