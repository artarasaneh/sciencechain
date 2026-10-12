// «ابزارک‌ها» ‹ نوع «فهرست محصولات اخیراً مشاهده شده» (type=recently-viewed)
// — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون
// الگوی sections/widgets/{...,product-list,recent-comments}.js، به
// دستور صریح کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderRecentlyViewedFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireRecentlyViewedEvents)
// ③ منطق واقعی:          app/Support/WidgetRecentlyViewed.php (همون سشن
//                          bs_recent_products که ShopController::show()
//                          از قبل پر می‌کنه، بدون ردیاب موازی)
// ④ رندر سایت:           resources/views/widgets/types/recently-viewed.blade.php
//                          (مارک‌آپ/کلاس‌های ردیف محصول عیناً «فهرست
//                          محصولات»/«سبد خرید کشویی» — bsc-mc-*)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۷ (مرجع کاربر): «عنوان»/«تعداد محصولات برای نمایش» هر دو
// تک‌خطی (عیناً متن دقیق کاربر «در یک خط ساخته شود»)؛ بدون هیچ
// دراپ‌داون/چک‌باکسی (برخلاف «فهرست محصولات»)؛ ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderRecentlyViewedFields(w) {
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
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-rv-field="count" value="' + (Number(c.count) || 10) + '" style="width:70px;text-align:center;margin-right:8px">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireRecentlyViewedEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-rv-field]').forEach((el) => {
        el.addEventListener('input', () => {
            c[el.dataset.widgetRvField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
