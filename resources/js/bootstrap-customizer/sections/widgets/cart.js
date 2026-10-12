// «ابزارک‌ها» ‹ نوع «سبد خرید» (type=cart) — جداسازی طبق RULES.md ۴.۱۰
// (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,categories,product-categories,calendar,search}.js،
// به دستور صریح کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderCartFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireCartEvents)
// ③ رندر سایت:          resources/views/widgets/types/cart.blade.php
//                        (محتوای واقعی از App\Support\BarMiniCart::inner —
//                        همون منبع «سبد خرید کشویی» نوار سربرگ/پاورقی،
//                        نه یک رندرر موازی)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۴ (مرجع کاربر): «عنوان» تک‌خطی + یک چک‌باکس («اگر سبد خرید
// خالی بود مخفی شود») + ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

export function widgetsRenderCartFields(w) {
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
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">اگر سبد خرید خالی بود مخفی شود</label>'
        + '<input type="checkbox" class="pbc-checkbox" data-widget-cart-check="hideWhenEmpty"' + (c.hideWhenEmpty ? ' checked' : '') + '>'
        + '</div>'
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireCartEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-cart-check]').forEach(cb => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetCartCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
}
