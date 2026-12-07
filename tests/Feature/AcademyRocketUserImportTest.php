<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\LegacyPasswords;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Spatie\Permission\Models\Role;
use Tests\Support\RocketSource;

/**
 * واردکننده‌ی Rocket LMS، بخش کاربران (۲۰۲۶-۱۲-۰۷): رمز bcrypt و وردپرسی، کنارگذاشته‌ها، ادغام،
 * حساب هم‌ایمیل موجود، شماره و وضعیت، و اجرای دوباره.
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
    RocketSource::boot();
});

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/rku-*') ?: [] as $path) {
        is_dir($path) ? File::deleteDirectory($path) : File::delete($path);
    }
});

/** هش وردپرسی رمز «test12345» */
const RKU_WP_HASH = '$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0';

/** کاربران نمونه با همه‌ی حالت‌ها. */
function rkuUsers(): void
{
    RocketSource::insert('users', [
        ['id' => 1, 'full_name' => 'کاربر یک', 'email' => 'One@Example.test', 'password' => Hash::make('secret-1'),
            'mobile' => '989121112233', 'verified' => 1, 'created_at' => 1600000000],
        ['id' => 2, 'full_name' => 'کاربر دو', 'email' => 'two@example.test', 'password' => RKU_WP_HASH,
            'mobile' => '۰۹۱۲۲۲۲۳۳۴۴', 'verified' => 0],
        ['id' => 3, 'full_name' => 'ربات', 'role_name' => 'organization', 'email' => 'bot@example.test', 'password' => RKU_WP_HASH],
        ['id' => 4, 'full_name' => 'حذفی', 'email' => 'gone@example.test', 'password' => RKU_WP_HASH, 'deleted_at' => 1700000000],
        ['id' => 6, 'full_name' => 'اصلی', 'email' => 'primary@example.test', 'password' => Hash::make('secret-6'), 'mobile' => null],
        ['id' => 7, 'full_name' => 'اصلی', 'email' => 'primary.alt@example.test', 'password' => RKU_WP_HASH, 'mobile' => '09127778899'],
        ['id' => 8, 'full_name' => 'نام دیگر', 'role_name' => 'admin', 'email' => 'Admin@Example.test', 'password' => RKU_WP_HASH,
            'mobile' => '09128889900'],
        ['id' => 9, 'full_name' => 'در انتظار', 'email' => 'pending@example.test', 'password' => Hash::make('secret-9'), 'status' => 'pending'],
        ['id' => 10, 'full_name' => 'بی‌ایمیل', 'email' => 'not-an-email', 'password' => RKU_WP_HASH],
        ['id' => 11, 'full_name' => '', 'email' => 'banned@example.test', 'password' => Hash::make('secret-11'), 'ban' => 1],
    ]);
}

/** دو فایل تصمیم در پوشه‌ی موقت؛ مسیرها برگردانده می‌شوند. */
function rkuDecisionFiles(string $skip = "rocket_id,created,verdict\n3,2025-02-19,likely_bot\n"): array
{
    $dir = sys_get_temp_dir() . '/rku-' . uniqid();
    File::ensureDirectoryExists($dir);
    File::put($dir . '/skip.csv', "\xEF\xBB\xBF" . $skip);
    File::put($dir . '/decisions.csv', "case,rocket_id,wp_id,role,decision,merge_into\n1,6,,student,primary,R-6\n1,7,,student,merge,R-6\n");

    return ['--skip-accounts' => $dir . '/skip.csv', '--decisions' => $dir . '/decisions.csv'];
}

function rkuImport(array $options = []): Illuminate\Testing\PendingCommand
{
    return test()->artisan('academy:import-rocket', $options + ['--connection' => RocketSource::CONNECTION, '--only' => 'users']);
}

function rkuUser(int $legacyId): ?User
{
    $id = LegacyMap::localId('rocketlms', 'user', $legacyId);

    return $id === null ? null : User::query()->find($id);
}

it('imports users with their passwords, phones, dates and the subscriber role', function () {
    rkuUsers();

    rkuImport(rkuDecisionFiles())->assertSuccessful();

    $one = rkuUser(1);
    expect($one->email)->toBe('one@example.test')
        ->and($one->name)->toBe('کاربر یک')
        ->and($one->phone)->toBe('09121112233')
        ->and($one->created_at->timestamp)->toBe(1600000000)
        ->and($one->email_verified_at)->not->toBeNull()
        ->and($one->hasRole('subscriber'))->toBeTrue()
        ->and(Auth::attempt(['email' => 'one@example.test', 'password' => 'secret-1']))->toBeTrue();
    Auth::logout();

    $two = rkuUser(2);
    $stored = DB::table('users')->where('id', $two->id)->value('password');
    expect($stored)->toStartWith(LegacyPasswords::WRAPPED_PREFIX)
        ->and($stored)->not->toContain(RKU_WP_HASH)
        ->and($two->phone)->toBe('09122223344')
        ->and($two->email_verified_at)->toBeNull()
        ->and(Auth::attempt(['email' => 'two@example.test', 'password' => 'test12345']))->toBeTrue();

    expect(rkuUser(9)->is_active)->toBeTrue()
        ->and(rkuUser(11)->is_active)->toBeFalse()
        ->and(rkuUser(11)->name)->toBe('banned');
});

it('keeps skipped, deleted and invalid accounts restorable without their password hash', function () {
    rkuUsers();

    rkuImport(rkuDecisionFiles())->assertSuccessful();

    expect(User::query()->where('email', 'bot@example.test')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'gone@example.test')->exists())->toBeFalse();

    $records = LegacyRecord::query()->get()->keyBy('legacy_id');
    expect($records->keys()->sort()->values()->all())->toBe([3, 4, 7, 10])
        ->and($records[3]->reason)->toBe(LegacyRecord::REASON_SKIPPED)
        ->and($records[4]->reason)->toBe(LegacyRecord::REASON_DELETED)
        ->and($records[10]->reason)->toBe(LegacyRecord::REASON_SKIPPED)
        ->and($records[3]->payload['email'])->toBe('bot@example.test')
        ->and($records[3]->payload)->not->toHaveKey('password');
});

it('maps a merged account to its primary and gives the primary its phone', function () {
    rkuUsers();

    rkuImport(rkuDecisionFiles())->assertSuccessful();

    $primary = rkuUser(6);
    expect(rkuUser(7)->id)->toBe($primary->id)
        ->and($primary->phone)->toBe('09127778899')
        ->and(User::query()->where('email', 'primary.alt@example.test')->exists())->toBeFalse()
        ->and(LegacyRecord::query()->where('legacy_id', 7)->value('merged_into'))->toBe($primary->id);
});

it('treats an existing site account with the same email as the same person and only fills its gaps', function () {
    $admin = User::factory()->create(['name' => 'مدیر سایت', 'email' => 'admin@example.test', 'password' => Hash::make('site-pass'), 'phone' => null]);
    rkuUsers();

    rkuImport(rkuDecisionFiles())->assertSuccessful();
    rkuImport(rkuDecisionFiles())->assertSuccessful();

    $admin->refresh();
    expect(rkuUser(8)->id)->toBe($admin->id)
        ->and($admin->name)->toBe('مدیر سایت')
        ->and(Hash::check('site-pass', $admin->password))->toBeTrue()
        ->and($admin->phone)->toBe('09128889900')
        ->and($admin->hasRole('subscriber'))->toBeFalse();
});

it('updates on a second run without rewrapping an unchanged hash, and leaves accounts used on the new site alone', function () {
    rkuUsers();
    $files = rkuDecisionFiles();
    rkuImport($files)->assertSuccessful();

    $wrapped = DB::table('users')->where('id', rkuUser(2)->id)->value('password');
    rkuUser(1)->forceFill(['last_login_at' => now()])->save();

    DB::connection(RocketSource::CONNECTION)->table('users')->where('id', 1)->update(['full_name' => 'نام تازه']);
    DB::connection(RocketSource::CONNECTION)->table('users')->where('id', 9)->update(['full_name' => 'نام تازه‌ی نه']);

    rkuImport($files)->expectsOutputToContain('دست نخورد')->assertSuccessful();

    expect(User::query()->count())->toBe(6)
        ->and(DB::table('users')->where('id', rkuUser(2)->id)->value('password'))->toBe($wrapped)
        ->and(rkuUser(1)->name)->toBe('کاربر یک')
        ->and(rkuUser(9)->name)->toBe('نام تازه‌ی نه');

    // رمز در سایت قدیمی عوض شد ⇐ دوباره پیچیده می‌شود
    DB::connection(RocketSource::CONNECTION)->table('users')->where('id', 2)->update(['password' => Hash::make('changed-2')]);
    rkuImport($files)->assertSuccessful();

    expect(Auth::attempt(['email' => 'two@example.test', 'password' => 'changed-2']))->toBeTrue();
});

it('imports an account later dropped from the skip list and forgets its kept row', function () {
    rkuUsers();
    rkuImport(rkuDecisionFiles())->assertSuccessful();

    rkuImport(rkuDecisionFiles("rocket_id,created,verdict\n"))->assertSuccessful();

    expect(rkuUser(3))->not->toBeNull()
        ->and(LegacyRecord::query()->where('legacy_id', 3)->exists())->toBeFalse();
});

it('changes nothing on a dry run and refuses a malformed decisions file before writing', function () {
    rkuUsers();

    rkuImport(rkuDecisionFiles() + ['--dry-run' => true])->assertSuccessful();

    expect(User::query()->count())->toBe(0)
        ->and(LegacyRecord::query()->count())->toBe(0)
        ->and(LegacyMap::query()->count())->toBe(0);

    $bad = sys_get_temp_dir() . '/rku-bad-' . uniqid() . '.csv';
    File::put($bad, "case,rocket_id,wp_id,role,decision,merge_into\n1,6,,student,combine,R-6\n");

    rkuImport(['--decisions' => $bad])->expectsOutputToContain('combine')->assertFailed();

    expect(User::query()->count())->toBe(0);
});
