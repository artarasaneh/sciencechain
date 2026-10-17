// «وبلاگ ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه ۱۸ کاشی GSE دارد (همه با سلکتور واقعی)، بدون توگل مادر و بدون هیچ
// فیلد اختصاصی دیگه — پس نه draft()، نه init() لازم داره: کلیک روی هر کاشی با
// delegation عمومی document-level در resources/js/customizer/gse-popup.js
// مدیریت می‌شه (نیازی به وایرینگ مجدد نیست)، و مقدار draft[draftKey] هم با
// حلقه‌ی عمومی روی Object.keys(GSE_TARGETS) پر می‌شه. فهرست همه‌ی فایل‌های این
// بخش: بالای resources/views/admin/themes/bootstrap-customizer/blog-single-styling.blade.php
export const BLOG_SINGLE_STYLING_GSE_TARGETS = {
    // گروه اصلی (بدون هدر).
    'blog-single-container':  { label: 'کانتینر',    hasHover: false, hasDisplay: true, selector: '.bs-blog-single', draftKey: 'blog_single_container_style' },
    'blog-single-title':      { label: 'عنوان',      hasHover: false, hasDisplay: true, selector: '.bs-bsg-title', draftKey: 'blog_single_title_style' },
    'blog-single-title-meta': { label: 'متای عنوان', hasHover: true,  hasDisplay: true, selector: '.bs-bsg-title-meta', draftKey: 'blog_single_title_meta_style' },
    'blog-single-image':      { label: 'تصویر',      hasHover: false, hasDisplay: true, selector: '.bs-bsg-image', draftKey: 'blog_single_image_style' },
    'blog-single-meta':       { label: 'متا',        hasHover: true,  hasDisplay: true, selector: '.bs-bsg-meta', draftKey: 'blog_single_meta_style' },
    'blog-single-meta-icon':  { label: 'آیکون متا',  hasHover: false, hasDisplay: true, selector: '.bs-bsg-meta-icon', draftKey: 'blog_single_meta_icon_style' },
    // «مطالب قبلی و بعدی».
    'blog-single-nav-container': { label: 'کانتینر',    hasHover: false, hasDisplay: true, selector: '.bs-bsg-nav', draftKey: 'blog_single_nav_container_style' },
    'blog-single-nav-icons':     { label: 'آیکون‌ها',   hasHover: true,  hasDisplay: true, selector: '.bs-bsg-nav-icon', draftKey: 'blog_single_nav_icons_style' },
    'blog-single-nav-titles':    { label: 'عنوان‌ها',   hasHover: true,  hasDisplay: true, selector: '.bs-bsg-nav-title', draftKey: 'blog_single_nav_titles_style' },
    'blog-single-nav-subtitle':  { label: 'عنوان فرعی', hasHover: false, hasDisplay: true, selector: '.bs-bsg-nav-subtitle', draftKey: 'blog_single_nav_subtitle_style' },
    // «نوشته‌های مرتبط و دیدگاه‌ها».
    'blog-single-related-container':  { label: 'کانتینر',     hasHover: false, hasDisplay: true, selector: '.bs-bsg-related', draftKey: 'blog_single_related_container_style' },
    'blog-single-related-title':      { label: 'عنوان',       hasHover: false, hasDisplay: true, selector: '.bs-bsg-related-title', draftKey: 'blog_single_related_title_style' },
    'blog-single-related-posts':      { label: 'نوشته‌ها',    hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-post', draftKey: 'blog_single_related_posts_style' },
    'blog-single-related-images':     { label: 'تصاویر',      hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-image', draftKey: 'blog_single_related_images_style' },
    'blog-single-related-titles':     { label: 'عنوان‌ها',    hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-title', draftKey: 'blog_single_related_titles_style' },
    'blog-single-related-meta':       { label: 'متا',         hasHover: false, hasDisplay: true, selector: '.bs-bsg-rel-meta', draftKey: 'blog_single_related_meta_style' },
    'blog-single-related-meta-links': { label: 'لینک‌های متا', hasHover: true,  hasDisplay: true, selector: '.bs-bsg-rel-meta-link', draftKey: 'blog_single_related_meta_links_style' },
    'blog-single-comments':           { label: 'دیدگاه‌ها',    hasHover: false, hasDisplay: true, selector: '.bs-bsg-comments', draftKey: 'blog_single_comments_style' },
};
