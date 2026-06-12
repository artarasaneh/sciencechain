<?php

use Illuminate\Support\Facades\Route;
use Modules\Slideshow\Http\Controllers\Admin\SlideshowAdminController;
use Modules\Slideshow\Http\Controllers\Admin\SlideshowSettingController;

Route::prefix('admin/slideshow')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::get('/settings', [SlideshowSettingController::class, 'index'])->name('admin.slideshow.settings');
    Route::post('/settings/install',   [SlideshowSettingController::class, 'install'])->name('admin.slideshow.install');
    Route::post('/settings/uninstall', [SlideshowSettingController::class, 'uninstall'])->name('admin.slideshow.uninstall');
    Route::post('/settings/update',    [SlideshowSettingController::class, 'update'])->name('admin.slideshow.settings.update');

    Route::get('/',              [SlideshowAdminController::class, 'index'])->name('admin.slideshow.index');
    Route::get('/create',        [SlideshowAdminController::class, 'create'])->name('admin.slideshow.create');
    Route::post('/',             [SlideshowAdminController::class, 'store'])->name('admin.slideshow.store');
    Route::get('/{slide}/edit',  [SlideshowAdminController::class, 'edit'])->name('admin.slideshow.edit');
    Route::put('/{slide}',       [SlideshowAdminController::class, 'update'])->name('admin.slideshow.update');
    Route::delete('/{slide}',    [SlideshowAdminController::class, 'destroy'])->name('admin.slideshow.destroy');
});
