<?php

use App\Models\Module;
use App\Models\TeamMember;
use App\Modules\ModuleManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Shop\Models\Product;
use Tests\Support\RocketSource;

/**
 * واردکننده‌ی Rocket LMS، بخش کاتالوگ (۲۰۲۶-۱۲-۰۷): دسته، مدرس، دوره، فصل، جلسه و محصول دوره‌ی
 * پولی، از یک دیتابیس مبدأ ساختگی به شکل دامپ Rocket.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    foreach ([['shop', 'modules/Shop'], ['academy', 'modules/Academy']] as [$slug, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        // برنامه‌ی کنسولی که migrate ساخت دستور ماژول‌هایی را که بعد بار می‌شوند ندارد
        app(Kernel::class)->setArtisan(null);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    RocketSource::boot();
});

/** کاتالوگ نمونه: دو دسته، یک مدرس، دوره‌ی پولی، رایگان و حذف‌شده، فصل‌ها و جلسه‌ها. */
function rktCatalog(): void
{
    RocketSource::catalog();
}

/** اجرای دستور با مبدأ ساختگی. */
function rktImport(array $options = []): Illuminate\Testing\PendingCommand
{
    return test()->artisan('academy:import-rocket', $options + ['--connection' => RocketSource::CONNECTION]);
}

it('imports categories, the instructor, courses, sections and lessons with the exact slugs', function () {
    rktCatalog();

    rktImport()->assertSuccessful();

    expect(CourseCategory::query()->orderBy('legacy_id')->pluck('name', 'slug')->all())
        ->toBe(['programming' => 'برنامه‌نویسی', 'design' => 'طراحی']);

    $member = TeamMember::query()->sole();
    expect($member->name)->toBe('مدرس آزمایشی')
        ->and($member->slug)->toBe('مدرس-آزمایشی')
        ->and($member->position)->toBe('برنامه‌نویس')
        ->and($member->user_email)->toBe('teacher@example.test');

    $paid = Course::query()->where('legacy_id', 100)->sole();
    expect($paid->slug)->toBe('Learning-PHP')
        ->and($paid->title)->toBe('آموزش پی‌اچ‌پی')
        ->and($paid->excerpt)->toBe('خلاصه‌ی سئو')
        ->and($paid->body)->toBe('<p>متن دوره</p>')
        ->and($paid->is_free)->toBeFalse()
        ->and($paid->duration_minutes)->toBe(600)
        ->and($paid->status)->toBe(Course::STATUS_PUBLISHED)
        ->and($paid->instructor_id)->toBe($member->id)
        ->and($paid->category->slug)->toBe('programming')
        ->and($paid->intro_video)->toBe(['provider' => 'external', 'url' => 'https://dl.example.test/demo.mp4'])
        ->and($paid->published_at->timestamp)->toBe(1718800000);

    $free = Course::query()->where('legacy_id', 101)->sole();
    expect($free->is_free)->toBeTrue()
        ->and($free->product_id)->toBeNull()
        ->and($free->access_days)->toBe(50)
        ->and($free->excerpt)->toBeNull()
        ->and($free->intro_video)->toBeNull()
        ->and($free->cover)->toBeNull()
        ->and(Course::query()->where('slug', 'deleted-course')->exists())->toBeFalse();

    expect(CourseSection::query()->where('course_id', $paid->id)->orderBy('sort')->orderBy('id')->pluck('title')->all())
        ->toBe(['فصل اول', 'فصل دوم'])
        ->and(CourseSection::query()->where('course_id', $free->id)->orderBy('sort')->orderBy('id')->pluck('title')->all())
        ->toBe(['فصل الف', 'فصل ب']);
});

it('keeps playable lessons published and imports broken ones as drafts', function () {
    rktCatalog();

    rktImport()
        ->expectsOutputToContain('آدرس صفحه است نه فایل')
        ->assertSuccessful();

    $lessons = CourseLesson::query()->get()->keyBy('legacy_id');

    expect($lessons)->toHaveCount(5)
        ->and($lessons->has(5005))->toBeFalse();

    expect($lessons[5000]->status)->toBe(CourseLesson::STATUS_PUBLISHED)
        ->and($lessons[5000]->is_preview)->toBeTrue()
        ->and($lessons[5000]->title)->toBe('جلسه یک')
        ->and($lessons[5000]->body)->toBe('توضیح')
        ->and($lessons[5000]->media)->toBe(['provider' => 'external', 'url' => 'https://dl.example.test/a.mp4'])
        ->and($lessons[5000]->sort)->toBe(2)
        ->and($lessons[5001]->status)->toBe(CourseLesson::STATUS_DRAFT)
        ->and($lessons[5001]->media)->toBeNull()
        ->and($lessons[5001]->sort)->toBe(1)
        ->and($lessons[5002]->status)->toBe(CourseLesson::STATUS_DRAFT)
        ->and($lessons[5002]->title)->toBe('جلسه سه')
        ->and($lessons[5003]->status)->toBe(CourseLesson::STATUS_PUBLISHED)
        ->and($lessons[5003]->title)->toBe('جلسه چهار')
        ->and($lessons[5003]->type)->toBe(CourseLesson::TYPE_VIDEO)
        ->and($lessons[5004]->type)->toBe(CourseLesson::TYPE_FILE)
        ->and($lessons[5004]->title)->toBe('جلسه 5004')
        ->and($lessons[5004]->section->title)->toBe('فصل ب');
});

it('gives a paid course a Shop product priced in toman, or in rials when the shop counts rials', function (string $currency, int $price) {
    config(['shop.currency' => $currency]);
    rktCatalog();

    rktImport()->assertSuccessful();

    $course = Course::query()->where('legacy_id', 100)->sole();
    $product = Product::query()->findOrFail($course->product_id);

    expect($product->price)->toBe($price)
        ->and($product->slug)->toBe('course-Learning-PHP')
        ->and($product->status)->toBe('published')
        ->and((bool) $product->manage_stock)->toBeFalse()
        ->and(Product::query()->count())->toBe(1);
})->with([
    'toman' => ['IRT', 150000],
    'rial'  => ['IRR', 1500000],
]);

it('updates the same rows when run again, and adopts a hand-made row with the same slug', function () {
    rktCatalog();
    $manual = CourseCategory::create(['name' => 'دستی', 'slug' => 'design', 'is_active' => false]);

    rktImport()->assertSuccessful();
    rktImport()->expectsOutputToContain('به‌روز شد')->assertSuccessful();

    expect(CourseCategory::query()->count())->toBe(2)
        ->and($manual->fresh()->legacy_id)->toBe(11)
        ->and($manual->fresh()->is_active)->toBeFalse()
        ->and(Course::query()->count())->toBe(2)
        ->and(CourseSection::query()->count())->toBe(4)
        ->and(CourseLesson::query()->count())->toBe(5)
        ->and(TeamMember::query()->count())->toBe(1)
        ->and(Product::query()->count())->toBe(1);
});

it('changes nothing on a dry run', function () {
    rktCatalog();

    rktImport(['--dry-run' => true])
        ->expectsOutputToContain('اجرای آزمایشی')
        ->assertSuccessful();

    expect(Course::query()->count())->toBe(0)
        ->and(CourseLesson::query()->count())->toBe(0)
        ->and(TeamMember::query()->count())->toBe(0)
        ->and(Product::query()->count())->toBe(0);
});

it('copies only referenced files under /store/ and never leaves the given folder', function () {
    Storage::fake('public');
    $root = sys_get_temp_dir() . '/rkt-files-' . uniqid();
    File::ensureDirectoryExists($root . '/store/1');
    File::ensureDirectoryExists($root . '/store/5');
    File::put($root . '/store/1/php.jpg', 'jpg-bytes');
    File::put($root . '/store/1/cat.png', 'png-bytes');
    File::put($root . '/store/1/demo.mp4', 'mp4-bytes');
    File::put($root . '/store/5/avatar.png', 'avatar-bytes');
    File::put($root . '/store/5/unreferenced.pdf', 'private');
    File::put($root . '/secret.txt', 'secret');

    rktCatalog();
    RocketSource::insert('webinars', [
        ['id' => 103, 'teacher_id' => 5, 'category_id' => 10, 'slug' => 'escape', 'thumbnail' => '/store/../secret.txt', 'price' => null],
        // ویدیوی معرفیِ بارگذاری‌شده روی همان سایت، و آدرس کامل هاست دیگری که فقط مسیرش /store/ است
        ['id' => 104, 'teacher_id' => 5, 'category_id' => 10, 'slug' => 'local-demo', 'video_demo' => '/store/1/demo.mp4',
            'video_demo_source' => 'external_link', 'thumbnail' => 'https://dl.example.test/store/1/php.jpg', 'price' => null],
    ]);

    try {
        rktImport(['--files' => $root])->assertSuccessful();
    } finally {
        File::deleteDirectory($root);
    }

    expect(Course::query()->where('legacy_id', 100)->value('cover'))->toBe('legacy/store/1/php.jpg')
        ->and(Course::query()->where('legacy_id', 103)->value('cover'))->toBeNull()
        ->and(Course::query()->where('legacy_id', 104)->value('cover'))->toBeNull()
        ->and(Course::query()->where('legacy_id', 104)->sole()->intro_video)->toBe(['provider' => 'local', 'url' => '/storage/legacy/store/1/demo.mp4'])
        ->and(CourseCategory::query()->where('legacy_id', 10)->value('image'))->toBe('legacy/store/1/cat.png')
        ->and(TeamMember::query()->value('photo'))->toBe('legacy/store/5/avatar.png');

    Storage::disk('public')->assertExists('legacy/store/1/php.jpg');
    Storage::disk('public')->assertMissing('legacy/store/5/unreferenced.pdf');
    Storage::disk('public')->assertMissing('legacy/secret.txt');
    expect(Storage::disk('public')->allFiles())->toHaveCount(4);
});

it('refuses the site database as its source, a missing source table, and a files folder without store', function () {
    rktImport(['--connection' => config('database.default')])
        ->expectsOutputToContain('همان دیتابیس سایت')
        ->assertFailed();

    Schema::connection(RocketSource::CONNECTION)->drop('webinar_chapter_items');
    rktImport()->expectsOutputToContain('webinar_chapter_items')->assertFailed();

    $empty = sys_get_temp_dir() . '/rkt-empty-' . uniqid();
    File::ensureDirectoryExists($empty);
    try {
        rktImport(['--files' => $empty])->expectsOutputToContain('store')->assertFailed();
    } finally {
        File::deleteDirectory($empty);
    }

    expect(Course::query()->count())->toBe(0);
});

it('skips a course whose slug another imported row holds, with its sections and lessons', function () {
    rktCatalog();
    Course::create(['title' => 'دیگری', 'slug' => 'free-design', 'status' => Course::STATUS_DRAFT, 'legacy_id' => 999]);

    rktImport()->expectsOutputToContain('نامک تکراری')->assertSuccessful();

    expect(Course::query()->where('slug', 'free-design')->value('legacy_id'))->toBe(999)
        ->and(CourseSection::query()->count())->toBe(2)
        ->and(CourseLesson::query()->where('legacy_id', 5004)->exists())->toBeFalse();
});

it('rolls the whole catalog back when a row fails halfway', function () {
    config(['shop.currency' => 'USD']);
    rktCatalog();

    rktImport()->expectsOutputToContain('نیمه‌کاره برگشت')->assertFailed();

    expect(CourseCategory::query()->count())->toBe(0)
        ->and(Course::query()->count())->toBe(0)
        ->and(TeamMember::query()->count())->toBe(0);
});
