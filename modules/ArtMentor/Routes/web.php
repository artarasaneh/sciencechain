<?php

use Illuminate\Support\Facades\Route;
use Modules\ArtMentor\Http\Controllers\Admin\FooterBuilderController;
use Modules\ArtMentor\Http\Controllers\Admin\HeaderBuilderController;
use Modules\ArtMentor\Http\Controllers\Front\FormSubmitController;
use Modules\ArtMentor\Http\Controllers\PageBuilderController;
use Modules\ArtMentor\Http\Controllers\PostBuilderController;

// -------------------------------------------------------------------------
// فرم‌های ArtMentor — بدون CSRF middleware مجزا (از طریق JS با هدر
// X-CSRF-Token ارسال می‌شود؛ توسط middleware استاندارد web پذیرفته می‌شود)
// -------------------------------------------------------------------------
// ضد اسپم (۲۰۲۶-۱۱-۱۶): مسیر عمومی و بدون احراز هویت
Route::post('/form-submit', [FormSubmitController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('form.submit');

// -------------------------------------------------------------------------
// ⚠️ امنیتی (۲۰۲۶-۱۰-۰۴): این بلوک قبلاً هیچ middleware احراز هویتی
// نداشت — یعنی هرکسی بدون لاگین می‌تونست مستقیم /builder/{page} رو باز
// کنه، محتوای هر صفحه رو ویرایش و حتی منتشر کنه. هدر/پاورقی‌ساز
// (admin/header-builder, admin/footer-builder, پایین همین فایل) از قبل
// درست با ['auth','admin'] محافظت شده بودن — همون الگو این‌جا هم
// اعمال شد. فقط cartMenuWidgetPage/productsWidgetPage عمداً بیرون این
// گروه موندن چون AJAX واقعیِ بازدیدکننده‌ی سایت منتشرشده‌ن (نه ادمین)،
// دقیقاً طبق همون کامنت فارسیِ قبلی خودِ این فایل.
// -------------------------------------------------------------------------
Route::middleware(['auth', 'admin'])->group(function () {
    // ArtMentor — ویرایشگر JSON config
    Route::prefix('builder')->name('builder.')->group(function () {
        Route::get('/{page}', [PageBuilderController::class, 'edit'])->name('edit');
        // ۲۰۲۶-۱۲-۰۸ — کانواس iframe: همان صفحه‌ی منتشرشده + لایه‌ی ویرایشگر
        Route::get('/{page}/canvas-frame', [PageBuilderController::class, 'canvasFrame'])->name('canvas-frame');
    });
    Route::post('/api/builder/{page}/canvas-render', [PageBuilderController::class, 'canvasRender'])->name('builder.canvas-render');

    // ArtMentor برای پست‌ها
    Route::get('/builder-post/{post}', [PostBuilderController::class, 'edit'])->name('post-builder.edit');
    // ۲۰۲۶-۱۲-۰۸ — کانواس نسخه‌ی ۲ نوشته: خودِ صفحه‌ی نوشته + رندر متن مثل سایت (Support\PostContent)
    Route::get('/builder-post/{post}/canvas-frame', [PostBuilderController::class, 'canvasFrame'])->name('post-builder.canvas-frame');
    Route::post('/api/builder-post/{post}/canvas-render', [PostBuilderController::class, 'canvasRender'])->name('post-builder.canvas-render');

    // ArtMentor API — Pages (ذخیره و انتشار)
    Route::post('/api/builder/{page}/save', [PageBuilderController::class, 'save'])->name('builder.save');
    Route::post('/api/builder/{page}/publish', [PageBuilderController::class, 'publish'])->name('builder.publish');

    // ArtMentor API — Posts (ذخیره و انتشار)
    Route::post('/api/builder-post/{post}/save', [PostBuilderController::class, 'save'])->name('post-builder.save');
    Route::post('/api/builder-post/{post}/publish', [PostBuilderController::class, 'publish'])->name('post-builder.publish');
    Route::post('/api/builder/upload', [PageBuilderController::class, 'upload'])->name('builder.upload');
    Route::get('/api/builder/media-files', [PageBuilderController::class, 'mediaFiles'])->name('builder.media.files');
    Route::post('/api/builder/media-upload', [PageBuilderController::class, 'mediaUpload'])->name('builder.media.upload');
    Route::get('/api/builder/post-categories', [PageBuilderController::class, 'postCategories'])->name('builder.post.categories');
    Route::get('/api/builder/menus', [PageBuilderController::class, 'menus'])->name('builder.menus');
    // ادامه ۱۷۱ — الگوهای «شبکه حلقه» (Loop Item Templates)
    Route::get('/api/builder/loop-templates', [PageBuilderController::class, 'loopTemplates'])->name('builder.loop-templates.list');
    Route::post('/api/builder/loop-templates', [PageBuilderController::class, 'createLoopTemplate'])->name('builder.loop-templates.create');
    // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول»: ساخت برگه‌ی نمونه (دکمه‌ی «ساخت قالب نمونه» در کاستومایزر ‹ فروشگاه ‹ تنظیمات برای هر نوشته)
    Route::post('/api/builder/product-template', [PageBuilderController::class, 'createProductTemplate'])->name('builder.product-template.create');
    // ادامه ۱۷۳ — پیش‌نمایش زنده‌ی شبکه‌حلقه در کانواس (canvas-live-parity)
    Route::post('/api/builder/loop-grid-preview', [PageBuilderController::class, 'loopGridPreview'])->name('builder.loop-grid.preview');
    // ادامه ۱۷۸ — پیش‌نمایش زنده‌ی ویجت «محصولات» در کانواس (canvas-live-parity)
    Route::post('/api/builder/products-preview', [PageBuilderController::class, 'productsPreview'])->name('builder.products.preview');
    // پیش‌نمایش زنده‌ی ویجت مستقل «دسته‌های محصولات» در کانواس (canvas-live-parity)
    Route::post('/api/builder/product-categories-preview', [PageBuilderController::class, 'productCategoriesPreview'])->name('builder.product-categories.preview');
    // ۲۰۲۶-۱۰-۲۰ — پیش‌نمایش زنده‌ی ویجت «نوشته‌ها» در کانواس (canvas-live-parity)
    Route::post('/api/builder/posts-preview', [PageBuilderController::class, 'postsPreview'])->name('builder.posts.preview');
    // ۲۰۲۶-۱۲-۰۸ — پیش‌نمایش زنده‌ی ویجت «نمونه کار» (Portfolio المنتور پرو) در کانواس (canvas-live-parity)
    Route::post('/api/builder/portfolio-preview', [PageBuilderController::class, 'portfolioPreview'])->name('builder.portfolio.preview');
    // پیش‌نمایش زنده‌ی ویجت مستقل «سبد خرید منو» در کانواس (canvas-live-parity)
    Route::post('/api/builder/cart-menu-preview', [PageBuilderController::class, 'cartMenuPreview'])->name('builder.cart-menu.preview');
    // ویجت «محصولات» — کنترل Query واقعی روی ماژول Shop
    Route::get('/api/builder/product-terms', [PageBuilderController::class, 'productTerms'])->name('builder.product.terms');
    Route::get('/api/builder/product-sellers', [PageBuilderController::class, 'productSellers'])->name('builder.product.sellers');
    Route::get('/api/builder/product-search', [PageBuilderController::class, 'productSearch'])->name('builder.product.search');
    // ادامه ۱۸۱ — کوئری «شبکه حلقه»/«چرخ و فلک حلقه»: منابع posts/projects/pages
    Route::get('/api/builder/post-terms', [PageBuilderController::class, 'postTerms'])->name('builder.post.terms');
    Route::get('/api/builder/post-authors', [PageBuilderController::class, 'postAuthors'])->name('builder.post.authors');
    Route::get('/api/builder/post-search', [PageBuilderController::class, 'postSearch'])->name('builder.post.search');
    Route::get('/api/builder/project-terms', [PageBuilderController::class, 'projectTerms'])->name('builder.project.terms');
    Route::get('/api/builder/project-authors', [PageBuilderController::class, 'projectAuthors'])->name('builder.project.authors');
    Route::get('/api/builder/project-search', [PageBuilderController::class, 'projectSearch'])->name('builder.project.search');
    Route::get('/api/builder/page-search', [PageBuilderController::class, 'pageSearch'])->name('builder.page.search');
});

// Range-aware media streaming — see PageBuilderController::mediaStream()'s
// docblock for why this route exists (php artisan serve doesn't support
// HTTP Range requests for static files, breaking <video> playback).
// 🐛 ۲۰۲۶-۱۱-۱۰: عمومی (بیرون گروه auth/admin). رندرر سایت (pbMediaStreamUrl()) آدرس ویجت «ویدیو» را برای
// همه — از جمله بازدیدکننده‌ی مهمان — به این مسیر می‌برد؛ پشت auth، مهمان 401 می‌گرفت و هیچ ویدیوی کتابخانه‌ی
// رسانه روی سایت منتشرشده پخش نمی‌شد. امن است: فقط فایل‌های زیر storage/app/public (که از /storage از قبل
// عمومی‌اند) با محافظ path traversal سرو می‌شوند.
Route::get('/api/builder/media-stream/{path}', [PageBuilderController::class, 'mediaStream'])
    ->where('path', '.*')
    ->name('builder.media.stream');

// رفرش AJAX واقعیِ «سبد خرید منو» روی سایت منتشرشده (عمومی، بدون نیاز به لاگین — بازدیدکننده‌ی واقعی سایت، نه ادمین)
Route::get('/api/builder/cart-menu-widget-page/{page}', [PageBuilderController::class, 'cartMenuWidgetPage'])->name('builder.cart-menu.widget-page');
// ادامه ۱۷۹ — صفحه‌بندی AJAX واقعیِ ویجت «محصولات» روی سایت منتشرشده (عمومی، بدون نیاز به لاگین — مثل form-submit)
Route::get('/api/builder/products-widget-page/{page}', [PageBuilderController::class, 'productsWidgetPage'])->name('builder.products.widget-page');
// ادامه ۱۸۳ — صفحه‌بندی AJAX واقعیِ «شبکه حلقه» روی سایت منتشرشده (عمومی، بدون نیاز به لاگین — همون الگو)
Route::get('/api/builder/loop-grid-widget-page/{page}', [PageBuilderController::class, 'loopGridWidgetPage'])->name('builder.loop-grid.widget-page');
// ۲۰۲۶-۱۰-۲۰ — صفحه‌بندی AJAX واقعیِ ویجت «نوشته‌ها» روی سایت منتشرشده (عمومی، بدون نیاز به لاگین — همون الگو)
Route::get('/api/builder/posts-widget-page/{page}', [PageBuilderController::class, 'postsWidgetPage'])->name('builder.posts.widget-page');
// ۲۰۲۶-۱۲-۰۹ — نتایج زنده‌ی ویجت «جستجو» (عمومی؛ فقط تنظیمات امضاشده‌ی خود ویجت اجرا می‌شود — Support\SearchWidget::decode)
Route::get('/api/builder/search-results', [PageBuilderController::class, 'searchResults'])
    ->middleware('throttle:120,1')
    ->name('builder.search.results');

// -------------------------------------------------------------------------
// ArtMentor — Header Builder / Footer Builder (پنل ادمین)
// -------------------------------------------------------------------------
Route::prefix('admin')
    ->middleware(['auth', 'admin'])
    ->name('admin.')
    ->group(function () {
        Route::get('header-builder', [HeaderBuilderController::class, 'edit'])->name('header-builder');
        Route::get('header-builder/seed', [HeaderBuilderController::class, 'seed'])->name('header-builder.seed');
        Route::get('footer-builder', [FooterBuilderController::class, 'edit'])->name('footer-builder');
    });
