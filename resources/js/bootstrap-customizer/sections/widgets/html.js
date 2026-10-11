// «ابزارک‌ها» ‹ نوع «HTML» (type=html — کاتالوگ: متن/HTML سفارشی/HTML ساده
// با ویرایشگر CodeMirror، و «بدون جعبه» با settings.editorVariant==='plain'
// و باکس متنی ساده) — جداسازی طبق RULES.md ۴.۱۰ (الگوی مرجع: header-logo)
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۱.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderHtmlFields/widgetsRenderPlainHtmlFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireHtmlEvents/widgetsWirePlainHtmlEvents)
// ③ رندر سایت:          resources/views/widgets/types/html.blade.php
// فراخوانی از ../widgets.js — در widgetsRenderEditor (dispatch بر اساس
// w.type/w.settings.editorVariant) و widgetsWireEditorEvents (همون dispatch).
//
// طبق عکس ۱۴۴ (مرجع کاربر): ویرایشگر «HTML سفارشی» یک باکس کدنویسی با
// شماره‌خط + قابل‌تغییر‌اندازه است — جایگزین تب «دیداری/کد» + toolbar
// ریچ‌تکست + «افزودن رسانه»ی قبلی. دقیقاً همون کتابخانه/الگوی
// `_pbInitCodeMirror` در modules/ArtMentor/Resources/js/pagebuilder.js
// (mode htmlmixed، wrapper با resize:vertical + ResizeObserver چون
// CodeMirror خودش با تغییر اندازه‌ی parent هماهنگ نمی‌شه).

import CodeMirror from 'codemirror';
import 'codemirror/mode/xml/xml.js';
import 'codemirror/mode/javascript/javascript.js';
import 'codemirror/mode/css/css.js';
import 'codemirror/mode/htmlmixed/htmlmixed.js';
import { menusEscapeHtml } from '../menus.js';

function widgetsHtmlToggleRow(s, field, label) {
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<button type="button" class="pbc-toggle-pill pbc-toggle-pill-sm' + (s[field] ? ' is-active' : '') + '" data-widget-toggle="' + field + '">' + (s[field] ? 'فعال' : 'غیرفعال') + '</button>'
        + '</div>';
}

/* «بدون جعبه» (Capture127) — ساده‌ترین ویرایشگر: فقط یک باکس متنی ساده
   (بدون عنوان، بدون ویرایشگر کد) + ۴ سوییچ مشترک. */
export function widgetsRenderPlainHtmlFields(w) {
    const s = w.settings;
    return '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">محتوا</label>'
        + '<textarea class="pbc-input" data-widget-plain-content style="width:100%;min-height:90px;resize:vertical" rows="4">' + menusEscapeHtml(w.content || '') + '</textarea>'
        + '</div>'
        + widgetsHtmlToggleRow(s, 'hideTitle', 'عنوان پنهان شود؟')
        + widgetsHtmlToggleRow(s, 'removeContainer', 'کانتینر حذف شود؟')
        + widgetsHtmlToggleRow(s, 'centerMobile', 'وسط چین شدن در موبایل؟')
        + widgetsHtmlToggleRow(s, 'hideMobile', 'در موبایل مخفی شود؟');
}

/* «HTML سفارشی»/«HTML ساده»/«متن» (عکس ۱۴۴) — عنوان + باکس کدنویسیِ
   CodeMirror (شماره‌خط، قابل‌تغییر‌اندازه، mode htmlmixed) + ۴ سوییچ مشترک. */
export function widgetsRenderHtmlFields(w) {
    const s = w.settings;
    return '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">عنوان:</label>'
        + '<input type="text" class="pbc-input" data-widget-field="title" value="' + menusEscapeHtml(w.title || '') + '" style="flex:1;margin-right:8px">'
        + '</div>'
        + '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">محتوا</label>'
        + '<div class="pbc-html-editor-wrap" data-widget-html-wrap>'
        + '<textarea data-widget-html-content style="display:none">' + menusEscapeHtml(w.content || '') + '</textarea>'
        + '</div>'
        + '</div>'
        + widgetsHtmlToggleRow(s, 'hideTitle', 'عنوان پنهان شود؟')
        + widgetsHtmlToggleRow(s, 'removeContainer', 'کانتینر حذف شود؟')
        + widgetsHtmlToggleRow(s, 'centerMobile', 'وسط چین شدن در موبایل؟')
        + widgetsHtmlToggleRow(s, 'hideMobile', 'در موبایل مخفی شود؟');
}

/* سیم‌کشی «بدون جعبه» — رندرر واقعی (type=html) این محتوا رو بدون
   escape چاپ می‌کنه، پس پیش‌نمایش زنده هم باید دقیقاً همون رفتار رو
   داشته باشه (نه escape‌شده). */
export function widgetsWirePlainHtmlEvents(w, node, { sendPreview, widgetsMarkDirty }) {
    const plainContentEl = node.querySelector('[data-widget-plain-content]');
    if (!plainContentEl) return;
    plainContentEl.addEventListener('input', () => {
        w.content = plainContentEl.value;
        sendPreview('widget_content', { id: w.id, html: w.content });
        widgetsMarkDirty(w.id);
    });
}

/* سیم‌کشی «HTML سفارشی» — مقداردهی CodeMirror روی textarea مخفی. */
export function widgetsWireHtmlEvents(w, node, { sendPreview, widgetsMarkDirty }) {
    const wrap = node.querySelector('[data-widget-html-wrap]');
    const textarea = node.querySelector('[data-widget-html-content]');
    if (!wrap || !textarea) return;
    const cm = CodeMirror.fromTextArea(textarea, {
        mode: 'htmlmixed', theme: 'default', lineNumbers: true, lineWrapping: true,
        tabSize: 2, indentUnit: 2, direction: 'ltr',
    });
    const applySize = () => { cm.setSize('100%', wrap.clientHeight); cm.refresh(); };
    applySize();
    const ro = new ResizeObserver(applySize);
    ro.observe(wrap);
    cm.on('change', () => {
        w.content = cm.getValue();
        sendPreview('widget_content', { id: w.id, html: w.content });
        widgetsMarkDirty(w.id);
    });
    // یک تیک صبر برای اطمینان از layout نهایی، بعد یک refresh دیگه —
    // دقیقاً همون احتیاط CodeMirror برای المان‌هایی که تازه از یک حالت
    // مخفی/در-حال-ساخت وارد DOM دیده شدن (عیناً _pbInitCodeMirror).
    setTimeout(() => cm.refresh(), 50);
}
