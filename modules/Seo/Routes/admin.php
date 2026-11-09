<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoAnalyzeController;

// تحلیل زنده‌ی جعبه‌ی سئو (ماژول سئو، فاز ۴a)
Route::prefix('admin/seo')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::post('/analyze', [SeoAnalyzeController::class, 'analyze'])->name('admin.seo.analyze');
});
