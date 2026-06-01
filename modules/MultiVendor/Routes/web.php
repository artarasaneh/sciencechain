<?php

use Illuminate\Support\Facades\Route;
use Modules\MultiVendor\Http\Controllers\Admin\CommissionController;
use Modules\MultiVendor\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use Modules\MultiVendor\Http\Controllers\Admin\VendorController as AdminVendorController;
use Modules\MultiVendor\Http\Controllers\Front\VendorShopController;
use Modules\MultiVendor\Http\Controllers\Vendor\DashboardController;
use Modules\MultiVendor\Http\Controllers\Vendor\EarningsController;
use Modules\MultiVendor\Http\Controllers\Vendor\OrderController;
use Modules\MultiVendor\Http\Controllers\Vendor\PayoutController;
use Modules\MultiVendor\Http\Controllers\Vendor\ProductController;
use Modules\MultiVendor\Http\Controllers\Vendor\RegisterController;
use Modules\MultiVendor\Http\Controllers\Vendor\ReviewController;
use Modules\MultiVendor\Http\Controllers\Vendor\SettingsController;

// ─── پنل ادمین ────────────────────────────────────────────────────────────────
Route::prefix('admin/vendors')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.vendors.')
    ->group(function () {
        Route::get('/',                                          [AdminVendorController::class, 'index'])->name('index');
        Route::get('/{vendor}',                                  [AdminVendorController::class, 'show'])->name('show');
        Route::get('/{vendor}/edit',                             [AdminVendorController::class, 'edit'])->name('edit');
        Route::patch('/{vendor}',                                [AdminVendorController::class, 'update'])->name('update');
        Route::post('/{vendor}/approve',                         [AdminVendorController::class, 'approve'])->name('approve');
        Route::post('/{vendor}/reject',                          [AdminVendorController::class, 'reject'])->name('reject');
        Route::post('/{vendor}/suspend',                         [AdminVendorController::class, 'suspend'])->name('suspend');
        Route::post('/{vendor}/reactivate',                      [AdminVendorController::class, 'reactivate'])->name('reactivate');
    });

Route::prefix('admin/commissions')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.commissions.')
    ->group(function () {
        Route::get('/',                                          [CommissionController::class, 'index'])->name('index');
        Route::post('/clear-due',                                [CommissionController::class, 'clearDue'])->name('clear-due');
        Route::post('/rules',                                    [CommissionController::class, 'storeRule'])->name('rules.store');
        Route::delete('/rules/{rule}',                           [CommissionController::class, 'destroyRule'])->name('rules.destroy');
    });

Route::prefix('admin/payouts')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.payouts.')
    ->group(function () {
        Route::get('/',                                          [AdminPayoutController::class, 'index'])->name('index');
        Route::post('/{payout}/process',                         [AdminPayoutController::class, 'process'])->name('process');
        Route::post('/{payout}/fail',                            [AdminPayoutController::class, 'fail'])->name('fail');
    });

// ─── ثبت‌نام فروشنده (بدون VendorMiddleware) ─────────────────────────────────
Route::middleware(['web', 'auth'])
    ->name('vendor.')
    ->group(function () {
        Route::get('/vendor/register',  [RegisterController::class, 'showForm'])->name('register');
        Route::post('/vendor/register', [RegisterController::class, 'register'])->name('register.store');
        Route::get('/vendor/pending',   [DashboardController::class, 'pending'])->name('pending');
        Route::get('/vendor/suspended', [DashboardController::class, 'suspended'])->name('suspended');
    });

// ─── پنل فروشنده ─────────────────────────────────────────────────────────────
Route::prefix('vendor')
    ->middleware(['web', 'auth', 'vendor'])
    ->name('vendor.')
    ->group(function () {
        Route::get('/dashboard',                                 [DashboardController::class,  'index'])->name('dashboard');

        Route::resource('products', ProductController::class)->except(['show']);

        Route::get('/orders',                                    [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}',                            [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status',                   [OrderController::class, 'updateStatus'])->name('orders.update-status');

        Route::get('/earnings',                                  [EarningsController::class, 'index'])->name('earnings.index');

        Route::get('/payouts',                                   [PayoutController::class, 'index'])->name('payouts.index');
        Route::post('/payouts',                                  [PayoutController::class, 'store'])->name('payouts.store');

        Route::get('/reviews',                                   [ReviewController::class, 'index'])->name('reviews.index');

        Route::get('/settings',                                  [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings',                                 [SettingsController::class, 'update'])->name('settings.update');
    });

// ─── صفحه عمومی فروشنده ──────────────────────────────────────────────────────
Route::middleware('web')
    ->name('shops.')
    ->group(function () {
        Route::get('/shops/{slug}',                              [VendorShopController::class, 'show'])->name('show');
    });
