<?php

use App\Models\Module;
use App\Models\TeamMember;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\SitemapTypes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Models\Course;
use Modules\Seo\Models\SeoMeta;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'Academy', 'status' => 'active', 'path' => 'modules/Academy']);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();

    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::findOrCreate('admin', 'web'));
    $this->teacher = User::factory()->create();
    $member = TeamMember::create(['name' => 'مدرس', 'slug' => 'academy-media-teacher']);
    DB::table('academy_instructors')->insert(['team_member_id' => $member->id, 'user_id' => $this->teacher->id]);
    $this->course = Course::create(['title' => 'دورهٔ نمونه', 'slug' => 'academy-media-seo', 'instructor_id' => $member->id, 'status' => 'published', 'is_free' => true]);
});

it('lets the owning instructor pick and upload course images through the image library', function () {
    $disk = Storage::fake('public');
    $disk->put('uploads/general/featured.png', 'image');
    $disk->put('uploads/general/excluded.svg', '<svg/>');
    $other = Course::create(['title' => 'دورهٔ دیگر', 'slug' => 'other-media-course']);
    $this->actingAs($this->teacher)->get(route('academy.instructor.media.picker', $other))->assertNotFound();
    $this->get(route('academy.instructor.media.picker', [$this->course, 'type' => 'video']))
        ->assertOk()->assertJsonPath('files.0.path', 'uploads/general/featured.png')->assertJsonCount(1, 'files');
    $url = route('academy.instructor.media.store', $this->course);
    $this->postJson($url, ['file' => UploadedFile::fake()->create('payload.svg', 1, 'image/svg+xml')])->assertUnprocessable();
    $broken = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0voAAAAASUVORK5CYII=');
    $this->postJson($url, ['file' => UploadedFile::fake()->createWithContent('corrupt.png', $broken)])->assertUnprocessable();
    expect($disk->allFiles('uploads/academy'))->toBe([]);
    $file = $this->postJson($url, ['file' => UploadedFile::fake()->image('cover.jpg', 10, 10), 'folder' => 'wrong'])
        ->assertOk()->json('path');
    expect($file)->toStartWith('uploads/academy/');
    $this->patch(route('academy.instructor.courses.update', $this->course), [
        'featured_image_selection' => 'uploads/general/featured.png', 'cover_selection' => $file,
    ])->assertSessionHasNoErrors();
    $this->patch(route('academy.instructor.courses.update', $this->course), ['cover_selection' => 'uploads/../wrong.jpg'])
        ->assertSessionHasErrorsIn('course', ['cover_selection']);
    expect($this->course->fresh()->featured_image)->toBe('uploads/general/featured.png')
        ->and($this->course->fresh()->cover)->toBe($file);
});

it('enables the SEO box only in Academy admin and applies saved course metadata and noindex', function () {
    $this->actingAs($this->admin)->get(route('admin.academy.courses.edit', $this->course))
        ->assertOk()->assertDontSee('id="seoBox"', false);
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    Cache::forget('active_modules');
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();

    $this->get(route('admin.academy.courses.edit', $this->course))->assertOk()->assertSee('id="seoBox"', false);
    $this->postJson(route('admin.seo.analyze'), ['type' => 'course', 'id' => $this->course->id, 'keyword' => 'آرتاآکادمی'])
        ->assertOk()->assertJsonStructure(['score', 'checks']);
    $data = [
        'title' => $this->course->title, 'slug' => $this->course->slug, 'status' => 'published', 'is_free' => 1,
        'meta_title' => 'عنوان اختصاصی سئو', 'meta_description' => 'توضیح اختصاصی سئوی دوره',
        'seo' => [
            'focus_keyword' => 'آرتاآکادمی', 'robots_noindex' => 1, 'canonical' => 'https://example.test/course-canonical',
            'og_title' => 'عنوان شبکهٔ اجتماعی', 'og_image' => 'uploads/general/social.jpg',
            'faq' => [['q' => 'این دوره برای کیست؟', 'a' => 'برای همهٔ دانشجویان.']],
        ],
    ];
    $this->patch(route('admin.academy.courses.update', $this->course), $data)->assertSessionHasNoErrors();
    expect(SeoMeta::for($this->course)->focus_keyword)->toBe('آرتاآکادمی');
    $this->get(route('academy.course', $this->course->slug))->assertOk()
        ->assertSee($data['meta_title'])->assertSee($data['meta_description'])->assertSee($data['seo']['og_title'])
        ->assertSee('uploads/general/social.jpg')->assertSee($data['seo']['canonical'])->assertSee('noindex, follow')
        ->assertSee('برای همهٔ دانشجویان.');
    expect(SitemapTypes::urls('courses', 100)->pluck('loc')->all())->not->toContain(route('academy.course', $this->course->slug));

    $this->actingAs($this->teacher)->get(route('academy.instructor.courses.edit', $this->course))
        ->assertOk()->assertDontSee('id="seoBox"', false);
    $this->patch(route('academy.instructor.courses.update', $this->course), [
        'meta_title' => 'عنوان غیرمجاز', 'seo' => ['focus_keyword' => 'بدون مجوز'],
    ])->assertSessionHasNoErrors();
    expect($this->course->fresh()->meta_title)->toBe($data['meta_title'])
        ->and(SeoMeta::for($this->course->fresh())->focus_keyword)->toBe('آرتاآکادمی');
});
