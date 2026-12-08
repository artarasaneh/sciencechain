<?php

use Illuminate\Support\Facades\Route;
use Modules\Academy\Http\Controllers\Front\CatalogController;
use Modules\Academy\Http\Controllers\Front\CourseController;
use Modules\Academy\Http\Controllers\Front\LearnController;
use Modules\Academy\Http\Controllers\Front\MyCoursesController;
use Modules\Academy\Support\AcademyPermalinks;

/*
 * صفحه‌های سایت ماژول آموزش. پایه‌ها از تنظیمات می‌آیند (Support/AcademyPermalinks)؛ با پیش‌فرض‌ها:
 * /courses، /course-category/{slug}، /course/{slug}. این فایل داخل گروه web بارگذاری می‌شود
 * (AcademyServiceProvider) چون loadRoutesFrom آن را خودکار اضافه نمی‌کند.
 */

$academyCatalog = AcademyPermalinks::catalogBase();
$academyCourse = AcademyPermalinks::courseBase();
$academyCategory = AcademyPermalinks::categoryBase();

Route::get($academyCatalog, [CatalogController::class, 'index'])->name('academy.catalog');
Route::get($academyCategory . '/{slug}', [CatalogController::class, 'category'])->name('academy.category');
Route::get($academyCourse . '/{slug}', [CourseController::class, 'show'])->name('academy.course');

// جلسه‌ی پیش‌نمایش برای مهمان هم باز است؛ بقیه را کنترلر می‌سنجد (مهمان ⇐ ورود)
Route::get($academyCourse . '/{slug}/learn/{lesson?}', [LearnController::class, 'show'])
    ->whereNumber('lesson')->name('academy.learn');

// مهمانی که دکمه را بزند به ورود می‌رود و بعد به همان صفحه‌ی دوره برمی‌گردد (intended = آدرس قبلی در POST)
Route::middleware('auth')->group(function () use ($academyCourse) {
    Route::post($academyCourse . '/{slug}/enroll', [CourseController::class, 'enroll'])->name('academy.enroll');
    Route::post($academyCourse . '/{slug}/buy', [CourseController::class, 'buy'])->name('academy.buy');
    Route::post($academyCourse . '/{slug}/learn/{lesson}/complete', [LearnController::class, 'complete'])
        ->whereNumber('lesson')->name('academy.lesson.complete');
    Route::post($academyCourse . '/{slug}/learn/{lesson}/position', [LearnController::class, 'position'])
        ->whereNumber('lesson')->middleware('throttle:120,1')->name('academy.lesson.position');
    Route::get('account/courses', [MyCoursesController::class, 'index'])->name('academy.account.courses');
});
