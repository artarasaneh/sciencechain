<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\LessonProgress;
use Modules\Shop\Models\Product;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');

    foreach (['shop' => 'Shop', 'academy' => 'Academy'] as $slug => $name) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => 'modules/'.$name]);
        foreach (glob(base_path('modules/'.$name.'/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }

    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

function academyEditorAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin', 'web'));

    return $user;
}

function academyEditorProduct(): Product
{
    return Product::create([
        'title' => 'محصول نمونه', 'slug' => 'academy-product-'.uniqid(), 'price' => 290000,
        'status' => 'published', 'manage_stock' => false,
    ]);
}

function academyEditorLesson(array $overrides = []): array
{
    return $overrides + [
        'title' => 'جلسهٔ نمونه', 'sort' => 1, 'is_preview' => '1', 'status' => 'published',
        'type' => 'video', 'media_url' => 'https://dl.example.test/new-lesson.mp4',
    ];
}

it('creates and publishes a course, section and lesson in the Academy editor', function () {
    $product = academyEditorProduct();
    $this->actingAs(academyEditorAdmin())->get(route('admin.academy.courses.create'))->assertOk()
        ->assertSee(route('admin.academy.courses.store'));
    $courseData = ['title' => 'دورهٔ جدید', 'slug' => 'دوره-آموزشی', 'is_free' => 0, 'price' => 100000, 'status' => 'draft'];
    $created = $this->post(route('admin.academy.courses.store'), $courseData)->assertSessionHasNoErrors();
    $course = Course::where('slug', $courseData['slug'])->sole();
    $productEditor = route('admin.academy.courses.edit', $course);
    $created->assertRedirect($productEditor.'#academy-course');
    $this->get(route('academy.course', $course->slug))->assertNotFound();

    $this->post(route('admin.academy.sections.store', $course), ['title' => 'فصل اول', 'sort' => 1, 'is_published' => 1])
        ->assertSessionHasNoErrors();
    $section = $course->sections()->sole();
    $this->post(route('admin.academy.lessons.store', $course), academyEditorLesson(['section_id' => $section->id]))
        ->assertSessionHasNoErrors();
    $lesson = $course->lessons()->sole();

    $this->get($productEditor)->assertOk()->assertSee('فصل اول')->assertSee('جلسهٔ نمونه');
    $this->patch(route('admin.academy.courses.update', $course), array_replace($courseData, ['status' => 'published']))
        ->assertSessionHasNoErrors()->assertRedirect($productEditor.'#academy-course');

    $this->get(route('academy.course', $course->slug))->assertOk()->assertSee('جلسهٔ نمونه');
    expect($product->fresh()->price)->toBe(290000)
        ->and($lesson->fresh()->section_id)->toBe($section->id);
});

it('edits an imported lesson in place and preserves its progress and metadata', function () {
    $product = academyEditorProduct();
    $course = Course::create(['product_id' => $product->id, 'title' => 'دورهٔ واردشده', 'slug' => 'imported']);
    $section = $course->sections()->create(['title' => 'فصل واردشده', 'sort' => 1]);
    $lesson = $course->lessons()->create([
        'section_id' => $section->id, 'title' => 'جلسهٔ واردشده', 'legacy_id' => 42,
        'media' => ['provider' => 'external', 'url' => 'https://dl.example.test/old.mp4', 'duration' => 120],
        'attachments' => ['notes.pdf'],
    ]);
    $progress = LessonProgress::create([
        'user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'lesson_id' => $lesson->id, 'position_seconds' => 10,
    ]);

    $this->actingAs(academyEditorAdmin())->patch(route('admin.academy.lessons.update', [$course, $lesson]), academyEditorLesson([
        'title' => 'جلسهٔ ویرایش‌شده', 'section_id' => $section->id, 'status' => 'draft',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.academy.courses.edit', $course).'#lesson-'.$lesson->id);

    expect($lesson->fresh()->title)->toBe('جلسهٔ ویرایش‌شده')
        ->and($lesson->fresh()->legacy_id)->toBe(42)
        ->and($lesson->fresh()->media['duration'])->toBe(120)
        ->and($lesson->fresh()->attachments)->toBe(['notes.pdf'])
        ->and($progress->fresh()->position_seconds)->toBe(10);
});

it('rejects cross-course IDs, invalid URLs, and edits by customers', function () {
    $course = Course::create(['title' => 'رایگان', 'slug' => 'free', 'is_free' => true]);
    $other = Course::create(['title' => 'دیگر', 'slug' => 'other']);
    $foreign = $other->sections()->create(['title' => 'فصل دیگر']);
    $lesson = $other->lessons()->create(['section_id' => $foreign->id, 'title' => 'جلسهٔ دیگر']);
    $this->actingAs(academyEditorAdmin());

    $this->patch(route('admin.academy.lessons.update', [$course, $lesson]), academyEditorLesson())->assertNotFound();
    $this->post(route('admin.academy.lessons.store', $course), academyEditorLesson([
        'section_id' => $foreign->id, 'media_url' => 'javascript:alert(1)',
    ]))->assertSessionHasErrorsIn('lesson-new', ['section_id', 'media_url']);
    $this->get(route('admin.academy.courses.edit', $course))->assertOk()->assertSee('افزودن جلسه');
    $this->actingAs(User::factory()->create())
        ->post(route('admin.academy.lessons.store', $course), academyEditorLesson())->assertRedirect(route('login'));
    expect($course->lessons()->count())->toBe(0);
});

it('lets the owning instructor edit formatted content and both course images without changing sale settings', function () {
    \Illuminate\Support\Facades\Storage::fake('public');
    $instructor = User::factory()->create();
    $member = \App\Models\TeamMember::create(['name' => 'مدرس آزمون', 'slug' => 'editor-test-teacher']);
    \Illuminate\Support\Facades\DB::table('academy_instructors')->insert(['user_id' => $instructor->id, 'team_member_id' => $member->id]);
    $course = Course::create(['title' => 'آموزش', 'slug' => 'rich-editor', 'instructor_id' => $member->id, 'price' => 100000]);
    $other = Course::create(['title' => 'آموزش دیگر', 'slug' => 'another-rich-editor']);
    $url = route('academy.instructor.courses.update', $course);

    $this->actingAs($instructor)->get(route('academy.instructor.courses.edit', $course))
        ->assertOk()->assertSee('تصویر شاخص')->assertSee('توضیحات دوره');
    $this->patch(route('academy.instructor.courses.update', $other), ['body' => '<p>متن</p>'])->assertNotFound();
    $this->post($url, [
        '_method' => 'PATCH',
        'body' => '<h2>سرفصل</h2><p><strong>متن فارسی</strong><script>blocked</script></p>',
        'excerpt' => '<em>خلاصه</em>',
        'featured_image_file' => \Illuminate\Http\UploadedFile::fake()->image('featured.png', 10, 10),
        'cover_file' => \Illuminate\Http\UploadedFile::fake()->image('cover.png', 20, 20),
        'intro_source' => 'external', 'intro_url' => 'https://media.example.test/intro.mp4',
        'price' => 1, 'status' => 'published',
    ])->assertSessionHasNoErrors();

    $course->refresh();
    expect($course->body)->toBe('<h2>سرفصل</h2><p><strong>متن فارسی</strong></p>')
        ->and($course->excerpt)->toBe('<em>خلاصه</em>')
        ->and($course->price)->toBe(100000)
        ->and($course->status)->toBe('draft')
        ->and($course->cardImage())->not->toBe($course->coverImage())
        ->and($course->intro_video['url'])->toBe('https://media.example.test/intro.mp4');
    \Illuminate\Support\Facades\Storage::disk('public')->assertExists([$course->featured_image, $course->cover]);
});

it('streams uploaded introductions publicly and protects an uploaded lesson by its publication and enrollment', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    $admin = academyEditorAdmin();
    $this->actingAs($admin)->post(route('admin.academy.courses.store'), [
        'title' => 'آموزش ویدیو', 'slug' => 'uploaded-media', 'is_free' => 1, 'status' => 'published',
        'intro_source' => 'upload', 'intro_file' => \Illuminate\Http\UploadedFile::fake()->create('intro.mp4', 2, 'video/mp4'),
    ])->assertSessionHasNoErrors();
    $course = Course::where('slug', 'uploaded-media')->sole();
    $this->post(route('admin.academy.sections.store', $course), [
        'title' => 'فصل اول', 'body' => '<p><em>توضیحات فصل اول</em></p>', 'sort' => 1, 'is_published' => 1,
    ])->assertSessionHasNoErrors();
    $section = $course->sections()->sole();
    $this->post(route('admin.academy.lessons.store', $course), academyEditorLesson([
        'section_id' => $section->id, 'is_preview' => '0', 'body' => '<p><strong>تمرین</strong></p>',
        'media_source' => 'upload', 'media_url' => null,
        'media_file' => \Illuminate\Http\UploadedFile::fake()->create('lesson.webm', 2, 'video/webm'),
    ]))->assertSessionHasNoErrors();
    $lesson = $course->lessons()->sole();
    $introUrl = route('academy.media.intro', $course);
    $mediaUrl = route('academy.media.lesson', $lesson);
    $student = User::factory()->create();

    $this->actingAs($student)->get($introUrl)->assertOk()->assertHeader('Content-Type', 'video/mp4');
    $this->get(route('academy.course', $course->slug))->assertOk()->assertSee('<em>توضیحات فصل اول</em>', false);
    $this->get($mediaUrl)->assertNotFound();
    $this->post(route('academy.enroll', $course->slug))->assertRedirect();
    $this->get(route('academy.learn', [$course->slug, $lesson->id]))->assertOk()
        ->assertSee($mediaUrl)->assertSee('<strong>تمرین</strong>', false);
    $this->get($mediaUrl)->assertOk()->assertHeader('Content-Type', 'video/webm')
        ->assertHeader('Cache-Control', 'no-store, private');

    $section->update(['is_published' => false]);
    $this->get($mediaUrl)->assertNotFound();
});
