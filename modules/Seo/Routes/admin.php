<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoAnalyzeController;
use Modules\Seo\Http\Controllers\SeoSettingsController;

// ماژول سئو — تحلیل زنده‌ی جعبه‌ی سئو (فاز ۴a) + صفحه‌ی تنظیمات (فاز ۴b)
Route::prefix('admin/seo')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::post('/analyze', [SeoAnalyzeController::class, 'analyze'])->name('admin.seo.analyze');
    Route::get('/settings', [SeoSettingsController::class, 'edit'])->name('admin.seo.settings');
    Route::post('/settings', [SeoSettingsController::class, 'update'])->name('admin.seo.settings.update');
});
