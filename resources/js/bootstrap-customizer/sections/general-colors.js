// «عمومی ‹ رنگ‌ها و طرح‌ها» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/general-colors.blade.php

// GSE_TARGETS برای «عمومی ‹ رنگ‌ها و طرح‌ها» — طبق قانون ۴.۸ RULES.md، جدا
// شده از bootstrap-customizer.js (که GSE_TARGETS اصلی رو تعریف می‌کنه) و
// اونجا با Object.assign(GSE_TARGETS, GENERAL_COLORS_GSE_TARGETS) merge می‌شه.
//
// ۱۱ کاشی این زیربخش: ۵ کاشی «استایل کلی سایت» (whole-site/buttons/images/
// hint-text/input-text) + ۶ کاشی «نوار کناری و ابزارک‌ها» (sidebar/widgets/
// headings/links/heading-shape-1/heading-shape-2). فقط «متن ورودی»/«لینک‌ها»
// طبق تصریح کاربر تب هاور دارن — «متن ورودی» با برچسب سفارشی «تمرکز» به‌جای
// «شناور» (فقط اسم عوض می‌شه، مکانیزم زیرینش عیناً همون :hover قبلی می‌مونه).
export const GENERAL_COLORS_GSE_TARGETS = {
    'whole-site':  { label: 'استایل کلی سایت', hasHover: false, hasDisplay: false, selector: 'body',                    draftKey: 'global_style' },
    'buttons':     { label: 'دکمه‌ها',           hasHover: true,  hasDisplay: true,  selector: '.btn',                    draftKey: 'buttons_style' },
    'images':      { label: 'تصاویر',            hasHover: false, hasDisplay: true,  selector: 'img',                     draftKey: 'images_style' },
    'hint-text':   { label: 'متن راهنماها',      hasHover: false, hasDisplay: true,  selector: '::placeholder',           draftKey: 'hint_text_style' },
    'input-text':  { label: 'متن ورودی',         hasHover: true,  hasDisplay: true,  selector: 'input, textarea, select', draftKey: 'input_text_style', hoverLabel: 'تمرکز' },
    // «نوار کناری»: `.bs-sbl-col` خودِ تگ <aside> نوار کناری وبلاگ/
    // پروژه‌ها/جستجو است — کلاس مستقل و بی‌ابهام، همیشه در DOM (فقط با
    // `d-none` مخفی می‌شه)، پس وصل شد (۲۰۲۶-۱۰-۰۴). «ابزارک‌ها» (باکس
    // هر ویجت داخل نوار کناری) عمداً selector:null ماند — تنها کلاس
    // مشترک موجود (`.site-footer__widget`) قبلاً برای ابزارک‌های فوتر
    // استفاده شده (`footer_widgets_widgets_style`)؛ وصل‌کردنش به این
    // هدف هم باعث اثر ناخواسته روی ابزارک‌های فوتر می‌شد — طبق تصمیم
    // صریح کاربر دست‌نخورده ماند تا یک کلاس اختصاصی برای این هدف ساخته شود.
    'sidebar':     { label: 'نوار کناری',         hasHover: false, hasDisplay: true,  selector: '.bs-sbl-col',            draftKey: 'sidebar_style' },
    'widgets':     { label: 'ابزارک‌ها',          hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'widgets_style' },
    'headings':    { label: 'عنوان‌ها',           hasHover: false, hasDisplay: true,  selector: 'h1, h2, h3, h4, h5, h6',  draftKey: 'headings_style' },
    'links':       { label: 'لینک‌ها',            hasHover: true,  hasDisplay: true,  selector: 'a',                       draftKey: 'links_style' },
    'heading-shape-1': { label: 'شکل عنوان ۱',    hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'heading_shape_1_style' },
    'heading-shape-2': { label: 'شکل عنوان ۲',    hasHover: false, hasDisplay: true,  selector: null,                     draftKey: 'heading_shape_2_style' },
};

/** کلیدهای draft (رنگ پایه/دوم/حالت تیره) — spread در همون جای قبلی literal اصلی draft. */
export function generalColorsDraft() {
    return {
        primary_color: document.getElementById('pbcPrimaryHex').value,
        secondary_color: document.getElementById('pbcSecondaryHex').value,
        dark_mode: document.getElementById('pbcDarkMode').checked,
    };
}

/**
 * رنگ پایه/رنگ دوم (پاپ‌آپ رنگ) + حالت تیره.
 * @param {{draft: Object, sendPreview: Function, colorPicker: Object}} deps
 */
export function initGeneralColorsSection({ draft, sendPreview, colorPicker }) {
    /* ───────────── رنگ پایه / رنگ دوم — پاپ‌آپ رنگ واقعی ───────────── */
    function wireColorField(swatchId, hexId, field) {
        const swatchEl = document.getElementById(swatchId);
        const hexEl = document.getElementById(hexId);

        function applyValue(value) {
            if (!/^#[0-9a-fA-F]{6}$/.test(value)) return;
            swatchEl.style.background = value;
            hexEl.value = value;
            draft[field] = value;
            sendPreview(field, value);
        }
        swatchEl.style.background = hexEl.value;
        swatchEl.addEventListener('click', () => {
            colorPicker.open(swatchEl, hexEl.value, true, (hex) => applyValue(hex.substring(0, 7)));
        });
        hexEl.addEventListener('input', () => {
            let v = hexEl.value.trim();
            if (v[0] !== '#') v = '#' + v;
            applyValue(v);
        });
    }
    wireColorField('pbcPrimaryPicker', 'pbcPrimaryHex', 'primary_color');
    wireColorField('pbcSecondaryPicker', 'pbcSecondaryHex', 'secondary_color');

    document.getElementById('pbcDarkMode').addEventListener('change', function () {
        draft.dark_mode = this.checked;
        sendPreview('dark_mode', this.checked);
    });
}

/**
 * کاشی «جعبه‌ای» — layout_mode را مستقیم «boxed» می‌کند و با دراپ‌داون «طرح‌بندی» هم‌گام می‌ماند (بعد از آن صدا زده می‌شود).
 * @param {{draft: Object, sendPreview: Function}} deps
 */
export function initGeneralColorsBoxedTile({ draft, sendPreview }) {
    /* ═════════════════════ کاشی «جعبه‌ای» (استایل کلی سایت) — رفتارش رو از
       همون «طرح‌بندی» می‌گیره (تصمیم صریح کاربر) — یعنی مستقیم
       layout_mode رو به 'boxed' ست می‌کنه، نه یک پاپ‌آپ جدا. هر دو UI
       (این کاشی + دراپ‌داون «طرح‌بندی») روی یک Setting واحدن، پس با هم
       sync می‌شن. ═════════════════════ */
    const boxedTile = document.getElementById('pbcSetBoxedLayout');
    const layoutMenu = document.getElementById('pbcLayoutMenu');
    const layoutBtnLabel = document.getElementById('pbcLayoutBtnLabel');
    boxedTile.addEventListener('click', () => {
        draft.layout_mode = 'boxed';
        boxedTile.classList.add('active');
        layoutBtnLabel.textContent = 'جعبه‌ای';
        layoutMenu.querySelectorAll('[data-layout]').forEach(o => o.classList.toggle('active', o.dataset.layout === 'boxed'));
        sendPreview('layout_mode', 'boxed');
    });
    // برعکسش هم درست باشه: اگه کاربر از خودِ دراپ‌داون «طرح‌بندی» یک
    // گزینه‌ی غیر از «جعبه‌ای» رو انتخاب کرد، کادر آبیِ این کاشی خاموش بشه.
    layoutMenu.querySelectorAll('[data-layout]').forEach(opt => {
        opt.addEventListener('click', () => {
            boxedTile.classList.toggle('active', opt.dataset.layout === 'boxed');
        });
    });
}

/**
 * ارسال دوباره بعد از ناوبری داخل آیفریم.
 * @param {Object} draft
 * @param {Function} sendPreview
 */
export function resendGeneralColorsPreview(draft, sendPreview) {
    sendPreview('primary_color', draft.primary_color);
    sendPreview('secondary_color', draft.secondary_color);
    sendPreview('dark_mode', draft.dark_mode);
}
