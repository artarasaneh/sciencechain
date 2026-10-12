// «ابزارک‌ها» ‹ نوع «فهرست محصولات» (type=product-list) — جداسازی طبق
// RULES.md ۴.۱۰ (الگوی مرجع: header-logo)، عیناً همون الگوی
// sections/widgets/{...,product-categories,nav-menu}.js، به دستور صریح
// کاربر، ۲۰۲۶-۱۰-۱۲.
//
// نقشه‌ی کامل فایل‌های این نوع ابزارک:
// ① رندرر فیلدهای پنل: همین فایل (widgetsRenderProductListFields)
// ② وایرینگ پنل:        همین فایل (widgetsWireProductListEvents)
// ③ منطق فیلتر/مرتب‌سازی: app/Support/WidgetProductsList.php (فهرست واقعی
//                          Modules\Shop\Models\Product، بدون رندرر موازی)
// ④ رندر سایت:           resources/views/widgets/types/product-list.blade.php
//                          (مارک‌آپ/کلاس‌های ردیف محصول عیناً از همون
//                          «سبد خرید کشویی» — `.bsc-mc-item/-img/-body/
//                          -title/-price` — bsc-mc-*ی از قبل تعریف‌شده
//                          در layouts/app.blade.php، نه کلاس جدید)
// فراخوانی از ../widgets.js (dispatch بر اساس w.type).
//
// طبق عکس ۱۵۶ (مرجع کاربر): «عنوان» تک‌خطی؛ «تعداد محصولات برای نمایش»
// تک‌خطی؛ «نمایش»/«مرتب‌سازی بر اساس»/«ترتیب» هر سه دراپ‌داون استک‌شده؛
// ۲ چک‌باکس («مخفی کردن محصولات رایگان»/«نمایش محصولات مخفی») هرکدوم
// روی خط خودش؛ ۴ سوییچ مشترک.

import { menusEscapeHtml } from '../menus.js';

const PRODUCT_LIST_DISPLAY_OPTIONS = [
    ['all', 'همه محصولات'],
    ['featured', 'محصولات برجسته'],
    ['sale', 'محصولات در فروش ویژه'],
];
const PRODUCT_LIST_SORTBY_OPTIONS = [
    ['date', 'تاریخ'],
    ['price', 'قیمت'],
    ['random', 'تصادفی'],
    ['sale', 'فروش ویژه'],
];
const PRODUCT_LIST_ORDER_OPTIONS = [
    ['desc', 'نزولی'],
    ['asc', 'صعودی'],
];

export function widgetsRenderProductListFields(w) {
    const c = w.content;
    const s = w.settings;
    // «تعداد محصولات برای نمایش»: طبق عکس ۱۵۶ تک‌خطی (نه استک‌شده‌ی
    // posts-list)، عیناً الگوی عددیِ «آخرین دیدگاه‌ها» (type=number،
    // پیش‌فرض ۵ سمت کلاینت، بدون نیاز به مقدار اولیه‌ی ذخیره‌شده).
    const countField = () => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">تعداد محصولات برای نمایش:</label>'
        + '<input type="number" class="pbc-input" min="1" max="50" data-widget-prl-field="count" value="' + (Number(c.count) || 5) + '" style="width:70px;text-align:center;margin-right:8px">'
        + '</div>'
    );
    const select = (key, label, options, fallback) => (
        '<div class="pbc-field" style="padding:10px 0">'
        + '<label style="display:block;margin:0 0 6px;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<select class="pbc-select" data-widget-prl-field="' + key + '" style="width:100%">'
        + options.map(([v, l]) => '<option value="' + v + '"' + ((c[key] || fallback) === v ? ' selected' : '') + '>' + menusEscapeHtml(l) + '</option>').join('')
        + '</select></div>'
    );
    const check = (key, label) => (
        '<div class="pbc-widget-toggle-row">'
        + '<label style="margin:0;font-size:11px;color:#dfe4ea">' + label + '</label>'
        + '<input type="checkbox" class="pbc-checkbox" data-widget-prl-check="' + key + '"' + (c[key] ? ' checked' : '') + '>'
        + '</div>'
    );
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
        + countField()
        + select('display', 'نمایش', PRODUCT_LIST_DISPLAY_OPTIONS, 'all')
        + select('sortBy', 'مرتب‌سازی بر اساس', PRODUCT_LIST_SORTBY_OPTIONS, 'date')
        + select('order', 'ترتیب', PRODUCT_LIST_ORDER_OPTIONS, 'desc')
        + check('hideFree', 'مخفی کردن محصولات رایگان')
        + check('showHidden', 'نمایش محصولات مخفی')
        + toggle('hideTitle', 'عنوان پنهان شود؟')
        + toggle('removeContainer', 'کانتینر حذف شود؟')
        + toggle('centerMobile', 'وسط چین شدن در موبایل؟')
        + toggle('hideMobile', 'در موبایل مخفی شود؟');
}

export function widgetsWireProductListEvents(w, node, { widgetsMarkDirty }) {
    const c = w.content;
    node.querySelectorAll('[data-widget-prl-field]').forEach((el) => {
        const evtName = el.tagName === 'SELECT' ? 'change' : 'input';
        el.addEventListener(evtName, () => {
            c[el.dataset.widgetPrlField] = el.value;
            widgetsMarkDirty(w.id);
        });
    });
    node.querySelectorAll('[data-widget-prl-check]').forEach((cb) => {
        cb.addEventListener('change', () => {
            c[cb.dataset.widgetPrlCheck] = cb.checked;
            widgetsMarkDirty(w.id);
        });
    });
}
