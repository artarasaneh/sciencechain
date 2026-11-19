<?php

use App\Http\Controllers\Admin\CacheController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\ThemeCustomizerController;
use App\Http\Controllers\Admin\BootstrapCustomizerController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\SystemUpdateController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\FooterSettingController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\ProjectCategoryController as AdminProjectCategoryController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProjectTagController as AdminProjectTagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WidgetAssignmentController;
use App\Http\Controllers\Admin\WidgetController;
use App\Http\Controllers\Admin\WidgetZoneController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Api\Builder\ElementController as BuilderElementController;
use App\Http\Controllers\Api\Builder\PageController as BuilderPageController;
use App\Http\Controllers\Api\Builder\PageRenderController;
use App\Http\Controllers\Api\Builder\SectionController as BuilderSectionController;
use App\Http\Controllers\Front\CategoryController;
use App\Http\Controllers\Front\CommentController;
use App\Http\Controllers\Front\ShopController;
use App\Http\Controllers\Front\FeedController;
use App\Http\Controllers\Front\HomepageResolver;
use App\Http\Controllers\Front\ProjectCategoryController as FrontProjectCategoryController;
use App\Http\Controllers\Front\ProjectController as FrontProjectController;
use App\Http\Controllers\Front\TeamMemberController as FrontTeamMemberController;
use App\Http\Controllers\Admin\TeamMemberController as AdminTeamMemberController;
use App\Http\Controllers\Front\ProjectTagController as FrontProjectTagController;
use App\Http\Controllers\Front\NewsletterController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\PermalinkController;
use App\Http\Controllers\Front\PostController;
use App\Http\Controllers\Front\SearchController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TagController;
use App\Http\Controllers\ProfileController;
use App\Support\Permalinks;
use Illuminate\Support\Facades\Route;

// -------------------------------------------------------------------------
// سایت عمومی
// -------------------------------------------------------------------------

// فاز ۰۸ — تصمیم Shop-first-then-Aggregator-then-fallback بر اساس وضعیت
// فعال‌سازی ماژول‌ها؛ HomeController خودش دست‌نخورده باقی مانده و توسط
// HomepageResolver صدا زده می‌شود، نه جایگزین شده
Route::get('/', [HomepageResolver::class, 'render'])->name('home');

Route::get('/blog', [PostController::class, 'index'])->name('blog.index');

// «پروژه‌ها» (نمونه‌کار) — نامک از «سفارشی‌سازی قالب ‹ پروژه‌ها ‹ نامک» (پیش‌فرض projects)
$bsProjectSlug = 'projects';
try {
    $bsProjectSlug = trim((string) \App\Models\Setting::get('bootstrap_theme_project_slug', 'projects'), '/') ?: 'projects';
} catch (\Throwable $e) {
    // جدول settings هنوز ساخته نشده (مثلاً هنگام migrate)
}
Route::get('/' . $bsProjectSlug, [FrontProjectController::class, 'index'])->name('projects.index');
Route::get('/' . $bsProjectSlug . '/{slug}', [FrontProjectController::class, 'show'])->name('projects.show');

// «پروژه‌ها ‹ دسته‌بندی/برچسب» — نامک از «سفارشی‌سازی قالب ‹ پروژه‌ها ‹ تنظیمات بایگانی» (تصمیم کاربر
// ۲۰۲۶-۱۰-۲۰؛ عیناً همون الگوی $bsProjectSlug بالا، نه سیستم سراسریِ App\Support\Permalinks که فقط
// نوشته/برگه/محصول را مدیریت می‌کند)
$bsProjectCategorySlug = 'projects/cat';
$bsProjectTagSlug = 'projects/tags';
try {
    $bsProjectCategorySlug = trim((string) \App\Models\Setting::get('bootstrap_theme_project_category_slug', 'projects/cat'), '/') ?: 'projects/cat';
    $bsProjectTagSlug = trim((string) \App\Models\Setting::get('bootstrap_theme_project_tag_slug', 'projects/tags'), '/') ?: 'projects/tags';
} catch (\Throwable $e) {
    // جدول settings هنوز ساخته نشده (مثلاً هنگام migrate)
}
Route::get('/' . $bsProjectCategorySlug . '/{slug}', [FrontProjectCategoryController::class, 'show'])->name('project-category.show');
Route::get('/' . $bsProjectTagSlug . '/{slug}', [FrontProjectTagController::class, 'show'])->name('project-tag.show');

// «تیم» — صفحه‌ی هر عضو (۲۰۲۶-۱۱-۱۴؛ هم‌آدرس بخش Teams سایت‌های Botble)
Route::get('/' . \App\Models\TeamMember::URL_PREFIX . '/{slug}', [FrontTeamMemberController::class, 'show'])->name('teams.show');

// پیوندهای یکتا: نوشته/برگه/محصول بدون پیشوند (/{slug} — پایین همین فایل)؛
// آدرس‌های قدیمی با 301 به آدرس جدید منتقل می‌شوند تا لینک‌ها و سئو نشکنند
// نوشته‌ها: پیشوند اختیاری از تنظیمات (پیش‌فرض خالی = /{slug}، تعریف پایین همین فایل)
if (Permalinks::postBase() !== '') {
    Route::get('/' . Permalinks::postBase() . '/{slug}', [PostController::class, 'show'])->name('blog.show');
}
if (Permalinks::postBase() !== 'blog') {
    Route::get('/blog/{slug}', fn (string $slug) => redirect()->route('blog.show', $slug, 301))->name('blog.legacy');
}
Route::get('/page/{slug}', fn (string $slug) => redirect()->route('page.show', $slug, 301))->name('page.legacy');

// دسته‌بندی نوشته‌ها — پیشوند از «تنظیمات ‹ پیوندهای یکتا» (پیش‌فرض category)
// پیشوند خالی ⇒ دسته‌بندی در /{slug} (مسیر fallback پایین همین فایل، PermalinkController)
if (Permalinks::postCategoryBase() !== '') {
    Route::get('/' . Permalinks::postCategoryBase() . '/{slug}', [CategoryController::class, 'show'])->name('category.show');
}
if (Permalinks::postCategoryBase() !== Permalinks::DEFAULT_POST_CATEGORY_BASE) {
    Route::get('/' . Permalinks::DEFAULT_POST_CATEGORY_BASE . '/{slug}', fn (string $slug) => redirect()->route('category.show', $slug, 301));
}

Route::get('/tag/{slug}', [TagController::class, 'show'])->name('tag.show');

Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');

Route::view('/faq', 'frontend.faq')->name('faq');

// کامنت‌ها فقط برای کاربران لاگین‌شده
// محدودیت نرخ (۲۰۲۶-۱۱-۱۶): لاگین به‌تنهایی کافی نبود — ثبت‌نام باز است، پس یک
// ربات می‌توانست حساب بسازد و بدون سقف دیدگاه بفرستد.
Route::post('/comments', [CommentController::class, 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('comments.store');

// عضویت در خبرنامه — فقط جمع‌آوری ایمیل
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');

// «عمومی ‹ پیغام کوکی» — ثبت ناشناس انتخاب رضایت کوکی (App\Support\CookieConsent)
Route::post('/cookie-consent', [\App\Http\Controllers\Front\CookieConsentController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('cookie-consent.store');

// فیدها
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
// سئو فاز ۲ (۲۰۲۶-۱۱-۰۹): نقشه‌ی جدای هر نوع محتوا — /sitemap.xml فهرست این‌هاست
Route::get('/sitemap-{type}.xml', [SitemapController::class, 'show'])->where('type', '[a-z-]+')->name('sitemap.type');
Route::get('/feed', [FeedController::class, 'index'])->name('feed');
// ۲۰۲۶-۱۱-۰۹ سئو: robots.txt پویا (به‌جای فایل ثابت public/robots.txt) — محتوا از فیلد «تنظیمات ‹ سئو ‹ محتوای
// robots.txt» (قبلاً ذخیره می‌شد ولی هیچ اثری نداشت) + خط Sitemap با دامنه‌ی واقعی سایت — App\Support\SeoLabels::robotsTxt()
Route::get('/robots.txt', fn () => response(\App\Support\SeoLabels::robotsTxt(), 200)
    ->header('Content-Type', 'text/plain; charset=utf-8'))->name('robots');

// -------------------------------------------------------------------------
// Breeze dashboard
// -------------------------------------------------------------------------
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// -------------------------------------------------------------------------
// پنل مدیریت
// -------------------------------------------------------------------------
Route::prefix('admin')
    ->middleware(['auth', 'admin'])
    ->name('admin.')
    ->group(function () {

        // ریدایرکت /admin و /admin/ به داشبورد
        Route::get('/', fn () => redirect()->route('admin.dashboard'));

        // داشبورد
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // پست‌ها
        Route::post('posts/bulk-action', [AdminPostController::class, 'bulkAction'])
            ->name('posts.bulk-action');
        Route::post('posts/{post}/publish', [AdminPostController::class, 'publish'])
            ->name('posts.publish');
        Route::resource('posts', AdminPostController::class);

        // دسته‌بندی‌ها
        Route::resource('categories', AdminCategoryController::class);

        // تگ‌ها
        Route::resource('tags', AdminTagController::class);

        // پروژه‌ها (نمونه‌کار)
        Route::resource('projects', AdminProjectController::class)->except(['show']);

        // پروژه‌ها ‹ دسته‌بندی/برچسب — taxonomy مستقل خودِ پروژه‌ها (تصمیم کاربر ۲۰۲۶-۱۰-۲۰)
        // ⚠️ except(['show']) — این دو کنترلر متد show() ندارند (عیناً خودِ «پروژه‌ها»، بالاتر)
        Route::resource('project-categories', AdminProjectCategoryController::class)->except(['show']);
        Route::resource('project-tags', AdminProjectTagController::class)->except(['show']);

        // تیم (اعضا + صفحه‌ی هر عضو)
        Route::resource('teams', AdminTeamMemberController::class)->except(['show']);

        // دیدگاه‌ها (بدون create و store چون از فرانت‌اند ثبت می‌شوند)
        Route::post('comments/{comment}/approve', [AdminCommentController::class, 'approve'])
            ->name('comments.approve');
        Route::post('comments/{comment}/spam', [AdminCommentController::class, 'markAsSpam'])
            ->name('comments.spam');
        // عملیات گروهی (تأیید/اسپم/در انتظار/حذف) — قبل از resource تا {comment} آن را نبلعد
        Route::post('comments/bulk', [AdminCommentController::class, 'bulk'])
            ->name('comments.bulk');
        Route::resource('comments', AdminCommentController::class)
            ->except(['create', 'store']);

        // صفحات
        Route::post('pages/{page}/duplicate', [AdminPageController::class, 'duplicate'])->name('pages.duplicate');
        Route::resource('pages', AdminPageController::class);

        // رسانه (فقط لیست، آپلود، حذف)
        Route::resource('media', MediaController::class)
            ->only(['index', 'store', 'destroy']);
        // لیست JSON برای پیکر مشترک رسانه (مودال «انتخاب/آپلود تصویر» در هر فرمی)
        Route::get('media-picker', [MediaController::class, 'picker'])->name('media.picker');

        // کاربران
        Route::resource('users', UserController::class);

        // محصولات — ریدایرکت به ادمین Shop Module که منبع واقعی تصاویر است
        Route::get('products',                     fn () => redirect()->route('admin.shop.products.index'))->name('products.index');
        Route::get('products/create',              fn () => redirect()->route('admin.shop.products.create'))->name('products.create');
        Route::get('products/{product}/edit',      fn ($id) => redirect()->route('admin.shop.products.edit', $id))->name('products.edit');
        Route::get('products/{product}',           fn ($id) => redirect()->route('admin.shop.products.edit', $id))->name('products.show');

        // تنظیمات
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');

        // تنظیمات فوتر
        Route::get('settings/footer', [FooterSettingController::class, 'index'])->name('settings.footer');
        Route::post('settings/footer', [FooterSettingController::class, 'update'])->name('settings.footer.update');

        // پروفایل ادمین
        Route::get('profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AdminProfileController::class, 'update'])->name('profile.update');

        // قالب‌ها
        Route::get('themes', [ThemeController::class, 'index'])->name('themes.index');
        Route::post('themes/{theme}/activate', [ThemeController::class, 'activate'])->name('themes.activate');
        Route::get('themes/customize', [ThemeCustomizerController::class, 'edit'])->name('themes.customize');
        Route::post('themes/customize', [ThemeCustomizerController::class, 'update'])->name('themes.customize.update');
        Route::get('themes/bootstrap-classic/customizer', [BootstrapCustomizerController::class, 'edit'])->name('themes.bootstrap.customizer');
        Route::post('themes/bootstrap-classic/customizer', [BootstrapCustomizerController::class, 'update'])->name('themes.bootstrap.customizer.update');
        // «تایپوگرافی ‹ بارگذاری فونت‌های دلخواه» — آپلود فایل فونت (App\Support\CustomFonts)
        Route::post('themes/bootstrap-classic/customizer/font', [BootstrapCustomizerController::class, 'uploadFont'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.font');
        // «سربرگ ‹ لوگو» — آپلود «لوگو»/«لوگوی جایگزین» با کوچک‌سازی خودکار (App\Support\HeaderLogo::storeUpload)
        Route::post('themes/bootstrap-classic/customizer/logo', [BootstrapCustomizerController::class, 'uploadHeaderLogo'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.logo');
        // «سربرگ ‹ شبکه‌های اجتماعی» — آپلود «تصویر» هر آیتم با کوچک‌سازی خودکار (App\Support\HeaderSocial::storeImage)
        Route::post('themes/bootstrap-classic/customizer/social-image', [BootstrapCustomizerController::class, 'uploadHeaderSocialImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.social-image');
        // «سربرگ ‹ ثابت (ناوبری موبایل)» — آپلود «تصویر» هر آیتم «موارد» با کوچک‌سازی خودکار (App\Support\HeaderMobileNav::storeImage)
        Route::post('themes/bootstrap-classic/customizer/mobile-nav-image', [BootstrapCustomizerController::class, 'uploadHeaderMobileNavImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.mobile-nav-image');
        // «سربرگ ‹ عنوان و راهنمای مسیر» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی خودکار (App\Support\TitleBreadcrumb::storeImage)
        Route::post('themes/bootstrap-classic/customizer/title-image', [BootstrapCustomizerController::class, 'uploadTitleBreadcrumbImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.title-image');
        // «وبلاگ ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی خودکار (App\Support\BlogArchiveSettings::storeImage)
        Route::post('themes/bootstrap-classic/customizer/blog-title-image', [BootstrapCustomizerController::class, 'uploadBlogArchiveTitleImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.blog-title-image');
        // «فروشگاه ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی خودکار (BrandingImageUpload)
        Route::post('themes/bootstrap-classic/customizer/shop-title-image', [BootstrapCustomizerController::class, 'uploadShopArchiveTitleImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.shop-title-image');
        // «پروژه‌ها ‹ تنظیمات بایگانی» — آپلود «نوع عنوان: تصویر دلخواه» با کوچک‌سازی خودکار (App\Support\ProjectArchiveSettings::storeImage)
        Route::post('themes/bootstrap-classic/customizer/project-title-image', [BootstrapCustomizerController::class, 'uploadProjectArchiveTitleImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.project-title-image');
        // «هویت سایت» — آپلود «نمادک سایت» با کوچک‌سازی خودکار (App\Support\BrandingImageUpload، audit دوم ۲۰۲۶-۱۰-۱۷)
        Route::post('themes/bootstrap-classic/customizer/site-identity-icon', [BootstrapCustomizerController::class, 'uploadSiteIdentityIcon'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.site-identity-icon');
        // «عمومی ‹ برچسب سفید» — آپلود «آیکون منو»/«تصویر قالب» با کوچک‌سازی خودکار (App\Support\WhiteLabel، audit عمومی ۲۰۲۶-۱۰-۱۹)
        Route::post('themes/bootstrap-classic/customizer/white-label-menu-icon', [BootstrapCustomizerController::class, 'uploadWhiteLabelMenuIcon'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.white-label-menu-icon');
        Route::post('themes/bootstrap-classic/customizer/white-label-theme-image', [BootstrapCustomizerController::class, 'uploadWhiteLabelThemeImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.white-label-theme-image');
        // «عمومی ‹ بارگذاری صفحه» — آپلود «تصویر» با کوچک‌سازی خودکار (App\Support\PageLoading، audit عمومی ۲۰۲۶-۱۰-۱۹)
        Route::post('themes/bootstrap-classic/customizer/page-loading-image', [BootstrapCustomizerController::class, 'uploadPageLoadingImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.page-loading-image');
        // «فروشگاه ‹ تنظیمات برای هر نوشته» — آپلود «تصویر کارت‌های ایمن» با کوچک‌سازی خودکار (App\Support\ShopSingle::storeTrustBadgesImage)
        Route::post('themes/bootstrap-classic/customizer/shop-single-trust-badges-image', [BootstrapCustomizerController::class, 'uploadShopSingleTrustBadgesImage'])->middleware('throttle:30,1')->name('themes.bootstrap.customizer.shop-single-trust-badges-image');

        // ماژول‌ها
        Route::get('modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::get('modules/{slug}', [ModuleController::class, 'show'])->name('modules.show');
        Route::post('modules/{slug}/install', [ModuleController::class, 'install'])->name('modules.install');
        Route::post('modules/{slug}/activate', [ModuleController::class, 'activate'])->name('modules.activate');
        Route::post('modules/{slug}/deactivate', [ModuleController::class, 'deactivate'])->name('modules.deactivate');
        // به‌روزرسانی ماژول نصب‌شده: migrate بدون rollback (هیچ داده‌ای حذف نمی‌شود) + نسخه از module.json
        Route::post('modules/{slug}/refresh', [ModuleController::class, 'refresh'])->name('modules.refresh');
        Route::post('modules/{slug}/uninstall', [ModuleController::class, 'uninstall'])->name('modules.uninstall');

        // به‌روزرسانی سیستم (فقط super-admin — داخل کنترلر) — docs/UPDATER.md
        Route::get('system-update', [SystemUpdateController::class, 'index'])->name('system-update.index');
        Route::post('system-update/upload', [SystemUpdateController::class, 'upload'])->name('system-update.upload');
        Route::post('system-update/{systemUpdate}/start', [SystemUpdateController::class, 'start'])->name('system-update.start');
        Route::post('system-update/{systemUpdate}/step', [SystemUpdateController::class, 'step'])->name('system-update.step');
        Route::post('system-update/{systemUpdate}/cancel', [SystemUpdateController::class, 'cancel'])->name('system-update.cancel');
        Route::get('system-update/{systemUpdate}/backup', [SystemUpdateController::class, 'backup'])->name('system-update.backup');

        // ویجت‌ها
        Route::resource('widget-zones', WidgetZoneController::class);
        Route::resource('widgets', WidgetController::class);
        Route::post('widgets/{widget}/items/reorder', [WidgetController::class, 'reorderItems'])->name('widgets.items.reorder');
        Route::post('widgets/{widget}/items', [WidgetController::class, 'storeItem'])->name('widgets.items.store');
        Route::put('widgets/{widget}/items/{item}', [WidgetController::class, 'updateItem'])->name('widgets.items.update');
        Route::delete('widgets/{widget}/items/{item}', [WidgetController::class, 'destroyItem'])->name('widgets.items.destroy');
        Route::get('widget-assignments', [WidgetAssignmentController::class, 'index'])->name('widget-assignments.index');
        Route::get('widgets-panel/zones', [WidgetAssignmentController::class, 'panelZones'])->name('widgets.panel.zones');
        Route::post('zones/{zone}/assign', [WidgetAssignmentController::class, 'assign'])->name('zones.assign');
        Route::delete('zones/{zone}/unassign/{widget}', [WidgetAssignmentController::class, 'unassign'])->name('zones.unassign');
        Route::post('widgets/{widget}/toggle-active', [WidgetAssignmentController::class, 'toggleActive'])->name('widgets.toggle-active');
        Route::post('zones/{zone}/widgets/{widget}/duplicate', [WidgetAssignmentController::class, 'duplicate'])->name('zones.widgets.duplicate');

        // خبرنامه — لیست مشترکین
        Route::get('newsletter', [NewsletterSubscriberController::class, 'index'])->name('newsletter.index');

        // گزارش رضایت کوکی (فقط‌خواندنی + CSV) — App\Support\CookieConsent
        Route::get('cookie-consents', [\App\Http\Controllers\Admin\CookieConsentController::class, 'index'])->name('cookie-consents.index');
        Route::get('cookie-consents/export', [\App\Http\Controllers\Admin\CookieConsentController::class, 'export'])->name('cookie-consents.export');
        Route::delete('newsletter/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->name('newsletter.destroy');

        // منوها
        Route::resource('menus', MenuController::class)->except(['show']);
        Route::put('menus/{menu}/items', [MenuController::class, 'updateItems'])->name('menus.items.update');
        // پنل «فهرست‌ها»ی سفارشی‌سازی بوت‌استرپ — endpointهای فقط-خواندنیِ
        // AJAX که روی همون Menu/MenuService واقعی کار می‌کنن، بدون رفرش
        // کامل صفحه (خودِ CRUD اصلی همچنان از route های بالا استفاده می‌کنه).
        Route::get('menus-panel/data', [MenuController::class, 'panelData'])->name('menus.panel.data');
        Route::get('menus-panel/pages-search', [MenuController::class, 'pagesSearch'])->name('menus.panel.pages-search');
        Route::get('menus-panel/posts-search', [MenuController::class, 'postsSearch'])->name('menus.panel.posts-search');
        Route::get('menus-panel/products-search', [MenuController::class, 'productsSearch'])->name('menus.panel.products-search');
        Route::get('menus-panel/{menu}', [MenuController::class, 'panelShow'])->name('menus.panel.show');
        Route::patch('menus-panel/{menu}/auto-add', [MenuController::class, 'updateAutoAdd'])->name('menus.panel.auto-add');

        // کش
        Route::get('cache', [CacheController::class, 'index'])->name('cache.index');
        Route::post('cache/clear', [CacheController::class, 'clear'])->name('cache.clear');
    });

// -------------------------------------------------------------------------
// ArtMentor API (session auth — same as admin panel)
// -------------------------------------------------------------------------
Route::prefix('api/builder')
    ->middleware(['auth', 'admin'])
    ->name('api.builder.')
    ->group(function () {
        // صفحات
        Route::get('pages', [BuilderPageController::class, 'index'])->name('pages.index');
        Route::post('pages', [BuilderPageController::class, 'store'])->name('pages.store');
        Route::get('pages/{page}', [BuilderPageController::class, 'show'])->name('pages.show');
        Route::put('pages/{page}', [BuilderPageController::class, 'update'])->name('pages.update');
        Route::delete('pages/{page}', [BuilderPageController::class, 'destroy'])->name('pages.destroy');
        Route::post('pages/{page}/publish', [BuilderPageController::class, 'publish'])->name('pages.publish');

        // سکشن‌ها — static routes MUST come before {section} wildcard
        Route::post('pages/{page}/sections', [BuilderSectionController::class, 'store'])->name('sections.store');
        Route::put('sections/reorder', [BuilderSectionController::class, 'reorder'])->name('sections.reorder');
        Route::put('sections/{section}', [BuilderSectionController::class, 'update'])->name('sections.update');
        Route::delete('sections/{section}', [BuilderSectionController::class, 'destroy'])->name('sections.destroy');

        // المان‌ها — static routes MUST come before {element} wildcard
        Route::post('sections/{section}/elements', [BuilderElementController::class, 'store'])->name('elements.store');
        Route::put('elements/reorder', [BuilderElementController::class, 'reorder'])->name('elements.reorder');
        Route::post('elements/upload-image', [BuilderElementController::class, 'uploadImage'])->name('elements.upload-image');
        Route::put('elements/{element}', [BuilderElementController::class, 'update'])->name('elements.update');
        Route::delete('elements/{element}', [BuilderElementController::class, 'destroy'])->name('elements.destroy');
    });

// -------------------------------------------------------------------------
// Auth routes — باید قبل از catch-all باشند تا /login و /register گم نشوند
// -------------------------------------------------------------------------
require __DIR__.'/auth.php';

// -------------------------------------------------------------------------
// پیوندهای یکتا — /{slug} برای برگه، نوشته و محصول (PermalinkController به
// ترتیب برگه ← نوشته ← محصول دنبال نامک می‌گردد)
// -------------------------------------------------------------------------
// ->fallback() یعنی این مسیرها همیشه **بعد از** همه‌ی مسیرهای دیگر (حتی
// مسیرهای ماژول‌ها که دیرتر ثبت می‌شوند، مثل /cart و /account) بررسی می‌شوند؛
// پس دیگر نیازی به لیست دستی استثناها نیست. سه نام جدا (با اسم پارامتر
// متفاوت) فقط برای این است که route('page.show'|'blog.show', $slug) در کل
// پروژه بدون تغییر همین آدرس بدون پیشوند را بسازد؛ shop.show در ماژول Shop.
Route::get('/{slug}', [PermalinkController::class, 'show'])->name('page.show')->fallback();
if (Permalinks::postBase() === '') {
    Route::get('/{postSlug}', [PermalinkController::class, 'show'])->name('blog.show')->fallback();
}
if (Permalinks::postCategoryBase() === '') {
    Route::get('/{categorySlug}', [PermalinkController::class, 'show'])->name('category.show')->fallback();
}


// پیش‌نمایش زنده‌ی المان‌های «الگوی دلخواه»/«محتوای کشویی» نوار سربرگ: محتوای عمومی یک برگه‌ی منتشرشده
Route::get('/_bsc/page/{id}', function (int $id) {
    return response(\App\Support\PatternPage::html($id)); // همون HTML سایت (برگه‌ی ساده یا آرت‌منتوری)
})->whereNumber('id')->name('bsc.page');

// runtime تعاملی آرت‌منتور برای پیش‌نمایش زنده‌ی الگوهای آرت‌منتوری (frontend/partials/_builder_runtime_preview)
Route::get('/_bsc/builder-runtime', function () {
    abort_unless(module_active('art-mentor'), 404);
    return response(\App\Support\BuilderRuntime::full());
})->name('bsc.builder-runtime');

// «جستجو ایجکس؟» المان جستجوی نوارها: نتایج زنده (App\Support\HeaderSearchForm::results)
Route::get('/_bsc/search', function () {
    $r = request();
    return response(\App\Support\HeaderSearchForm::results((string) $r->query('q', ''), $r->query('p') === '1', (int) $r->query('n', 5), $r->query('ni') === '1', (string) preg_replace('/[^A-Za-z0-9 _-]/', '', (string) $r->query('ph', '')), (string) $r->query('category', '')))
        ->header('Cache-Control', 'no-store');
})->middleware('throttle:60,1')->name('bsc.search');

// «سبد خرید کشویی» المان سبد خرید نوارها: محتوای تازه با هر بار باز شدن + پیش‌نمایش زنده (App\Support\BarMiniCart)
Route::get('/_bsc/mini-cart', function () {
    return response(\App\Support\BarMiniCart::html((string) request()->query('kind', 'cart')))->header('Cache-Control', 'no-store');
})->name('bsc.mini-cart');

// شکل‌های جداکننده (پیش‌نمایش زنده‌ی «پاورقی ‹ جداکننده»)
Route::get('/_bsc/shapes', function () {
    return response()->file(resource_path('data/divider-shapes.json'), ['Content-Type' => 'application/json']);
})->name('bsc.shapes');
