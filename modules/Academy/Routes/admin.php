<?php

use Illuminate\Support\Facades\Route;
use Modules\Academy\Http\Controllers\Admin\CourseEditorController;

Route::middleware(['auth', 'admin'])
    ->prefix('admin/academy')
    ->name('admin.academy.')
    ->controller(CourseEditorController::class)
    ->group(function (): void {
        Route::get('courses', 'index')->name('courses.index');
        Route::get('courses/{course}/edit', 'edit')->name('courses.edit')->whereNumber('course');
        Route::post('products/{product}/course', 'store')->name('products.course.store')->whereNumber('product');

        Route::prefix('courses/{course}')->where(['course' => '[0-9]+'])->group(function (): void {
            Route::patch('/', 'update')->name('courses.update');
            Route::post('sections', 'storeSection')->name('sections.store');
            Route::patch('sections/{section}', 'updateSection')->name('sections.update')->whereNumber('section');
            Route::post('lessons', 'storeLesson')->name('lessons.store');
            Route::patch('lessons/{lesson}', 'updateLesson')->name('lessons.update')->whereNumber('lesson');
        });
    });
