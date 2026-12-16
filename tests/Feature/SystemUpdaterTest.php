<?php

use App\Models\SystemUpdate;
use App\Models\User;
use App\Support\AppVersion;
use App\Updater\UpdatePackage;
use App\Updater\UpdatePaths;
use App\Updater\Updater;
use App\Updater\UpdateSignature;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;

/**
 * سیستم به‌روزرسانی (docs/UPDATER.md) — روی یک «سایت» موقت در پوشه‌ی tmp،
 * نه روی خودِ پروژه. storage هم به پوشه‌ی موقت منتقل می‌شود.
 */
beforeEach(function () {
    $this->root    = sys_get_temp_dir() . '/artacms-updater-' . uniqid();
    $this->site    = $this->root . '/site';
    $this->storage = $this->root . '/storage';
    File::ensureDirectoryExists($this->site);
    File::ensureDirectoryExists($this->storage . '/app');
    $this->app->useStoragePath($this->storage);

    $this->keys = UpdateSignature::generateKeyPair();
    config([
        'updater.public_key'  => $this->keys['public'],
        'updater.maintenance' => false,
    ]);

    // سایت نسخه‌ی 0.9.0
    upSiteFile($this->site, 'VERSION', "0.9.0\n");
    upSiteFile($this->site, 'app/Keep.php', 'keep-old');
    upSiteFile($this->site, 'app/Gone.php', 'to-be-deleted');
    upSiteFile($this->site, 'vendor/stale/Old.php', 'stale-vendor');
    upSiteFile($this->site, '.env', 'APP_KEY=secret-site-key');
    upSiteFile($this->site, 'storage/app/public/uploads/photo.jpg', 'customer-photo');
    upSiteFile($this->site, 'bootstrap/cache/packages.php', '<?php return [];');
});

afterEach(function () {
    File::deleteDirectory($this->root);
});

function upSiteFile(string $base, string $relative, string $content): void
{
    File::ensureDirectoryExists(dirname($base . '/' . $relative));
    File::put($base . '/' . $relative, $content);
}

/**
 * ساخت یک بسته‌ی امضاشده مثل artacms:release.
 *
 * @param  array<string, string>  $files
 * @param  array<string, mixed>  $overrides
 */
function upMakePackage(string $dir, string $secret, array $files, array $overrides = [], array $zipExtra = []): string
{
    $manifestFiles = [];
    foreach ($files as $path => $content) {
        $manifestFiles[$path] = ['sha256' => hash('sha256', $content), 'size' => strlen($content)];
    }

    $manifest = array_merge([
        'product'     => 'artacms',
        'version'     => '0.9.1',
        'min_version' => null,
        'php'         => '8.2',
        'released_at' => now()->toIso8601String(),
        'notes'       => ['تغییر تست'],
        'mirror'      => ['vendor'],
        'files'       => $manifestFiles,
        'deleted'     => ['app/Gone.php'],
    ], $overrides);

    $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $zip  = new ZipArchive();
    $path = $dir . '/pkg-' . uniqid() . '.zip';
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString(UpdatePackage::MANIFEST, $json);
    $zip->addFromString(UpdatePackage::SIGNATURE, UpdateSignature::sign($json, $secret));
    foreach ($files as $p => $content) {
        $zip->addFromString(UpdatePackage::FILES_PREFIX . $p, $content);
    }
    foreach ($zipExtra as $p => $content) {
        $zip->addFromString($p, $content);
    }
    $zip->close();

    return $path;
}

function upDefaultFiles(): array
{
    return [
        'VERSION'              => "0.9.1\n",
        'app/Keep.php'         => 'keep-new',
        'app/Added.php'        => 'brand-new',
        'vendor/fresh/New.php' => 'fresh-vendor',
        '.env'                 => 'APP_KEY=attacker',
        'storage/app/public/uploads/photo.jpg' => 'overwritten',
    ];
}

function upUpdater(string $site): Updater
{
    return new Updater(new UpdatePaths($site, $site . '/public', (array) config('updater.protected')));
}

function upRunToEnd(Updater $updater, SystemUpdate $update): SystemUpdate
{
    for ($i = 0; $i < 50 && ! $updater->progress($update->refresh())['done']; $i++) {
        $updater->step($update);
    }

    return $update->refresh();
}

// ─── نسخه و مسیرها ───────────────────────────────────────────────────────────

test('AppVersion reads the VERSION file and falls back to 0.0.0', function () {
    expect(AppVersion::current($this->site))->toBe('0.9.0');

    File::put($this->site . '/VERSION', 'garbage');
    expect(AppVersion::current($this->site))->toBe('0.0.0');
    expect(AppVersion::current($this->root . '/nowhere'))->toBe('0.0.0');
});

test('unsafe package paths are rejected (zip slip)', function () {
    foreach (['../etc/passwd', '/abs/path', 'a/../b', 'a//b', 'a\\b', './a', "a\0b", 'C:/x'] as $bad) {
        expect(UpdatePaths::normalize($bad))->toBeNull();
    }
    expect(UpdatePaths::normalize('app/Models/User.php'))->toBe('app/Models/User.php');
});

test('paths read from the disk on Windows match the manifest (backslash separators)', function () {
    // ویندوز: RecursiveDirectoryIterator زیرپوشه‌ها را با «\» می‌دهد ⇒ بی تبدیل، فایل تازه‌ی vendor «اضافه» حساب و پاک می‌شد
    expect(UpdatePaths::fromFilesystem('fresh\\New.php', '\\'))->toBe('fresh/New.php')
        ->and(UpdatePaths::fromFilesystem('build\\assets\\app.js', '\\'))->toBe('build/assets/app.js')
        ->and(UpdatePaths::normalize(UpdatePaths::fromFilesystem('a\\..\\b', '\\')))->toBeNull()
        // لینوکس/مک: «\» حرف نام فایل است و دست نمی‌خورد (normalize آن را ناامن می‌داند)
        ->and(UpdatePaths::fromFilesystem('odd\\name.php', '/'))->toBe('odd\\name.php');

    // هر دو پیمایشگر دیسک از همین تابع رد می‌شوند
    expect(file_get_contents(app_path('Updater/Updater.php')))->toContain('UpdatePaths::fromFilesystem(substr($file->getPathname(), strlen($root) + 1))')
        ->and(file_get_contents(app_path('Console/Commands/UpdaterRelease.php')))->toContain('UpdatePaths::fromFilesystem(substr($file->getPathname(), strlen($build) + 1))');
});

test('path patterns: folder, root-only glob, exact-or-below', function () {
    expect(UpdatePaths::matches('storage/app/x', ['storage/']))->toBeTrue()
        ->and(UpdatePaths::matches('README.md', ['*.md']))->toBeTrue()
        ->and(UpdatePaths::matches('vendor/pkg/README.md', ['*.md']))->toBeFalse()
        ->and(UpdatePaths::matches('public/storage/a.jpg', ['public/storage']))->toBeTrue()
        ->and(UpdatePaths::matches('public/storagex', ['public/storage']))->toBeFalse();
});

// ─── اعتبارسنجی بسته ────────────────────────────────────────────────────────

test('a package signed with another key is rejected', function () {
    $other = UpdateSignature::generateKeyPair();
    $zip   = upMakePackage($this->root, $other['secret'], upDefaultFiles());

    expect(fn () => upUpdater($this->site)->prepare($zip))->toThrow(RuntimeException::class, 'امضای بسته معتبر نیست');
    expect(SystemUpdate::count())->toBe(0);
});

test('no public key configured means no package is accepted', function () {
    config(['updater.public_key' => '']);
    $zip = upMakePackage($this->root, $this->keys['secret'], upDefaultFiles());

    expect(fn () => upUpdater($this->site)->prepare($zip))->toThrow(RuntimeException::class, 'کلید عمومی');
});

test('wrong product, older version and unmet min_version are rejected', function () {
    $u = upUpdater($this->site);

    expect(fn () => $u->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles(), ['product' => 'other'])))
        ->toThrow(RuntimeException::class, 'محصول دیگری');
    expect(fn () => $u->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles(), ['version' => '0.9.0'])))
        ->toThrow(RuntimeException::class, 'جدیدتر');
    expect(fn () => $u->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles(), ['min_version' => '0.9.5', 'version' => '1.0.0'])))
        ->toThrow(RuntimeException::class, 'فقط روی نسخه‌ی 0.9.5');
});

test('a file inside the zip that is not in the signed manifest is rejected', function () {
    $zip = upMakePackage($this->root, $this->keys['secret'], upDefaultFiles(), [], ['files/app/Injected.php' => '<?php evil();']);

    expect(fn () => upUpdater($this->site)->prepare($zip))->toThrow(RuntimeException::class, 'خارج از مانیفست');
});

test('an unsafe path inside the signed manifest is rejected', function () {
    $zip = upMakePackage($this->root, $this->keys['secret'], upDefaultFiles(), ['deleted' => ['../outside.txt']]);

    expect(fn () => upUpdater($this->site)->prepare($zip))->toThrow(RuntimeException::class, 'مسیر ناامن');
});

// ─── اجرای کامل ─────────────────────────────────────────────────────────────

test('a full update replaces code, keeps customer data and records history', function () {
    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));

    expect($update->status)->toBe(SystemUpdate::READY)
        ->and($update->from_version)->toBe('0.9.0')
        ->and($update->to_version)->toBe('0.9.1')
        ->and($update->notes)->toBe(['تغییر تست']);

    $updater->start($update);
    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::COMPLETED);
    expect(AppVersion::current($this->site))->toBe('0.9.1');

    // کد
    expect(File::get($this->site . '/app/Keep.php'))->toBe('keep-new')
        ->and(File::get($this->site . '/app/Added.php'))->toBe('brand-new')
        ->and(File::get($this->site . '/vendor/fresh/New.php'))->toBe('fresh-vendor')
        ->and(File::exists($this->site . '/app/Gone.php'))->toBeFalse()
        ->and(File::exists($this->site . '/vendor/stale/Old.php'))->toBeFalse()
        ->and(File::exists($this->site . '/bootstrap/cache/packages.php'))->toBeFalse();

    // داده‌ی مشتری دست‌نخورده
    expect(File::get($this->site . '/.env'))->toBe('APP_KEY=secret-site-key')
        ->and(File::get($this->site . '/storage/app/public/uploads/photo.jpg'))->toBe('customer-photo');

    // پشتیبان‌ها: فایل‌های قبلی + دیتابیس
    expect(File::get($update->workPath('backup/files/app/Keep.php')))->toBe('keep-old')
        ->and(File::get($update->workPath('backup/files/app/Gone.php')))->toBe('to-be-deleted')
        ->and(File::get($update->workPath('backup/database.sql')))->toContain('CREATE TABLE')
        ->and(File::exists($update->workPath('staging')))->toBeFalse()
        ->and(File::exists($update->workPath('package.zip')))->toBeFalse()
        ->and(File::exists($update->workPath('swap-journal.jsonl')))->toBeFalse();
});

test('a second update cannot be prepared while one is ready', function () {
    $updater = upUpdater($this->site);
    $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));

    expect(fn () => $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles())))
        ->toThrow(RuntimeException::class, 'آپدیت دیگر');
});

test('a corrupted file fails during staging and the site is untouched', function () {
    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));

    // جایگزینی یک فایل داخل زیپ بعد از امضا (دستکاری)
    $zip = new ZipArchive();
    $zip->open($update->workPath('package.zip'));
    $zip->addFromString('files/app/Keep.php', 'tampered!');
    $zip->close();

    $updater->start($update);
    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::FAILED)
        ->and($update->error)->toContain('app/Keep.php')
        ->and(File::get($this->site . '/app/Keep.php'))->toBe('keep-old')
        ->and(File::exists($this->site . '/app/Gone.php'))->toBeTrue()
        ->and(AppVersion::current($this->site))->toBe('0.9.0');
});

test('a failing migration rolls every file back to the previous version', function () {
    // یک migration که حتماً شکست می‌خورد، فقط در مسیرهای migrator همین تست
    $migrations = $this->root . '/failing-migrations';
    File::ensureDirectoryExists($migrations);
    File::put($migrations . '/2099_01_01_000000_boom.php', '<?php return new class extends Illuminate\Database\Migrations\Migration {
        public function up(): void { throw new RuntimeException("boom"); }
    };');
    app('migrator')->path($migrations);

    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));
    $updater->start($update);
    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::ROLLED_BACK)
        ->and($update->error)->toBe('boom')
        ->and(AppVersion::current($this->site))->toBe('0.9.0')
        ->and(File::get($this->site . '/app/Keep.php'))->toBe('keep-old')
        ->and(File::get($this->site . '/app/Gone.php'))->toBe('to-be-deleted')
        ->and(File::get($this->site . '/vendor/stale/Old.php'))->toBe('stale-vendor')
        ->and(File::exists($this->site . '/app/Added.php'))->toBeFalse()
        ->and(File::exists($this->site . '/vendor/fresh/New.php'))->toBeFalse()
        ->and(File::exists($update->workPath('backup/database.sql')))->toBeTrue();
});

test('a swap interrupted by a dead request is rolled back from the journal', function () {
    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));
    $updater->start($update);

    while ($update->refresh()->status !== SystemUpdate::SWAPPING) {
        $updater->step($update);
    }

    // شبیه‌سازی درخواستی که وسط جایگذاری مرد: یک فایل جابه‌جا شده، بقیه نه
    File::ensureDirectoryExists($update->workPath('backup/files/app'));
    File::put($update->workPath('swap-journal.jsonl'), json_encode(['op' => 'put', 'path' => 'app/Keep.php', 'existed' => true]) . "\n"
        . json_encode(['op' => 'put', 'path' => 'app/Added.php', 'existed' => false]) . "\n");
    rename($this->site . '/app/Keep.php', $update->workPath('backup/files/app/Keep.php'));
    File::put($this->site . '/app/Keep.php', 'keep-new');
    File::put($this->site . '/app/Added.php', 'brand-new');
    $update->fill(['cursor' => ['swap_started' => true]])->save();

    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::ROLLED_BACK)
        ->and(File::get($this->site . '/app/Keep.php'))->toBe('keep-old')
        ->and(File::exists($this->site . '/app/Added.php'))->toBeFalse()
        ->and(File::get($this->site . '/app/Gone.php'))->toBe('to-be-deleted');
});

test('a ready update can be cancelled without touching the site', function () {
    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));
    $updater->cancel($update);

    expect($update->refresh()->status)->toBe(SystemUpdate::FAILED)
        ->and(File::exists($update->workPath()))->toBeFalse()
        ->and(File::get($this->site . '/app/Keep.php'))->toBe('keep-old');
});

// ─── پنل ادمین ──────────────────────────────────────────────────────────────

test('only a super-admin can open the system update page', function () {
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin)->get(route('admin.system-update.index'))->assertForbidden();

    $super = User::factory()->create();
    $super->assignRole('super-admin');
    $this->withoutVite();
    $this->actingAs($super)->get(route('admin.system-update.index'))
        ->assertOk()
        ->assertSee('بارگذاری بسته‌ی آپدیت')
        ->assertSee('ArtaCMS v' . AppVersion::current());
});

test('a package uploaded in several chunks is reassembled and validated', function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    $super = User::factory()->create();
    $super->assignRole('super-admin');

    $zip    = File::get(upMakePackage($this->root, $this->keys['secret'], ['VERSION' => "9.9.9\n", 'app/Added.php' => str_repeat('x', 5000)], ['version' => '9.9.9', 'deleted' => []]));
    $pieces = str_split($zip, (int) ceil(strlen($zip) / 3));
    $id     = 'abcdef0123456789';

    foreach ($pieces as $i => $piece) {
        $tmp = tempnam($this->root, 'chunk');
        File::put($tmp, $piece);

        $response = $this->actingAs($super)->post(route('admin.system-update.upload'), [
            'upload_id' => $id,
            'index'     => $i,
            'total'     => count($pieces),
            'chunk'     => new \Illuminate\Http\UploadedFile($tmp, 'chunk', null, null, true),
        ], ['Accept' => 'application/json']);
        $response->assertOk();
    }

    $response->assertJson(['done' => true]);
    $update = SystemUpdate::sole();
    expect($update->status)->toBe(SystemUpdate::READY)
        ->and($update->to_version)->toBe('9.9.9')
        ->and(File::exists($this->storage . "/app/updates/incoming/{$id}.part"))->toBeFalse();
});

test('chunks out of order are refused', function () {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    $super = User::factory()->create();
    $super->assignRole('super-admin');

    $tmp = tempnam($this->root, 'chunk');
    File::put($tmp, 'part');

    $this->actingAs($super)->post(route('admin.system-update.upload'), [
        'upload_id' => 'abcdef0123456789',
        'index'     => 2,
        'total'     => 3,
        'chunk'     => new \Illuminate\Http\UploadedFile($tmp, 'chunk', null, null, true),
    ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonFragment(['message' => 'ترتیب تکه‌های فایل به هم خورد؛ دوباره بارگذاری کنید.']);
});

test('a package without any vendor file never prunes the site vendor folder', function () {
    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], [
        'VERSION'      => "0.9.1\n",
        'app/Keep.php' => 'keep-new',
    ], ['mirror' => ['vendor'], 'deleted' => []]));
    $updater->start($update);
    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::COMPLETED)
        ->and(File::get($this->site . '/vendor/stale/Old.php'))->toBe('stale-vendor');
});

test('after a successful update only the latest backup folder is kept', function () {
    $old = SystemUpdate::create(['from_version' => '0.8.0', 'to_version' => '0.8.5', 'status' => SystemUpdate::ROLLED_BACK]);
    File::ensureDirectoryExists($old->workPath('backup'));

    $updater = upUpdater($this->site);
    $update  = $updater->prepare(upMakePackage($this->root, $this->keys['secret'], upDefaultFiles()));
    $updater->start($update);
    $update = upRunToEnd($updater, $update);

    expect($update->status)->toBe(SystemUpdate::COMPLETED)
        ->and(File::exists($old->workPath()))->toBeFalse()
        ->and(File::exists($update->workPath('backup/database.sql')))->toBeTrue();
});

test('module-level CLAUDE.md (internal Claude Code instructions) is excluded from release packages, other nested docs are not', function () {
    $ex = (array) config('updater.release_exclude');
    expect(\App\Updater\UpdatePaths::matches('modules/ArtMentor/CLAUDE.md', $ex))->toBeTrue()
        ->and(\App\Updater\UpdatePaths::matches('CLAUDE.md', $ex))->toBeTrue()
        // '*.md' فقط ریشه — README ماژول‌ها مثل قبل داخل بسته می‌مونن
        ->and(\App\Updater\UpdatePaths::matches('modules/Slideshow/README.md', $ex))->toBeFalse();
});
