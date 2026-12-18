<?php

use Illuminate\Support\Facades\Route;
use Modules\SmsLogin\Http\Controllers\ContactController;

Route::prefix('login/mobile')->name('sms-login.')->controller(ContactController::class)
    ->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::post('send', 'send')->middleware('throttle:10,1')->name('send')->block(15, 15);
        Route::post('verify', 'verify')->middleware('throttle:12,1')->name('verify')->block(15, 15);
        Route::post('restart', 'restart')->name('restart')->block(15, 15);
    });
