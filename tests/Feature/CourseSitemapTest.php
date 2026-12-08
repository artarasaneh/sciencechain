<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\SitemapTypes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Seo\Support\SeoSettings;

/**
 * دوره‌ها و دسته‌های دوره در نقشه‌ی سایت — ۲۰۲۶-۱۲-۰۸.
 *
 * نوع‌های نقشه در هسته ثابت بودند و دوره‌ها (۵۸٪ کلیک‌های سایت قدیم) در هیچ نقشه‌ای نبودند. ماژول آموزش
 * حالا از رجیستری `App\Support\SitemapTypes` دو نوع `courses` و `course-categories` ثبت می‌کند.
 */
// رجیستری ایستاست و بین تست‌ها می‌ماند: هر تست با نوع‌هایی شروع می‌کند که ماژول‌های فعال همان تست ثبت می‌کنند
beforeEach(fn () => SitemapTypes::flush());
afterEach(fn () => SitemapTypes::flush());

function csmAcademyOn(): void
{
    Cache::forget('active_modules');
    SitemapTypes::flush();   // ماژول آموزش موقع boot دوباره ثبت می‌کند
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
    if (! Schema::hasTable('courses')) {
        foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

function csmSeoOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'seo'], ['name' => 'سئو', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    if (! Schema::hasTable('seo_meta')) {
        foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

function csmAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

function csmCategory(string $slug, array $extra = []): CourseCategory
{
    return CourseCategory::create(array_merge(['name' => 'دسته ' . $slug, 'slug' => $slug, 'is_active' => true], $extra));
}

function csmCourse(string $slug, array $extra = []): Course
{
    return Course::create(array_merge([
        'title' => 'دوره ' . $slug, 'slug' => $slug, 'status' => Course::STATUS_PUBLISHED, 'published_at' => now()->subDay(),
    ], $extra));
}

it('lists the catalog, published courses and course categories that show courses', function () {
    csmAcademyOn();
    $python = csmCategory('python');
    $empty = csmCategory('empty-cat');
    $hidden = csmCategory('hidden-cat', ['is_active' => false]);
    $parent = csmCategory('web');
    $child = csmCategory('web-frontend', ['parent_id' => $parent->id]);
    csmCourse('python-basics', ['category_id' => $python->id, 'cover' => 'academy/covers/python.jpg']);
    csmCourse('react-basics', ['category_id' => $child->id]);
    csmCourse('in-hidden-cat', ['category_id' => $hidden->id]);
    csmCourse('draft-course', ['status' => Course::STATUS_DRAFT, 'category_id' => $empty->id]);
    csmCourse('future-course', ['published_at' => now()->addWeek(), 'category_id' => $empty->id]);

    $index = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($index)->toContain(route('sitemap.type', 'courses'))
        ->and($index)->toContain(route('sitemap.type', 'course-categories'));

    $courses = $this->get('/sitemap-courses.xml')->assertOk()->getContent();
    expect($courses)->toContain('<loc>' . route('academy.catalog') . '</loc>')
        ->and($courses)->toContain('<loc>' . route('academy.course', 'python-basics') . '</loc>')
        ->and($courses)->toContain('<loc>' . route('academy.course', 'react-basics') . '</loc>')
        ->and($courses)->toContain('academy/covers/python.jpg</image:loc>')
        ->and($courses)->not->toContain('draft-course')
        ->and($courses)->not->toContain('future-course');

    $categories = $this->get('/sitemap-course-categories.xml')->assertOk()->getContent();
    expect($categories)->toContain('<loc>' . route('academy.category', 'python') . '</loc>')
        ->and($categories)->toContain('<loc>' . route('academy.category', 'web') . '</loc>')
        ->and($categories)->toContain('<loc>' . route('academy.category', 'web-frontend') . '</loc>')
        ->and($categories)->not->toContain('empty-cat')
        ->and($categories)->not->toContain('hidden-cat');
});

it('adds a newly published course without waiting for the sitemap cache', function () {
    csmAcademyOn();
    csmCourse('first-course');
    expect($this->get('/sitemap-courses.xml')->assertOk()->getContent())->not->toContain('second-course');

    csmCourse('second-course');

    expect($this->get('/sitemap-courses.xml')->assertOk()->getContent())
        ->toContain('<loc>' . route('academy.course', 'second-course') . '</loc>');
});

it('gives the course types a Seo sitemap tick that the admin can turn off', function () {
    csmSeoOn();
    csmAcademyOn();
    csmCourse('seo-course');
    $admin = csmAdmin();

    $this->actingAs($admin)->get(route('admin.seo.settings'))->assertOk()
        ->assertSee('دوره‌ها')->assertSee('دسته‌های دوره')
        ->assertSee('id="map-courses" name="sitemap[]" value="courses" class="rounded" checked', false);
    $this->get('/sitemap-courses.xml')->assertOk();

    $this->actingAs($admin)->post(route('admin.seo.settings.update'), ['separator' => '|', 'sitemap' => ['pages', 'posts']])
        ->assertRedirect();

    $this->get('/sitemap-courses.xml')->assertNotFound();
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('sitemap-courses');
    expect(SeoSettings::sitemapTypes())->not->toContain('courses')->not->toContain('course-categories');
});

it('keeps a course type on when the Seo settings were saved before Academy was turned on', function () {
    csmSeoOn();
    $this->actingAs(csmAdmin())->post(route('admin.seo.settings.update'), ['separator' => '|', 'sitemap' => ['pages', 'posts']])
        ->assertRedirect();

    csmAcademyOn();
    csmCourse('late-course');

    expect(SeoSettings::sitemapTypes())->toContain('courses')->toContain('course-categories')->not->toContain('tags');
    expect($this->get('/sitemap-courses.xml')->assertOk()->getContent())->toContain(route('academy.course', 'late-course'));

    // ذخیره‌ای از پیش از این تغییر (بی فهرست «نوع‌های دیده‌شده») فقط نوع‌های هسته را دیده بود
    Setting::where('key', 'seo_sitemap_types_offered')->delete();
    app(\App\Support\SettingsMemo::class)->flush();
    expect(SeoSettings::sitemapTypes())->toContain('courses');
});

it('remembers the course tick when the Seo settings are saved while Academy is off', function () {
    csmSeoOn();
    csmAcademyOn();
    $admin = csmAdmin();
    $this->actingAs($admin)->post(route('admin.seo.settings.update'), ['separator' => '|', 'sitemap' => ['pages', 'courses']])
        ->assertRedirect();

    // ماژول آموزش غیرفعال: نوع‌هایش ثبت نمی‌شوند و فرم تیکی برایشان ندارد
    SitemapTypes::flush();
    $this->actingAs($admin)->post(route('admin.seo.settings.update'), ['separator' => '|', 'sitemap' => ['pages']])
        ->assertRedirect();

    // دوباره فعال
    SitemapTypes::register('courses', 'دوره‌ها', fn (int $limit) => []);
    SitemapTypes::register('course-categories', 'دسته‌های دوره', fn (int $limit) => []);

    expect(SeoSettings::sitemapTypes())->toContain('courses')->not->toContain('course-categories')->not->toContain('posts');
});

it('reports a failing module type and serves the rest of the sitemap', function () {
    Exceptions::fake();
    SitemapTypes::register('broken-type', 'خراب', function (int $limit): array {
        throw new RuntimeException('sitemap source failed');
    });

    expect($this->get('/sitemap.xml')->assertOk()->getContent())
        ->toContain(route('sitemap.type', 'pages'))
        ->not->toContain('sitemap-broken-type');
    $this->get('/sitemap-broken-type.xml')->assertNotFound();
    Exceptions::assertReported(RuntimeException::class);
});

it('refuses a module sitemap type that is not a new lowercase key', function (string $type) {
    expect(fn () => SitemapTypes::register($type, 'x', fn (int $limit) => []))->toThrow(InvalidArgumentException::class);
})->with(['posts', 'products', 'index', 'Courses', 'course_list', '']);
