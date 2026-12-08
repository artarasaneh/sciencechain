<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\AccountMenu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\CourseSection;
use Modules\Academy\Models\LessonProgress;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Product;

/**
 * صفحه‌های سایت ماژول آموزش (۲۰۲۶-۱۲-۰۷): فهرست با پارامترهای Rocket، دسته، صفحه‌ی دوره و سئو، ثبت‌نام
 * رایگان، افزودن به سبد، پخش جلسه با لینک امضاشده، پیشرفت و «دوره‌های من». همه با داده‌ی ساختگی.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    foreach ([['shop', 'فروشگاه‌ساز', 'modules/Shop'], ['academy', 'آموزش', 'modules/Academy']] as [$slug, $name, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
});

/**
 * بوت ماژول‌ها بعد از تنظیم‌ها (پایه‌ی آدرس‌ها هنگام ثبت مسیر خوانده می‌شود).
 *
 * @param  array<string, string>  $settings
 */
function acfBoot(array $settings = []): void
{
    foreach ($settings as $key => $value) {
        Setting::set($key, $value);
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

/** یک دوره‌ی منتشرشده با دو فصل و چهار جلسه (اولی پیش‌نمایش، آخری wmv). */
function acfCourse(array $attrs = [], ?int $price = null, ?int $compare = null): Course
{
    $product = $price !== null ? Product::create([
        'title' => 'محصول دوره', 'slug' => 'course-p-' . uniqid(), 'price' => $price, 'compare_price' => $compare,
        'status' => 'published', 'manage_stock' => false,
    ]) : null;

    $course = Course::create(array_merge([
        'title' => 'دوره‌ی نمونه', 'slug' => 'sample-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'published_at' => now()->subDay(), 'is_free' => $price === null, 'product_id' => $product?->id,
        'excerpt' => 'خلاصه‌ی سئوی دوره', 'body' => '<p>متن کامل درباره‌ی دوره</p>', 'duration_minutes' => 95,
    ], $attrs));

    $s1 = CourseSection::create(['course_id' => $course->id, 'title' => 'فصل اول', 'sort' => 1]);
    $s2 = CourseSection::create(['course_id' => $course->id, 'title' => 'فصل دوم', 'sort' => 2]);
    foreach ([
        [$s1, 'جلسه‌ی یک', true, 'https://dl.example.test/c/1.mp4', 1],
        [$s1, 'جلسه‌ی دو', false, 'https://dl.example.test/c/2.mp4', 2],
        [$s2, 'جلسه‌ی سه', false, 'https://dl.example.test/c/3.mp4', 1],
        [$s2, 'جلسه‌ی چهار', false, 'https://dl.example.test/c/4.wmv', 2],
    ] as [$section, $title, $preview, $url, $sort]) {
        CourseLesson::create(['course_id' => $course->id, 'section_id' => $section->id, 'title' => $title,
            'type' => CourseLesson::TYPE_VIDEO, 'media' => ['provider' => 'external', 'url' => $url],
            'is_preview' => $preview, 'sort' => $sort, 'status' => CourseLesson::STATUS_PUBLISHED]);
    }

    return $course->fresh();
}

/** جلسه‌های دوره به ترتیب سرفصل. */
function acfLessons(Course $course): array
{
    return CourseLesson::where('course_id', $course->id)->orderBy('section_id')->orderBy('sort')->get()->all();
}

function acfEnroll(User $user, Course $course): CourseEnrollment
{
    return CourseEnrollment::create(['user_id' => $user->id, 'course_id' => $course->id, 'source' => CourseEnrollment::SOURCE_MANUAL,
        'started_at' => now()]);
}

/** قالب بوت‌استرپ (لایوت واقعی سایت: JSON-LD، منوی حساب قالب). */
function acfTheme(): void
{
    \App\Models\Theme::query()->update(['is_active' => false]);
    \App\Models\Theme::updateOrCreate(['slug' => 'bootstrap-classic'], ['name' => 'bootstrap-classic', 'version' => '1.0.0', 'author' => 'آرتا رسانه', 'is_active' => true]);
    Cache::forget('active_theme');
}

function acfSigning(): void
{
    Setting::set('academy_media_sign_enabled', '1');
    Setting::set('academy_media_sign_hosts', 'dl.example.test');
    Setting::set('academy_media_sign_secret', 'test-secret');
}

it('فهرست فقط دوره‌ی منتشرشده را نشان می‌دهد و free=on و discount=on همان معنای Rocket را دارند', function () {
    acfBoot();
    $free = acfCourse(['title' => 'دوره‌ی رایگان الف']);
    $paid = acfCourse(['title' => 'دوره‌ی پولی ب'], 200000);
    $sale = acfCourse(['title' => 'دوره‌ی تخفیف‌دار ج'], 100000, 150000);
    acfCourse(['title' => 'پیش‌نویس د', 'status' => Course::STATUS_DRAFT]);
    acfCourse(['title' => 'آینده ه', 'published_at' => now()->addDay()]);

    $this->get(route('academy.catalog'))->assertOk()
        ->assertSee($free->title)->assertSee($paid->title)->assertSee($sale->title)
        ->assertDontSee('پیش‌نویس د')->assertDontSee('آینده ه')
        ->assertSee('200,000 تومان');

    $this->get(route('academy.catalog', ['free' => 'on']))->assertOk()
        ->assertSee($free->title)->assertDontSee($paid->title)->assertDontSee($sale->title);

    $this->get(route('academy.catalog', ['discount' => 'on']))->assertOk()
        ->assertSee($sale->title)->assertDontSee($paid->title)->assertDontSee($free->title);
});

it('ترتیب گران‌ترین و ارزان‌ترین از قیمت محصول فروشگاه می‌آید و دوره‌ی رایگان قیمت ندارد', function () {
    acfBoot();
    acfCourse(['title' => 'ارزان'], 50000);
    acfCourse(['title' => 'گران'], 900000);
    acfCourse(['title' => 'رایگان']);

    $card = fn (string $title) => '<h2 class="h6 mb-2">' . $title . '</h2>';
    $this->get(route('academy.catalog', ['sort' => 'expensive']))->assertOk()
        ->assertSeeInOrder([$card('گران'), $card('ارزان'), $card('رایگان')], false);
    $this->get(route('academy.catalog', ['sort' => 'inexpensive']))->assertOk()
        ->assertSeeInOrder([$card('رایگان'), $card('ارزان'), $card('گران')], false);
});

it('canonical فیلتر را نگه می‌دارد و ترتیب را نه؛ جستجو noindex است؛ صفحه‌ی بعد از آخر ۴۰۴', function () {
    acfBoot([\Modules\Academy\Support\CourseCatalog::KEY_PER_PAGE => '2']);
    foreach (range(1, 3) as $i) {
        acfCourse(['title' => "رایگان {$i}"]);
    }
    $base = route('academy.catalog');

    $this->get($base . '?free=on&sort=newest&page=2')->assertOk()
        ->assertSee('<link rel="canonical" href="' . $base . '?free=on&page=2"', false)
        ->assertSee('<link rel="prev" href="' . $base . '?free=on"', false);

    $this->get($base . '?sort=bestsellers')->assertOk()
        ->assertSee('<link rel="canonical" href="' . $base . '"', false);

    $this->get($base . '?search=' . urlencode('رایگان'))->assertOk()->assertSee('noindex, follow', false);

    $this->get($base . '?page=3')->assertNotFound();
});

it('دسته دوره‌های خودش و زیردسته‌ها را نشان می‌دهد و نامک با حروف دیگر ۳۰۱ می‌گیرد', function () {
    acfBoot();
    $parent = CourseCategory::create(['name' => 'برنامه‌نویسی', 'slug' => 'Programming', 'is_active' => true]);
    $child = CourseCategory::create(['name' => 'پایتون', 'slug' => 'python', 'parent_id' => $parent->id, 'is_active' => true]);
    $other = CourseCategory::create(['name' => 'طراحی', 'slug' => 'design', 'is_active' => true]);
    acfCourse(['title' => 'دوره‌ی والد', 'category_id' => $parent->id]);
    acfCourse(['title' => 'دوره‌ی فرزند', 'category_id' => $child->id]);
    acfCourse(['title' => 'دوره‌ی دیگر', 'category_id' => $other->id]);

    $this->get(route('academy.category', 'Programming'))->assertOk()
        ->assertSee('دوره‌ی والد')->assertSee('دوره‌ی فرزند')->assertDontSee('دوره‌ی دیگر');

    $this->get('/' . \Modules\Academy\Support\AcademyPermalinks::categoryBase() . '/programming?free=on')
        ->assertRedirect(route('academy.category', 'Programming') . '?free=on')->assertStatus(301);
});

it('فهرست کنار صفحه: شمار دسته با زیردسته‌ها، دسته‌ی خالی فقط وقتی باز است؛ دوره‌ی بی‌جلسه «۰ جلسه» نمی‌گوید', function () {
    acfBoot();
    $parent = CourseCategory::create(['name' => 'برنامه‌نویسی', 'slug' => 'programming', 'is_active' => true]);
    $child = CourseCategory::create(['name' => 'پایتون', 'slug' => 'python', 'parent_id' => $parent->id, 'is_active' => true]);
    CourseCategory::create(['name' => 'دسته‌ی خالی', 'slug' => 'empty-cat', 'is_active' => true]);
    acfCourse(['title' => 'دوره‌ی والد', 'category_id' => $parent->id]);
    acfCourse(['title' => 'دوره‌ی فرزند', 'category_id' => $child->id]);
    Course::create(['title' => 'دوره‌ی بی‌جلسه', 'slug' => 'bare-course', 'status' => Course::STATUS_PUBLISHED,
        'published_at' => now()->subDay(), 'is_free' => true, 'category_id' => $parent->id]);

    $html = $this->get(route('academy.catalog'))->assertOk()
        ->assertSee('دوره‌ی بی‌جلسه')->assertDontSee('دسته‌ی خالی')->assertDontSee('0 جلسه')
        ->getContent();
    // والد: دو دوره‌ی خودش و یکی از زیردسته، همان چیزی که صفحه‌ی دسته نشان می‌دهد
    expect($html)->toMatch('/برنامه‌نویسی<\/span>\s*<span class="badge text-bg-light">3<\/span>/u');

    $this->get(route('academy.category', 'empty-cat'))->assertOk()->assertSee('دسته‌ی خالی');
    $this->get(route('academy.course', 'bare-course'))->assertOk()
        ->assertSee('جلسه‌ها هنوز منتشر نشده‌اند')->assertDontSee('ac-course-outline', false);
});

it('صفحه‌ی دوره سرفصل را بالای توضیح دارد و فیلترهای فهرست روی موبایل پشت یک دکمه‌اند', function () {
    acfBoot();
    $course = acfCourse();

    $this->get(route('academy.course', $course->slug))->assertOk()
        ->assertSeeInOrder(['ac-course-outline', 'ac-course-body'], false);

    $this->get(route('academy.catalog'))->assertOk()
        ->assertSee('data-bs-target="#acCatalogAside"', false)
        ->assertSee('class="collapse d-lg-block" id="acCatalogAside"', false);

    // جستجو و «فقط رایگان» = دو فیلتر فعال روی دکمه؛ ترتیب شمرده نمی‌شود
    $this->get(route('academy.catalog', ['free' => 'on', 'search' => 'نمونه', 'sort' => 'bestsellers']))->assertOk()
        ->assertSee('<span class="badge text-bg-primary">2</span>', false);
});

it('پایه‌های Rocket (classes، categories) از تنظیمات می‌آیند', function () {
    acfBoot(['academy_catalog_base' => 'classes', 'academy_category_base' => 'categories', 'academy_course_base' => 'course']);
    $course = acfCourse(['slug' => 'word-excel-powerpoint']);

    expect(route('academy.catalog', [], false))->toBe('/classes')
        ->and(route('academy.category', 'x', false))->toBe('/categories/x')
        ->and(route('academy.course', $course->slug, false))->toBe('/course/word-excel-powerpoint');

    $this->get('/classes?free=on')->assertOk()->assertSee($course->title);
    $this->get('/course/word-excel-powerpoint')->assertOk();
});

it('صفحه‌ی دوره: یک h1، canonical، اسکیمای Course با قیمت ریالی، سرفصل و دکمه‌ی خرید', function () {
    acfBoot();
    acfTheme();
    $course = acfCourse(['title' => 'یادگیری بلاکچین'], 150000);

    $html = $this->get(route('academy.course', $course->slug))->assertOk()
        ->assertSee('<link rel="canonical" href="' . route('academy.course', $course->slug) . '"', false)
        ->assertSee('<meta name="description" content="خلاصه‌ی سئوی دوره"', false)
        ->assertSee('فصل اول')->assertSee('جلسه‌ی سه')->assertSee('متن کامل درباره‌ی دوره')
        ->assertSee('1 ساعت')->assertSee('35 دقیقه')
        ->assertSee('150,000 تومان')->assertSee(route('academy.buy', $course->slug), false)
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and(preg_match('#<h1[^>]*>\s*یادگیری بلاکچین\s*</h1>#u', $html))->toBe(1);

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $graph = collect($m[1])->flatMap(fn ($j) => json_decode($j, true)['@graph'] ?? [json_decode($j, true)]);
    $node = $graph->firstWhere('@type', 'Course');
    expect($node['name'])->toBe('یادگیری بلاکچین')
        ->and($node['offers']['price'])->toBe(1500000)
        ->and($node['offers']['priceCurrency'])->toBe('IRR')
        ->and($node['hasCourseInstance']['courseWorkload'])->toBe('PT1H35M')
        ->and($graph->firstWhere('@type', 'BreadcrumbList'))->not->toBeNull();

    // پیش‌نویس و نامک ناموجود
    $draft = acfCourse(['status' => Course::STATUS_DRAFT]);
    $this->get(route('academy.course', $draft->slug))->assertNotFound();
    $this->get(route('academy.course', 'no-such-course'))->assertNotFound();
});

it('نامک دوره با حروف دیگر به نامک رسمی ۳۰۱ می‌شود', function () {
    acfBoot();
    $course = acfCourse(['slug' => 'Word-Excel']);

    $this->get('/' . \Modules\Academy\Support\AcademyPermalinks::courseBase() . '/word-excel')
        ->assertStatus(301)->assertRedirect(route('academy.course', 'Word-Excel'));
});

it('ثبت‌نام رایگان: مهمان به ورود می‌رود، کاربر ثبت‌نام می‌شود و به اولین جلسه می‌رسد', function () {
    acfBoot();
    $course = acfCourse();
    $first = acfLessons($course)[0];

    $this->post(route('academy.enroll', $course->slug))->assertRedirect(route('login'));
    expect(CourseEnrollment::count())->toBe(0);

    $user = User::factory()->create();
    $this->actingAs($user)->post(route('academy.enroll', $course->slug))->assertRedirect(route('academy.learn', $course->slug));
    expect(CourseEnrollment::where('user_id', $user->id)->where('course_id', $course->id)->value('source'))->toBe(CourseEnrollment::SOURCE_FREE);

    $this->actingAs($user)->get(route('academy.learn', $course->slug))->assertRedirect(route('academy.learn', [$course->slug, $first->id]));
    $this->actingAs($user)->get(route('academy.course', $course->slug))->assertSee('شروع یادگیری');

    // دوره‌ی پولی ثبت‌نام رایگان ندارد
    $paid = acfCourse([], 99000);
    $this->actingAs($user)->post(route('academy.enroll', $paid->slug))->assertRedirect(route('academy.course', $paid->slug));
    expect(CourseEnrollment::where('course_id', $paid->id)->exists())->toBeFalse();
});

it('خرید: محصول دوره یک بار به سبد می‌رود و کاربر به سبد می‌رسد؛ ثبت‌نام‌شده به پخش می‌رود', function () {
    acfBoot();
    $course = acfCourse([], 120000);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('academy.buy', $course->slug))->assertRedirect(route('shop.cart.index'));
    $this->actingAs($user)->post(route('academy.buy', $course->slug))->assertRedirect(route('shop.cart.index'));

    $cart = Cart::where('user_id', $user->id)->firstOrFail();
    expect($cart->items()->count())->toBe(1)->and((int) $cart->items()->value('quantity'))->toBe(1);

    $this->actingAs($user)->get(route('academy.course', $course->slug))->assertSee('در سبد خرید است');

    acfEnroll($user, $course);
    $this->actingAs($user)->post(route('academy.buy', $course->slug))->assertRedirect(route('academy.learn', $course->slug));
});

it('پخش: پیش‌نمایش برای مهمان با لینک امضاشده باز است و جلسه‌ی قفل به ورود یا صفحه‌ی دوره می‌رود', function () {
    acfSigning();
    acfBoot();
    $course = acfCourse([], 80000);
    [$preview, $locked] = acfLessons($course);

    $html = $this->get(route('academy.learn', [$course->slug, $preview->id]))->assertOk()
        ->assertSee('noindex, nofollow', false)->getContent();
    expect($html)->toMatch('#src="https://dl\.example\.test/c/1\.mp4\?e=\d+&amp;s=[A-Za-z0-9_-]+"#');

    // بدون شماره‌ی جلسه، مهمان به اولین پیش‌نمایش می‌رود
    $this->get(route('academy.learn', $course->slug))->assertRedirect(route('academy.learn', [$course->slug, $preview->id]));

    $this->get(route('academy.learn', [$course->slug, $locked->id]))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user)->get(route('academy.learn', [$course->slug, $locked->id]))
        ->assertRedirect(route('academy.course', $course->slug));

    // جلسه‌ی دوره‌ی دیگر با نامک این دوره
    $other = acfCourse();
    $this->actingAs($user)->get(route('academy.learn', [$course->slug, acfLessons($other)[1]->id]))->assertNotFound();
});

it('پخش برای ثبت‌نام‌شده: ویدیو با جای قبلی، wmv لینک دانلود، تکمیل و رفتن به جلسه‌ی بعد', function () {
    acfSigning();
    acfBoot();
    $course = acfCourse([], 80000);
    [$l1, $l2, $l3, $l4] = acfLessons($course);
    $user = User::factory()->create();
    acfEnroll($user, $course);
    LessonProgress::create(['user_id' => $user->id, 'course_id' => $course->id, 'lesson_id' => $l2->id, 'position_seconds' => 125]);

    $this->actingAs($user)->get(route('academy.learn', [$course->slug, $l2->id]))->assertOk()
        ->assertSee('data-position="125"', false)
        ->assertSee(route('academy.lesson.position', [$course->slug, $l2->id]), false);

    $this->actingAs($user)->get(route('academy.learn', [$course->slug, $l4->id]))->assertOk()
        ->assertSee('دانلود فایل جلسه')->assertDontSee('<video', false);

    $this->actingAs($user)->post(route('academy.lesson.complete', [$course->slug, $l2->id]))
        ->assertRedirect(route('academy.learn', [$course->slug, $l3->id]));
    expect((int) CourseEnrollment::where('user_id', $user->id)->value('progress_percent'))->toBe(25)
        ->and((int) CourseEnrollment::where('user_id', $user->id)->value('last_lesson_id'))->toBe($l2->id);

    // بدون شماره‌ی جلسه ⇒ ادامه از آخرین جلسه
    $this->actingAs($user)->get(route('academy.learn', $course->slug))->assertRedirect(route('academy.learn', [$course->slug, $l2->id]));

    // جای پخش
    $this->actingAs($user)->postJson(route('academy.lesson.position', [$course->slug, $l3->id]), ['seconds' => 42])->assertOk();
    expect((int) LessonProgress::where('user_id', $user->id)->where('lesson_id', $l3->id)->value('position_seconds'))->toBe(42);
    $this->actingAs($user)->postJson(route('academy.lesson.position', [$course->slug, $l3->id]), ['seconds' => -1])->assertStatus(422);

    // آخرین جلسه ⇒ پیام پایان دوره
    foreach ([$l1, $l3] as $lesson) {
        $this->actingAs($user)->post(route('academy.lesson.complete', [$course->slug, $lesson->id]));
    }
    $this->actingAs($user)->post(route('academy.lesson.complete', [$course->slug, $l4->id]))
        ->assertRedirect(route('academy.learn', [$course->slug, $l4->id]))
        ->assertSessionHas('success', 'همه‌ی جلسه‌های این دوره را تمام کردید.');
    expect((int) CourseEnrollment::where('user_id', $user->id)->value('progress_percent'))->toBe(100);
});

it('تکمیل و جای پخش بدون ثبت‌نام فعال ۴۰۳ است', function () {
    acfBoot();
    $course = acfCourse([], 80000);
    [$preview] = acfLessons($course);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('academy.lesson.complete', [$course->slug, $preview->id]))->assertForbidden();
    $this->actingAs($user)->postJson(route('academy.lesson.position', [$course->slug, $preview->id]), ['seconds' => 3])->assertForbidden();

    $enrollment = acfEnroll($user, $course);
    $enrollment->update(['revoked_at' => now()]);
    $this->actingAs($user)->post(route('academy.lesson.complete', [$course->slug, $preview->id]))->assertForbidden();
    expect(LessonProgress::count())->toBe(0);
});

it('دوره‌های من: ثبت‌نام‌ها با پیشرفت و وضعیت، گواهی با کد چاپی، و پیوند در منوی حساب', function () {
    acfBoot();
    $user = User::factory()->create();
    $active = acfCourse(['title' => 'دوره‌ی فعال']);
    $revoked = acfCourse(['title' => 'دوره‌ی لغوشده']);
    acfEnroll($user, $active)->update(['progress_percent' => 40]);
    acfEnroll($user, $revoked)->update(['revoked_at' => now()]);
    acfCourse(['title' => 'دوره‌ی دیگران']);
    CourseCertificate::create(['user_id' => $user->id, 'course_id' => $active->id, 'code' => 'NEWCODE1', 'legacy_code' => '17',
        'issued_at' => now(), 'snapshot' => ['student_name' => 'x', 'course_title' => 'دوره‌ی فعال']]);

    $this->get(route('academy.account.courses'))->assertRedirect(route('login'));

    // منوی حساب (از ۲۰۲۶-۱۲-۰۸ همیشه نسخه‌ی قالب پایه؛ منوی جدای ماژول فروشگاه حذف شد — ترتیبش در تست بعدی)
    $html = $this->actingAs($user)->get(route('academy.account.courses'))->assertOk()
        ->assertSee('href="' . route('academy.account.courses') . '"', false)->assertSee('دوره‌های من')
        ->assertSee('دوره‌ی فعال')->assertSee('40٪ پیشرفت')->assertSee('دوره‌ی لغوشده')->assertSee('لغو شده')
        ->assertDontSee('دوره‌ی دیگران')->assertSee('<code>17</code>', false)
        ->assertSee('noindex, nofollow', false)->getContent();

    expect(mb_strpos($html, 'دوره‌ی فعال'))->toBeLessThan(mb_strpos($html, 'دوره‌ی لغوشده'));
});

it('منوی حساب قالب بوت‌استرپ «دوره‌های من» را بعد از پیشخوان دارد', function () {
    acfBoot();
    acfTheme(); // پیش از اولین درخواست: یابنده‌ی ویو مسیر بازنویسی قالب را کش می‌کند
    $user = User::factory()->create();

    $html = $this->actingAs($user)->get(route('academy.account.courses'))->assertOk()->getContent();
    $menu = mb_substr($html, (int) mb_strpos($html, 'list-group bs-account-menu'));

    expect($menu)->toContain('href="' . route('academy.account.courses') . '"')
        ->and(mb_strpos($menu, 'پیشخوان'))->toBeLessThan(mb_strpos($menu, 'دوره‌های من'))
        ->and(mb_strpos($menu, 'دوره‌های من'))->toBeLessThan(mb_strpos($menu, 'سفارش‌های من'));
});

it('AccountMenu: فقط مسیر ثبت‌شده، جای after، و بدون تکرار', function () {
    AccountMenu::flush();
    AccountMenu::add('home', 'خانه', 'fa-house', 'b');
    AccountMenu::add('missing.route.name', 'ناموجود');
    \Illuminate\Support\Facades\Route::get('/__acf-home', fn () => 'ok')->name('home');
    app('router')->getRoutes()->refreshNameLookups();

    $links = AccountMenu::merge(['a' => ['A', '/a', ''], 'b' => ['B', '/b', ''], 'c' => ['C', '/c', '']]);
    expect(array_keys($links))->toBe(['a', 'b', 'home', 'c']);

    expect(array_keys(AccountMenu::merge(['home' => ['H', '/h', '']])))->toBe(['home']);
    AccountMenu::flush();
});
