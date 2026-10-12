// «ابزارک‌ها» ‹ نوع «فهرست راهبردی» (type=nav-menu) — جداسازی طبق
// RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,video,audio,cart}.js، به دستور صریح کاربر،
// ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderNavMenuFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireNavMenuEvents)
// ③ رندر سایت:          resources/views/widgets/types/nav-menu.blade.php
//                        (منطق/مارک‌آپ رندر درخت عیناً از «منوی دلخواه»
//                        (custom-menu.blade.php) — بدون رندرر موازی)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۵ (مرجع کاربر): «عنوان» تک‌خطی + دراپ‌داون «انتخاب فهرست»
// + ۴ سوییچ مشترک — یعنی دقیقاً همون فیلد «منو»ی ابزارک «منوی دلخواه»
// (custom-menu)، بدون فیلدهای اضافه‌ی اون (طرح/غیرفعال‌کردن استایل
// پیش‌فرض/آیکون‌ها/لینک‌ها — که این ابزارک اصلاً نداره طبق عکس مرجع).
//
// دراپ‌داون «انتخاب فهرست»: تفسیر گزارش‌شده، نه حدس — متن کاربر «نام
// منوهایی که ساخته شده است هم در دراپ‌داون وجود دارد» عیناً همون تصمیم
// قبلاً تثبیت‌شده‌ی «منوی دلخواه» است (لیست پویای واقعی از جدول `menus`
// به‌جای گزینه‌های ثابت بی‌پشتوانه، طبق RULES.md ۴.۵)؛ «منوی موبایل/
// منوی اول/منوی دوم» در عکس مرجع، نام واقعیِ فهرست‌های از‌قبل‌ساخته‌شده‌ی
// کاربرن، نه گزینه‌ی هاردکد. همون `window.pbcCustomMenus` (پرشده در
// bootstrap-customizer.blade.php از جدول واقعی `menus`) استفاده می‌شه؛
// placeholder «— گزینش —» عیناً متن عکس مرجع (نه «~ انتخاب ~»ی
// «منوی دلخواه»، چون عکس این ابزارک متن متفاوتی نشون می‌ده).

import { menusEscapeHtml } from '../menus.js';

function widgetsNavMenuOptionsHtml(currentValue) {
    let html = '<option value=""' + (!currentValue ? ' selected' : '') + '>— گزینش —</option>';
    (window.pbcCustomMenus || []).forEach((m) => {
        const val = 'menu:' + m.id;
        html += '<option value="' + val + '"' + (currentValue === val ? ' selected' : '') + '>' + menusEscapeHtml(m.name) + '</option>';
    });
    return html;
}

export function widgetsRenderNavMenuFields(w) {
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
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">انتخاب فهرست:</label>'
        + '<select class="pbc-select" data-widget-nav-menu-field="menu" style="flex:1;margin-right:8px">' + widgetsNavMenuOptionsHtml(c.menu || '') + '</select>'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireNavMenuEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-nav-menu-field]').forEach((el) => {
        el.addEventListener('change', () => {
            c[el.dataset.widgetNavMenuField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
