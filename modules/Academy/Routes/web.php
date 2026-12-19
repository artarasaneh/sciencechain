<?php

use Illuminate\Support\Facades\Route;
use Modules\Academy\Http\Controllers\Admin\CourseEditorController;
use Modules\Academy\Http\Controllers\Front\AcademyOrderController;
use Modules\Academy\Http\Controllers\Instructor\DashboardController;
use Modules\Academy\Http\Controllers\Instructor\CourseImageController;
use Modules\Academy\Http\Controllers\Instructor\ImpersonationController;
use Modules\Academy\Http\Controllers\Front\CourseCommentController;
use Modules\Academy\Http\Controllers\Front\CatalogController;
use Modules\Academy\Http\Controllers\Front\CourseController;
use Modules\Academy\Http\Controllers\Front\CourseVideoController;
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

Route::get('academy/media/introduction/{course}', [CourseVideoController::class, 'introduction'])
    ->whereNumber('course')->name('academy.media.intro');
Route::get('academy/media/lessons/{lesson}', [CourseVideoController::class, 'lesson'])
    ->whereNumber('lesson')->name('academy.media.lesson');

// مهمانی که دکمه را بزند به ورود می‌رود و بعد به همان صفحه‌ی دوره برمی‌گردد (intended = آدرس قبلی در POST)
Route::middleware('auth')->group(function () use ($academyCourse) {
    Route::post($academyCourse . '/{slug}/comments', [CourseCommentController::class, 'store'])
        ->middleware('throttle:5,1')->name('academy.comments.store');
    Route::post('account/academy/impersonation/stop', [ImpersonationController::class, 'stop'])->name('academy.impersonation.stop');

    Route::post($academyCourse . '/{slug}/enroll', [CourseController::class, 'enroll'])->name('academy.enroll');
    Route::post($academyCourse . '/{slug}/buy', [CourseController::class, 'buy'])->name('academy.buy');
    Route::post($academyCourse . '/{slug}/learn/{lesson}/complete', [LearnController::class, 'complete'])
        ->whereNumber('lesson')->name('academy.lesson.complete');
    Route::post($academyCourse . '/{slug}/learn/{lesson}/position', [LearnController::class, 'position'])
        ->whereNumber('lesson')->middleware('throttle:120,1')->name('academy.lesson.position');
    Route::get('account/courses', [MyCoursesController::class, 'index'])->name('academy.account.courses');

    Route::get('account/academy/orders', [AcademyOrderController::class, 'history'])->name('academy.orders.index');
    Route::get('account/academy/orders/{order}', [AcademyOrderController::class, 'show'])->name('academy.orders.show');
    Route::post('account/academy/orders/{order}/bale', [AcademyOrderController::class, 'beginBale'])
        ->middleware('throttle:10,1')->name('academy.orders.bale');
    Route::post('account/academy/orders/{order}/bale/status', [AcademyOrderController::class, 'refreshBale'])
        ->middleware('throttle:5,1')->name('academy.orders.bale.status');
    Route::post('account/academy/orders/{order}/receipt', [AcademyOrderController::class, 'submit'])->name('academy.orders.submit');

    Route::prefix('account/academy/instructor')->name('academy.instructor.')->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('index');
        Route::get('courses/create', [DashboardController::class, 'create'])->name('courses.create');
        Route::post('courses', [CourseEditorController::class, 'storeForInstructor'])->name('courses.store');
        Route::get('orders', [DashboardController::class, 'orders'])->name('orders.index');
        Route::get('students', [DashboardController::class, 'students'])->name('students.index');
        Route::get('draft/images', [CourseImageController::class, 'picker'])->middleware('throttle:60,1')->name('media.draft-picker');
        Route::post('draft/images', [CourseImageController::class, 'store'])->middleware('throttle:20,1')->name('media.draft-store');
        Route::get('courses/{course}/images', [CourseImageController::class, 'picker'])
            ->whereNumber('course')->middleware('throttle:60,1')->name('media.picker');
        Route::post('courses/{course}/images', [CourseImageController::class, 'store'])
            ->whereNumber('course')->middleware('throttle:20,1')->name('media.store');
        Route::get('courses/{course}', [DashboardController::class, 'edit'])->name('courses.edit')->whereNumber('course');
        Route::controller(CourseEditorController::class)->prefix('courses/{course}')
            ->where(['course' => '[0-9]+'])->group(function (): void {
                Route::patch('/', 'updateContent')->name('courses.update');
                Route::post('sections', 'storeSection')->name('sections.store');
                Route::patch('sections/{section}', 'updateSection')->name('sections.update')->whereNumber('section');
                Route::post('lessons', 'storeLesson')->name('lessons.store');
                Route::patch('lessons/{lesson}', 'updateLesson')->name('lessons.update')->whereNumber('lesson');
            });
    });
});
