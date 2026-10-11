// «ابزارک‌ها» ‹ نوع «برگه‌ها» (type=pages) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{html,rss,recent-comments,tag-cloud,info,archives}.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderPagesFields)
// ② وایرینگ پنل:        همین فایل (widgetsWirePagesEvents)
// ③ رندر سایت:          resources/views/widgets/types/pages.blade.php
//                        (فهرست واقعی App\Models\Page::published())
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۰ (مرجع کاربر) + متن دقیق کاربر: «عنوان» هم‌خط («در یک خط
// ساخته شود»)؛ «چینش بر اساس» استک‌شده (لیبل روی خط، دراپ‌داون زیرش —
// عیناً الگوی «لیست نوشته‌ها»)؛ «استثناها» استک‌شده با یک متن راهنمای
// کوچک‌تر زیرش («شناسهٔ برگه‌ها، جدا شده با کاما.»، کلاس موجود
// `.pbc-field-hint`)؛ ۴ سوییچ مشترک.
//
// مقادیر «چینش بر اساس» پارامترهای فنی‌ان (نه متن نمایشی) — عیناً روش
// POSTS_LIST_ORDERBY: title ⇒ عنوان برگه، menu_order ⇒ ستون واقعی
// Page::order_column («ترتیب نمایش»)، id ⇒ شناسه برگه.

import { menusEscapeHtml } from '../menus.js';

const PAGES_ORDERBY_OPTIONS = [
    ['title', 'عنوان برگه'],
    ['menu_order', 'چینش برگه'],
    ['id', 'شناسه برگه'],
];

export function widgetsRenderPagesFields(w) {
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
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">چینش بر اساس:</label>'
        + '<select class="pbc-select" data-widget-pg-field="orderBy" style="width:100%">'
        + PAGES_ORDERBY_OPTIONS.map(([v, l]) => '<option value="' + v + '"' + ((c.orderBy || 'title') === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
        + '</select></div>'
        + '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">استثناها:</label>'
        + '<input type="text" class="pbc-input" data-widget-pg-field="exclude" value="' + menusEscapeHtml(c.exclude || '') + '" style="width:100%">'
        + '<p class="pbc-field-hint">شناسهٔ برگه‌ها، جدا شده با کاما.</p>'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWirePagesEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-pg-field]').forEach(el => {
        const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evtName, () => {
            c[el.dataset.widgetPgField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
