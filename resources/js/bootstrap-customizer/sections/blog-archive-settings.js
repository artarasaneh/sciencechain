// «وبلاگ ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (دراپ‌داون نوع عنوان/نوارکناری، گرید ۱۵کاشیِ الگو،
// فیلدهای متنی/عددی/آیکونی) و ارسال دوباره‌ی پیش‌نمایش بعد از لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/blog-archive-settings.blade.php
//
// «نوع عنوان»/«نوارکناری»: عیناً همون تابع عمومی `wireTextGridDropdown`
// (سربرگ ‹ عنوان و راهنمای مسیر) — دو Setting کاملاً مستقل، فقط صدا زدن دوباره‌ی
// همون تابع. «الگو»: انتخاب‌گر ۱۵کاشیِ جدید — mockup صفحه‌ی ژنریک (بدون معنای
// معنایی خاص هرکدوم، عکس مرجع هیچ اسمی نداد)، با یک تابع کمکی bcGridRects() که
// مستطیل‌های هم‌فاصله‌ی هر تعداد ستون×ردیف رو محاسبه می‌کنه.
// ⚠️ GSE_TARGETS['blog-archive-*'] و BLOG_ARCHIVE_SIDEBAR_OPTIONS/
// BLOG_ARCHIVE_IMAGE_SIZE_OPTIONS و... سمت PHP به «وبلاگ ‹ استایل دهی به
// آرشیو» (زیربخش خواهر، خارج از scope همین جداسازی) تعلق دارن یا بین چند بخش
// مشترک‌اند — طبق RULES.md ۴.۱۰.۶ این‌جا منتقل نشدن.
// ⚠️ دیکشنری/توابع رندر الگو (`BLOG_ARCHIVE_PATTERNS`/`renderBlogPatternTile`/
// `blogPatternLabel`) هم در bootstrap-customizer.js می‌مونن — «پروژه‌ها»
// (project-archive-settings) هم عیناً همین‌ها رو reuse می‌کنه (تصمیم صریح
// کاربر: «توضیحات کافی آن در قسمت وبلاگ گفته شده»)، پس طبق RULES.md ۴.۱۰.۶
// به‌عنوان dependency پارامتری به این بخش می‌رسن.

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function blogArchiveSettingsDraft() {
    return {
        blog_archive_title_type: window.pbcInitialBlogTitleType || 'default',
        blog_archive_sidebar: window.pbcInitialBlogSidebar || 'default',
        blog_archive_title_image: document.getElementById('pbcBlogTitleImageUrl').value,
        blog_archive_title_shortcode: document.getElementById('pbcBlogTitleShortcode').value,
        blog_archive_title_page: document.getElementById('pbcBlogTitlePage').value,
        blog_archive_pattern: window.pbcInitialBlogPattern || '',
        blog_archive_description_after: document.getElementById('pbcBlogDescriptionAfter').classList.contains('is-active'),
        blog_archive_placeholder_enabled: document.getElementById('pbcBlogPlaceholderEnabled').classList.contains('is-active'),
        blog_archive_dual_image_height: document.getElementById('pbcBlogDualImageHeight').classList.contains('is-active'),
        blog_archive_image_size: document.getElementById('pbcBlogImageSize').value,
        blog_archive_posts_per_page: +document.getElementById('pbcBlogPostsPerPageNum').value,
        blog_archive_excerpt_by: document.getElementById('pbcBlogExcerptBy').value,
        blog_archive_excerpt_length: +document.getElementById('pbcBlogExcerptLengthNum').value,
        blog_archive_readmore_text: document.getElementById('pbcBlogReadmoreText').value,
        blog_archive_readmore_icon: document.getElementById('pbcBlogReadmoreIconPick').dataset.icon || '',
        blog_archive_hover_icon: document.getElementById('pbcBlogHoverIconPick').dataset.icon || '',
    };
}

/** پیش‌نمایش زنده‌ی «وبلاگ ‹ تنظیمات بایگانی» — عنوان/نوارکناری/تعداد/چکیده/ادامه مطلب/آیکون‌ها. */
function sendBlogArchiveSettingsPreview(draft, sendPreview) {
    sendPreview('blog_archive', {
        titleType: draft.blog_archive_title_type,
        titleImage: draft.blog_archive_title_image,
        titleShortcode: draft.blog_archive_title_shortcode,
        titlePage: draft.blog_archive_title_page,
        sidebar: draft.blog_archive_sidebar,
        perPage: draft.blog_archive_posts_per_page,
        placeholder: draft.blog_archive_placeholder_enabled,
        excerptBy: draft.blog_archive_excerpt_by,
        excerptLen: draft.blog_archive_excerpt_length,
        readmoreText: draft.blog_archive_readmore_text,
        readmoreIcon: draft.blog_archive_readmore_icon,
        hoverIcon: draft.blog_archive_hover_icon,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wireNumRangePair: Function,
 *          wirePillToggle: Function, wireImageUploadField: Function, openIconPicker: Function,
 *          BLOG_ARCHIVE_PATTERNS: Object, renderBlogPatternTile: Function, blogPatternLabel: Function}} deps
 *          سه وابستگی آخر مشترک با «پروژه‌ها» هستن و در bootstrap-customizer.js تعریف می‌مونن.
 */
export function initBlogArchiveSettingsSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair, wirePillToggle, wireImageUploadField, openIconPicker, BLOG_ARCHIVE_PATTERNS, renderBlogPatternTile, blogPatternLabel }) {
    const sendBlogArchivePreview = () => sendBlogArchiveSettingsPreview(draft, sendPreview);

    wireTextGridDropdown('pbcBlogTitleTypeBtn', 'pbcBlogTitleTypeMenu', 'pbcBlogTitleTypeBtnLabel', 'blog-title-type', 'blog_archive_title_type');
    wireTextGridDropdown('pbcBlogSidebarBtn', 'pbcBlogSidebarMenu', 'pbcBlogSidebarBtnLabel', 'blog-sidebar', 'blog_archive_sidebar');

    const blogPatternGrid = document.getElementById('pbcBlogPatternGrid');
    Object.keys(BLOG_ARCHIVE_PATTERNS).forEach(key => {
        blogPatternGrid.insertAdjacentHTML('beforeend', renderBlogPatternTile(key));
    });
    function applyBlogPatternSelection(key) {
        draft.blog_archive_pattern = key;
        document.getElementById('pbcBlogPatternBtnLabel').textContent = blogPatternLabel(key);
        blogPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(t => t.classList.toggle('active', t.dataset.blogPattern === key));
    }
    blogPatternGrid.querySelectorAll('[data-blog-pattern]').forEach(tile => {
        tile.addEventListener('click', () => {
            applyBlogPatternSelection(tile.dataset.blogPattern);
            document.getElementById('pbcBlogPatternMenu').classList.remove('is-open');
        });
    });
    applyBlogPatternSelection(window.pbcInitialBlogPattern || '');
    document.getElementById('pbcBlogPatternBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('pbcBlogPatternMenu').classList.toggle('is-open');
    });
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('pbcBlogPatternMenu');
        const btn = document.getElementById('pbcBlogPatternBtn');
        if (!menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });

    wirePillToggle('pbcBlogDescriptionAfter', 'blog_archive_description_after');
    wirePillToggle('pbcBlogPlaceholderEnabled', 'blog_archive_placeholder_enabled');
    wirePillToggle('pbcBlogDualImageHeight', 'blog_archive_dual_image_height');
    document.getElementById('pbcBlogImageSize').addEventListener('change', function () {
        draft.blog_archive_image_size = this.value;
    });
    wireNumRangePair('pbcBlogPostsPerPageNum', 'pbcBlogPostsPerPageRange', 'blog_archive_posts_per_page', true);
    document.getElementById('pbcBlogExcerptBy').addEventListener('change', function () {
        draft.blog_archive_excerpt_by = this.value;
    });
    wireNumRangePair('pbcBlogExcerptLengthNum', 'pbcBlogExcerptLengthRange', 'blog_archive_excerpt_length', true);
    document.getElementById('pbcBlogReadmoreText').addEventListener('input', function () {
        draft.blog_archive_readmore_text = this.value;
    });
    document.getElementById('pbcBlogReadmoreIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.blog_archive_readmore_icon = cls;
            sendBlogArchivePreview();
        });
    });
    document.getElementById('pbcBlogHoverIconPick').addEventListener('click', function () {
        const btn = this;
        openIconPicker(cls => {
            btn.dataset.icon = cls;
            btn.innerHTML = '<i class="' + cls + '"></i>';
            draft.blog_archive_hover_icon = cls;
            sendBlogArchivePreview();
        });
    });
    // پیش‌نمایش زنده‌ی «وبلاگ ‹ تنظیمات بایگانی» (draft قبلاً توسط wire* به‌روز شده)
    ['pbcBlogTitleTypeMenu', 'pbcBlogSidebarMenu', 'pbcBlogPlaceholderEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendBlogArchivePreview, 0)));
    // فیلدهای «نوع عنوان» سفارشی: نمایش فقط برای گزینه‌ی مربوطه + پیش‌نمایش زنده
    function syncBlogTitleFields() {
        const t = draft.blog_archive_title_type;
        document.getElementById('pbcBlogTitleImageField').style.display = t === 'custom-image' ? '' : 'none';
        document.getElementById('pbcBlogTitleShortcodeField').style.display = t === 'custom-shortcode' ? '' : 'none';
        document.getElementById('pbcBlogTitlePageField').style.display = t === 'custom-page-content' ? '' : 'none';
    }
    document.getElementById('pbcBlogTitleTypeMenu').addEventListener('click', () => setTimeout(syncBlogTitleFields, 0));
    wireImageUploadField('pbcBlogTitleImagePick', 'pbcBlogTitleImageFile', 'pbcBlogTitleImageUrl', 'blog_archive_title_image', () => sendBlogArchivePreview());
    document.getElementById('pbcBlogTitleShortcode').addEventListener('input', function () {
        draft.blog_archive_title_shortcode = this.value;
        sendBlogArchivePreview();
    });
    document.getElementById('pbcBlogTitlePage').addEventListener('change', function () {
        draft.blog_archive_title_page = this.value;
        sendBlogArchivePreview();
    });
    ['pbcBlogPostsPerPageNum', 'pbcBlogPostsPerPageRange', 'pbcBlogExcerptLengthNum', 'pbcBlogExcerptLengthRange', 'pbcBlogReadmoreText'].forEach(id => document.getElementById(id).addEventListener('input', () => setTimeout(sendBlogArchivePreview, 0)));
    document.getElementById('pbcBlogExcerptBy').addEventListener('change', () => setTimeout(sendBlogArchivePreview, 0));
    document.getElementById('pbcBlogReadmoreIconPick').addEventListener('click', () => setTimeout(sendBlogArchivePreview, 400));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendBlogArchiveSettingsPreview(draft, sendPreview) {
    sendBlogArchiveSettingsPreview(draft, sendPreview);
}
