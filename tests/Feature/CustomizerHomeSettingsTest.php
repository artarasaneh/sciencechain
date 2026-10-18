<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;

/**
 * «تنظیمات برگه خانه» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit، ۲۰۲۶-۱۰-۱۸.
 * این بخش audit کامل + تست end-to-end واقعی (مرورگر) اولین‌بار ۲۰۲۶-۱۰-۰۴ داشت (سطح ۴.۸: Blade
 * partial + ۳ متد خصوصی PHP، بدون جداسازی JS چون ۴.۱۰ آن‌موقع هنوز تعریف نشده بود). رفتار واقعی
 * رندر سایت (home page / posts page / preview override) از قبل در
 * tests/Feature/BootstrapThemeRenderTest.php پوشش داده شده — این فایل فقط پنل/اعتبارسنجی/dirty-tracking
 * را اضافه می‌کند تا اولین Pest coverage واقعی این بخش باشد.
 */
function chsActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function chsBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with both radios, both page dropdowns, and the real pages as options', function () {
    chsActingAdmin($this);
    $page = Page::create(['title' => 'برگه تست پنل', 'slug' => 'chs-panel-' . uniqid(), 'status' => 'published', 'content' => '']);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="home-settings"')
        ->and($html)->toContain('name="pbcHomeDisplayRadio" value="latest-posts"')
        ->and($html)->toContain('name="pbcHomeDisplayRadio" value="static-page"')
        ->and($html)->toContain('id="pbcHomeFrontPageSelect"')
        ->and($html)->toContain('id="pbcHomePostsPageSelect"')
        ->and($html)->toContain('value="page:' . $page->id . '"')
        ->and($html)->toContain(e($page->title));
});

test('internal header/footer builder pages are excluded from both dropdowns', function () {
    // ⚠️ استثنای مستند: بخش جداگانه‌ی «\_\_loop-item-%» این کوئری (homeSettingsDefaults()) با LIKE/بک‌اسلش
    // کار می‌کند — دقیقاً همون کلاس باگِ از قبل مستندشده در docs/CUSTOMIZER-AUDIT-PROMPT.md بخش ۱
    // («یک کوئری سایدبار وبلاگ فقط روی MySQL درست کار می‌کند»): روی MySQL واقعی درست فیلتر می‌کند (با
    // tinker تأیید شد)، ولی SQLite (موتور Pest طبق phpunit.xml) بک‌اسلش را escape واقعی LIKE نمی‌داند ⇒
    // این بخش را اینجا قابل‌تست نیست؛ فقط exclusion دقیق‌ترِ `__header__`/`__footer__` (whereNotIn ساده،
    // مستقل از موتور DB) اینجا تست می‌شود.
    chsActingAdmin($this);
    Page::create(['title' => 'سربرگ داخلی', 'slug' => '__header__', 'status' => 'published', 'content' => '']);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    preg_match('/<select class="pbc-select" id="pbcHomeFrontPageSelect">.*?<\/select>/s', $html, $front);
    preg_match('/<select class="pbc-select" id="pbcHomePostsPageSelect">.*?<\/select>/s', $html, $posts);

    expect($front[0] ?? '')->not->toBe('')->and($front[0])->not->toContain('سربرگ داخلی')
        ->and($posts[0] ?? '')->not->toBe('')->and($posts[0])->not->toContain('سربرگ داخلی');
});

test('publishing valid home_display/home_front_page/home_posts_page values succeeds and stores them', function () {
    chsActingAdmin($this);
    $front = Page::create(['title' => 'نخست', 'slug' => 'chs-front-' . uniqid(), 'status' => 'published', 'content' => '']);
    $posts = Page::create(['title' => 'نوشته‌ها', 'slug' => 'chs-posts-' . uniqid(), 'status' => 'published', 'content' => '']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase() + [
        'home_display' => 'static-page',
        'home_front_page' => 'page:' . $front->id,
        'home_posts_page' => 'page:' . $posts->id,
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_home_display'))->toBe('static-page')
        ->and(Setting::get('bootstrap_theme_home_front_page'))->toBe('page:' . $front->id)
        ->and(Setting::get('bootstrap_theme_home_posts_page'))->toBe('page:' . $posts->id);
});

test('invalid home_display/home_front_page/home_posts_page values are rejected with 422, matching the server rules', function () {
    chsActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase() + [
        'home_display' => 'not-a-real-option',
    ])->assertStatus(422)->assertJsonValidationErrors('home_display');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase() + [
        'home_front_page' => '123', // باید «page:123» باشه، نه عدد خام
    ])->assertStatus(422)->assertJsonValidationErrors('home_front_page');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase() + [
        'home_posts_page' => 'page:abc', // شناسه باید عددی باشه
    ])->assertStatus(422)->assertJsonValidationErrors('home_posts_page');
});

test('a publish without the home_* keys leaves them untouched', function () {
    chsActingAdmin($this);
    Setting::set('bootstrap_theme_home_display', 'latest-posts');
    Setting::set('bootstrap_theme_home_front_page', 'page:42');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase())->assertOk();

    expect(Setting::get('bootstrap_theme_home_display'))->toBe('latest-posts')
        ->and(Setting::get('bootstrap_theme_home_front_page'))->toBe('page:42');
});

test('publishing home_front_page/home_posts_page back to empty ("not selected") is accepted and clears the setting', function () {
    chsActingAdmin($this);
    Setting::set('bootstrap_theme_home_front_page', 'page:42');
    Setting::set('bootstrap_theme_home_posts_page', 'page:7');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', chsBase() + [
        'home_front_page' => '',
        'home_posts_page' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_home_front_page'))->toBe('')
        ->and(Setting::get('bootstrap_theme_home_posts_page'))->toBe('');
});
