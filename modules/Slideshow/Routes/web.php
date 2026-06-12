<?php

use Illuminate\Support\Facades\Route;
use Modules\Slideshow\Http\Controllers\Front\SlideshowController;

Route::get('/slideshow-data', [SlideshowController::class, 'index'])
    ->name('slideshow.index');
