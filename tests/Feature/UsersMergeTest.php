<?php

use App\Models\User;
use App\Support\PageCache;
use App\Support\UserMerge\MergeContext;
use App\Support\UserMerge\UserMerger;
use App\Support\UserMerge\UserReferences;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * ادغام حساب‌های تکراری یک نفر (`users:merge`) — ۲۰۲۶-۱۲-۰۸: اجرای آزمایشی پیش‌فرض، انتقال ارجاع‌های
 * هسته، پرکردن جاهای خالی حساب ماندنی، غیرفعال‌کردن حساب ادغامی، --force برای حساب حساس، و توقف روی
 * ستونی که به کاربر اشاره می‌کند و کسی ادغامش را ثبت نکرده. همه‌ی داده‌ها ساختگی‌اند.
 */
beforeEach(function () {
    UserReferences::flush();   // ثبت ماژول‌های تست‌های قبلیِ همین پردازش
    $this->logDir = sys_get_temp_dir() . '/umerge-' . uniqid();
    $this->app->useStoragePath($this->logDir);
});

afterEach(function () {
    File::deleteDirectory($this->logDir);
});

/**
 * حساب ماندنیِ ساخته‌شده با نام پیش‌فرض (بخش اول ایمیل) و حساب تکراریِ قدیمی‌تر با نام و شماره.
 *
 * @return array{0: User, 1: User}
 */
function umUsers(array $keep = [], array $drop = []): array
{
    return [
        User::factory()->create($keep + [
            'name' => 'keep', 'email' => 'keep@example.test', 'phone' => null, 'bio' => 'بیوی حساب ماندنی',
            'created_at' => '2024-05-01 10:00:00', 'last_login_at' => null,
        ]),
        User::factory()->create($drop + [
            'name' => 'کاربر آزمایشی', 'email' => 'drop@example.test', 'phone' => '09120000001', 'bio' => 'بیوی دیگر',
            'created_at' => '2021-03-01 10:00:00', 'last_login_at' => '2023-01-02 10:00:00',
        ]),
    ];
}

/**
 * @param  User  $keep
 * @param  User|list<int|string>  $drop
 * @param  array<string, mixed>  $options
 */
function umMerge(User $keep, User|array $drop, array $options = []): Illuminate\Testing\PendingCommand
{
    $drops = $drop instanceof User ? [$drop->id] : $drop;

    return test()->artisan('users:merge', ['keep' => $keep->id, 'drop' => $drops] + $options);
}

/** دستور با --write و بی پرسش. */
function umWrite(User $keep, User|array $drop, array $options = []): Illuminate\Testing\PendingCommand
{
    return umMerge($keep, $drop, $options + ['--write' => true, '--no-interaction' => true]);
}

function umComment(User $user): int
{
    return DB::table('comments')->insertGetId([
        'user_id' => $user->id, 'content' => 'دیدگاه آزمایشی', 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
    ]);
}

/** @return list<array<string, mixed>> خط‌های فایل گزارش ادغام */
function umLog(string $dir): array
{
    $path = $dir . '/logs/' . UserMerger::LOG_FILE;
    if (! File::exists($path)) {
        return [];
    }

    return array_map(fn (string $line): array => json_decode($line, true), array_values(array_filter(explode("\n", File::get($path)))));
}

it('rehearses by default and keeps nothing', function () {
    [$keep, $drop] = umUsers();
    umComment($drop);
    $version = PageCache::version();

    umMerge($keep, $drop)
        ->expectsOutputToContain('اجرای آزمایشی')
        ->expectsOutputToContain('دیدگاه‌ها')
        ->assertSuccessful();

    expect(DB::table('comments')->where('user_id', $drop->id)->count())->toBe(1)
        ->and($drop->fresh()->isActive())->toBeTrue()
        ->and(UserMerger::mergedInto($drop->fresh()))->toBeNull()
        ->and($keep->fresh()->phone)->toBeNull()
        ->and(PageCache::version())->toBe($version)
        ->and(umLog($this->logDir))->toBe([]);
});

it('moves core references, fills the blanks of the kept account and retires the other one', function () {
    [$keep, $drop] = umUsers();
    $keepPassword = $keep->password;
    umComment($keep);
    $comments = [umComment($drop), umComment($drop)];
    $project = DB::table('projects')->insertGetId(['title' => 'پروژه', 'slug' => 'um-project', 'user_id' => $drop->id]);
    DB::table('sessions')->insert(['id' => 'um-session', 'user_id' => $drop->id, 'payload' => '', 'last_activity' => time()]);
    DB::table('password_reset_tokens')->insert(['email' => 'drop@example.test', 'token' => 'hashed', 'created_at' => now()]);
    DB::table('personal_access_tokens')->insert([
        'tokenable_type' => User::class, 'tokenable_id' => $drop->id, 'name' => 'api', 'token' => hash('sha256', 'um'),
    ]);
    $version = PageCache::version();

    umWrite($keep, $drop)->expectsOutputToContain('انجام شد')->assertSuccessful();

    $keep->refresh();
    $drop->refresh();
    expect(DB::table('comments')->where('user_id', $keep->id)->count())->toBe(3)
        ->and((int) DB::table('projects')->where('id', $project)->value('user_id'))->toBe($keep->id)
        ->and(DB::table('sessions')->where('user_id', $drop->id)->exists())->toBeFalse()
        ->and(DB::table('password_reset_tokens')->where('email', 'drop@example.test')->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $drop->id)->exists())->toBeFalse()
        // نام پیش‌فرض و شماره‌ی خالی پر شد؛ بیوی موجود دست نخورد؛ عضویت زودتر و ورود دیرتر
        ->and($keep->name)->toBe('کاربر آزمایشی')
        ->and($keep->phone)->toBe('09120000001')
        ->and($keep->bio)->toBe('بیوی حساب ماندنی')
        ->and($keep->created_at->toDateString())->toBe('2021-03-01')
        ->and($keep->last_login_at->toDateString())->toBe('2023-01-02')
        // ایمیل، رمز و وضعیت حساب ماندنی هرگز
        ->and($keep->email)->toBe('keep@example.test')
        ->and($keep->password)->toBe($keepPassword)
        ->and($keep->isActive())->toBeTrue()
        // حساب ادغامی می‌ماند، غیرفعال، با اشاره به حساب ماندنی و بی «مرا به خاطر بسپار»
        ->and($drop->isActive())->toBeFalse()
        ->and(UserMerger::mergedInto($drop))->toBe($keep->id)
        ->and($drop->remember_token)->toBeNull()
        ->and($drop->email)->toBe('drop@example.test')
        ->and(PageCache::version())->toBe($version + 1);

    $log = umLog($this->logDir);
    expect($log)->toHaveCount(1)
        ->and($log[0]['keep'])->toBe($keep->id)
        ->and($log[0]['drop'])->toBe($drop->id)
        ->and($log[0]['forced'])->toBeFalse()
        ->and($log[0]['moved']['comments.user_id'])->toBe($comments)
        ->and($log[0]['changed']['users'][$keep->id])->toMatchArray(['name' => 'keep', 'phone' => null])
        ->and($log[0]['changed']['users'][$drop->id])->toHaveKey('is_active');
});

it('needs --force for an admin, an author or a linked team member, and does not hand over roles', function () {
    Role::findOrCreate('subscriber', 'web');
    Role::findOrCreate('admin', 'web');
    [$keep, $drop] = umUsers();
    $keep->assignRole('subscriber');
    $drop->assignRole('admin');
    $post = DB::table('posts')->insertGetId([
        'user_id' => $drop->id, 'title' => 'نوشته', 'slug' => 'um-post', 'content' => 'متن', 'status' => 'published',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('team_members')->insert(['name' => 'مدرس', 'slug' => 'um-teacher', 'user_email' => 'DROP@example.test']);

    umWrite($keep, $drop)
        ->expectsOutputToContain('نقش admin')
        ->expectsOutputToContain('نویسنده‌ی 1 نوشته')
        ->expectsOutputToContain('پروفایل عضو تیم یا مدرس')
        ->expectsOutputToContain('--force')
        ->assertFailed();

    expect((int) DB::table('posts')->where('id', $post)->value('user_id'))->toBe($drop->id)
        ->and($drop->fresh()->isActive())->toBeTrue();

    umWrite($keep, $drop, ['--force' => true])
        ->expectsOutputToContain('نقش‌های حساب ادغامی منتقل نشد (admin)')
        ->assertSuccessful();

    expect((int) DB::table('posts')->where('id', $post)->value('user_id'))->toBe($keep->id)
        ->and(DB::table('team_members')->value('user_email'))->toBe('keep@example.test')
        ->and($keep->fresh()->hasRole('admin'))->toBeFalse()
        ->and($drop->fresh()->hasRole('admin'))->toBeTrue()
        ->and(umLog($this->logDir)[0]['forced'])->toBeTrue();
});

it('needs --force to merge into an inactive account', function () {
    [$keep, $drop] = umUsers(['is_active' => false]);

    umWrite($keep, $drop)->expectsOutputToContain('حساب ماندنی غیرفعال است')->assertFailed();
    umWrite($keep, $drop, ['--force' => true])->assertSuccessful();

    expect(UserMerger::mergedInto($drop->fresh()))->toBe($keep->id);
});

it('refuses the same account, an account merged before and a kept account that was merged away, even with --force', function () {
    [$keep, $drop] = umUsers();
    $other = User::factory()->create(['email' => 'other@example.test']);

    umWrite($keep, $keep, ['--force' => true])->expectsOutputToContain('هر دو یک حساب‌اند')->assertFailed();

    $drop->forceFill(['settings' => [UserMerger::MERGED_INTO => $other->id]])->save();
    umWrite($keep, $drop, ['--force' => true])
        ->expectsOutputToContain("پیش‌تر در حساب #{$other->id} ادغام شده")
        ->assertFailed();
    umWrite($drop, $other, ['--force' => true])
        ->expectsOutputToContain("حساب ماندنی خودش در حساب #{$other->id} ادغام شده")
        ->assertFailed();

    expect(UserMerger::mergedInto($other->fresh()))->toBeNull();
});

it('stops on a column that points at users until a module registers what to do with it', function () {
    [$keep, $drop] = umUsers();
    Schema::create('um_bookings', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('owner_user_id')->nullable();
    });
    Schema::create('um_notes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('author')->constrained('users');
    });
    DB::table('um_bookings')->insert(['owner_user_id' => $drop->id]);
    DB::table('um_notes')->insert([['author' => $drop->id], ['author' => $keep->id]]);

    umWrite($keep, $drop)
        ->expectsOutputToContain('`um_bookings.owner_user_id`')
        ->expectsOutputToContain('`um_notes.author`')
        ->assertFailed();
    expect($drop->fresh()->isActive())->toBeTrue();

    UserReferences::move('um_bookings', 'owner_user_id', 'رزرو');
    UserReferences::move('um_notes', 'author', 'یادداشت');

    umWrite($keep, $drop)->assertSuccessful();

    expect((int) DB::table('um_bookings')->value('owner_user_id'))->toBe($keep->id)
        ->and(DB::table('um_notes')->where('author', $keep->id)->count())->toBe(2);
});

it('finds accounts by email in any letter case and merges several duplicates in one go', function () {
    [$keep, $drop] = umUsers();
    $third = User::factory()->create(['email' => 'third@example.test', 'created_at' => '2022-01-01 00:00:00']);
    umComment($drop);
    umComment($third);

    test()->artisan('users:merge', ['keep' => 'KEEP@Example.test', 'drop' => ['Drop@Example.TEST', (string) $third->id], '--write' => true])
        ->expectsConfirmation("2 حساب در #{$keep->id} ادغام و غیرفعال شوند؟", 'yes')
        ->assertSuccessful();

    expect(DB::table('comments')->where('user_id', $keep->id)->count())->toBe(2)
        ->and(UserMerger::mergedInto($drop->fresh()))->toBe($keep->id)
        ->and(UserMerger::mergedInto($third->fresh()))->toBe($keep->id)
        ->and(UserMerger::mergedOwners())->toBe([$drop->id => $keep->id, $third->id => $keep->id])
        ->and(umLog($this->logDir))->toHaveCount(2);
});

it('stops on an unknown or repeated account and on a no at the prompt', function () {
    [$keep, $drop] = umUsers();

    umMerge($keep, [999999])->expectsOutputToContain('حساب تکراری شماره‌ی 1 پیدا نشد')->assertFailed();
    test()->artisan('users:merge', ['keep' => 'nobody@example.test', 'drop' => [$drop->id]])
        ->expectsOutputToContain('حساب ماندنی پیدا نشد')
        ->assertFailed();
    umMerge($keep, [$drop->id, 'DROP@example.test'])->expectsOutputToContain("حساب #{$drop->id} دو بار آمده است")->assertFailed();

    umMerge($keep, $drop, ['--write' => true])
        ->expectsConfirmation("حساب #{$drop->id} در #{$keep->id} ادغام و غیرفعال شود؟", 'no')
        ->expectsOutput('انجام نشد.')
        ->assertFailed();

    expect($drop->fresh()->isActive())->toBeTrue();
});

it('rolls everything back when a step fails and keeps emails and numbers out of the error', function () {
    [$keep, $drop] = umUsers();
    umComment($drop);
    UserReferences::register('um-broken', [], 'خراب', function (MergeContext $ctx): void {
        throw new RuntimeException('Duplicate entry drop@example.test for key 09121234567');
    });

    umWrite($keep, $drop)
        ->expectsOutputToContain('Duplicate entry [email] for key [number]')
        ->doesntExpectOutputToContain('drop@example.test')
        ->assertFailed();

    expect(DB::table('comments')->where('user_id', $drop->id)->count())->toBe(1)
        ->and($drop->fresh()->isActive())->toBeTrue()
        ->and($keep->fresh()->phone)->toBeNull()
        ->and(umLog($this->logDir))->toBe([]);
});

it('follows a chain of merges to the final account', function () {
    $a = User::factory()->create();
    $b = User::factory()->create();
    $c = User::factory()->create();

    umWrite($b, $a)->assertSuccessful();
    umWrite($c, $b)->assertSuccessful();

    expect(UserMerger::mergedOwners())->toBe([$a->id => $c->id, $b->id => $c->id]);
});

it('tells someone who logs in with a merged-away account to use the other one', function () {
    [$keep, $drop] = umUsers();
    umWrite($keep, $drop)->assertSuccessful();

    $this->post('/login', ['email' => 'drop@example.test', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.merged')]);
    $this->assertGuest();

    // رمز غلط همان پیام عمومی را می‌گیرد
    $this->post('/login', ['email' => 'drop@example.test', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->post('/login', ['email' => 'keep@example.test', 'password' => 'password']);
    $this->assertAuthenticatedAs($keep->fresh());
});
