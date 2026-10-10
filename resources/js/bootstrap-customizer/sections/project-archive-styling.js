// «پروژه‌ها ‹ استایل دهی آرشیو» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه فقط ۱۲ کاشی GSE است، بدون هیچ فیلد/رفتار پنل جدا از پاپ‌آپ GSE
// عمومی (gse-popup.js، طبق ۴.۹ قبلاً جدا شده) — پس هیچ draft()/init{Name}Section()
// لازم نیست، فقط همین یک ثابت. bootstrap-customizer.js با Object.assign در همون
// نقطه‌ی قبلی داخل GSE_TARGETS ادغامش می‌کند. selector هر هدف از سمت سرور
// (bs_bar_gse_selectors() در app/helpers.php) پر می‌شود — همون الگوی کاشی‌های نوارها.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/project-archive-styling.blade.php
export const PROJECT_ARCHIVE_STYLING_GSE_TARGETS = {
    'project-archive-container':     { label: 'کانتینر',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_container_style' },
    'project-archive-posts':         { label: 'نوشته‌ها',          hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_posts_style' },
    'project-archive-icon':          { label: 'آیکون',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_icon_style' },
    'project-archive-image':         { label: 'تصویر',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_image_style' },
    'project-archive-title':         { label: 'عنوان',             hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_title_style' },
    'project-archive-meta':          { label: 'متا',               hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_style' },
    'project-archive-readmore':      { label: 'ادامه مطلب',        hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_readmore_style' },
    'project-archive-readmore-icon': { label: 'آیکون ادامه مطلب',  hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_archive_readmore_icon_style' },
    'project-archive-meta-avatar':   { label: 'آواتار',            hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_avatar_style' },
    'project-archive-meta-author':   { label: 'نویسنده',           hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_author_style' },
    'project-archive-meta-date':     { label: 'تاریخ',             hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_meta_date_style' },
    'project-archive-excerpt':       { label: 'چکیده',             hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_archive_excerpt_style' },
};
