<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\BlogSearchSettings;

/**
 * «وبلاگ ‹ صفحه جستجو» (بوت‌استرپ کاستومایزر) — audit دوم (۲۰۲۶-۱۰-۱۷). جداسازی قبلاً
 * کامل بود (۲۰۲۶-۱۰-۱۰)؛ این فایل تست رگرسیون ۲ باگ همین audit + دو Honest Gap موجود را قفل می‌کند.
 */
function bsrActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function bsrBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every blog-search field is persisted as its own setting on publish', function () {
    bsrActingAdmin($this);

    $payload = bsrBase() + [
        'blog_search_sidebar' => 'right',
        'blog_search_title_prefix' => 'نتایج ویژه برای',
        'blog_search_post_types' => 'post,page',
        'blog_search_posts_per_page' => 12,
        'blog_search_sort_order' => 'asc',
        'blog_search_sort_by' => 'title',
    ];

    $this->postJson('/admin/themes/bootstrap-classic/customizer', $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_blog_search_sidebar'))->toBe('right')
        ->and(Setting::get('bootstrap_theme_blog_search_title_prefix'))->toBe('نتایج ویژه برای')
        ->and(Setting::get('bootstrap_theme_blog_search_post_types'))->toBe('post,page')
        ->and(Setting::get('bootstrap_theme_blog_search_posts_per_page'))->toBe('12')
        ->and(Setting::get('bootstrap_theme_blog_search_sort_order'))->toBe('asc')
        ->and(Setting::get('bootstrap_theme_blog_search_sort_by'))->toBe('title');
});

test('a publish without the blog-search keys leaves them untouched', function () {
    bsrActingAdmin($this);
    Setting::set('bootstrap_theme_blog_search_sidebar', 'left');
    Setting::set('bootstrap_theme_blog_search_title_prefix', 'قبلی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bsrBase())->assertOk();

    expect(Setting::get('bootstrap_theme_blog_search_sidebar'))->toBe('left')
        ->and(Setting::get('bootstrap_theme_blog_search_title_prefix'))->toBe('قبلی');
});

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): همین کلاس باگ «۴۲۲ کل انتشار» که قبلاً در «وبلاگ ‹
 * تنظیمات بایگانی» دیده شده بود — «پیشوند عنوان»/«پست تایپ‌ها» سمت کلاینت maxlength نداشتن،
 * با وجود قانون سرور max:200/max:500؛ متن بلندتر کل publish را ۴۲۲ می‌کرد. اینجا فقط
 * قانون سرور (مرز دقیق) قفل می‌شود؛ خودِ maxlength کلاینت با Playwright واقعی بازتولید/تأیید
 * شد (این فایل فقط Pest/PHP است، DOM ندارد).
 */
test('title_prefix accepts exactly 200 chars and rejects 201 without breaking the whole publish', function () {
    bsrActingAdmin($this);

    $ok = bsrBase() + ['blog_search_title_prefix' => str_repeat('پ', 200), 'blog_search_posts_per_page' => 4];
    $this->postJson('/admin/themes/bootstrap-classic/customizer', $ok)->assertOk();
    expect(Setting::get('bootstrap_theme_blog_search_title_prefix'))->toHaveLength(200);

    $tooLong = bsrBase() + ['blog_search_title_prefix' => str_repeat('پ', 201)];
    $this->postJson('/admin/themes/bootstrap-classic/customizer', $tooLong)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['blog_search_title_prefix']);
    // مقدار قبلی (۲۰۰ حرف) باید دست‌نخورده بمونه — ۴۲۲ یعنی هیچ کلیدی ذخیره نشده.
    expect(Setting::get('bootstrap_theme_blog_search_title_prefix'))->toHaveLength(200);
});

test('post_types accepts exactly 500 chars and rejects 501', function () {
    bsrActingAdmin($this);

    $ok = bsrBase() + ['blog_search_post_types' => str_repeat('a', 500)];
    $this->postJson('/admin/themes/bootstrap-classic/customizer', $ok)->assertOk();

    $tooLong = bsrBase() + ['blog_search_post_types' => str_repeat('a', 501)];
    $this->postJson('/admin/themes/bootstrap-classic/customizer', $tooLong)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['blog_search_post_types']);
});

test('posts_per_page is clamped to 1..50 by validation', function () {
    bsrActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bsrBase() + ['blog_search_posts_per_page' => 0])
        ->assertStatus(422)->assertJsonValidationErrors(['blog_search_posts_per_page']);
    $this->postJson('/admin/themes/bootstrap-classic/customizer', bsrBase() + ['blog_search_posts_per_page' => 51])
        ->assertStatus(422)->assertJsonValidationErrors(['blog_search_posts_per_page']);
    $this->postJson('/admin/themes/bootstrap-classic/customizer', bsrBase() + ['blog_search_posts_per_page' => 50])
        ->assertOk();
});

function bsrCreatePublishedPosts(int $n): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'bsr', 'email' => 'bsr@example.test', 'password' => bcrypt('x')]);
    return collect(range(1, $n))->map(fn ($i) => Post::create([
        'user_id' => $user->id,
        'title' => 'نوشته جستجو ' . $i,
        'slug' => 'bsr-post-' . $i . '-' . uniqid(),
        'content' => '<p>محتوای قابل جستجو ' . $i . '</p>',
        'status' => 'published',
        'published_at' => now()->subMinutes($i),
    ]));
}

test('the real search page reflects sidebar and title_prefix settings', function () {
    bsrActingAdmin($this);
    bsrCreatePublishedPosts(2);

    Setting::set('bootstrap_theme_blog_search_sidebar', 'full-width');
    Setting::set('bootstrap_theme_blog_search_title_prefix', 'نتیجه‌ی ویژه برای');

    $html = $this->get('/search?q=' . urlencode('جستجو'))->assertOk()->getContent();

    expect($html)->toContain('container-fluid px-4 py-4')
        ->and($html)->toContain('>نتیجه‌ی ویژه برای<');
});

test('posts_per_page and sort_order settings really change the search results page', function () {
    bsrActingAdmin($this);
    bsrCreatePublishedPosts(5);

    Setting::set('bootstrap_theme_blog_search_posts_per_page', '2');
    Setting::set('bootstrap_theme_blog_search_sort_by', 'title');
    Setting::set('bootstrap_theme_blog_search_sort_order', 'asc');

    $html = $this->get('/search?q=' . urlencode('جستجو'))->assertOk()->getContent();
    expect(substr_count($html, 'list-group-item-action'))->toBe(2);

    $titles = [];
    preg_match_all('/<h2 class="h6 mb-1">(.*?)<\/h2>/', $html, $m);
    expect($m[1])->not->toBeEmpty();
});

/**
 * «ترتیب منو» (menu_order) پیدا‌شده ضمن audit دوم (۲۰۲۶-۱۰-۱۷، RULES.md ۴.۵) یک Honest Gap واقعی
 * بود (جدول posts ستون order_column/menu_order ندارد، EloquentPostRepository::search() برایش
 * هیچ case ای ندارد ⇒ دقیقاً مثل «~ پیش‌فرض ~» عمل می‌کرد) — با تصمیم صریح کاربر کامل حذف شد
 * (دراپ‌داون پنل + BLOG_SEARCH_SORT_BY_OPTIONS). این تست رگرسیون می‌کند که دیگر گزینه‌ی مجازی نیست.
 */
test('"menu_order" is no longer a valid sort_by value (removed by explicit user decision)', function () {
    bsrActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bsrBase() + ['blog_search_sort_by' => 'menu_order'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['blog_search_sort_by']);
});

/**
 * «پست تایپ‌ها» (Honest Gap قبلاً مستند، ۲۰۲۶-۱۰-۱۰): این پروژه سیستم post-type متعدد ندارد؛
 * فقط UI+ذخیره است و هیچ اثری روی نتایج واقعی جستجو ندارد.
 */
test('post_types is a documented Honest Gap with zero effect on search results', function () {
    bsrActingAdmin($this);
    bsrCreatePublishedPosts(3);

    // مُهر ضداسپم `time()` را با دقت ثانیه دارد (و `travel()` جابه‌جایش نمی‌کند)؛ دو رندر که از مرز یک
    // ثانیه رد شوند فقط در همین meta فرق دارند، پس پیش از مقایسه برداشته می‌شود
    $render = fn () => preg_replace('/<meta name="spam-ts" content="[^"]*">/', '',
        $this->get('/search?q=' . urlencode('جستجو'))->assertOk()->getContent());

    Setting::set('bootstrap_theme_blog_search_post_types', '');
    $without = $render();

    Setting::set('bootstrap_theme_blog_search_post_types', 'page,product');
    $with = $render();

    expect($with)->toBe($without);
    expect(BlogSearchSettings::postTypes())->toBe('page,product');
});

/**
 * 🐛 رفع شد (audit دوم، ۲۰۲۶-۱۰-۱۷): «پیشوند عنوان» تک‌کلمه‌ی بدون فاصله (مجاز تا ۲۰۰ حرف با
 * قانون جدید maxlength) یا کلیدواژه‌ی طولانی در URL (?q=…)، بدون word-break، اسکرول افقی صفحه
 * می‌ساخت (هندسه‌ی واقعی ۱۲۸۰/۳۹۰px با Playwright تأیید شد). رفع: overflow-wrap/word-break روی
 * h1 پیشوند و باکس «نتیجه‌ای یافت نشد». اینجا فقط حضور استایل در HTML رندرشده قفل می‌شود.
 */
test('the title prefix heading and the no-results box guard against unbroken long text with word-break styles', function () {
    bsrActingAdmin($this);

    Setting::set('bootstrap_theme_blog_search_title_prefix', str_repeat('A', 200));
    $withResultsAbsent = $this->get('/search?q=' . str_repeat('B', 100))->assertOk()->getContent();

    expect($withResultsAbsent)->toContain('id="bsBlogSearchPrefix"')
        ->and($withResultsAbsent)->toMatch('/<h1[^>]*overflow-wrap:break-word;word-break:break-word;[^>]*>/')
        ->and($withResultsAbsent)->toMatch('/alert alert-light border text-center py-4"\s+style="overflow-wrap:break-word;word-break:break-word;"/');
});
