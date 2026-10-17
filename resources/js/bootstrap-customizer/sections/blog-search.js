// «وبلاگ ‹ صفحه جستجو» (بوت‌استرپ کاستومایزر) — کل JS این بخش در یک فایل:
// کلیدهای draft، رفتار پنل و ارسال دوباره‌ی پیش‌نمایش بعد از لود آیفریم.
// bootstrap-customizer.js فقط import و صدا می‌زنه.
// فهرست همه‌ی فایل‌های این بخش: بالای
// resources/views/admin/themes/bootstrap-customizer/blog-search.blade.php
//
// این بخش هیچ کاشی GSE ندارد (فقط ۶ فیلد ساده‌ی تنظیمات). پیش‌نمایش زنده
// فقط برای «نوارکناری»/«پیشوند عنوان» است — «پست تایپ‌ها»/«تعداد پست در هر
// صفحه»/«ترتیب»/«مرتب با» به کوئری واقعی نیاز دارند که در iframe بدون
// ذخیره شبیه‌سازی نمی‌شود، فقط بعد از «انتشار» واقعی اعمال می‌شوند (رفتار
// قبلی، دست‌نخورده).

/**
 * کلیدهای draft این بخش (مقدار اولیه از DOM پنل) — داخل literal اصلی draft
 * با spread، دقیقاً همون جای قبلی.
 */
export function blogSearchDraft() {
    return {
        blog_search_sidebar: window.pbcInitialBlogSearchSidebar || 'default',
        blog_search_title_prefix: document.getElementById('pbcBlogSearchTitlePrefix').value,
        blog_search_post_types: document.getElementById('pbcBlogSearchPostTypes').value,
        blog_search_posts_per_page: +document.getElementById('pbcBlogSearchPostsPerPageNum').value,
        blog_search_sort_order: document.getElementById('pbcBlogSearchSortOrder').value,
        blog_search_sort_by: document.getElementById('pbcBlogSearchSortBy').value,
    };
}

/** پیش‌نمایش زنده‌ی «وبلاگ ‹ صفحه جستجو» — پیشوند عنوان/نوارکناری (ترتیب و تعداد نیاز به کوئری دارند، بعد از «انتشار» اعمال می‌شوند). */
function sendBlogSearchPreview(draft, sendPreview) {
    sendPreview('blog_search', { sidebar: draft.blog_search_sidebar, prefix: draft.blog_search_title_prefix });
}

/**
 * سیم‌کشی رفتار پنل این بخش.
 * @param {{draft: Object, sendPreview: Function, wireTextGridDropdown: Function, wireNumRangePair: Function}} deps
 */
export function initBlogSearchSection({ draft, sendPreview, wireTextGridDropdown, wireNumRangePair }) {
    const sendThisPreview = () => sendBlogSearchPreview(draft, sendPreview);

    wireTextGridDropdown('pbcBlogSearchSidebarBtn', 'pbcBlogSearchSidebarMenu', 'pbcBlogSearchSidebarBtnLabel', 'blog-search-sidebar', 'blog_search_sidebar');
    document.getElementById('pbcBlogSearchTitlePrefix').addEventListener('input', function () {
        draft.blog_search_title_prefix = this.value;
        sendThisPreview();
    });
    document.getElementById('pbcBlogSearchSidebarMenu').addEventListener('click', () => setTimeout(sendThisPreview, 0));
    document.getElementById('pbcBlogSearchPostTypes').addEventListener('input', function () {
        draft.blog_search_post_types = this.value;
    });
    wireNumRangePair('pbcBlogSearchPostsPerPageNum', 'pbcBlogSearchPostsPerPageRange', 'blog_search_posts_per_page', true);
    document.getElementById('pbcBlogSearchSortOrder').addEventListener('change', function () {
        draft.blog_search_sort_order = this.value;
    });
    document.getElementById('pbcBlogSearchSortBy').addEventListener('change', function () {
        draft.blog_search_sort_by = this.value;
    });
}

/**
 * پیش‌نمایش زنده‌ی این بخش بعد از هر لود آیفریم (قانون ۴.۱ RULES.md) — از
 * داخل بلوک iframe.addEventListener('load', ...) صدا زده می‌شه، همون ترتیب قبلی.
 */
export function resendBlogSearchPreview(draft, sendPreview) {
    sendBlogSearchPreview(draft, sendPreview);
}
