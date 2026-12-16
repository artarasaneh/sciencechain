<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\ProductCategory;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * فهرست‌های صفحه‌ها، دسته‌های وبلاگ، دسته‌های محصول در سایت
 * چندزبانه — ۲۰۲۶-۱۲-۰۷.
 *
 * همان رفتار فهرست نوشته‌ها (`AdminPostListLanguagesTest`): هر محتوا یک ردیف به زبان
 * پیش‌فرض، نسخه‌ی دیگرش در ستون زبان؛ `?lang=en` نسخه‌های انگلیسی و `?lang=all` همه.
 */
function allmOn(): void
{
    Cache::forget('active_modules');
    $modules = [
        'shop'         => 'modules/Shop',
        'translation'  => 'modules/Translation',
    ];
    foreach ($modules as $slug => $path) {
        Module::updateOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]
        );
    }
    if (! Schema::hasTable('products')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if (! Schema::hasTable('translation_links')) {
        test()->artisan('migrate', ['--path' => 'modules/Translation/Database/Migrations', '--force' => true]);
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\Translation\Providers\TranslationServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    Language::updateOrCreate(['code' => 'en'], [
        'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
}

function allmAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

/**
 * فهرست پیش‌فرض فقط نسخه‌ی فارسی را ردیف می‌کند و نسخه‌ی انگلیسی را پیوند ویرایش ستون
 * زبان؛ `?lang=en` برعکس، و `?lang=all` هر دو ردیف.
 */
function allmAssertOneRow(string $route, string $editRoute, $fa, $en, string $faTitle, string $enTitle): void
{
    $admin = allmAdmin();

    $html = test()->actingAs($admin)->get(route($route))->assertOk()->getContent();
    expect($html)->toContain($faTitle)
        ->not->toContain($enTitle)
        ->toContain(route($editRoute, $en))
        ->toContain('aria-label="زبان فهرست"');

    $enHtml = test()->actingAs($admin)->get(route($route, ['lang' => 'en']))->assertOk()->getContent();
    expect($enHtml)->toContain($enTitle)
        ->not->toContain($faTitle)
        ->toContain(route($editRoute, $fa));

    test()->actingAs($admin)->get(route($route, ['lang' => 'all']))
        ->assertOk()
        ->assertSee($faTitle)
        ->assertSee($enTitle);
}

it('shows each page once, with its English version in the language column', function () {
    allmOn();
    $fa = Page::create(['title' => 'صفحه‌ی دوزبانه', 'slug' => 'allm-page-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published']);
    $en = ContentDuplicator::translate($fa, 'en');
    $en->update(['title' => 'Bilingual page', 'slug' => 'allm-page-en-' . uniqid()]);

    allmAssertOneRow('admin.pages.index', 'admin.pages.edit', $fa, $en, 'صفحه‌ی دوزبانه', 'Bilingual page');

    // شمارش هم یک‌ردیفه است: همه‌ی صفحه‌ها منهای نسخه‌ی انگلیسی (مهاجرت‌های هسته صفحه‌ی پیش‌فرض هم دارند)
    $this->actingAs(allmAdmin())->get(route('admin.pages.index'))->assertSee('مجموع ' . (Page::count() - 1) . ' صفحه');
});

it('shows each blog category once, with its English version in the language column', function () {
    allmOn();
    $fa = Category::create(['name' => 'دسته‌ی دوزبانه', 'slug' => 'allm-cat-' . uniqid(), 'is_active' => true]);
    $en = ContentDuplicator::translate($fa, 'en');
    $en->update(['name' => 'Bilingual category', 'slug' => 'allm-cat-en-' . uniqid()]);

    allmAssertOneRow('admin.categories.index', 'admin.categories.edit', $fa, $en, 'دسته‌ی دوزبانه', 'Bilingual category');
});

it('shows each product category once, with its English version in the language column', function () {
    allmOn();
    $fa = ProductCategory::create(['name' => 'دسته‌ی محصول دوزبانه', 'slug' => 'allm-pc-' . uniqid(), 'is_active' => true]);
    $en = ContentDuplicator::translate($fa, 'en');
    $en->update(['name' => 'Bilingual product category', 'slug' => 'allm-pc-en-' . uniqid()]);

    allmAssertOneRow('admin.shop.categories.index', 'admin.shop.categories.edit', $fa, $en,
        'دسته‌ی محصول دوزبانه', 'Bilingual product category');
});

it('offers the add-translation button for a page with no English version', function () {
    allmOn();
    $page = Page::create(['title' => 'فقط فارسی', 'slug' => 'allm-only-' . uniqid(),
        'content' => '<p>متن</p>', 'status' => 'published']);

    $this->actingAs(allmAdmin())->get(route('admin.pages.index'))
        ->assertOk()
        ->assertSee('افزودن ترجمه‌ی انگلیسی', false)
        ->assertSee(route('admin.translations.store', ['page', $page->getKey(), 'en']), false);
});
