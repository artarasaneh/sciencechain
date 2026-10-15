// «پروژه‌ها ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — طبق RULES.md ۴.۱۰.
// این صفحه ۲۰ کاشی GSE (بدون هیچ سلکتور واقعی — پایین‌تر توضیح) + یک توگل مادر
// («طرح نوشته‌های تکی») دارد که فقط نمایان/پنهان‌بودن بدنه‌ی کاشی‌ها در خودِ پنل را
// کنترل می‌کند (هیچ اثر سمت سایت ندارد، پس نیازی به sendPreview/RULES.md ۴.۱ نیست).
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/project-single-styling.blade.php
//
// ⚠️ یافته‌ی audit (رفع شد — ۱۶ از ۲۰ کلید سلکتور واقعی گرفتن، طبق درخواست صریح کاربر):
// سلکتورها عیناً از bsEditMap همین صفحه در projects/show.blade.php گرفته شدن (ground truth
// از قبل موجود در همون فایل، صفر حدس). با همین تغییر + افزودن همین سلکتورها به
// $bsGseSelectors/BSC_GSE_SELECTORS (layouts/app.blade.php)، این ۱۶ کلید حالا هم CSS واقعی
// روی سایت منتشرشده تولید می‌کنن هم پیش‌نمایش زنده‌شون کار می‌کنه.
// ⚠️ ۲ کلید باقی‌مانده عمداً selector:null موندن («شکل عنوان ۱/۲» ۲۰۲۶-۱۰-۱۵ حذف شدند) — نه چون جداسازی ناقص بوده، بلکه چون واقعاً
// markup/داده‌ی پشتیبان ندارن (RULES.md ۴.۵ — خروجی جعلی ساخته نشد، حدس زده نشد):
// - related-meta-links: معادل بلاگی‌اش لینک دسته‌بندی پست مرتبط است (.bs-bsg-rel-meta-link)؛
//   مدل Project اصلاً ستون/رابطه‌ی دسته‌بندی ندارد (تأیید شده با خوندن مستقیم مدل/migration) —
//   هیچ لینک واقعی‌ای برای استایل‌دادن وجود ندارد.
// - comments: مدل Project هیچ رابطه/سیستم دیدگاهی ندارد (برخلاف Post که app/Support/PostComments.php
//   دارد) — ساختن این یکی یعنی طراحی یک فیچر کاملاً جدید (migration/مدل/کنترلر/ویو)، نه یک
//   سلکتور CSS. تصمیم محصولی جداست، اینجا گزارش شد نه حدس زده.
export const PROJECT_SINGLE_STYLING_GSE_TARGETS = {
    // گروه اصلی (بدون هدر).
    'project-single-container': { label: 'کانتینر',   hasHover: false, hasDisplay: true, selector: '#bsProjSingle', draftKey: 'project_single_container_style' },
    'project-single-title':     { label: 'عنوان',     hasHover: false, hasDisplay: true, selector: '.bs-proj-s-title', draftKey: 'project_single_title_style' },
    'project-single-date':      { label: 'تاریخ',     hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-date', draftKey: 'project_single_date_style' },
    'project-single-image':     { label: 'تصویر',     hasHover: false, hasDisplay: true, selector: '.bs-proj-s-image', draftKey: 'project_single_image_style' },
    'project-single-meta':      { label: 'متا',       hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-meta', draftKey: 'project_single_meta_style' },
    'project-single-meta-icon': { label: 'آیکون متا', hasHover: false, hasDisplay: true, selector: '.bs-proj-s-meta-icon', draftKey: 'project_single_meta_icon_style' },
    // «مطالب قبلی و بعدی».
    'project-single-nav-container': { label: 'کانتینر',    hasHover: false, hasDisplay: true, selector: '.bs-proj-s-nav', draftKey: 'project_single_nav_container_style' },
    'project-single-nav-icons':     { label: 'آیکون‌ها',   hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-nav-icon', draftKey: 'project_single_nav_icons_style' },
    'project-single-nav-titles':    { label: 'عنوان‌ها',   hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-nav-title', draftKey: 'project_single_nav_titles_style' },
    'project-single-nav-subtitle':  { label: 'عنوان فرعی', hasHover: false, hasDisplay: true, selector: '.bs-proj-s-nav-subtitle', draftKey: 'project_single_nav_subtitle_style' },
    // «نوشته‌های مرتبط و دیدگاه‌ها».
    'project-single-related-container':       { label: 'کانتینر',      hasHover: false, hasDisplay: true, selector: '#bsPsRelated', draftKey: 'project_single_related_container_style' },
    'project-single-related-title':           { label: 'عنوان',        hasHover: false, hasDisplay: true, selector: '#bsPsRelatedTitle', draftKey: 'project_single_related_title_style' },
    'project-single-related-posts':           { label: 'نوشته‌ها',     hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-rel-post', draftKey: 'project_single_related_posts_style' },
    'project-single-related-images':          { label: 'تصاویر',      hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-rel-image', draftKey: 'project_single_related_images_style' },
    'project-single-related-titles':          { label: 'عنوان‌ها',     hasHover: true,  hasDisplay: true, selector: '.bs-proj-s-rel-title', draftKey: 'project_single_related_titles_style' },
    'project-single-related-meta':            { label: 'متا',         hasHover: false, hasDisplay: true, selector: '.bs-proj-s-rel-meta', draftKey: 'project_single_related_meta_style' },
    'project-single-related-meta-links':      { label: 'لینک‌های متا', hasHover: true,  hasDisplay: true, selector: null, draftKey: 'project_single_related_meta_links_style' },
    'project-single-comments':                { label: 'دیدگاه‌ها',    hasHover: false, hasDisplay: true, selector: null, draftKey: 'project_single_comments_style' },
};

/** کلید draft توگل مادر — داخل literal اصلی draft با spread، دقیقاً همون جای قبلی. */
export function projectSingleStylingDraft() {
    return {
        project_single_style_enabled: document.getElementById('pbcProjectSingleStyleEnabled').classList.contains('is-active'),
    };
}

/** سیم‌کشی توگل مادر «طرح نوشته‌های تکی» — فقط نمایان/پنهان‌بودن بدنه‌ی کاشی‌ها در خودِ پنل، بدون اثر سایت. */
export function initProjectSingleStylingSection({ draft }) {
    document.getElementById('pbcProjectSingleStyleEnabled').addEventListener('click', function () {
        const active = !this.classList.contains('is-active');
        this.classList.toggle('is-active', active);
        this.textContent = active ? 'فعال' : 'غیرفعال';
        draft.project_single_style_enabled = active;
        document.getElementById('pbcProjectSingleStyleBody').style.display = active ? '' : 'none';
    });
}
