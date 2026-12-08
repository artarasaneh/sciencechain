<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Shop\Models\Order;
use Spatie\Permission\Models\Role;
use Tests\Support\RocketSource;

/**
 * بازگرداندن حساب کنارگذاشته‌ی سامانه‌ی قبلی (`academy:legacy-restore`، ۲۰۲۶-۱۲-۰۷): فقط از
 * `academy_legacy_records`، با سفارش، فروش و گواهی‌ای که منتظر همان حساب مانده بودند.
 */
beforeEach(function () {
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
    RocketSource::boot();
    RocketSource::catalog();
});

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/rlr-*') ?: [] as $path) {
        File::delete($path);
    }
});

/** دانشجوی عادی ۲۰ و حساب ۳۰ که کنار گذاشته می‌شود، با سفارش رهاشده، فروش رایگان و گواهی. */
function rlrSource(): void
{
    RocketSource::insert('users', [
        ['id' => 20, 'full_name' => 'دانشجو', 'email' => 'student@example.test', 'password' => Hash::make('x')],
        ['id' => 30, 'full_name' => 'برگشتی', 'email' => 'Back@Example.test', 'password' => Hash::make('old-pass'),
            'mobile' => '09121234567', 'created_at' => 1650000000],
    ]);
    RocketSource::insert('orders', [
        ['id' => 7, 'user_id' => 30, 'status' => 'pending', 'amount' => 1500000, 'total_amount' => 1500000],
    ]);
    RocketSource::insert('order_items', [
        ['id' => 7, 'order_id' => 7, 'webinar_id' => 100, 'amount' => 1500000, 'total_amount' => 1500000],
    ]);
    RocketSource::insert('sales', [
        ['id' => 1, 'buyer_id' => 20, 'webinar_id' => 101, 'total_amount' => 0, 'created_at' => 1735000000],
        ['id' => 8, 'buyer_id' => 30, 'webinar_id' => 101, 'total_amount' => 0, 'created_at' => 1735000000],
        ['id' => 9, 'buyer_id' => null, 'webinar_id' => 101],
    ]);
    RocketSource::insert('certificates', [
        ['id' => 12, 'student_id' => 30, 'webinar_id' => 100, 'created_at' => 1735950000],
    ]);
}

function rlrImport(): Illuminate\Testing\PendingCommand
{
    $skip = sys_get_temp_dir() . '/rlr-' . uniqid() . '.csv';
    File::put($skip, "rocket_id,verdict\n30,likely_bot\n");

    return test()->artisan('academy:import-rocket', [
        '--connection' => RocketSource::CONNECTION, '--skip-accounts' => $skip,
        '--only' => 'catalog,users,orders,sales,certificates',
    ]);
}

it('keeps the order, sale and certificate of a skipped account waiting, then restores all of them with it', function () {
    rlrSource();
    rlrImport()->assertSuccessful();

    $waiting = fn (string $entity) => LegacyRecord::query()->where('entity', $entity)->where('reason', LegacyRecord::REASON_NO_OWNER)->pluck('legacy_id')->all();
    expect(LegacyMap::localId('rocketlms', 'user', 30))->toBeNull()
        ->and(Order::query()->where('order_number', 'RL-7')->value('user_id'))->toBeNull()
        ->and($waiting('order'))->toBe([7])
        ->and($waiting('sale'))->toBe([8])
        ->and($waiting('certificate'))->toBe([12])
        ->and(LegacyRecord::query()->where('entity', 'sale')->where('legacy_id', 9)->value('reason'))->toBe(LegacyRecord::REASON_SKIPPED);

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '30'])
        ->expectsOutputToContain('کاربر سایت: #')
        ->assertSuccessful();

    $user = User::query()->where('email', 'back@example.test')->sole();
    $freeCourse = Course::query()->where('legacy_id', 101)->first();
    $enrollment = CourseEnrollment::query()->where('user_id', $user->id)->where('course_id', $freeCourse->id)->sole();
    expect(LegacyMap::localId('rocketlms', 'user', 30))->toBe($user->id)
        ->and($user->name)->toBe('برگشتی')
        ->and($user->phone)->toBe('09121234567')
        ->and($user->created_at->timestamp)->toBe(1650000000)
        ->and($user->hasRole('subscriber'))->toBeTrue()
        ->and(Hash::check('old-pass', $user->password))->toBeFalse()
        ->and(Order::query()->where('order_number', 'RL-7')->value('user_id'))->toBe($user->id)
        ->and($enrollment->source)->toBe(CourseEnrollment::SOURCE_FREE)
        ->and($enrollment->legacy_sale_id)->toBe(8)
        ->and($enrollment->expires_at->timestamp)->toBe(1735000000 + 50 * 86400)
        ->and(CourseCertificate::findByCode('12')?->user_id)->toBe($user->id)
        ->and(LegacyRecord::query()->where('reason', LegacyRecord::REASON_NO_OWNER)->count())->toBe(0)
        ->and(LegacyRecord::query()->where('entity', 'user')->where('legacy_id', 30)->exists())->toBeFalse();

    // اجرای دوباره‌ی واردکننده با همان فهرست: حساب بازگردانده دیگر کنار نمی‌رود
    rlrImport()->assertSuccessful();
    expect(LegacyMap::localId('rocketlms', 'user', 30))->toBe($user->id)
        ->and(User::query()->where('email', 'back@example.test')->count())->toBe(1)
        ->and(LegacyRecord::query()->where('entity', 'user')->where('legacy_id', 30)->exists())->toBeFalse()
        ->and(CourseEnrollment::query()->where('user_id', $user->id)->count())->toBe(1);

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '30'])
        ->expectsOutputToContain("از قبل در سایت است: کاربر #{$user->id}")
        ->assertSuccessful();
});

it('finds the account by email and links it to a new-site account with that email without touching it', function () {
    $existing = User::factory()->create(['email' => 'gone@example.test', 'name' => 'ثبت‌نام تازه', 'password' => 'new-site-pass']);
    LegacyRecord::keep('rocketlms', 'user', 40, LegacyRecord::REASON_DELETED, [
        'id' => 40, 'full_name' => 'حذفی', 'email' => 'Gone@Example.test', 'mobile' => '09125554433', 'deleted_at' => 1700000000,
    ]);

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => 'GONE@example.test'])->assertSuccessful();

    $existing->refresh();
    expect(User::query()->count())->toBe(1)
        ->and(LegacyMap::localId('rocketlms', 'user', 40))->toBe($existing->id)
        ->and(LegacyMap::query()->where('legacy_id', 40)->value('fingerprint'))->toBe('adopted')
        ->and($existing->name)->toBe('ثبت‌نام تازه')
        ->and($existing->phone)->toBe('09125554433')
        ->and(Hash::check('new-site-pass', $existing->password))->toBeTrue()
        ->and(LegacyRecord::query()->count())->toBe(0);
});

it('refuses a merged account, an unknown one and an invalid email until a valid one is given', function () {
    $target = User::factory()->create();
    LegacyRecord::keep('rocketlms', 'user', 50, LegacyRecord::REASON_MERGED, ['id' => 50, 'email' => 'merged@example.test'], $target->id);
    LegacyRecord::keep('rocketlms', 'user', 51, LegacyRecord::REASON_SKIPPED, ['id' => 51, 'full_name' => 'بی‌ایمیل', 'email' => 'name.@example']);

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '50'])
        ->expectsOutputToContain("ادغام شده است")
        ->assertFailed();
    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '999'])->assertFailed();
    $this->artisan('academy:legacy-restore', ['source' => 'moodle', 'account' => '51'])->assertFailed();
    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '51'])
        ->expectsOutputToContain('--email')
        ->assertFailed();
    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '51', '--email' => 'bad'])->assertFailed();
    expect(User::query()->count())->toBe(1);

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '51', '--email' => 'Fixed@Example.test'])->assertSuccessful();
    expect(User::query()->where('email', 'fixed@example.test')->value('name'))->toBe('بی‌ایمیل')
        ->and(LegacyRecord::query()->where('legacy_id', 50)->exists())->toBeTrue();
});

it('restores a skipped WooCommerce account with its real name from the kept meta', function () {
    LegacyRecord::keep('woocommerce', 'user', 3, LegacyRecord::REASON_SKIPPED, [
        'ID' => 3, 'user_email' => 'broken.@example', 'display_name' => 'shop-user', 'user_registered' => '2021-03-04 05:06:07',
        'meta' => ['first_name' => 'مریم', 'last_name' => 'آزمایشی', 'billing_phone' => '9123334455'],
    ]);

    $this->artisan('academy:legacy-restore', ['source' => 'woocommerce', 'account' => '3', '--email' => 'maryam@example.test'])->assertSuccessful();

    $user = User::query()->where('email', 'maryam@example.test')->sole();
    expect($user->name)->toBe('مریم آزمایشی')
        ->and($user->phone)->toBe('09123334455')
        ->and($user->created_at->utc()->format('Y-m-d H:i:s'))->toBe('2021-03-04 05:06:07')
        ->and(LegacyMap::localId('woocommerce', 'user', 3))->toBe($user->id)
        ->and(LegacyRecord::query()->count())->toBe(0);
});

it('writes nothing on a dry run', function () {
    rlrSource();
    rlrImport()->assertSuccessful();
    $users = User::query()->count();

    $this->artisan('academy:legacy-restore', ['source' => 'rocket', 'account' => '30', '--dry-run' => true])
        ->expectsOutputToContain('اجرای آزمایشی')
        ->assertSuccessful();

    expect(User::query()->count())->toBe($users)
        ->and(LegacyMap::localId('rocketlms', 'user', 30))->toBeNull()
        ->and(Order::query()->where('order_number', 'RL-7')->value('user_id'))->toBeNull()
        ->and(LegacyRecord::query()->where('reason', LegacyRecord::REASON_NO_OWNER)->count())->toBe(3);
});
