// «ابزارک‌ها» ‹ نوع «صوت» (type=audio) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,cart,calendar,search}.js، به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderAudioFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireAudioEvents)
// ③ CSS دکمه/پیش‌نمایش: resources/views/admin/themes/bootstrap-customizer.blade.php
//                        (`.pbc-audio-upload-btn`/`.pbc-audio-widget-preview`)
// ④ رندر سایت:          resources/views/widgets/types/audio.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۱ (همون مرجع «تصویر») + متن دقیق کاربر، ۲۰۲۶-۱۰-۱۲: دقیقاً
// الگوی ابزارک «تصویر»، فقط دکمه‌ی «افزودن تصویر» به «افزودن صوت» تبدیل
// می‌شه و فایل صوتی انتخاب‌شده **بالای همین دکمه** نمایش داده می‌شه (نه
// جایگزینش). چون پیکر مشترک رسانه‌ی `window.openMediaPicker` قبلاً کاملاً
// مخصوص تصویر بود (UI + بک‌اند)، به دستور کاربر به‌جای ساخت یک پیکر
// جداگانه، همون پیکر مشترک با پارامتر additive `type: 'audio'` گسترش
// داده شد (رفتار `type: 'image'`ی موجود دست‌نخورده) — جزئیات کامل در
// CHANGELOG-ARCHIVE.md.
//
// پیش‌نمایش «بالای دکمه» با تگ بومی `<audio controls>` (نه یک پلیر
// سفارشی) — تفسیر گزارش‌شده، نه حدس دیزاینی: دقیقاً همون نقشی که `<img>`
// برای «تصویر» داره (نمایش مستقیم فایل انتخاب‌شده، بدون جعبه‌سازی اضافه).

import { menusEscapeHtml } from '../menus.js';

function widgetsAudioFieldInner(c) {
    return (c.audio ? '<div class="pbc-audio-widget-preview"><audio src="' + menusEscapeHtml(c.audio) + '" controls style="width:100%"></audio></div>' : '')
        + '<button type="button" class="pbc-audio-upload-btn" data-widget-audio-pick>افزودن صوت</button>';
}

export function widgetsRenderAudioFields(w) {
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
        + '<div class="pbc-field" style="padding:10px 0" data-widget-audio-wrap>' + widgetsAudioFieldInner(c) + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireAudioEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    const wrap = node.querySelector('[data-widget-audio-wrap]');
    if (!wrap) return;
    function wirePickBtn() {
        const btn = wrap.querySelector('[data-widget-audio-pick]');
        if (!btn) return;
        btn.addEventListener('click', () => {
            window.openMediaPicker({
                folder: 'widgets',
                multiple: false,
                type: 'audio',
                onSelect: (file) => {
                    c.audio = file.url;
                    wrap.innerHTML = widgetsAudioFieldInner(c);
                    wirePickBtn();
                    widgetsMarkDirty(w.id);
                },
            });
        });
    }
    wirePickBtn();
}
