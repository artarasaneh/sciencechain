// GSE_TARGETS['menus'|'h1'..'h6'|'paragraphs'] — طبق قانون ۴.۸ RULES.md، جدا
// شده از bootstrap-customizer.js (که GSE_TARGETS اصلی رو تعریف می‌کنه) و
// اونجا با Object.assign(GSE_TARGETS, TYPOGRAPHY_GSE_TARGETS) merge می‌شه.
//
// صفحه‌ی «تایپوگرافی» — «کل سایت»/«عنوان‌ها»/«لینک‌ها» (کاشی‌های دیگه‌ی
// همون صفحه) همون هدف‌های از‌قبل‌موجودِ whole-site/headings/links را
// reuse می‌کنن (در GSE_TARGETS پایه‌ی bootstrap-customizer.js)، پس این‌جا
// تکرار نمی‌شن. این ۸ هدف زیر، تازه‌ان — هرکدوم با سلکتور واقعی و
// بی‌ابهام (h1..h6، پاراگراف، منوی هدر).
export const TYPOGRAPHY_GSE_TARGETS = {
    'menus':       { label: 'منوها',       hasHover: false, hasDisplay: true, selector: '.navbar-nav .nav-link', draftKey: 'menus_style' },
    'h1':          { label: 'H1',          hasHover: false, hasDisplay: true, selector: 'h1', draftKey: 'h1_style' },
    'h2':          { label: 'H2',          hasHover: false, hasDisplay: true, selector: 'h2', draftKey: 'h2_style' },
    'h3':          { label: 'H3',          hasHover: false, hasDisplay: true, selector: 'h3', draftKey: 'h3_style' },
    'h4':          { label: 'H4',          hasHover: false, hasDisplay: true, selector: 'h4', draftKey: 'h4_style' },
    'h5':          { label: 'H5',          hasHover: false, hasDisplay: true, selector: 'h5', draftKey: 'h5_style' },
    'h6':          { label: 'H6',          hasHover: false, hasDisplay: true, selector: 'h6', draftKey: 'h6_style' },
    'paragraphs':  { label: 'پاراگراف‌ها', hasHover: false, hasDisplay: true, selector: 'p', draftKey: 'paragraphs_style' },
};
