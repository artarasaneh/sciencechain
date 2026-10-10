// «وبلاگ ‹ استایل دهی به آرشیو» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۱۴ کاشی GSE است، بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE
// عمومی (gse-popup.js، طبق ۴.۹ قبلاً جدا شده) — پس هیچ draft()/init{Name}Section()
// لازم نیست، فقط همین یک ثابت. bootstrap-customizer.js با Object.assign در همون
// نقطه‌ی قبلی (بعد از FOOTER_WIDGETS_GSE_TARGETS) داخل GSE_TARGETS ادغامش می‌کند.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/blog-archive-styling.blade.php
//
// طبق تصریح دقیق کاربر، «کانتینر»/«چکیده» (گروه اصلی) و هر ۴ کاشی «متا
// نوشته‌ها» بدون تب شناور؛ بقیه‌ی گروه اصلی با تب شناور.
export const BLOG_ARCHIVE_STYLING_GSE_TARGETS = {
    'blog-archive-container':      { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-blog-container', draftKey: 'blog_archive_container_style' },
    'blog-archive-posts':          { label: 'نوشته‌ها',           hasHover: true,  hasDisplay: true, selector: '.bs-blog-post', draftKey: 'blog_archive_posts_style' },
    'blog-archive-image':          { label: 'تصویر',             hasHover: true,  hasDisplay: true, selector: '.bs-blog-image', draftKey: 'blog_archive_image_style' },
    'blog-archive-hover-icon':     { label: 'آیکون هاور',        hasHover: true,  hasDisplay: true, selector: '.bs-blog-hover-icon', draftKey: 'blog_archive_hover_icon_style' },
    'blog-archive-package':        { label: 'بسته بندی',         hasHover: true,  hasDisplay: true, selector: '.bs-blog-package', draftKey: 'blog_archive_package_style' },
    'blog-archive-title':          { label: 'عنوان',             hasHover: true,  hasDisplay: true, selector: '.bs-blog-title', draftKey: 'blog_archive_title_style' },
    'blog-archive-pagination':     { label: 'صفحه بندی',         hasHover: true,  hasDisplay: true, selector: '.bs-blog-pagination .page-link', draftKey: 'blog_archive_pagination_style' },
    'blog-archive-readmore':       { label: 'ادامه مطلب',        hasHover: true,  hasDisplay: true, selector: '.bs-blog-readmore', draftKey: 'blog_archive_readmore_style' },
    'blog-archive-readmore-icon':  { label: 'آیکون ادامه مطلب',  hasHover: true,  hasDisplay: true, selector: '.bs-blog-readmore-icon', draftKey: 'blog_archive_readmore_icon_style' },
    'blog-archive-excerpt':        { label: 'چکیده',             hasHover: false, hasDisplay: true, selector: '.bs-blog-excerpt', draftKey: 'blog_archive_excerpt_style' },
    'blog-archive-meta-container': { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: '.bs-blog-meta', draftKey: 'blog_archive_meta_container_style' },
    'blog-archive-meta-avatar':    { label: 'آواتار',            hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-avatar', draftKey: 'blog_archive_meta_avatar_style' },
    'blog-archive-meta-title':     { label: 'عنوان',             hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-title', draftKey: 'blog_archive_meta_title_style' },
    'blog-archive-meta-date':      { label: 'تاریخ',             hasHover: false, hasDisplay: true, selector: '.bs-blog-meta-date', draftKey: 'blog_archive_meta_date_style' },
};
