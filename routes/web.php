<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Front\CategoryController;
use App\Http\Controllers\Front\CommentController;
use App\Http\Controllers\Front\FeedController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\PageController;
use App\Http\Controllers\Front\PostController;
use App\Http\Controllers\Front\SearchController;
use App\Http\Controllers\Front\SitemapController;
use App\Http\Controllers\Front\TagController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// -------------------------------------------------------------------------
// سایت عمومی
// -------------------------------------------------------------------------

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/blog', [PostController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [PostController::class, 'show'])->name('blog.show');

Route::get('/category/{slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/tag/{slug}', [TagController::class, 'show'])->name('tag.show');

Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');

// کامنت‌ها فقط برای کاربران لاگین‌شده
Route::post('/comments', [CommentController::class, 'store'])
    ->middleware('auth')
    ->name('comments.store');

// فیدها
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/feed', [FeedController::class, 'index'])->name('feed');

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

        // دیدگاه‌ها (بدون create و store چون از فرانت‌اند ثبت می‌شوند)
        Route::post('comments/{comment}/approve', [AdminCommentController::class, 'approve'])
            ->name('comments.approve');
        Route::post('comments/{comment}/spam', [AdminCommentController::class, 'markAsSpam'])
            ->name('comments.spam');
        Route::resource('comments', AdminCommentController::class)
            ->except(['create', 'store']);

        // صفحات
        Route::resource('pages', AdminPageController::class);

        // رسانه (فقط لیست، آپلود، حذف)
        Route::resource('media', MediaController::class)
            ->only(['index', 'store', 'destroy']);

        // کاربران
        Route::resource('users', UserController::class);

        // تنظیمات
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');

        // پروفایل ادمین
        Route::get('profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AdminProfileController::class, 'update'])->name('profile.update');
    });

require __DIR__.'/auth.php';
