// «ابزارک‌ها» ‹ نوع «نوشته‌های تازه» (type=recent_posts) — جداسازی طبق RULES.md
// ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی sections/widgets/product-recent-reviews.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderRecentPostsFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireRecentPostsEvents)
// ③ رندر سایت:          resources/views/widgets/types/recent_posts.blade.php
//                        (Post::published()->latest()؛ content-JSON فقط count)
// فراخوانی از ../widgets.js (dispatch + parse content-JSON + contentPayload).
//
// طبق عکس ۱۶۱ (مرجع «نقدهای محصول اخیر»، به تصریح کاربر راهنمای این ابزارک هم):
// «عنوان» تک‌خطی (تصریح کاربر)؛ «تعداد نوشته‌هایی که نمایش داده می‌شود» استک‌شده
// (لیبل بالا، باکس عددی تمام‌عرض) عیناً عکس — کاربر «در یک خط» رو فقط برای «عنوان»
// گفت (همون تفسیر «نقدهای محصول اخیر»). پیش‌فرض ۵ = همون عدد ثابت قبلی رندرر، تا
// ابزارک‌های موجود بدون تغییر رفتار بمونن. + ۴ سوییچ مشترک. پیش‌نمایش زنده: ذخیره
// (اجرا/انجام شد) از menusApiFetch رد می‌شه ⇒ iframe reload.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderRecentPostsFields(w) {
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
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">تعداد نوشته‌هایی که نمایش داده می‌شود</label>'
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-rp-field="count" value="' + (Number(c.count) || 5) + '" style="width:100%">'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireRecentPostsEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-rp-field]').forEach((el) => {
        el.addEventListener('input', () => {
            c[el.dataset.widgetRpField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
