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
