// «ابزارک‌ها» ‹ نوع «RSS» (type=rss) — جداسازی طبق RULES.md ۴.۱۰ (الگوی
// مرجع: header-logo)، عیناً همون الگوی sections/widgets/html.js، به دستور
// صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderRssFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireRssEvents)
// ③ ذخیره/پردازش:        app/Support/RssFeed.php (واکشی/پارس/کش HTTP+XML)
// ④ رندر سایت:          resources/views/widgets/types/rss.blade.php
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۴۵ (مرجع کاربر): «نشانی خوراک»/«نام خوراک» و دراپ‌داون «تعداد»
// لیبل‌شون روی یک خط جدا، کنترل تمام‌عرض روی خط بعد (عیناً الگوی
// «لیست نوشته‌ها»ی posts-list، نه فرمت هم‌خطِ بقیه‌ی سوییچ‌ها). «نام خوراک»
// مستقیم روی همون فیلد سراسریِ w.title می‌شینه (data-widget-field="title"
// — دقیقاً همون wiring مشترکی که «عنوان پنهان شود؟» ازش تبعیت می‌کنه)، نه
// یک کلید جدا در content — دقیقاً مثل ویجت RSS خودِ وردپرس که «عنوان» همون
// «نام خوراک»ه.
//
// پیش‌نمایش زنده (RULES.md ۴.۱): محتوای این ابزارک از یک fetch واقعی
// سرور (HTTP+XML خارجی) میاد، نه یک قالب استاتیک قابل‌شبیه‌سازی توی
// کلاینت — عیناً همون استثنای از قبل پذیرفته‌شده‌ی «لیست نوشته‌ها»/
// «نمونه کارها»/«پست‌ها و چرخ‌وفلک» (که هیچ‌کدوم sendPreview برای
// فیلدهای محتوایی‌شون ندارن)، نه یک گپ جدید.

import { menusEscapeHtml } from '../menus.js';

const RSS_ITEMS_COUNT_OPTIONS = Array.from({ length: 20 }, (_, i) => i + 1);

export function widgetsRenderRssFields(w) {
    const c = w.content;
    const s = w.settings;
    const field = (key, label, value) => (
        '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<input type="text" class="pbc-input" data-widget-rss-field="' + key + '" value="' + menusEscapeHtml(value || '') + '" style="width:100%">'
        + '</div>'
    );
    const toggle = (fld, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[fld] ? ' is-active' : '') + '" data-widget-toggle="' + fld + '">' + (s[fld] ? 'فعال' : 'غیرفعال') + '</button>'
        + '</div>'
    );
    const check = (key, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<input type="checkbox" class="pbc-checkbox" data-widget-rss-check="' + key + '"' + (c[key] ? ' checked' : '') + '>'
        + '</div>'
    );
    return '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">نام خوراک را بنویسید (اختیاری):</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="width:100%">'
        + '</div>'
        + field('feedUrl', 'نشانی خوراک RSS را بنویسید:', c.feedUrl)
        + '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">چند تا نمایش داده شود؟</label>'
        + '<select class="pbc-select" data-widget-rss-field="itemsCount" style="width:100%">'
        + RSS_ITEMS_COUNT_OPTIONS.map(n => '<option value="' + n + '"' + (Number(c.itemsCount || 10) === n ? ' selected' : '') + '>' + n + '</option>').join('')
        + '</select></div>'
        + check('showContent', 'نمایش محتوای گزینه؟')
        + check('showAuthor', 'نمایش نویسندهٔ مورد اگر در دسترس بود؟')
        + check('showDate', 'نمایش تاریخ نوشته؟')
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireRssEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-rss-field]').forEach(el => {
        const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evtName, () => {
            c[el.dataset.widgetRssField] = el.tagName === 'SELECT' ? Number(el.value) : el.value;
            widgetsMarkDirty(w.id);
        });
    });
    node.querySelectorAll('[data-widget-rss-check]').forEach(cb => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetRssCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
}
