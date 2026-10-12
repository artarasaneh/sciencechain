// «ابزارک‌ها» ‹ نوع «فیلم» (type=video) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,audio,cart,calendar,search}.js، به دستور صریح
// کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderVideoFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireVideoEvents)
// ③ CSS دکمه/پیش‌نمایش: resources/views/admin/themes/bootstrap-customizer.blade.php
//                        (`.pbc-video-upload-btn`/`.pbc-video-widget-preview`)
// ④ رندر سایت:          resources/views/widgets/types/video.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۱ (همون مرجع «تصویر»/«صوت») + متن دقیق کاربر، ۲۰۲۶-۱۰-۱۲:
// دقیقاً الگوی ابزارک «تصویر»/«صوت»، فقط دکمه‌ی «افزودن تصویر» به
// «افزودن فیلم» تبدیل می‌شه و فایل ویدیویی انتخاب‌شده **بالای همین
// دکمه** نمایش داده می‌شه. پیکر مشترک رسانه (`window.openMediaPicker`)
// با پارامتر additive `type: 'video'` گسترش یافت (دقیقاً همون تصمیم
// معماری «صوت» — دیگه فورک جدیدی نیست، تکرار همون الگوی تثبیت‌شده).
//
// پیش‌نمایش «بالای دکمه» با تگ بومی `<video controls>` (نه یک پلیر
// سفارشی) — عیناً همون منطق `<audio controls>`ی «صوت».
// فرمت‌های مجاز آپلود فقط mp4/webm/ogg — یعنی فقط فرمت‌هایی که واقعاً
// توی `<video>` بومی مرورگرهای اصلی پخش می‌شن (RULES.md ۴.۵: قبول‌کردن
// avi/wmv/flv یعنی فایل آپلود می‌شه ولی پخش نمی‌شه — یک Honest Gap
// پنهان).

import { menusEscapeHtml } from '../menus.js';

function widgetsVideoFieldInner(c) {
    return (c.video ? '<div class="pbc-video-widget-preview"><video src="' + menusEscapeHtml(c.video) + '" controls style="width:100%"></video></div>' : '')
        + '<button type="button" class="pbc-video-upload-btn" data-widget-video-pick>افزودن فیلم</button>';
}

export function widgetsRenderVideoFields(w) {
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
        + '<div class="pbc-field" style="padding:10px 0" data-widget-video-wrap>' + widgetsVideoFieldInner(c) + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireVideoEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    const wrap = node.querySelector('[data-widget-video-wrap]');
    if (!wrap) return;
    function wirePickBtn() {
        const btn = wrap.querySelector('[data-widget-video-pick]');
        if (!btn) return;
        btn.addEventListener('click', () => {
            window.openMediaPicker({
                folder: 'widgets',
                multiple: false,
                type: 'video',
                onSelect: (file) => {
                    c.video = file.url;
                    wrap.innerHTML = widgetsVideoFieldInner(c);
                    wirePickBtn();
                    widgetsMarkDirty(w.id);
                },
            });
        });
    }
    wirePickBtn();
}
