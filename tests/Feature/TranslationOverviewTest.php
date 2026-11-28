<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\TranslationLinks;

/**
 * «چندزبانگی ‹ وضعیت ترجمه‌ها» — ۲۰۲۶-۱۱-۲۶.
 *
 * تا پیش از این، تنها راه دیدن اینکه کدام محتوا ترجمه ندارد باز کردن تک‌تک فرم‌ها بود.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

function tovModuleOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'translation'],
        ['name' => 'چندزبانگی', 'status' => 'active', 'path' => 'modules/Translation', 'activated_at' => now()]
    );
    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    \Modules\Translation\Support\Translatable::flush();
}

function tovEnglish(): Language
{
    $lang = Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    return $lang;
}

function tovAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

test('the page lists default-language content with a column per other language', function () {
    tovModuleOn();
    tovEnglish();

    Page::create(['title' => 'درباره ما', 'slug' => 'darbare-ma', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);

    $html = $this->actingAs(tovAdmin())
        ->get(route('admin.languages.content', ['type' => 'page']))->assertOk()->getContent();

    expect($html)->toContain('وضعیت ترجمه‌ها')
        ->toContain('درباره ما')
        ->toContain('انگلیسی')
        ->toContain('+ افزودن');          // هنوز ترجمه ندارد
});

test('a translated row shows its status and an edit link instead of the add button', function () {
    tovModuleOn();
    tovEnglish();

    $page = Page::create(['title' => 'تماس', 'slug' => 'tamas', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);
    $copy = ContentDuplicator::translate($page, 'en');   // پیش‌نویس ساخته می‌شود

    $admin = tovAdmin();
    $html = $this->actingAs($admin)->get(route('admin.languages.content', ['type' => 'page']))->assertOk()->getContent();

    expect($html)->toContain('پیش‌نویس')->toContain(route('admin.pages.edit', $copy));

    $copy->update(['status' => 'published']);
    $html = $this->actingAs($admin)->get(route('admin.languages.content', ['type' => 'page']))->assertOk()->getContent();

    expect($html)->toContain('منتشرشده');
});

test('the translated copy itself never appears as a row (rows are the source language only)', function () {
    tovModuleOn();
    tovEnglish();

    $page = Page::create(['title' => 'فقط فارسی', 'slug' => 'faghat-farsi', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);
    $copy = ContentDuplicator::translate($page, 'en');
    $copy->update(['title' => 'English only row', 'status' => 'published']);

    $html = $this->actingAs(tovAdmin())
        ->get(route('admin.languages.content', ['type' => 'page']))->assertOk()->getContent();

    // عنوان انگلیسی فقط می‌تواند در ستون باشد، نه به‌عنوان ردیف مستقل
    expect(substr_count($html, 'English only row'))->toBe(0);
    expect($html)->toContain('فقط فارسی');
});

test('the missing filter hides fully translated rows', function () {
    tovModuleOn();
    tovEnglish();

    $done = Page::create(['title' => 'کامل', 'slug' => 'kamel', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);
    ContentDuplicator::translate($done, 'en');
    Page::create(['title' => 'ناقص', 'slug' => 'naghes', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);

    $html = $this->actingAs(tovAdmin())
        ->get(route('admin.languages.content', ['type' => 'page', 'only' => 'missing']))->assertOk()->getContent();

    expect($html)->toContain('ناقص')->not->toContain('>کامل<');
});

test('the status filter runs inside the query, so a match beyond page one is still found', function () {
    tovModuleOn();
    tovEnglish();
    $admin = tovAdmin();

    // یک برگه‌ی ترجمه‌شده‌ی قدیمی + ۳۰ برگه‌ی ترجمه‌نشده‌ی تازه‌تر (مرتب‌سازی: تازه‌ترین اول)
    $translated = Page::create(['title' => 'برگه‌ی ترجمه‌شده', 'slug' => 'done-old', 'content' => '<p>م</p>',
        'status' => 'published', 'template' => 'default', 'created_at' => now()->subYear()]);
    ContentDuplicator::translate($translated, 'en');

    foreach (range(1, 30) as $i) {
        Page::create(['title' => 'بدون ترجمه ' . $i, 'slug' => 'nodone-' . $i, 'content' => '<p>م</p>',
            'status' => 'published', 'template' => 'default']);
    }

    $html = $this->actingAs($admin)
        ->get(route('admin.languages.content', ['type' => 'page', 'only' => 'done']))->assertOk()->getContent();

    // اگر فیلتر بعد از صفحه‌بندی اعمال شود، صفحه‌ی اول خالی می‌شود و این تست می‌افتد
    expect($html)->toContain('برگه‌ی ترجمه‌شده')->not->toContain('محتوایی با این فیلترها پیدا نشد');
    expect($html)->not->toContain('بدون ترجمه 30');
});

test('search filters by title and the type switch changes the listed model', function () {
    tovModuleOn();
    tovEnglish();
    $user = tovAdmin();

    Page::create(['title' => 'برگه‌ی الف', 'slug' => 'alef', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);
    Page::create(['title' => 'برگه‌ی ب', 'slug' => 'be', 'content' => '<p>م</p>', 'status' => 'published', 'template' => 'default']);
    Post::create(['user_id' => $user->id, 'title' => 'نوشته‌ی تستی', 'slug' => 'post-tov',
        'content' => '<p>م</p>', 'status' => 'published', 'published_at' => now()]);

    $html = $this->actingAs($user)
        ->get(route('admin.languages.content', ['type' => 'page', 'q' => 'الف']))->assertOk()->getContent();
    expect($html)->toContain('برگه‌ی الف')->not->toContain('برگه‌ی ب');

    $html = $this->actingAs($user)
        ->get(route('admin.languages.content', ['type' => 'post']))->assertOk()->getContent();
    expect($html)->toContain('نوشته‌ی تستی')->not->toContain('برگه‌ی الف');
});

test('query count barely grows with the number of rows (no N+1 per row)', function () {
    tovModuleOn();
    tovEnglish();
    $admin = tovAdmin();

    $measure = function () use ($admin): int {
        $count = 0;
        $listener = function () use (&$count) { $count++; };
        DB::listen($listener);
        $this->actingAs($admin)->get(route('admin.languages.content', ['type' => 'page']))->assertOk();

        return $count;
    };

    foreach (range(1, 2) as $i) {
        Page::create(['title' => 'برگه ' . $i, 'slug' => 'q-page-' . $i, 'content' => '<p>م</p>',
            'status' => 'published', 'template' => 'default']);
    }
    $few = $measure();

    foreach (range(3, 14) as $i) {
        $page = Page::create(['title' => 'برگه ' . $i, 'slug' => 'q-page-' . $i, 'content' => '<p>م</p>',
            'status' => 'published', 'template' => 'default']);
        if ($i % 2 === 0) {
            ContentDuplicator::translate($page, 'en');
        }
    }
    $many = $measure();

    expect($many - $few)->toBeLessThan(6);
});

test('the sidebar links to the overview page', function () {
    tovModuleOn();
    tovEnglish();

    $html = $this->actingAs(tovAdmin())->get(route('admin.languages.index'))->assertOk()->getContent();

    expect($html)->toContain(route('admin.languages.content'))->toContain('وضعیت ترجمه‌ها');
});
