<?php

use Illuminate\Support\Facades\Route;
use Modules\Aggregator\Http\Controllers\HandshakeController;
use Modules\Aggregator\Http\Controllers\SyncController;

// درگاه‌های TouchVers — بدون session/CSRF، تایید با HMAC (middleware: agg.signature)
Route::prefix('api/v1/aggregator')
    ->name('aggregator.api.')
    ->group(function () {
        Route::post('/handshake', HandshakeController::class)
            ->middleware('agg.signature:handshake')
            ->name('handshake');

        Route::post('/sync/products', SyncController::class)
            ->middleware(['throttle:aggregator-sync', 'agg.signature:incremental_sync'])
            ->name('sync.products');
    });
