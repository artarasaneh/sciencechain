// «ابزارک‌ها» ‹ نوع «کتابخانه آرت منتور» (type=artmentor-library) — جداسازی طبق RULES.md
// ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی sections/widgets/nav-menu.js، به دستور
// صریح کاربر، ۲۰۲۶-۱۰-۱۵.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderArtmentorLibraryFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireArtmentorLibraryEvents)
// ③ رندر سایت:          resources/views/widgets/types/artmentor-library.blade.php
//                        (App\Support\PatternPage::fromValue — همون موتور همه‌ی «الگوی دلخواه»ها)
// ④ لیست الگوها:        window.pbcHeaderPatternPages (BootstrapCustomizerController::edit() —
//                        گروه «کتابخانه المنتور»: برگه‌های ساخته‌شده با آرت‌منتور، منهای
//                        __header__/__footer__؛ مشترک با دراپ‌داون‌های «الگوی دلخواه»، دست نزن)
// فراخوانی از ../widgets.js (dispatch + parse content-JSON + contentPayload).
//
// طبق عکس ۱۶۲: «عنوان» تک‌خطی (تصریح کاربر)؛ «انتخاب الگو» دراپ‌داونِ استک‌شده عیناً عکس
// (همون الگوی دراپ‌داون‌های «فهرست محصولات»)؛ ۴ سوییچ مشترک. تفسیر گزارش‌شده: «— منوی
// بازشو —» عیناً متن عکس به‌عنوان گزینه‌ی اول با مقدار خالی (هیچ الگویی ⇒ هیچ محتوایی، عیناً
// placeholder «— گزینش —» ِ «فهرست راهبردی»)؛ بقیه‌ی گزینه‌ها الگوهای واقعی. پیش‌نمایش زنده:
// ذخیره (اجرا/انجام شد) از menusApiFetch رد می‌شه ⇒ iframe reload.

import { menusEscapeHtml } from '../menus.js';

function widgetsArtmentorLibraryOptionsHtml(currentValue) {
    let html = '<option value=""' + (!currentValue ? ' selected' : '') + '>— منوی بازشو —</option>';
    (window.pbcHeaderPatternPages || []).forEach((p) => {
        const val = 'page:' + p.id;
        html += '<option value="' + val + '"' + (currentValue === val ? ' selected' : '') + '>' + menusEscapeHtml(p.title) + '</option>';
    });
    return html;
}

export function widgetsRenderArtmentorLibraryFields(w) {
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
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">انتخاب الگو</label>'
        + '<select class="pbc-select" data-widget-aml-field="pattern" style="width:100%">' + widgetsArtmentorLibraryOptionsHtml(c.pattern || '') + '</select>'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireArtmentorLibraryEvents(w, node, { widgetsMarkDirty }) {
    node.querySelectorAll('[data-widget-aml-field]').forEach((el) => {
        el.addEventListener('change', () => {
            w.content[el.dataset.widgetAmlField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
}
