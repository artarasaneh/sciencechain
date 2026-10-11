// «ابزارک‌ها» ‹ نوع «تصویر» (type=image) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud,info,archives,pages}.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderImageFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireImageEvents)
// ③ CSS دکمه/پیش‌نمایش: resources/views/admin/themes/bootstrap-customizer.blade.php
//                        (`.pbc-image-upload-btn`/`.pbc-image-widget-preview`)
// ④ رندر سایت:          resources/views/widgets/types/image.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۱ (مرجع کاربر) + متن دقیق کاربر: «عنوان» تک‌خطی («در یک خط
// ساخته شود»)؛ دکمه‌ی «افزودن تصویر» (پیکر رسانه‌ی سراسریِ
// window.openMediaPicker، عیناً همون پیکری که «درباره ما»/«تبلیغات
// ساده»/«گالری» ازش استفاده می‌کنن)؛ تصویرِ انتخاب‌شده **بالای همین
// دکمه** نمایش داده می‌شه (نه جایگزینش)؛ ۴ سوییچ مشترک.
//
// پیش‌نمایش زنده (RULES.md ۴.۱): استثنا نداره نسبت به بقیه‌ی ابزارک‌های
// مبتنی‌بر فایل (about/ads logo) — اون‌ها هم فقط بعد از ذخیره رندر واقعی
// می‌گیرن، نه قبلش؛ اینجا هم همون رفتار حفظ شد.

import { menusEscapeHtml } from '../menus.js';

function widgetsImageFieldInner(c) {
    return (c.image ? '<div class="pbc-image-widget-preview"><img src="' + menusEscapeHtml(c.image) + '" alt=""></div>' : '')
        + '<button type="button" class="pbc-image-upload-btn" data-widget-img-pick>افزودن تصویر</button>';
}

export function widgetsRenderImageFields(w) {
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
        + '<div class="pbc-field" style="padding:10px 0" data-widget-img-wrap>' + widgetsImageFieldInner(c) + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireImageEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    const wrap = node.querySelector('[data-widget-img-wrap]');
    if (!wrap) return;
    function wirePickBtn() {
        const btn = wrap.querySelector('[data-widget-img-pick]');
        if (!btn) return;
        btn.addEventListener('click', () => {
            window.openMediaPicker({
                folder: 'widgets',
                multiple: false,
                onSelect: (file) => {
                    c.image = file.url;
                    wrap.innerHTML = widgetsImageFieldInner(c);
                    wirePickBtn();
                    widgetsMarkDirty(w.id);
                },
            });
        });
    }
    wirePickBtn();
}
