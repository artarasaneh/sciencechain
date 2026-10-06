// GSE_TARGETS['share-title'|'share-container'|'share-icons'|'share-inline-title']
// — طبق قانون ۴.۸ RULES.md، جدا شده از bootstrap-customizer.js (که
// GSE_TARGETS اصلی رو تعریف می‌کنه) و اونجا با
// Object.assign(GSE_TARGETS, SHARE_ICONS_GSE_TARGETS) merge می‌شه.
//
// صفحه‌ی «عمومی ‹ آیکون‌های اشتراک‌گذاری» — بخش «طرح»، ۴ کاشی. «آیکون‌ها»
// و «عنوان درون خطی» (hasHover:true) حالت هاور هم دارن، «عنوان»/«کانتینر»
// ندارن.
export const SHARE_ICONS_GSE_TARGETS = {
    'share-title':        { label: 'عنوان',            hasHover: false, hasDisplay: true, selector: '.bs-share-title', draftKey: 'share_title_style' },
    'share-container':    { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-share', draftKey: 'share_container_style' },
    'share-icons':        { label: 'آیکون‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-share-icon', draftKey: 'share_icons_style' },
    'share-inline-title': { label: 'عنوان درون خطی',    hasHover: true,  hasDisplay: true, selector: '.bs-share-inline-title', draftKey: 'share_inline_title_style' },
};
