<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Http\Controllers\SeoAnalyzeController;
use Modules\Seo\Http\Controllers\SeoBulkController;
use Modules\Seo\Http\Controllers\SeoImportController;
use Modules\Seo\Http\Controllers\SeoIndexStatusController;
use Modules\Seo\Http\Controllers\SeoRedirectController;
use Modules\Seo\Http\Controllers\SeoSettingsController;

// ماژول سئو — تحلیل زنده (۴a)، تنظیمات (۴b)، ریدایرکت‌ها و ۴۰۴ (۴c)، ویرایش گروهی و درون‌ریزی (۴d)
Route::prefix('admin/seo')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::post('/analyze', [SeoAnalyzeController::class, 'analyze'])->name('admin.seo.analyze');
    Route::get('/settings', [SeoSettingsController::class, 'edit'])->name('admin.seo.settings');
    Route::post('/settings', [SeoSettingsController::class, 'update'])->name('admin.seo.settings.update');

    Route::get('/redirects', [SeoRedirectController::class, 'index'])->name('admin.seo.redirects');
    Route::post('/redirects', [SeoRedirectController::class, 'store'])->name('admin.seo.redirects.store');
    // ویرایش، فعال/غیرفعال و درون‌ریزی گروهی CSV (۲۰۲۶-۱۱-۱۴)
    Route::put('/redirects/{redirect}', [SeoRedirectController::class, 'update'])->name('admin.seo.redirects.update');
    Route::post('/redirects/{redirect}/toggle', [SeoRedirectController::class, 'toggle'])->name('admin.seo.redirects.toggle');
    Route::post('/redirects/import', [SeoRedirectController::class, 'import'])->name('admin.seo.redirects.import');
    Route::delete('/redirects/{redirect}', [SeoRedirectController::class, 'destroy'])->name('admin.seo.redirects.destroy');

    // فاز ۴d: ویرایش گروهی + درون‌ریزی از وردپرس
    Route::get('/bulk', [SeoBulkController::class, 'index'])->name('admin.seo.bulk');
    Route::post('/bulk', [SeoBulkController::class, 'update'])->name('admin.seo.bulk.update');
    Route::get('/import', [SeoImportController::class, 'index'])->name('admin.seo.import');
    Route::post('/import', [SeoImportController::class, 'preview'])->name('admin.seo.import.preview');
    Route::post('/import/apply', [SeoImportController::class, 'apply'])->name('admin.seo.import.apply');

    // وضعیت ایندکس در گوگل (۲۰۲۶-۱۱-۱۵) — فقط خواندن از URL Inspection API سرچ کنسول
    Route::get('/index-status', [SeoIndexStatusController::class, 'index'])->name('admin.seo.index-status');
    Route::post('/index-status/connect', [SeoIndexStatusController::class, 'connect'])->name('admin.seo.index-status.connect');
    Route::post('/index-status/sync', [SeoIndexStatusController::class, 'sync'])->name('admin.seo.index-status.sync');
    Route::post('/index-status/scan', [SeoIndexStatusController::class, 'scan'])->name('admin.seo.index-status.scan');
    Route::post('/index-status/{status}/recheck', [SeoIndexStatusController::class, 'recheck'])->name('admin.seo.index-status.recheck');
    Route::get('/index-status/export', [SeoIndexStatusController::class, 'export'])->name('admin.seo.index-status.export');

    Route::get('/404', [SeoRedirectController::class, 'notFound'])->name('admin.seo.404');
    Route::delete('/404', [SeoRedirectController::class, 'clearLogs'])->name('admin.seo.404.clear');
    Route::delete('/404/{log}', [SeoRedirectController::class, 'destroyLog'])->name('admin.seo.404.destroy');
});
