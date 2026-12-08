<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Services\ProgressService;

/**
 * ماژول آموزش، پایه (۲۰۲۶-۱۲-۰۷): ثبت‌نام، مهلت دسترسی، تمدید، لغو، پیشرفت، گواهی و نگاشت
 * شناسه‌ی قدیمی. پل فروشگاه در `AcademyShopSyncTest` است.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
});

/** دوره‌ی منتشرشده با تنظیمات دلخواه. */
function acdCourse(array $attrs = []): Course
{
    return Course::create($attrs + [
        'title' => 'دوره‌ی آزمایشی', 'slug' => 'acd-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'is_free' => false, 'access_days' => null,
    ]);
}

/** جلسه برای یک دوره. */
function acdLesson(Course $course, array $attrs = []): CourseLesson
{
    return CourseLesson::create($attrs + [
        'course_id' => $course->id, 'title' => 'جلسه', 'type' => CourseLesson::TYPE_VIDEO,
        'status' => CourseLesson::STATUS_PUBLISHED, 'media' => ['provider' => 'external', 'url' => 'https://files.example.test/a.mp4'],
    ]);
}

function acdEnrollments(): EnrollmentService
{
    return app(EnrollmentService::class);
}

it('creates all eight tables, and running the migrations again changes nothing', function () {
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    foreach (['course_categories', 'courses', 'course_sections', 'course_lessons', 'course_enrollments',
        'course_lesson_progress', 'course_certificates', 'academy_legacy_map'] as $table) {
        expect(Schema::hasTable($table))->toBeTrue();
    }
});

it('gives lifetime access for a free course with one click', function () {
    $user = User::factory()->create();
    $course = acdCourse(['is_free' => true]);

    $enrollment = acdEnrollments()->enrollFree($user, $course);

    expect($enrollment->source)->toBe(CourseEnrollment::SOURCE_FREE)
        ->and($enrollment->expires_at)->toBeNull()
        ->and(acdEnrollments()->hasAccess($user, $course))->toBeTrue();
});

it('refuses a one-click enrollment in a paid or unpublished course', function () {
    $user = User::factory()->create();

    expect(fn () => acdEnrollments()->enrollFree($user, acdCourse()))->toThrow(DomainException::class)
        ->and(fn () => acdEnrollments()->enrollFree($user, acdCourse(['is_free' => true, 'status' => Course::STATUS_DRAFT])))
        ->toThrow(DomainException::class);
});

it('ends access when the course access days pass', function () {
    $user = User::factory()->create();
    $course = acdCourse(['access_days' => 30]);

    $enrollment = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_MANUAL);
    expect($enrollment->expires_at->toDateString())->toBe(now()->addDays(30)->toDateString());

    $this->travel(31)->days();
    expect(acdEnrollments()->hasAccess($user, $course))->toBeFalse()
        ->and(CourseEnrollment::query()->active()->count())->toBe(0);
});

it('ignores a repeated order and extends a new purchase from the current expiry', function () {
    $user = User::factory()->create();
    $course = acdCourse(['access_days' => 30]);

    $first = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 10, 'amount_paid' => 500]);
    $expiry = $first->expires_at->copy();

    $again = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 10, 'amount_paid' => 500]);
    expect($again->expires_at->equalTo($expiry))->toBeTrue()
        ->and($again->amount_paid)->toBe(500);

    $this->travel(10)->days();
    $renewed = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 11, 'amount_paid' => 400]);

    expect($renewed->expires_at->toDateString())->toBe($expiry->copy()->addDays(30)->toDateString())
        ->and($renewed->order_id)->toBe(11)
        ->and($renewed->amount_paid)->toBe(900)
        ->and(CourseEnrollment::count())->toBe(1);
});

it('does not restore access when a refunded order is replayed, but a new purchase does', function () {
    $user = User::factory()->create();
    $course = acdCourse(['access_days' => 30]);

    acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 20]);
    expect(acdEnrollments()->revokeForOrder(20, 'refunded'))->toBe(1)
        ->and(acdEnrollments()->hasAccess($user, $course))->toBeFalse();

    acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 20]);
    expect(acdEnrollments()->hasAccess($user, $course))->toBeFalse();

    $back = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 21]);
    expect($back->revoked_at)->toBeNull()
        ->and($back->revoke_reason)->toBeNull()
        ->and($back->expires_at->toDateString())->toBe(now()->addDays(30)->toDateString());
});

it('revokes only the purchase rows of the given order', function () {
    $course = acdCourse();
    [$a, $b, $c] = User::factory()->count(3)->create();

    acdEnrollments()->enroll($a, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 30]);
    acdEnrollments()->enroll($b, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 31]);
    acdEnrollments()->enroll($c, $course, CourseEnrollment::SOURCE_MANUAL);

    expect(acdEnrollments()->revokeForOrder(30, 'order_cancelled'))->toBe(1)
        ->and(acdEnrollments()->hasAccess($a, $course))->toBeFalse()
        ->and(acdEnrollments()->hasAccess($b, $course))->toBeTrue()
        ->and(acdEnrollments()->hasAccess($c, $course))->toBeTrue();
});

it('never shortens an active purchase with a later free or manual grant', function () {
    $user = User::factory()->create();
    $course = acdCourse(['access_days' => null]);

    acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_PURCHASE, ['order_id' => 40]);
    $after = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_MANUAL);

    expect($after->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($after->expires_at)->toBeNull()
        ->and($after->order_id)->toBe(40);
});

it('keeps the old dates and sale id for migrated enrollments', function () {
    $user = User::factory()->create();
    $course = acdCourse(['access_days' => 30]);

    $enrollment = acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_MIGRATION, [
        'started_at' => new DateTimeImmutable('2025-03-01 10:00:00'), 'expires_at' => null, 'legacy_sale_id' => 77,
    ]);

    expect($enrollment->started_at->toDateString())->toBe('2025-03-01')
        ->and($enrollment->expires_at)->toBeNull()
        ->and($enrollment->legacy_sale_id)->toBe(77);
});

it('opens preview lessons to guests and the rest only to enrolled students', function () {
    $course = acdCourse();
    $preview = acdLesson($course, ['is_preview' => true]);
    $paid = acdLesson($course);
    $draft = acdLesson($course, ['status' => CourseLesson::STATUS_DRAFT]);
    $student = User::factory()->create();
    acdEnrollments()->enroll($student, $course, CourseEnrollment::SOURCE_MANUAL);

    expect(acdEnrollments()->canViewLesson(null, $preview))->toBeTrue()
        ->and(acdEnrollments()->canViewLesson(null, $paid))->toBeFalse()
        ->and(acdEnrollments()->canViewLesson(User::factory()->create(), $paid))->toBeFalse()
        ->and(acdEnrollments()->canViewLesson($student, $paid))->toBeTrue()
        ->and(acdEnrollments()->canViewLesson($student, $draft))->toBeFalse();

    $course->update(['status' => Course::STATUS_DRAFT]);
    expect(acdEnrollments()->canViewLesson($student, $paid->fresh()))->toBeFalse()
        ->and(acdEnrollments()->canViewLesson(null, $preview->fresh()))->toBeFalse();
});

it('computes progress over published lessons and keeps the first completion', function () {
    $user = User::factory()->create();
    $course = acdCourse();
    $lessons = collect(range(1, 3))->map(fn ($i) => acdLesson($course, ['sort' => $i]));
    acdLesson($course, ['status' => CourseLesson::STATUS_DRAFT]);
    acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_MANUAL);
    $progress = app(ProgressService::class);

    $first = $progress->markComplete($user, $lessons[0]);
    $stamp = $first->completed_at->copy();
    $this->travel(5)->minutes();
    expect($progress->markComplete($user, $lessons[0])->completed_at->equalTo($stamp))->toBeTrue();

    $enrollment = CourseEnrollment::firstOrFail();
    expect($enrollment->progress_percent)->toBe(33)
        ->and($enrollment->last_lesson_id)->toBe($lessons[0]->id)
        ->and($enrollment->completed_at)->toBeNull();

    $progress->markComplete($user, $lessons[1]);
    $progress->markComplete($user, $lessons[2]);
    $enrollment->refresh();
    expect($enrollment->progress_percent)->toBe(100)
        ->and($enrollment->completed_at)->not->toBeNull();

    acdLesson($course, ['sort' => 9]);
    $progress->recalculate($user->id, $course->id);
    $enrollment->refresh();
    expect($enrollment->progress_percent)->toBe(75)
        ->and($enrollment->completed_at)->not->toBeNull();
});

it('stores the playback position and the last lesson', function () {
    $user = User::factory()->create();
    $course = acdCourse();
    $lesson = acdLesson($course);
    acdEnrollments()->enroll($user, $course, CourseEnrollment::SOURCE_MANUAL);

    app(ProgressService::class)->savePosition($user, $lesson, 125);
    expect(CourseEnrollment::firstOrFail()->last_lesson_id)->toBe($lesson->id);

    expect(app(ProgressService::class)->savePosition($user, $lesson, -4)->position_seconds)->toBe(0);
});

it('treats an empty or "#" lesson link as no file', function () {
    $course = acdCourse();

    expect(acdLesson($course, ['media' => ['provider' => 'external', 'url' => '#']])->storedMediaUrl())->toBeNull()
        ->and(acdLesson($course, ['media' => null])->storedMediaUrl())->toBeNull()
        ->and(acdLesson($course)->storedMediaUrl())->toBe('https://files.example.test/a.mp4');
});

it('finds a certificate by its new code or by the old system number', function () {
    $user = User::factory()->create();
    $course = acdCourse();
    $code = CourseCertificate::newCode();
    CourseCertificate::create(['user_id' => $user->id, 'course_id' => $course->id, 'code' => $code,
        'legacy_code' => '12', 'issued_at' => now()]);

    expect($code)->toMatch('/^[A-HJ-NP-Z2-9]{10}$/')
        ->and(CourseCertificate::findByCode('12')?->code)->toBe($code)
        ->and(CourseCertificate::findByCode(strtolower($code))?->legacy_code)->toBe('12')
        ->and(CourseCertificate::findByCode('99'))->toBeNull()
        ->and(CourseCertificate::findByCode('  '))->toBeNull();
});

it('remembers and updates the mapping of old ids', function () {
    LegacyMap::remember('rocketlms', 'user', 5, 100);
    LegacyMap::remember('rocketlms', 'user', 5, 101);

    expect(LegacyMap::localId('rocketlms', 'user', 5))->toBe(101)
        ->and(LegacyMap::localId('rocketlms', 'order', 5))->toBeNull()
        ->and(LegacyMap::count())->toBe(1);
});
