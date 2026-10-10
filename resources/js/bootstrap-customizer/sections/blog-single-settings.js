// «وبلاگ ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل (نوارکناری، ویژگی‌ها، دو toggle متا، ستون‌های مرتبط،
// اندازه تصویر مرتبط، عنوان مرتبط) و ارسال دوباره‌ی پیش‌نمایش بعد از لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/blog-single-settings.blade.php
//
// «نوارکناری»/«نوشته‌های مرتبط»: دوباره از `wireTextGridDropdown` (بدون تغییر تابع)
// با Settingهای کاملاً مستقل. «ویژگی‌ها»: عیناً الگوی `data-blog-single-feature`.
// ⚠️ GSE_TARGETS['blog-single-*'] سمت PHP/JS به «وبلاگ ‹ طرح‌ها برای هر نوشته»
// (زیربخش خواهر GSE-only، خارج از scope همین جداسازی) تعلق دارن — اینجا منتقل نشدن.
// ⚠️ «هانست گپ» باقی‌مانده (از قبل موجود): related_image_size در draft ذخیره می‌شه (برای
// «انتشار») ولی در sendBlogSingleSettingsPreview ارسال نمی‌شه — posts/show.blade.php این کلید
// رو نمی‌خونه. title_meta_enabled/meta_block_enabled در ۲۰۲۶-۱۰-۱۰ پیاده‌سازی و به پیش‌نمایش
// زنده وصل شدن (طبق RULES.md ۴.۱، مرجع اسکرین‌شات کاربر).

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function blogSingleSettingsDraft() {
    return {
        blog_single_sidebar: window.pbcInitialBlogSingleSidebar || 'default',
        blog_single_features: Array.from(document.querySelectorAll('[data-blog-single-feature]:checked')).map(el => el.dataset.blogSingleFeature),
        blog_single_title_meta_enabled: document.getElementById('pbcBlogSingleTitleMetaEnabled').classList.contains('is-active'),
        blog_single_meta_block_enabled: document.getElementById('pbcBlogSingleMetaBlockEnabled').classList.contains('is-active'),
        blog_single_related_columns: window.pbcInitialBlogSingleRelatedColumns || '3',
        blog_single_related_image_size: document.getElementById('pbcBlogSingleRelatedImageSize').value,
        blog_single_related_title: document.getElementById('pbcBlogSingleRelatedTitle').value,
    };
}

/** پیش‌نمایش زنده‌ی «وبلاگ ‹ تنظیمات برای هر نوشته» — نوارکناری/ویژگی‌ها/نوشته‌های مرتبط. */
function sendBlogSingleSettingsPreview(draft, sendPreview) {
    sendPreview('blog_single', {
        sidebar: draft.blog_single_sidebar,
        features: draft.blog_single_features,
        relCols: draft.blog_single_related_columns,
        relTitle: draft.blog_single_related_title,
        titleMeta: draft.blog_single_title_meta_enabled,
        metaBlock: draft.blog_single_meta_block_enabled,
    });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wirePillToggle: Function}} deps
 */
export function initBlogSingleSettingsSection({ draft, sendPreview, wireTextGridDropdown, wirePillToggle }) {
    const sendBlogSinglePreview = () => sendBlogSingleSettingsPreview(draft, sendPreview);

    wireTextGridDropdown('pbcBlogSingleSidebarBtn', 'pbcBlogSingleSidebarMenu', 'pbcBlogSingleSidebarBtnLabel', 'blog-single-sidebar', 'blog_single_sidebar');
    wireTextGridDropdown('pbcBlogSingleRelatedColumnsBtn', 'pbcBlogSingleRelatedColumnsMenu', 'pbcBlogSingleRelatedColumnsBtnLabel', 'blog-single-related-columns', 'blog_single_related_columns');
    document.querySelectorAll('[data-blog-single-feature]').forEach(el => {
        el.addEventListener('change', () => {
            draft.blog_single_features = Array.from(document.querySelectorAll('[data-blog-single-feature]:checked')).map(e => e.dataset.blogSingleFeature);
        });
    });
    wirePillToggle('pbcBlogSingleTitleMetaEnabled', 'blog_single_title_meta_enabled');
    wirePillToggle('pbcBlogSingleMetaBlockEnabled', 'blog_single_meta_block_enabled');
    document.getElementById('pbcBlogSingleRelatedImageSize').addEventListener('change', function () {
        draft.blog_single_related_image_size = this.value;
    });
    document.getElementById('pbcBlogSingleRelatedTitle').addEventListener('input', function () {
        draft.blog_single_related_title = this.value;
    });
    // پیش‌نمایش زنده‌ی «تنظیمات برای هر نوشته» (draft قبلاً توسط wire* به‌روز شده)
    ['pbcBlogSingleSidebarMenu', 'pbcBlogSingleRelatedColumnsMenu', 'pbcBlogSingleTitleMetaEnabled', 'pbcBlogSingleMetaBlockEnabled'].forEach(id => document.getElementById(id).addEventListener('click', () => setTimeout(sendBlogSinglePreview, 0)));
    document.querySelectorAll('[data-blog-single-feature]').forEach(el => el.addEventListener('change', () => setTimeout(sendBlogSinglePreview, 0)));
    document.getElementById('pbcBlogSingleRelatedTitle').addEventListener('input', () => setTimeout(sendBlogSinglePreview, 0));
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendBlogSingleSettingsPreview(draft, sendPreview) {
    sendBlogSingleSettingsPreview(draft, sendPreview);
}
