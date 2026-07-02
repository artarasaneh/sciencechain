<?php

use Illuminate\Support\Facades\Route;
use Modules\Aggregator\Http\Controllers\Admin\ApprovalController;
use Modules\Aggregator\Http\Controllers\Front\PublicCatalogController;
use Modules\Aggregator\Http\Controllers\Front\PublicProductController;
use Modules\Aggregator\Http\Controllers\ImportStatusController;
use Modules\Aggregator\Http\Controllers\SiteController;
use Modules\Aggregator\Http\Controllers\SiteProductController;

// ─── فهرست و صفحه عمومی محصول تجمیع‌شده — فقط سایت‌های active + is_visible ──
Route::get('/products', [PublicCatalogController::class, 'index'])
    ->middleware('web')
    ->name('aggregator.products.index');

Route::get('/products/{slug}', [PublicProductController::class, 'show'])
    ->middleware('web')
    ->name('aggregator.products.show');

// ─── پنل فروشنده — معرفی سایت، چرخش کلید، مدیریت نمایش محصولات ─────────────
Route::prefix('seller/aggregator')
    ->middleware(['web', 'auth'])
    ->name('aggregator.sites.')
    ->group(function () {
        Route::get('/sites', [SiteController::class, 'index'])->name('index');
        Route::get('/sites/create', [SiteController::class, 'create'])->name('create');
        Route::post('/sites', [SiteController::class, 'store'])->name('store');
        Route::post('/sites/{site}/regenerate-key', [SiteController::class, 'regenerateKey'])->name('regenerate-key');

        Route::get('/sites/{site}/products', [SiteProductController::class, 'index'])->name('products.index');
        Route::post('/sites/{site}/products/{product}/toggle-visibility', [SiteProductController::class, 'toggleVisibility'])
            ->name('products.toggle-visibility');
    });

// ─── پنل ادمین — تایید/رد سایت‌ها + مدیریت نمایش محصولات ───────────────────
Route::prefix('admin/aggregator')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.sites.')
    ->group(function () {
        Route::get('/sites', [ApprovalController::class, 'index'])->name('index');
        Route::get('/sites/{site}', [ApprovalController::class, 'show'])->name('show');
        Route::post('/sites/{site}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/sites/{site}/reject', [ApprovalController::class, 'reject'])->name('reject');
        Route::post('/sites/{site}/products/{product}/toggle-visibility', [ApprovalController::class, 'toggleProductVisibility'])
            ->name('products.toggle-visibility');
    });

// ─── import-status (بخش ۵.۳) — مصرف داخلی/ادمین، auth با session نه HMAC ──
Route::get('/api/v1/aggregator/sites/{siteId}/import-status', ImportStatusController::class)
    ->middleware(['web', 'auth', 'admin'])
    ->name('aggregator.import-status');
