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

it('creates and publishes a course, section and lesson from the product editor', function () {
    $product = academyEditorProduct();
    $productEditor = route('admin.shop.products.edit', $product);
    $this->actingAs(academyEditorAdmin())->get($productEditor)
        ->assertOk()->assertSee('دورهٔ آموزشی')->assertSee(route('admin.academy.products.course.store', $product));

    $courseData = ['title' => 'دورهٔ جدید', 'slug' => 'دوره-آموزشی', 'is_free' => 0, 'status' => 'draft'];
    $this->from($productEditor)->post(route('admin.academy.products.course.store', $product), $courseData)
        ->assertSessionHasNoErrors()->assertRedirect($productEditor.'#academy-course');
    $course = Course::where('product_id', $product->id)->sole();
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
    ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.shop.products.edit', $product).'#lesson-'.$lesson->id);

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
