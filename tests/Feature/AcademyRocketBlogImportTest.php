<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Import\Rocket\BlogImporter;
use Modules\Academy\Models\LegacyMap;
use Spatie\Permission\Models\Role;
use Tests\Support\RocketSource;

/**
 * واردکننده‌ی Rocket LMS، بخش وبلاگ (۲۰۲۶-۱۲-۰۷): دسته و نوشته با نامک دقیق، تصویر، نویسنده، ذکر
 * منبع برای برگردان‌ها، و اجرای دوباره‌ای که ویرایش سایت تازه را پاک نمی‌کند.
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
    Storage::fake('public');
    RocketSource::boot();
});

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/rkb-*') ?: [] as $path) {
        is_dir($path) ? File::deleteDirectory($path) : File::delete($path);
    }
});

/** نویسنده‌ی واردشده، دسته‌ها و چهار نوشته با همه‌ی حالت‌ها. */
function rkbBlog(): void
{
    RocketSource::insert('users', [
        ['id' => 7, 'full_name' => 'نویسنده', 'role_name' => 'teacher', 'email' => 'writer@example.test', 'password' => Hash::make('x')],
    ]);
    RocketSource::insert('blog_categories', [
        ['id' => 39, 'slug' => 'مقالات', 'description' => '<p>همه‌ی مقاله‌ها</p>'],
        ['id' => 45, 'slug' => 'آموزش-برنامه-نویسی-Rust', 'description' => null],
        ['id' => 33, 'slug' => 'help', 'description' => null],
    ]);
    RocketSource::insert('blog_category_translations', [
        ['blog_category_id' => 39, 'locale' => 'fa', 'title' => 'مقالات'],
        ['blog_category_id' => 45, 'locale' => 'fa', 'title' => 'آموزش Rust'],
        ['blog_category_id' => 33, 'locale' => 'en', 'title' => 'Help'],
    ]);
    RocketSource::insert('blog', [
        ['id' => 1, 'category_id' => 45, 'author_id' => 7, 'slug' => 'Functions-and-modules-in-Python-02', 'image' => '/store/7/py.jpg',
            'visit_count' => 120, 'created_at' => 1741500000, 'updated_at' => 1741600000],
        ['id' => 2, 'category_id' => 39, 'author_id' => 7, 'slug' => 'how-to-fine-tune-large-language-models',
            'image' => 'https://old.example.test/scince-chain-sample.jpg', 'created_at' => 1757000000],
        ['id' => 3, 'category_id' => 39, 'author_id' => 99, 'slug' => 'آموزش-لینوکس-جلسه-اول', 'status' => 'pending', 'enable_comment' => 0],
        ['id' => 4, 'category_id' => 33, 'author_id' => 7, 'slug' => 'help-1'],
    ]);
    RocketSource::insert('blog_translations', [
        ['blog_id' => 1, 'locale' => 'fa', 'title' => 'توابع و ماژول‌ها', 'description' => '<p>خلاصه&nbsp;<strong>اول</strong></p><p>دوم</p>',
            'content' => '<p>متن</p><img src="/store/7/inline.png" alt="">', 'meta_description' => str_repeat('واژه ', 70)],
        ['blog_id' => 2, 'locale' => 'fa', 'title' => 'تنظیم دقیق مدل زبانی', 'description' => 'خلاصه', 'content' => '<p>بدنه</p>', 'meta_description' => 'متا'],
        ['blog_id' => 3, 'locale' => 'fa', 'title' => 'لینوکس', 'description' => '', 'content' => '<p>لینوکس</p>', 'meta_description' => null],
        ['blog_id' => 4, 'locale' => 'es', 'title' => 'Ayuda', 'description' => '', 'content' => '<p>es</p>', 'meta_description' => null],
        ['blog_id' => 4, 'locale' => 'en', 'title' => 'Help one', 'description' => '', 'content' => '<p>en</p>', 'meta_description' => null],
    ]);
}

/** پوشه‌ی فایل‌های سایت قدیمی با دو تصویر. */
function rkbFiles(): string
{
    $root = sys_get_temp_dir() . '/rkb-' . uniqid();
    File::ensureDirectoryExists($root . '/store/7');
    File::put($root . '/store/7/py.jpg', 'jpg-bytes');
    File::put($root . '/store/7/inline.png', 'png-bytes');

    return $root;
}

/** فایل ذکر منبع؛ ردیف آخر نامکی است که در مبدأ نیست. */
function rkbCredits(string $extra = ''): string
{
    $file = sys_get_temp_dir() . '/rkb-' . uniqid() . '.csv';
    File::put($file, "\xEF\xBB\xBFslug,source_url,source_title,clicks\n"
        . "How-To-Fine-Tune-Large-Language-Models,https://www.example.org/news/how-to-fine-tune-large-language-models/,How to Fine-Tune Large Language Models,35\n"
        . "missing-post,https://www.example.org/news/missing-post/,Missing,0\n" . $extra);

    return $file;
}

function rkbImport(array $options = []): Illuminate\Testing\PendingCommand
{
    return test()->artisan('academy:import-rocket', $options + ['--connection' => RocketSource::CONNECTION, '--only' => 'users,blog']);
}

/** مدیر ارشد سایت، که نوشته‌ی بی‌نویسنده به او می‌رسد. */
function rkbSuperAdmin(): User
{
    Role::findOrCreate('super-admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('super-admin');

    return $admin;
}

it('imports categories and posts with exact slugs, plain excerpts, images and authors', function () {
    rkbBlog();
    $admin = rkbSuperAdmin();

    rkbImport(['--files' => rkbFiles(), '--source-credits' => rkbCredits()])->assertSuccessful();

    expect(Category::query()->orderBy('id')->pluck('name', 'slug')->all())
        ->toBe(['help' => 'Help', 'مقالات' => 'مقالات', 'آموزش-برنامه-نویسی-Rust' => 'آموزش Rust'])
        ->and(Category::query()->where('slug', 'مقالات')->value('description'))->toBe('همه‌ی مقاله‌ها');

    $writer = LegacyMap::localId('rocketlms', 'user', 7);
    $python = Post::query()->where('slug', 'Functions-and-modules-in-Python-02')->sole();
    expect($python->title)->toBe('توابع و ماژول‌ها')
        ->and($python->user_id)->toBe($writer)
        ->and($python->category->slug)->toBe('آموزش-برنامه-نویسی-Rust')
        ->and($python->excerpt)->toBe('خلاصه اول دوم')
        ->and($python->featured_image)->toBe('legacy/store/7/py.jpg')
        ->and($python->content)->toBe('<p>متن</p><img src="/storage/legacy/store/7/inline.png" alt="">')
        ->and(mb_strlen($python->meta_description))->toBeLessThanOrEqual(255)
        ->and($python->meta_description)->toEndWith('…')
        ->and($python->view_count)->toBe(120)
        ->and($python->status)->toBe('published')
        ->and($python->published_at->timestamp)->toBe(1741500000)
        ->and($python->created_at->timestamp)->toBe(1741500000)
        ->and($python->updated_at->timestamp)->toBe(1741600000);
    Storage::disk('public')->assertExists(['legacy/store/7/py.jpg', 'legacy/store/7/inline.png']);

    $credited = Post::query()->where('slug', 'how-to-fine-tune-large-language-models')->sole();
    expect($credited->featured_image)->toBeNull()
        ->and($credited->content)->toBe('<p>بدنه</p>' . "\n" . '<p class="ar-source-credit">منبع: <a href="https://www.example.org/news/how-to-fine-tune-large-language-models/" target="_blank" rel="noopener">How to Fine-Tune Large Language Models</a></p>');

    $linux = Post::query()->where('slug', 'آموزش-لینوکس-جلسه-اول')->sole();
    expect($linux->user_id)->toBe($admin->id)
        ->and($linux->status)->toBe('draft')
        ->and($linux->is_commentable)->toBeFalse()
        ->and($linux->excerpt)->toBeNull();

    expect(Post::query()->where('slug', 'help-1')->value('title'))->toBe('Help one')
        ->and(Post::query()->count())->toBe(4);
});

it('reports credits that match no post and refuses a malformed credits file before writing', function () {
    rkbBlog();
    rkbSuperAdmin();

    rkbImport(['--source-credits' => rkbCredits()])
        ->expectsOutputToContain('missing-post')
        ->assertSuccessful();

    $bad = rkbCredits("help-1,ftp://example.org/x,Bad\n");
    rkbImport(['--source-credits' => $bad])->expectsOutputToContain('--source-credits')->assertFailed();

    $duplicate = rkbCredits("how-to-fine-tune-large-language-models,https://www.example.org/again/,Again\n");
    rkbImport(['--source-credits' => $duplicate])->expectsOutputToContain('تکراری')->assertFailed();
});

it('keeps edits, deletions and counters made on the new site when it runs again', function () {
    rkbBlog();
    rkbSuperAdmin();
    $files = rkbFiles();
    $credits = rkbCredits();
    rkbImport(['--files' => $files, '--source-credits' => $credits])->assertSuccessful();

    $edited = Post::query()->where('slug', 'Functions-and-modules-in-Python-02')->sole();
    $edited->update(['title' => 'عنوان بازنویسی‌شده']);
    $credited = Post::query()->where('slug', 'how-to-fine-tune-large-language-models')->sole();
    $credited->forceFill(['view_count' => 900])->save();
    Post::query()->where('slug', 'آموزش-لینوکس-جلسه-اول')->sole()->delete();
    Category::query()->where('slug', 'help')->sole()->update(['name' => 'راهنما']);

    // مبدأ تازه‌تر: متن نوشته‌ی ۲ و عنوان ۱ عوض شده است
    DB::connection(RocketSource::CONNECTION)->table('blog_translations')->where('blog_id', 2)->update(['content' => '<p>بدنه‌ی تازه</p>']);
    DB::connection(RocketSource::CONNECTION)->table('blog_translations')->where('blog_id', 1)->update(['title' => 'عنوان تازه‌ی مبدأ']);

    // بی --files: تصویرهای کپی‌شده‌ی قبلی سر جایشان می‌مانند
    rkbImport(['--source-credits' => $credits])->assertSuccessful();

    expect($edited->refresh()->title)->toBe('عنوان بازنویسی‌شده')
        ->and($edited->featured_image)->toBe('legacy/store/7/py.jpg')
        ->and($credited->refresh()->content)->toBe('<p>بدنه‌ی تازه</p>' . "\n" . BlogImporter::creditHtml([
            'url' => 'https://www.example.org/news/how-to-fine-tune-large-language-models/', 'title' => 'How to Fine-Tune Large Language Models',
        ]))
        ->and(substr_count($credited->content, 'ar-source-credit'))->toBe(1)
        ->and($credited->view_count)->toBe(900)
        ->and(Post::withTrashed()->where('slug', 'آموزش-لینوکس-جلسه-اول')->sole()->trashed())->toBeTrue()
        ->and(Category::query()->where('slug', 'help')->value('name'))->toBe('راهنما')
        ->and(Post::withTrashed()->count())->toBe(4);

    // سومین اجرا بی‌تغییر در مبدأ چیزی را عوض نمی‌کند
    $before = Post::withTrashed()->orderBy('id')->get(['id', 'title', 'content', 'updated_at'])->toArray();
    rkbImport(['--source-credits' => $credits])->assertSuccessful();
    expect(Post::withTrashed()->orderBy('id')->get(['id', 'title', 'content', 'updated_at'])->toArray())->toBe($before);
});

it('leaves a post that was already on the site untouched and reports a slug the core had to change', function () {
    rkbBlog();
    $admin = rkbSuperAdmin();
    RocketSource::insert('blog', [['id' => 5, 'category_id' => 39, 'author_id' => 7, 'slug' => 'admin']]);
    RocketSource::insert('blog_translations', [['blog_id' => 5, 'locale' => 'fa', 'title' => 'مدیریت', 'description' => '', 'content' => '<p>م</p>']]);
    $manual = Post::query()->create(['user_id' => $admin->id, 'title' => 'دستی', 'slug' => 'help-1', 'content' => '<p>دستی</p>', 'status' => 'published']);

    rkbImport()->expectsOutputToContain('admin-2')->assertSuccessful();
    rkbImport()->assertSuccessful();

    expect($manual->refresh()->title)->toBe('دستی')
        ->and($manual->content)->toBe('<p>دستی</p>')
        ->and(LegacyMap::localId('rocketlms', 'post', 4))->toBe($manual->id)
        ->and(Post::query()->where('slug', 'admin-2')->value('title'))->toBe('مدیریت')
        ->and(Post::query()->count())->toBe(5);
});

it('writes nothing on a dry run', function () {
    rkbBlog();
    rkbSuperAdmin();

    rkbImport(['--files' => rkbFiles(), '--source-credits' => rkbCredits(), '--dry-run' => true])->assertSuccessful();

    expect(Post::query()->count())->toBe(0)
        ->and(Category::query()->count())->toBe(0)
        ->and(LegacyMap::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing('legacy/store/7/py.jpg');
});
