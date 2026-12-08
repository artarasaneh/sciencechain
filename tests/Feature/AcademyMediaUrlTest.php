<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Support\LessonMediaUrl;
use Modules\Academy\Support\MediaSignature;

/**
 * لینک امضاشده‌ی موقت برای فایل جلسه‌ای که روی هاست دیگری مانده (۲۰۲۶-۱۲-۰۷).
 *
 * دروازه‌ی روی هاست فایل‌ها (`Resources/download-gate/gate.php`) بدون لاراول اجرا می‌شود و همان
 * امضا را از نو می‌سازد؛ این تست همان فایل را بارگذاری می‌کند تا دو پیاده‌سازی از هم جدا نیفتند.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    require_once base_path('modules/Academy/Resources/download-gate/gate.php');
});

/** روشن کردن امضا برای یک دامنه. */
function acmSigningOn(string $hosts = 'dl.example.test', string $secret = 'test-secret-123'): void
{
    Setting::set('academy_media_sign_enabled', '1');
    Setting::set('academy_media_sign_hosts', $hosts);
    Setting::set('academy_media_sign_secret', $secret);
}

/** پارامترهای یک آدرس. */
function acmQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

it('leaves links untouched while signing is off', function () {
    Setting::set('academy_media_sign_hosts', 'dl.example.test');
    Setting::set('academy_media_sign_secret', 'x');

    expect(app(LessonMediaUrl::class)->sign('https://dl.example.test/a/b.mp4'))->toBe('https://dl.example.test/a/b.mp4');
});

it('does not sign when the secret is empty, even if switched on', function () {
    acmSigningOn('dl.example.test', '');

    expect(app(LessonMediaUrl::class)->sign('https://dl.example.test/a/b.mp4'))->toBe('https://dl.example.test/a/b.mp4');
});

it('signs only the listed hosts', function () {
    acmSigningOn("dl.example.test,\nfiles.example.test");
    $signer = app(LessonMediaUrl::class);

    expect($signer->sign('https://www.youtube.com/watch?v=1'))->toBe('https://www.youtube.com/watch?v=1')
        ->and(acmQuery($signer->sign('https://DL.example.test/a.mp4')))->toHaveKeys(['e', 's'])
        ->and(acmQuery($signer->sign('https://files.example.test/a.mp4')))->toHaveKeys(['e', 's']);
});

it('produces links the download gate accepts until they expire', function () {
    acmSigningOn();
    $now = 1_800_000_000;
    $url = app(LessonMediaUrl::class)->sign('https://dl.example.test/fandamental/lesson-01.mp4', $now);
    $q = acmQuery($url);

    expect((int) $q['e'])->toBe($now + 360 * 60)
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', $q['e'], $q['s'], 'test-secret-123', $now))->toBeTrue()
        ->and(MediaSignature::verify('/fandamental/lesson-01.mp4', $q['e'], $q['s'], 'test-secret-123', $now))->toBeTrue()
        // مسیر دیگر، کلید دیگر، امضای دست‌کاری‌شده، یا بعد از انقضا: رد
        ->and(arta_gate_valid('/fandamental/lesson-02.mp4', $q['e'], $q['s'], 'test-secret-123', $now))->toBeFalse()
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', $q['e'], $q['s'], 'other', $now))->toBeFalse()
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', $q['e'], $q['s'] . 'x', 'test-secret-123', $now))->toBeFalse()
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', (string) ($now + 999999), $q['s'], 'test-secret-123', $now))->toBeFalse()
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', $q['e'], $q['s'], 'test-secret-123', $now + 360 * 60 + 1))->toBeFalse()
        ->and(arta_gate_valid('/fandamental/lesson-01.mp4', $q['e'], $q['s'], '', $now))->toBeFalse();
});

it('gives the same signature for a Persian path whether or not the browser encodes it', function () {
    acmSigningOn();
    $now = 1_800_000_000;
    $q = acmQuery(app(LessonMediaUrl::class)->sign('https://dl.example.test/دوره/جلسه اول.mp4', $now));

    $encoded = '/' . rawurlencode('دوره') . '/' . rawurlencode('جلسه اول') . '.mp4';
    expect(arta_gate_valid(rawurldecode($encoded), $q['e'], $q['s'], 'test-secret-123', $now))->toBeTrue()
        ->and(arta_gate_valid($encoded, $q['e'], $q['s'], 'test-secret-123', $now))->toBeTrue();
});

it('keeps existing query parameters and the fragment', function () {
    acmSigningOn();
    $url = app(LessonMediaUrl::class)->sign('https://dl.example.test/a.mp4?dl=1#t=30', 1_800_000_000);

    expect($url)->toStartWith('https://dl.example.test/a.mp4?dl=1&e=')
        ->and($url)->toEndWith('#t=30');
});

it('reads single byte ranges the way video players send them', function () {
    expect(arta_gate_range('', 1000))->toBe([0, 999])
        ->and(arta_gate_range('bytes=0-', 1000))->toBe([0, 999])
        ->and(arta_gate_range('bytes=100-199', 1000))->toBe([100, 199])
        ->and(arta_gate_range('bytes=900-5000', 1000))->toBe([900, 999])
        ->and(arta_gate_range('bytes=-100', 1000))->toBe([900, 999])
        ->and(arta_gate_range('bytes=1000-', 1000))->toBeNull()
        ->and(arta_gate_range('bytes=5-2', 1000))->toBeNull()
        ->and(arta_gate_range('bytes=0-1,5-9', 1000))->toBeNull();
});

it('hands a signed link only to someone who may watch the lesson', function () {
    acmSigningOn();
    $course = Course::create(['title' => 'دوره', 'slug' => 'acm-' . uniqid(), 'status' => Course::STATUS_PUBLISHED]);
    $lesson = CourseLesson::create(['course_id' => $course->id, 'title' => 'جلسه', 'status' => CourseLesson::STATUS_PUBLISHED,
        'media' => ['provider' => 'external', 'url' => 'https://dl.example.test/x.mp4']]);
    $broken = CourseLesson::create(['course_id' => $course->id, 'title' => 'بی‌فایل', 'status' => CourseLesson::STATUS_PUBLISHED,
        'media' => ['provider' => 'external', 'url' => '#']]);
    $student = User::factory()->create();
    app(EnrollmentService::class)->enroll($student, $course, CourseEnrollment::SOURCE_MANUAL);
    $media = app(LessonMediaUrl::class);

    expect($media->for($lesson, null))->toBeNull()
        ->and($media->for($lesson, User::factory()->create()))->toBeNull()
        ->and(acmQuery((string) $media->for($lesson, $student)))->toHaveKeys(['e', 's'])
        ->and($media->for($broken, $student))->toBeNull();
});
