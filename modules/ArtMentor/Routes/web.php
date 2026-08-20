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
Route::post('/form-submit', [FormSubmitController::class, 'submit'])->name('form.submit');

// -------------------------------------------------------------------------
// ArtMentor — ویرایشگر JSON config
// -------------------------------------------------------------------------
Route::prefix('builder')->name('builder.')->group(function () {
    Route::get('/{page}', [PageBuilderController::class, 'edit'])->name('edit');
});

// ArtMentor برای پست‌ها
Route::get('/builder-post/{post}', [PostBuilderController::class, 'edit'])->name('post-builder.edit');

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
