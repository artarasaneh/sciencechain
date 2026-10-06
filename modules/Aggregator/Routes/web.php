<?php

use Illuminate\Support\Facades\Route;
use Modules\Aggregator\Http\Controllers\Admin\ApprovalController;
use Modules\Aggregator\Http\Controllers\Admin\CategoryController;
use Modules\Aggregator\Http\Controllers\Admin\CsvImportController;
use Modules\Aggregator\Http\Controllers\Admin\ManualProductController;
use Modules\Aggregator\Http\Controllers\Admin\MergeRequestController as AdminMergeRequestController;
use Modules\Aggregator\Http\Controllers\Admin\PrimaryStoreSettingsController;
use Modules\Aggregator\Http\Controllers\Front\PublicCatalogController;
use Modules\Aggregator\Http\Controllers\Front\PublicCategoryController;
use Modules\Aggregator\Http\Controllers\Front\PublicProductController;
use Modules\Aggregator\Http\Controllers\ImportStatusController;
use Modules\Aggregator\Http\Controllers\MergeRequestController;
use Modules\Aggregator\Http\Controllers\ProductMatchingController;
use Modules\Aggregator\Http\Controllers\SiteController;
use Modules\Aggregator\Http\Controllers\SiteProductController;

// ─── فهرست و صفحه عمومی محصول تجمیع‌شده — فقط سایت‌های active + is_visible ──
Route::get('/products', [PublicCatalogController::class, 'index'])
    ->middleware('web')
    ->name('aggregator.products.index');

// فاز ۰۷ (پیگیری) — /product-categories/{slug} به‌جای /products/category/{slug}
// چون آدرس واقعی سایت قدیمی Botble دقیقاً همین پیشوند بود
// (touchvitrin.com/product-categories/{slug} — طبق legacy_slugs.prefix)؛
// این تغییر یعنی آدرس‌های ایندکس‌شده‌ی قدیمی گوگل روی سایت جدید هم عیناً کار
// می‌کنند، به شرطی که slug واقعی هم حفظ شده باشد (رجوع به fix همین فاز در
// ImportCategoryTreeCommand). یک بخشی و کاملاً مجزا از الگوی /products —
// امکان تداخل با /products یا /products/{slug} وجود ندارد
Route::get('/product-categories/{slug}', [PublicCategoryController::class, 'show'])
    ->middleware('web')
    ->name('aggregator.products.category');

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
        Route::post('/sites/{site}/products/bulk-visibility', [SiteProductController::class, 'bulkUpdateVisibility'])
            ->name('products.bulk-visibility');

        Route::get('/sites/{site}/products/{product}/matching', [ProductMatchingController::class, 'show'])
            ->name('products.matching.show');
        Route::post('/sites/{site}/products/{product}/matching/request', [ProductMatchingController::class, 'requestMerge'])
            ->name('products.matching.request');
    });

// ─── پنل فروشنده — درخواست‌های اتصال (merge requests) که مقصدشان یکی از
// canonical productهای این فروشنده است — تایید/رد مالک (فاز ۲، بخش ۲.D) ─────
Route::prefix('seller/aggregator/merge-requests')
    ->middleware(['web', 'auth'])
    ->name('aggregator.merge-requests.')
    ->group(function () {
        Route::get('/', [MergeRequestController::class, 'index'])->name('index');
        Route::post('/{mergeRequest}/approve', [MergeRequestController::class, 'approve'])->name('approve');
        Route::post('/{mergeRequest}/reject', [MergeRequestController::class, 'reject'])->name('reject');
    });

// ─── /seller/aggregator بدون ادامه مسیر — حدس طبیعی کاربر برای داشبورد؛ قبلاً
// هیچ route ای برایش ثبت نشده بود و ۴۰۴ واقعی می‌داد ────────────────────────
Route::redirect('/seller/aggregator', '/seller/aggregator/sites')->middleware(['web', 'auth']);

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
        Route::post('/sites/{site}/products/bulk-visibility', [ApprovalController::class, 'bulkUpdateProductVisibility'])
            ->name('products.bulk-visibility');
    });

// ─── پنل ادمین — لینک‌های ثابت منو به CRUD محصولات فروشگاه اصلی، بدون نیاز به
// دانستن site id از قبل (سایدبار نمی‌تواند {site} را در زمان رندر پر کند) ──
Route::get('/admin/aggregator/primary-store/manual-products', [ManualProductController::class, 'redirectToPrimaryStore'])
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.primary-store.manual-products');

Route::get('/admin/aggregator/primary-store/manual-products/create', [ManualProductController::class, 'redirectToPrimaryStoreCreate'])
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.primary-store.manual-products.create');

// ─── پنل ادمین — تنظیمات فروشگاه اصلی (site_name/site_url) — فاز ۴، بخش ۲.B ─
Route::prefix('admin/aggregator/primary-store/settings')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.primary-store.settings.')
    ->group(function () {
        Route::get('/', [PrimaryStoreSettingsController::class, 'edit'])->name('edit');
        Route::put('/', [PrimaryStoreSettingsController::class, 'update'])->name('update');
    });

// ─── پنل ادمین — ورود گروهی (CSV) محصولات فروشگاه اصلی — فاز ۴، بخش ۲.C ────
Route::prefix('admin/aggregator/primary-store/csv-import')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.primary-store.csv-import.')
    ->group(function () {
        Route::get('/', [CsvImportController::class, 'create'])->name('create');
        Route::get('/sample', [CsvImportController::class, 'sample'])->name('sample');
        Route::post('/preview', [CsvImportController::class, 'preview'])->name('preview');
        Route::get('/{batch}/preview', [CsvImportController::class, 'previewShow'])->name('preview.show');
        Route::post('/{batch}/commit', [CsvImportController::class, 'commit'])->name('commit');
        Route::get('/{batch}/status', [CsvImportController::class, 'status'])->name('status');
    });

// ─── پنل ادمین — CRUD دستی محصولات برای سایت‌های manual (فروشگاه اصلی و
// مشابه — فاز ۳، بخش ۲.D). عمداً به یک site خاص hardcode نشده؛ کنترلر خودش
// abort_unless(connection_type === 'manual') را بررسی می‌کند ────────────────
Route::prefix('admin/aggregator/sites/{site}/manual-products')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.manual-products.')
    ->group(function () {
        Route::get('/', [ManualProductController::class, 'index'])->name('index');
        Route::get('/create', [ManualProductController::class, 'create'])->name('create');
        Route::post('/', [ManualProductController::class, 'store'])->name('store');
        Route::get('/{product}/edit', [ManualProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [ManualProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ManualProductController::class, 'destroy'])->name('destroy');
    });

// ─── پنل ادمین — مدیریت درخت دسته‌بندی ساختاریافته (فاز ۶، بخش ۲.D) ────────
Route::prefix('admin/aggregator/categories')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.categories.')
    ->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::get('/create', [CategoryController::class, 'create'])->name('create');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
        Route::post('/{category}/move', [CategoryController::class, 'move'])->name('move');
    });

// ─── پنل ادمین — بررسی نهایی merge requestها + لغو اتصال (فاز ۲، بخش ۲.D) ──
Route::prefix('admin/aggregator/merge-requests')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.aggregator.merge-requests.')
    ->group(function () {
        Route::get('/', [AdminMergeRequestController::class, 'index'])->name('index');
        Route::post('/{mergeRequest}/approve', [AdminMergeRequestController::class, 'approve'])->name('approve');
        Route::post('/{mergeRequest}/reject', [AdminMergeRequestController::class, 'reject'])->name('reject');
        Route::post('/{mergeRequest}/unlink', [AdminMergeRequestController::class, 'unlink'])->name('unlink');
    });

// ─── import-status (بخش ۵.۳) — مصرف داخلی/ادمین، auth با session نه HMAC ──
Route::get('/api/v1/aggregator/sites/{siteId}/import-status', ImportStatusController::class)
    ->middleware(['web', 'auth', 'admin'])
    ->name('aggregator.import-status');
