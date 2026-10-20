// «پروژه‌ها ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (نامک‌ها/عنوان‌ها، دراپ‌داون نوع عنوان/نوارکناری،
// گرید ۱۵کاشیِ الگو، فیلدهای متنی/عددی/آیکونی) و ارسال پیش‌نمایش بعد از هر
// تعامل با فیلدهای این صفحه. bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/project-archive-settings.blade.php
//
// «نوع عنوان»/«نوارکناری»: عیناً همون تابع عمومی `wireTextGridDropdown` —
// دو Setting کاملاً مستقل. «الگو»: همون انتخاب‌گر ۱۵کاشیِ «وبلاگ ‹ تنظیمات
// بایگانی» — عیناً reuse می‌شه (تصمیم صریح قبلی کاربر: «توضیحات کافی آن در
// قسمت وبلاگ گفته شده»)، پس دیکشنری/توابع رندر الگو (BLOG_ARCHIVE_PATTERNS/
// renderBlogPatternTile/blogPatternLabel) به‌صورت پارامتر از bootstrap-customizer.js
// می‌رسن (طبق RULES.md ۴.۱۰.۶ — همون‌جا تعریف می‌مونن، کپی نمی‌شن).
//
// 🐛 رفع شد (commit جدا از جداسازی): بر خلاف «وبلاگ ‹ تنظیمات بایگانی»
// (resendBlogArchiveSettingsPreview در iframe.addEventListener('load', ...)
// اصلی)، پیش‌نمایش این بخش قبلاً فقط با تعامل مستقیم با فیلدهای همین صفحه
// دوباره فرستاده می‌شد — نه با ناوبری داخلی iframe، یعنی برخلاف RULES.md ۴.۱
// ("حتماً به iframe.addEventListener('load', ...) هم اضافه بشه تا با
// ناوبری داخل iframe گم نشه")، تغییرات پیش‌نویس‌شده‌ی این صفحه بعد از کلیک
// روی یک لینک داخل پیش‌نمایش گم می‌شدن. resendProjectArchiveSettingsPreview()
// پایین همین فایل حالا همون صدا زدن رو فراهم می‌کنه؛ bootstrap-customizer.js
// آن را در iframe.addEventListener('load', ...) اصلی صدا می‌زند (مثل بقیه).
//
// «نوع عنوان» (پاریتی کامل با «وبلاگ ‹ تنظیمات بایگانی»، تصمیم صریح کاربر
// ۲۰۲۶-۱۰-۱۷ — قبلاً Honest Gap با فقط ۲ گزینه‌ی واقعی از ۶) و «الگو»
// (همون Honest Gap بی‌اثر، الان با BlogArchiveSettings::layout واقعی شد):
// فیلدهای تصویر/کد کوتاه/برگه + پیش‌نمایش زنده‌ی عنوان/توضیحات/الگو عیناً
// الگوی sections/blog-archive-settings.js.

import { uploadBrandingImage } from '../branding-image-upload.js';

/** آینه‌ی App\\Support\\ProjectArchiveSettings::IMAGE_MAX_SIDE (کوچک‌سازی در مرورگر پیش از ارسال). */
const PROJECT_TITLE_IMAGE_MAX_SIDE = 1920;

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function projectArchiveSettingsDraft() {
    return {
        project_module_disabled: document.getElementById('pbcProjectModuleDisabled').classList.contains('is-active'),
        project_slug: document.getElementById('pbcProjectSlug').value,
        project_archive_title: document.getElementById('pbcProjectArchiveTitle').value,
        project_category_slug: document.getElementById('pbcProjectCategorySlug').value,
        project_category_title: document.getElementById('pbcProjectCategoryTitle').value,
        project_tag_slug: document.getElementById('pbcProjectTagSlug').value,
        project_tag_title: document.getElementById('pbcProjectTagTitle').value,
        project_title_type: window.pbcInitialProjectTitleType || 'default',
        project_title_image: document.getElementById('pbcProjectTitleImageUrl').value,
        project_title_shortcode: document.getElementById('pbcProjectTitleShortcode').value,
        project_title_page: document.getElementById('pbcProjectTitlePage').value,
        project_sidebar: window.pbcInitialProjectSidebar || 'default',
        project_pattern: window.pbcInitialProjectPattern || '',
        project_archive_description: document.getElementById('pbcProjectArchiveDescription').value,
        project_archive_description_after: document.getElementById('pbcProjectDescriptionAfter').classList.contains('is-active'),
        project_placeholder_enabled: document.getElementById('pbcProjectPlaceholderEnabled').classList.contains('is-active'),
        project_dual_image_height: document.getElementById('pbcProjectDualImageHeight').classList.contains('is-active'),
        project_posts_per_page: +document.getElementById('pbcProjectPostsPerPageNum').value,
        project_order: document.getElementById('pbcProjectOrder').value,
        project_orderby: document.getElementById('pbcProjectOrderby').value,
        project_excerpt_length: +document.getElementById('pbcProjectExcerptLengthNum').value,
        project_excerpt_by: document.getElementById('pbcProjectExcerptBy').value,
        project_readmore_text: document.getElementById('pbcProjectReadmoreText').value,
        project_readmore_icon: document.getElementById('pbcProjectReadmoreIconPick').dataset.icon || '',
        project_hover_icon: document.getElementById('pbcProjectHoverIconPick').dataset.icon || '',
    };
}

/** پیش‌نمایش زنده‌ی «پروژه‌ها ‹ تنظیمات بایگانی» — عنوان/توضیحات/نوارکناری/الگو/تعداد/چکیده/ادامه مطلب/آیکون‌ها. */
function sendProjectArchiveSettingsPreview(draft, sendPreview) {
    sendPreview('project_archive', {
        title: draft.project_archive_title,
        description: draft.project_archive_description,
        descAfter: draft.project_archive_description_after,
        titleType: draft.project_title_type,
        titleImage: draft.project_title_image,
        titleShortcode: draft.project_title_shortcode,
        titlePage: draft.project_title_page,
        sidebar: draft.project_sidebar,
        pattern: draft.project_pattern,
        dual: draft.project_dual_image_height,
        perPage: draft.project_posts_per_page,
        placeholder: draft.project_placeholder_enabled,
        excerptBy: draft.project_excerpt_by,
        excerptLen: draft.project_excerpt_length,
        readmoreText: draft.project_readmore_text,
        readmoreIcon: draft.project_readmore_icon,
        hoverIcon: draft.project_hover_icon,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wireNumRangePair: Function,
 *          wirePillToggle: Function, openIconPicker: Function, BLOG_ARCHIVE_PATTERNS: Object,
 *          renderBlogPatternTile: Function, blogPatternLabel: Function}} deps
 *          سه وابستگی آخر مشترک با «وبلاگ ‹ تنظیمات بایگانی» هستن و در bootstrap-customizer.js تعریف می‌مونن.
 */
export function initProjectArchiveSettingsSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair, wirePillToggle, openIconPicker, BLOG_ARCHIVE_PATTERNS, renderBlogPatternTile, blogPatternLabel }) {
    wirePillToggle('pbcProjectModuleDisabled', 'project_module_disabled');
    document.getElementById('pbcProjectSlug').addEventListener('input', function () {
        draft.project_slug = this.value;
    });
    document.getElementById('pbcProjectArchiveTitle').addEventListener('input', function () {
        draft.project_archive_title = this.value;
    });
    document.getElementById('pbcProjectCategorySlug').addEventListener('input', function () {
        draft.project_category_slug = this.value;
    });
    document.getElementById('pbcProjectCategoryTitle').addEventListener('input', function () {
        draft.project_category_title = this.value;
    });
    document.getElementById('pbcProjectTagSlug').addEventListener('input', function () {
        draft.project_tag_slug = this.value;
    });
    document.getElementById('pbcProjectTagTitle').addEventListener('input', function () {
        draft.project_tag_title = this.value;
    });
    wireTextGridDropdown('pbcProjectTitleTypeBtn', 'pbcProjectTitleTypeMenu', 'pbcProjectTitleTypeBtnLabel', 'project-title-type', 'project_title_type');
    wireTextGridDropdown('pbcProjectSidebarBtn', 'pbcProjectSidebarMenu', 'pbcProjectSidebarBtnLabel', 'project-sidebar', 'project_sidebar');

    // فیلدهای «نوع عنوان» سفارشی: نمایش فقط برای گزینه‌ی مربوطه (پیش‌نمایش زنده از طریق catch-all پایین همین تابع)
    function syncProjectTitleFields() {
        const t = draft.project_title_type;
        document.getElementById('pbcProjectTitleImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcProjectTitleShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcProjectTitlePageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcProjectTitleTypeMenu').addEventListener('click', () => setTimeout(syncProjectTitleFields, 0));
    // «تصویر دلخواه»: فایل واقعی روی سرور با کوچک‌سازی خودکار (uploadProjectArchiveTitleImage)
    const projectTitleImageUrl = document.getElementById('pbcProjectTitleImageUrl');
    projectTitleImageUrl.addEventListener('input', function () {
        draft.project_title_image = this.value;
    });
    document.getElementById('pbcProjectTitleImagePick').addEventListener('click', () => document.getElementById('pbcProjectTitleImageFile').click());
    document.getElementById('pbcProjectTitleImageFile').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const pick = document.getElementById('pbcProjectTitleImagePick');
        pick.textContent = '…'; pick.disabled = true;
        uploadBrandingImage(file, window.pbcProjectTitleImageUploadUrl, PROJECT_TITLE_IMAGE_MAX_SIDE)
            .then(url => { projectTitleImageUrl.value = url; draft.project_title_image = url; projectTitleImageUrl.dispatchEvent(new Event('input', { bubbles: true })); })
            .catch(err => alert(err.message))
            .finally(() => { pick.textContent = 'بارگذاری'; pick.disabled = false; this.value = ''; });
    });
    document.getElementById('pbcProjectTitleShortcode').addEventListener('input', function () {
        draft.project_title_shortcode = this.value;
    });
    document.getElementById('pbcProjectTitlePage').addEventListener('change', function () {
        draft.project_title_page = this.value;
    });

    const projectPatternGrid = document.getElementById('pbcProjectPatternGrid');
    Object.keys(BLOG_ARCHIVE_PATTERNS).forEach(key => {
        projectPatternGrid.insertAdjacentHTML('beforeend', renderBlogPatternTile(key));
    });
    function applyProjectPatternSelection(key) {
        draft.project_pattern = key;
        document.getElementById('pbcProjectPatternBtnLabel').textContent = blogPatternLabel(key);
        projectPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(t => t.classList.toggle('active', t.dataset.blogPattern === key));
    }
    projectPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(tile => {
        tile.addEventListener('click', () => {
            applyProjectPatternSelection(tile.dataset.blogPattern);
            document.getElementById('pbcProjectPatternMenu').classList.remove('is-open');
        });
    });
    applyProjectPatternSelection(window.pbcInitialProjectPattern || '');
    document.getElementById('pbcProjectPatternBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcProjectPatternMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcProjectPatternMenu');
        const btn = document.getElementById('pbcProjectPatternBtn');
        if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    document.getElementById('pbcProjectArchiveDescription').addEventListener('input', function () {
        draft.project_archive_description = this.value;
    });
    wirePillToggle('pbcProjectDescriptionAfter', 'project_archive_description_after');
    wirePillToggle('pbcProjectPlaceholderEnabled', 'project_placeholder_enabled');
    wirePillToggle('pbcProjectDualImageHeight', 'project_dual_image_height');
    wireNumRangePair('pbcProjectPostsPerPageNum', 'pbcProjectPostsPerPageRange', 'project_posts_per_page', true);
    document.getElementById('pbcProjectOrder').addEventListener('change', function () {
        draft.project_order = this.value;
    });
    document.getElementById('pbcProjectOrderby').addEventListener('change', function () {
        draft.project_orderby = this.value;
    });
    wireNumRangePair('pbcProjectExcerptLengthNum', 'pbcProjectExcerptLengthRange', 'project_excerpt_length', true);
    document.getElementById('pbcProjectExcerptBy').addEventListener('change', function () {
        draft.project_excerpt_by = this.value;
    });
    document.getElementById('pbcProjectReadmoreText').addEventListener('input', function () {
        draft.project_readmore_text = this.value;
    });
    document.getElementById('pbcProjectReadmoreIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.project_readmore_icon = cls;
        });
    });
    document.getElementById('pbcProjectHoverIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.project_hover_icon = cls;
        });
    });

    const sendProjectArchivePreview = () => sendProjectArchiveSettingsPreview(draft, sendPreview);
    ['click', 'input', 'change'].forEach(ev => {
        document.querySelector('[data-page="project-archive-settings"]').addEventListener(ev, () => setTimeout(sendProjectArchivePreview, 250));
    });
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه. (🐛 رفع شد:
 * قبلاً این تابع وجود نداشت، پس ناوبری داخلی iframe پیش‌نمایش رو گم می‌کرد.)
 */
export function resendProjectArchiveSettingsPreview(draft, sendPreview) {
    sendProjectArchiveSettingsPreview(draft, sendPreview);
}
