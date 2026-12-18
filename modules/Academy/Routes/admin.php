<?php

use App\Http\Controllers\Admin\TeamMemberController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;
use Modules\Academy\Http\Controllers\Admin\CourseCommentController;
use Modules\Academy\Http\Controllers\Admin\CourseEditorController;
use Modules\Academy\Http\Controllers\Admin\CourseManagementController;

use Modules\Academy\Http\Controllers\Admin\InstructorController;
use Modules\Academy\Http\Controllers\Front\AcademyOrderController;
use Modules\Academy\Http\Controllers\Instructor\ImpersonationController;

Route::middleware(['auth', 'admin'])
    ->prefix('admin/academy')
    ->name('admin.academy.')
    ->controller(CourseEditorController::class)
    ->group(function (): void {
        Route::get('courses', [CourseManagementController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}/edit', 'edit')->name('courses.edit')->whereNumber('course');
        Route::get('courses/create', 'create')->name('courses.create');
        Route::post('courses', 'store')->name('courses.store');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('instructors', [InstructorController::class, 'index'])->name('instructors.index');
        Route::get('instructors/export', [InstructorController::class, 'export'])->name('instructors.export');
        Route::get('instructors/{member}/access', [InstructorController::class, 'access'])->whereNumber('member')->name('instructors.access');
        Route::get('instructors/create', [TeamMemberController::class, 'create'])->name('instructors.create');
        Route::post('instructors', [TeamMemberController::class, 'store'])->name('instructors.store');
        Route::get('instructors/{team}/edit', [TeamMemberController::class, 'edit'])->name('instructors.edit');
        Route::put('instructors/{team}/profile', [TeamMemberController::class, 'update'])->name('instructors.profile');
        Route::patch('instructors/{member}', [InstructorController::class, 'update'])->name('instructors.update');
        Route::post('instructors/{member}/impersonate', [ImpersonationController::class, 'start'])
            ->whereNumber('member')->middleware('throttle:10,1')->name('instructors.impersonate');
        Route::get('comments', [CourseCommentController::class, 'index'])->name('comments.index');
        Route::patch('comments/settings', [CourseCommentController::class, 'settings'])->name('comments.settings');
        Route::patch('comments/{comment}', [CourseCommentController::class, 'update'])->whereNumber('comment')->name('comments.update');
        Route::get('orders', [AcademyOrderController::class, 'adminIndex'])->name('orders.index');
        Route::get('orders/{order}/receipt', [AcademyOrderController::class, 'receipt'])->name('orders.receipt');
        Route::post('orders/{order}/approve', [AcademyOrderController::class, 'approve'])->name('orders.approve');

        Route::prefix('courses/{course}')->where(['course' => '[0-9]+'])->group(function (): void {
            Route::patch('/', 'update')->name('courses.update');
            Route::patch('publication', [CourseManagementController::class, 'publication'])->name('courses.publication');
            Route::get('students', [CourseManagementController::class, 'students'])->name('courses.students');
            Route::get('statistics', [CourseManagementController::class, 'statistics'])->name('courses.statistics');
            Route::get('communication/{channel}', [CourseManagementController::class, 'compose'])
                ->whereIn('channel', ['announcement', 'email'])->name('courses.compose');
            Route::post('communication/{channel}', [CourseManagementController::class, 'send'])
                ->whereIn('channel', ['announcement', 'email'])->name('courses.send');
            Route::delete('/', [CourseManagementController::class, 'destroy'])->name('courses.destroy');
            Route::post('sections', 'storeSection')->name('sections.store');
            Route::patch('sections/{section}', 'updateSection')->name('sections.update')->whereNumber('section');
            Route::post('lessons', 'storeLesson')->name('lessons.store');
            Route::patch('lessons/{lesson}', 'updateLesson')->name('lessons.update')->whereNumber('lesson');
        });
    });
