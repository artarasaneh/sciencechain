// «ابزارک‌ها» ‹ نوع «جستجو» (type=search) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud,info,archives,pages,image,calendar}.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderSearchFields)
// ② رندر سایت:          resources/views/widgets/types/search.blade.php
//                        (فرم جستجوی واقعی روی route('search')، همون
//                        سیستم واقعیِ App\Http\Controllers\Front\SearchController)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// بدون عکس مرجع («به دلیل سادگی بیش از حد» طبق متن صریح کاربر) — متن
// دقیق کاربر عیناً تکرار اسپک «اطلاعات»/«تقویم» است: فقط «عنوان»
// (تک‌خطی) + ۴ سوییچ مشترک، بدون هیچ فیلد تنظیمات دیگه، درست مثل ویجت
// Search خودِ وردپرس که هیچ تنظیمی جز عنوان نداره؛ تابع wiring مستقل
// لازم نیست، چون تنها فیلدش «عنوان» سراسریه (عیناً الگوی info.js/calendar.js).

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderSearchFields(w) {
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
