<?php

use Illuminate\Support\Facades\Route;
use Modules\BalePay\Http\Controllers\BalePayController;
use Modules\BalePay\Http\Controllers\BaleWebhookController;

// صفحه‌ی پرداخت (داخل گروه web — loadRoutesFrom آن را اضافه نمی‌کند)
Route::middleware('web')->group(function () {
    Route::get('payment/bale/{payment_ref}', [BalePayController::class, 'show'])->name('bale-pay.pay');
});

// وب‌هوک بازو — بدون session/CSRF، چون سرور بله صدایش می‌زند نه مرورگر
Route::post('webhooks/bale/{secret}', BaleWebhookController::class)->name('bale-pay.webhook');
