// «تایپوگرافی» (بوت‌استرپ کاستومایزر) — کل JS پنل این بخش (RULES.md ۴.۱۰). bootstrap-customizer.js فقط
// import و در همون نقطه‌ی قبلی صدا می‌زنه (ترتیب اجرا و listenerها عیناً قبلی).
// فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/typography.blade.php

// GSE_TARGETS['menus'|'h1'..'h6'|'paragraphs'] — در bootstrap-customizer.js با
// Object.assign(GSE_TARGETS, TYPOGRAPHY_GSE_TARGETS) merge می‌شه.
//
// صفحه‌ی «تایپوگرافی» — «کل سایت»/«عنوان‌ها»/«لینک‌ها» (کاشی‌های دیگه‌ی
// همون صفحه) همون هدف‌های از‌قبل‌موجودِ whole-site/headings/links را
// reuse می‌کنن (در GSE_TARGETS پایه‌ی bootstrap-customizer.js)، پس این‌جا
// تکرار نمی‌شن. این ۸ هدف زیر، تازه‌ان — هرکدوم با سلکتور واقعی و
// بی‌ابهام (h1..h6، پاراگراف، منوی هدر).
// آینه‌ی App\Support\Typography::headingSelector — 🐛 سلکتور ساده‌ی `h1` به کلاس‌های .hN بوت‌استرپ می‌باخت
// (`<h1 class="h3">` عنوان صفحه‌ها)؛ `:is(...)` ویژگی 0,1,1 دارد. همین سلکتور برای پیدا کردن المان در آیفریم هم هست.
const HEADING_TAGS = 'h1, h2, h3, h4, h5, h6';
/** @param {number} n */
function headingSelector(n) { return ':is(h' + n + ', .h' + n + ':not(' + HEADING_TAGS + '))'; }

export const TYPOGRAPHY_GSE_TARGETS = {
    'menus':       { label: 'منوها',       hasHover: false, hasDisplay: true, selector: '.navbar-nav .nav-link', draftKey: 'menus_style' },
    'h1':          { label: 'H1',          hasHover: false, hasDisplay: true, selector: headingSelector(1), draftKey: 'h1_style' },
    'h2':          { label: 'H2',          hasHover: false, hasDisplay: true, selector: headingSelector(2), draftKey: 'h2_style' },
    'h3':          { label: 'H3',          hasHover: false, hasDisplay: true, selector: headingSelector(3), draftKey: 'h3_style' },
    'h4':          { label: 'H4',          hasHover: false, hasDisplay: true, selector: headingSelector(4), draftKey: 'h4_style' },
    'h5':          { label: 'H5',          hasHover: false, hasDisplay: true, selector: headingSelector(5), draftKey: 'h5_style' },
    'h6':          { label: 'H6',          hasHover: false, hasDisplay: true, selector: headingSelector(6), draftKey: 'h6_style' },
    'paragraphs':  { label: 'پاراگراف‌ها', hasHover: false, hasDisplay: true, selector: 'p', draftKey: 'paragraphs_style' },
};

/** کلیدهای draft — spread در همون جای قبلی literal اصلی draft. */
export function typographyDraft() {
    return {
        typo_custom_font_name: document.getElementById('pbcTypoFontName').value,
        typo_custom_font_otf: document.getElementById('pbcTypoFontOtfUrl').value,
        typo_custom_font_ttf: document.getElementById('pbcTypoFontTtfUrl').value,
        typo_custom_font_woff: document.getElementById('pbcTypoFontWoffUrl').value,
        typo_custom_font_woff2: document.getElementById('pbcTypoFontWoff2Url').value,
        typo_custom_font_svg: document.getElementById('pbcTypoFontSvgUrl').value,
        typo_wp_editor_font_family: document.getElementById('pbcTypoWpFontFamily').value,
        typo_disable_google_fonts: document.getElementById('pbcTypoDisableGoogleFonts').checked,
    };
}

/**
 * دو کارت «افزودن» + سوییچ «غیرفعال کردن فونت‌های گوگل» (کاشی‌ها با GSE مشترک باز می‌شوند).
 * @param {{draft: Object, wireImageUploadField: Function}} deps
 */
export function initTypographySection({ draft, wireImageUploadField }) {
    /* ───────────── «تایپوگرافی» ─────────────
       دو کارت «افزودن» (بارگذاری فونت دلخواه / افزودن فونت به ویرایشگر
       وردپرس) — هرکدوم یک آیتم تکی (نه یک repeater چندتایی، چون عکس
       مرجع فقط یک کارتِ «در حال افزودن» رو نشون می‌ده، نه لیستی از
       فونت‌های قبلاً اضافه‌شده). دکمه‌ی «+ افزودن» کارت رو باز می‌کنه؛
       «✕» مقادیر رو پاک و کارت رو می‌بنده؛ «▲» فقط بدنه رو جمع/باز
       می‌کنه (دیتا دست‌نخورده می‌مونه). آیکون‌های «⧉ کپی»/«☰ جابه‌جایی»
       صرفاً تزئینی‌ان (چون با یک آیتم تکی، کپی/ری‌اردر معنی نداره) —
       طبق عکس مرجع نگه داشته شدن ولی به هیچ رفتاری وصل نیستن. */
    function wireFontAddCard(addBtnId, cardId, bodyId, closeId, collapseId, fields) {
        const addBtn = document.getElementById(addBtnId);
        const card = document.getElementById(cardId);
        const body = document.getElementById(bodyId);
        addBtn.addEventListener('click', () => {
            card.style.display = card.style.display === 'none' ? '' : 'none';
        });
        document.getElementById(closeId).addEventListener('click', () => {
            fields.forEach(f => {
                const el = document.getElementById(f.id);
                el.value = '';
                draft[f.key] = '';
            });
            card.style.display = 'none';
        });
        document.getElementById(collapseId).addEventListener('click', function () {
            const collapsed = body.style.display === 'none';
            body.style.display = collapsed ? '' : 'none';
            this.querySelector('i').classList.toggle('fa-chevron-up', collapsed);
            this.querySelector('i').classList.toggle('fa-chevron-down', !collapsed);
        });
    }
    wireFontAddCard('pbcTypoAddCustomFontBtn', 'pbcTypoCustomFontCard', 'pbcTypoCustomFontBody', 'pbcTypoCustomFontClose', 'pbcTypoCustomFontCollapse', [
        { id: 'pbcTypoFontName', key: 'typo_custom_font_name' },
        { id: 'pbcTypoFontOtfUrl', key: 'typo_custom_font_otf' },
        { id: 'pbcTypoFontTtfUrl', key: 'typo_custom_font_ttf' },
        { id: 'pbcTypoFontWoffUrl', key: 'typo_custom_font_woff' },
        { id: 'pbcTypoFontWoff2Url', key: 'typo_custom_font_woff2' },
        { id: 'pbcTypoFontSvgUrl', key: 'typo_custom_font_svg' },
    ]);
    wireFontAddCard('pbcTypoAddWpFontBtn', 'pbcTypoWpFontCard', 'pbcTypoWpFontBody', 'pbcTypoWpFontClose', 'pbcTypoWpFontCollapse', [
        { id: 'pbcTypoWpFontFamily', key: 'typo_wp_editor_font_family' },
    ]);
    document.getElementById('pbcTypoFontName').addEventListener('input', function () { draft.typo_custom_font_name = this.value; });
    document.getElementById('pbcTypoWpFontFamily').addEventListener('input', function () { draft.typo_wp_editor_font_family = this.value; });
    wireImageUploadField('pbcTypoFontOtfPick', 'pbcTypoFontOtfFile', 'pbcTypoFontOtfUrl', 'typo_custom_font_otf');
    wireImageUploadField('pbcTypoFontTtfPick', 'pbcTypoFontTtfFile', 'pbcTypoFontTtfUrl', 'typo_custom_font_ttf');
    wireImageUploadField('pbcTypoFontWoffPick', 'pbcTypoFontWoffFile', 'pbcTypoFontWoffUrl', 'typo_custom_font_woff');
    wireImageUploadField('pbcTypoFontWoff2Pick', 'pbcTypoFontWoff2File', 'pbcTypoFontWoff2Url', 'typo_custom_font_woff2');
    wireImageUploadField('pbcTypoFontSvgPick', 'pbcTypoFontSvgFile', 'pbcTypoFontSvgUrl', 'typo_custom_font_svg');
    document.getElementById('pbcTypoDisableGoogleFonts').addEventListener('change', function () {
        draft.typo_disable_google_fonts = this.checked;
    });
}
