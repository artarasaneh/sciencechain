<?php

use Illuminate\Support\Facades\Route;
use Modules\BalePay\Http\Controllers\Admin\BaleSettingsController;
use Modules\BalePay\Http\Controllers\BalePayController;
use Modules\BalePay\Http\Controllers\BaleWebhookController;

// صفحه‌ی پرداخت (داخل گروه web — loadRoutesFrom آن را اضافه نمی‌کند)
Route::middleware('web')->group(function () {
    Route::get('payment/bale/{payment_ref}', [BalePayController::class, 'show'])->name('bale-pay.pay');
});

// وب‌هوک بازو — بدون session/CSRF، چون سرور بله صدایش می‌زند نه مرورگر
Route::post('webhooks/bale/{secret}', BaleWebhookController::class)->name('bale-pay.webhook');

// پنل ادمین: فروشگاه ‹ تنظیمات بله‌پی — ۲۰۲۶-۱۲-۰۷
Route::prefix('admin/bale-pay')
    ->middleware(['web', 'auth', 'admin'])
    ->name('admin.bale-pay.')
    ->group(function () {
        Route::get('settings', [BaleSettingsController::class, 'edit'])->name('settings');
        Route::post('settings', [BaleSettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/webhook', [BaleSettingsController::class, 'registerWebhook'])->name('settings.webhook');
        Route::post('settings/webhook-info', [BaleSettingsController::class, 'webhookInfo'])->name('settings.webhook-info');
    });
