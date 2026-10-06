// GSE_TARGETS['page-loading-loader'|'page-loading-bg'] — طبق قانون ۴.۸
// RULES.md، جدا شده از bootstrap-customizer.js (که GSE_TARGETS اصلی رو
// تعریف می‌کنه) و اونجا با Object.assign(GSE_TARGETS, PAGE_LOADING_GSE_TARGETS)
// merge می‌شه.
//
// صفحه‌ی «عمومی ‹ بارگذاری صفحه» — بخش «طرح»، دو کاشی: بارگذاری صفحه
// (خودِ loader/آیکون داخل overlay) و پس‌زمینه (خودِ overlay تمام‌صفحه).
export const PAGE_LOADING_GSE_TARGETS = {
    'page-loading-loader': { label: 'بارگذاری صفحه', hasHover: false, hasDisplay: true, selector: '.bsc-pl-loader', draftKey: 'page_loading_loader_style' },
    'page-loading-bg':     { label: 'پس‌زمینه',       hasHover: false, hasDisplay: true, selector: '.bsc-pl', draftKey: 'page_loading_bg_style' },
};
