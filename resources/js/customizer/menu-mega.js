/* ═════════════════════ «مگامنو» — فیلدهای فرم ویرایش آیتم منو ═════════════════════
   پنل «فهرست‌ها»ی کاستومایزر. فقط برای آیتم‌های سطح ۱ (سطح ۲ = عنوان ستون،
   سطح ۳ = لینک‌ها). داده: node.mega (true) + node.mega_columns (۲..۶) —
   سمت سرور هم در UpdateMenuItemsRequest فقط روی سطح ۱ نگه داشته می‌شه.
   رندر واقعی: App\Support\MegaMenu. هر دو ردیف طبق «قانون تک‌خطی» (لیبل راست،
   کنترل چپ). */

export const MEGA_COLUMNS_MIN = 2;
export const MEGA_COLUMNS_MAX = 6;

/** پیش‌فرض «تعداد ستون» وقتی هنوز ست نشده: تعداد زیرمنوهای سطح ۲، محدود به ۲..۶ */
function defaultColumns(node) {
    const n = (node.children || []).length;
    return Math.max(MEGA_COLUMNS_MIN, Math.min(MEGA_COLUMNS_MAX, n || MEGA_COLUMNS_MIN));
}

/** HTML دو ردیف «مگامنو» + «تعداد ستون» — برای سطح‌های غیر ۱ رشته‌ی خالی */
export function megaEditFieldsHtml(node, depth) {
    if (depth !== 1) return '';
    const on = node.mega === true;
    const cols = node.mega_columns ?? defaultColumns(node);
    let options = '';
    for (let i = MEGA_COLUMNS_MIN; i <= MEGA_COLUMNS_MAX; i++) {
        options += '<option value="' + i + '"' + (i === cols ? ' selected' : '') + '>' + i + '</option>';
    }
    return '<div class="pbc-field-label" style="margin:0"><span>مگامنو</span>'
        + '<label class="pbc-switch"><input type="checkbox" data-field="mega"' + (on ? ' checked' : '') + '><span class="pbc-switch-track"></span></label></div>'
        + '<div class="pbc-field-label" data-mega-cols-row style="margin:0' + (on ? '' : ';display:none') + '"><span>تعداد ستون</span>'
        + '<select class="pbc-select" data-field="mega_columns" style="width:80px">' + options + '</select></div>';
}

/** نمایش/پنهان‌کردن ردیف «تعداد ستون» با سوییچ */
export function bindMegaEditFields(form) {
    const toggle = form.querySelector('[data-field="mega"]');
    const row = form.querySelector('[data-mega-cols-row]');
    if (!toggle || !row) return;
    toggle.addEventListener('change', () => { row.style.display = toggle.checked ? '' : 'none'; });
}

/** خواندن مقادیر فرم روی node هنگام «ذخیره» */
export function applyMegaEditFields(form, node) {
    const toggle = form.querySelector('[data-field="mega"]');
    if (!toggle) return;
    if (toggle.checked) {
        node.mega = true;
        node.mega_columns = parseInt(form.querySelector('[data-field="mega_columns"]').value, 10);
    } else {
        delete node.mega;
        delete node.mega_columns;
    }
}
