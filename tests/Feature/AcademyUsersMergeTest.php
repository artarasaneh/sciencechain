<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\UserMerge\UserMerger;
use App\Support\UserMerge\UserReferences;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Import\Rocket\UserImporter as RocketUsers;
use Modules\Academy\Import\WooCommerce\UserImporter as WooUsers;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Spatie\Permission\Models\Role;
use Tests\Support\RocketSource;
use Tests\Support\WooSource;

/**
 * ماژول آموزش در `users:merge` — ۲۰۲۶-۱۲-۰۸: دوره‌ای که در هر دو حساب هست یک ثبت‌نام می‌ماند (دسترسی
 * فعلی، بعد ادعای قوی‌تر)، پیشرفت جلسه‌ها یکی می‌شود، گواهی هیچ‌کدام پاک نمی‌شود، و نگاشت سامانه‌ی
 * قبلی به حساب ماندنی می‌رود تا اجرای دوباره‌ی واردکننده‌ها نه حساب جدا بسازد، نه حساب ماندنی را
 * بازنویسی کند. همه‌ی داده‌ها ساختگی‌اند.
 */
beforeEach(function () {
    UserReferences::flush();   // ماژول‌ها موقع boot دوباره ثبت می‌کنند
    Cache::forget('active_modules');
    foreach ([['shop', 'modules/Shop'], ['academy', 'modules/Academy']] as [$slug, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        app(Kernel::class)->setArtisan(null);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    Role::findOrCreate('subscriber', 'web');
    config(['shop.currency' => 'IRT', 'app.timezone' => 'Asia/Tehran']);
    $this->logDir = sys_get_temp_dir() . '/umerge-academy-' . uniqid();
    $this->app->useStoragePath($this->logDir);
});

afterEach(function () {
    File::deleteDirectory($this->logDir);
});

/** هش وردپرسی رمز «test12345» */
const UMA_WP_HASH = '$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0';

/** @return array{0: int, 1: list<int>} دوره‌ی منتشرشده و جلسه‌های منتشرشده‌اش */
function umaCourse(int $lessons = 2): array
{
    $course = Course::create(['title' => 'دوره‌ی آزمایشی', 'slug' => 'uma-' . uniqid(), 'status' => Course::STATUS_PUBLISHED]);
    $ids = [];
    foreach (range(1, $lessons) as $sort) {
        $ids[] = DB::table('course_lessons')->insertGetId([
            'course_id' => $course->id, 'title' => "جلسه {$sort}", 'sort' => $sort, 'status' => 'published',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    return [$course->id, $ids];
}

function umaEnroll(User $user, int $courseId, array $values = []): int
{
    return DB::table('course_enrollments')->insertGetId($values + [
        'user_id' => $user->id, 'course_id' => $courseId, 'source' => CourseEnrollment::SOURCE_MANUAL,
        'started_at' => '2022-01-01 00:00:00', 'created_at' => '2022-01-01 00:00:00', 'updated_at' => '2022-01-01 00:00:00',
    ]);
}

function umaEnrollment(int $id): ?object
{
    return DB::table('course_enrollments')->where('id', $id)->first();
}

function umaMerge(User $keep, User $drop): Illuminate\Testing\PendingCommand
{
    return test()->artisan('users:merge', ['keep' => $keep->id, 'drop' => [$drop->id], '--write' => true, '--no-interaction' => true]);
}

it('keeps one enrollment per course: the stronger claim, with its order and the earliest real start', function () {
    [$keep, $drop] = [User::factory()->create(), User::factory()->create()];
    [$a] = umaCourse();
    [$b] = umaCourse();
    $manual = umaEnroll($keep, $a, ['started_at' => '2021-07-12 00:00:00', 'legacy_sale_id' => 900, 'created_at' => '2021-07-12 00:00:00']);
    $bought = umaEnroll($drop, $a, [
        'source' => CourseEnrollment::SOURCE_PURCHASE, 'order_id' => 77, 'amount_paid' => 150000, 'started_at' => '2023-02-01 00:00:00',
    ]);
    $onlyDrop = umaEnroll($drop, $b);

    umaMerge($keep, $drop)->expectsOutputToContain('ثبت‌نام دوره')->assertSuccessful();

    $row = umaEnrollment($bought);
    expect(umaEnrollment($manual))->toBeNull()
        ->and((int) $row->user_id)->toBe($keep->id)
        ->and($row->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and((int) $row->order_id)->toBe(77)
        ->and((int) $row->amount_paid)->toBe(150000)
        // تاریخ خرید بر تاریخ ردیف دستی مقدم است (مثل واردکننده)؛ شناسه‌ی فروش قدیمی گم نمی‌شود
        ->and(substr((string) $row->started_at, 0, 10))->toBe('2023-02-01')
        ->and((int) $row->legacy_sale_id)->toBe(900)
        ->and($row->expires_at)->toBeNull()
        ->and(substr((string) $row->created_at, 0, 10))->toBe('2021-07-12')
        ->and((int) umaEnrollment($onlyDrop)->user_id)->toBe($keep->id)
        ->and(DB::table('course_enrollments')->where('user_id', $drop->id)->exists())->toBeFalse();
});

it('prefers the enrollment that gives access now and keeps lifetime access over an expiry', function () {
    [$keep, $drop] = [User::factory()->create(), User::factory()->create()];
    [$refunded] = umaCourse();
    [$expiring] = umaCourse();
    [$closed] = umaCourse();
    $revoked = umaEnroll($keep, $refunded, [
        'source' => CourseEnrollment::SOURCE_PURCHASE, 'amount_paid' => 150000, 'order_id' => 5,
        'revoked_at' => now()->subMonth(), 'revoke_reason' => 'refunded', 'started_at' => '2022-05-01 00:00:00',
    ]);
    $free = umaEnroll($drop, $refunded, ['source' => CourseEnrollment::SOURCE_FREE, 'expires_at' => now()->addYear(), 'started_at' => '2023-01-01 00:00:00']);
    $paid = umaEnroll($keep, $expiring, ['source' => CourseEnrollment::SOURCE_PURCHASE, 'amount_paid' => 90000, 'expires_at' => now()->addMonth()]);
    umaEnroll($drop, $expiring, ['expires_at' => null]);
    $bothRevoked = umaEnroll($keep, $closed, ['source' => CourseEnrollment::SOURCE_PURCHASE, 'amount_paid' => 1000, 'revoked_at' => now()->subDay(), 'expires_at' => now()->subDays(2)]);
    umaEnroll($drop, $closed, ['source' => CourseEnrollment::SOURCE_FREE, 'revoked_at' => now()->subDay()]);

    umaMerge($keep, $drop)->assertSuccessful();

    $kept = umaEnrollment($free);
    expect(umaEnrollment($revoked))->toBeNull()
        ->and((int) $kept->user_id)->toBe($keep->id)
        ->and($kept->revoked_at)->toBeNull()
        ->and($kept->source)->toBe(CourseEnrollment::SOURCE_FREE)
        ->and($kept->expires_at)->not->toBeNull()
        // ردیف رایگانِ مادام‌العمر نیست؛ ردیف لغوشده در انقضا حساب نمی‌شود
        ->and(umaEnrollment($paid)->expires_at)->toBeNull()
        ->and(umaEnrollment($paid)->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and(umaEnrollment($bothRevoked)->revoked_at)->not->toBeNull()
        ->and(DB::table('course_enrollments')->where('user_id', $keep->id)->count())->toBe(3);
});

it('joins lesson progress and recounts the course percent', function () {
    [$keep, $drop] = [User::factory()->create(), User::factory()->create()];
    [$course, [$first, $second]] = umaCourse();
    $enrollment = umaEnroll($keep, $course);
    umaEnroll($drop, $course, ['progress_percent' => 50]);
    $progress = fn (User $user, int $lesson, int $position, ?string $completed) => DB::table('course_lesson_progress')->insertGetId([
        'user_id' => $user->id, 'lesson_id' => $lesson, 'course_id' => $course, 'position_seconds' => $position,
        'completed_at' => $completed, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $kept = $progress($keep, $first, 100, '2024-01-05 10:00:00');
    $progress($drop, $first, 300, null);
    $moved = $progress($drop, $second, 50, '2024-02-01 10:00:00');

    umaMerge($keep, $drop)->assertSuccessful();

    $row = DB::table('course_lesson_progress')->where('id', $kept)->first();
    $after = DB::table('course_enrollments')->where('user_id', $keep->id)->where('course_id', $course)->first();
    expect(DB::table('course_lesson_progress')->where('user_id', $keep->id)->count())->toBe(2)
        ->and((int) $row->position_seconds)->toBe(300)
        ->and(substr((string) $row->completed_at, 0, 10))->toBe('2024-01-05')
        ->and((int) DB::table('course_lesson_progress')->where('id', $moved)->value('user_id'))->toBe($keep->id)
        ->and((int) $after->id)->toBe($enrollment)
        ->and((int) $after->progress_percent)->toBe(100)
        ->and((int) $after->last_lesson_id)->toBe($second)
        // تاریخ پایان دوره تاریخ آخرین جلسه است، نه لحظه‌ی ادغام
        ->and(substr((string) $after->completed_at, 0, 10))->toBe('2024-02-01');
});

it('moves certificates and leaves a second certificate of the same course on the merged account', function () {
    [$keep, $drop] = [User::factory()->create(), User::factory()->create()];
    [$a] = umaCourse();
    [$b] = umaCourse();
    $certificate = fn (User $user, int $course, string $code, ?string $legacy) => DB::table('course_certificates')->insertGetId([
        'user_id' => $user->id, 'course_id' => $course, 'code' => $code, 'legacy_code' => $legacy, 'issued_at' => '2025-05-01 00:00:00',
    ]);
    $own = $certificate($keep, $a, 'UMA-1', null);
    $printed = $certificate($drop, $a, 'UMA-2', '12');
    $moved = $certificate($drop, $b, 'UMA-3', null);

    umaMerge($keep, $drop)->expectsOutputToContain('روی حساب ادغامی ماند')->assertSuccessful();

    expect((int) DB::table('course_certificates')->where('id', $own)->value('user_id'))->toBe($keep->id)
        ->and((int) DB::table('course_certificates')->where('id', $printed)->value('user_id'))->toBe($drop->id)
        ->and((int) DB::table('course_certificates')->where('id', $moved)->value('user_id'))->toBe($keep->id);
});

it('points the old accounts at the kept one so a Rocket re-run neither recreates nor overwrites it', function () {
    RocketSource::boot();
    RocketSource::insert('users', [
        ['id' => 21, 'full_name' => 'نام قدیمی', 'email' => 'old@example.test', 'password' => Hash::make('old-pass'),
            'mobile' => '09125550000', 'bio' => 'بیوی قدیمی', 'created_at' => 1600000000],
    ]);
    $import = fn () => test()->artisan('academy:import-rocket', ['--connection' => RocketSource::CONNECTION, '--only' => 'users']);
    $import()->assertSuccessful();
    $old = User::query()->where('email', 'old@example.test')->firstOrFail();
    $keep = User::factory()->create(['name' => 'نام تازه', 'email' => 'new@example.test', 'password' => Hash::make('new-pass'), 'phone' => null, 'bio' => 'بیوی تازه']);
    $record = LegacyRecord::query()->create([
        'source' => 'rocketlms', 'entity' => 'user', 'legacy_id' => 22, 'reason' => LegacyRecord::REASON_MERGED,
        'merged_into' => $old->id, 'payload' => ['id' => 22],
    ]);

    umaMerge($keep, $old)->expectsOutputToContain('حساب سامانه‌ی قبلی')->assertSuccessful();

    $map = LegacyMap::query()->where('source', 'rocketlms')->where('entity', 'user')->where('legacy_id', 21)->firstOrFail();
    expect((int) $map->local_id)->toBe($keep->id)
        ->and($map->fingerprint)->toBe(RocketUsers::ADOPTED)
        ->and((int) $record->fresh()->merged_into)->toBe($keep->id);

    $import()->assertSuccessful();

    $keep->refresh();
    expect(User::query()->count())->toBe(2)
        ->and(LegacyMap::localId('rocketlms', 'user', 21))->toBe($keep->id)
        ->and($keep->email)->toBe('new@example.test')
        ->and(Hash::check('new-pass', $keep->password))->toBeTrue()
        ->and($keep->name)->toBe('نام تازه')
        ->and($keep->bio)->toBe('بیوی تازه')
        ->and($keep->phone)->toBe('09125550000')
        ->and($old->fresh()->isActive())->toBeFalse();
});

it('attaches a WooCommerce account that has the merged email to the kept account', function () {
    $keep = User::factory()->create(['email' => 'new@example.test', 'phone' => null]);
    $old = User::factory()->create(['email' => 'old@example.test', 'phone' => null]);
    umaMerge($keep, $old)->assertSuccessful();

    WooSource::boot();
    WooSource::user(31, 'Old@Example.test', UMA_WP_HASH, ['billing_phone' => '09126660000']);
    test()->artisan('academy:import-woocommerce', ['--connection' => WooSource::CONNECTION, '--only' => 'users'])->assertSuccessful();

    expect(LegacyMap::localId(WooUsers::SOURCE, 'user', 31))->toBe($keep->id)
        ->and(User::query()->count())->toBe(2)
        ->and($keep->fresh()->phone)->toBe('09126660000')
        ->and(UserMerger::mergedInto($old->fresh()))->toBe($keep->id);
});
