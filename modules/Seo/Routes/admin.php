<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoAnalyzeController;
use Modules\Seo\Http\Controllers\SeoRedirectController;
use Modules\Seo\Http\Controllers\SeoSettingsController;

// ماژول سئو — تحلیل زنده (۴a)، تنظیمات (۴b)، ریدایرکت‌ها و ۴۰۴ (۴c)
Route::prefix('admin/seo')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::post('/analyze', [SeoAnalyzeController::class, 'analyze'])->name('admin.seo.analyze');
    Route::get('/settings', [SeoSettingsController::class, 'edit'])->name('admin.seo.settings');
    Route::post('/settings', [SeoSettingsController::class, 'update'])->name('admin.seo.settings.update');

    Route::get('/redirects', [SeoRedirectController::class, 'index'])->name('admin.seo.redirects');
    Route::post('/redirects', [SeoRedirectController::class, 'store'])->name('admin.seo.redirects.store');
    Route::delete('/redirects/{redirect}', [SeoRedirectController::class, 'destroy'])->name('admin.seo.redirects.destroy');

    Route::get('/404', [SeoRedirectController::class, 'notFound'])->name('admin.seo.404');
    Route::delete('/404', [SeoRedirectController::class, 'clearLogs'])->name('admin.seo.404.clear');
    Route::delete('/404/{log}', [SeoRedirectController::class, 'destroyLog'])->name('admin.seo.404.destroy');
});
