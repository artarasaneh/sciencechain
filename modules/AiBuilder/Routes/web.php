<?php

use Illuminate\Support\Facades\Route;
use Modules\AiBuilder\Http\Controllers\Admin\AiBuilderController;

Route::prefix('admin/ai-builder')
    ->middleware(['auth', 'admin'])
    ->name('admin.ai-builder.')
    ->group(function () {
        Route::get('/', [AiBuilderController::class, 'index'])->name('index');
        Route::post('/preview', [AiBuilderController::class, 'preview'])->name('preview');
        Route::post('/apply', [AiBuilderController::class, 'apply'])->name('apply');
        Route::post('/agent', [AiBuilderController::class, 'agent'])->name('agent');
    });
