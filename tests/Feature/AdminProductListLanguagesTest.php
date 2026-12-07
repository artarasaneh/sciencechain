<?php

use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Modules\Shop\Models\Product;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * «ستون‌های زبان» فهرست محصولات ادمین — ۲۰۲۶-۱۲-۰۶.
 *
 * همان چیدمان Polylang/Botble: یک ستون به ازای هر زبان، ✓ برای زبان خود ردیف و
 * مداد برای نسخه‌ی زبان دیگر. پارشال‌ها مشترک‌اند (`translation::list-head` و
 * `translation::list-cells`) تا فهرست‌های دیگر هم بتوانند همین را بگیرند.
 */
function aplOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'translation' => 'modules/Translation'] as $slug => $path) {
        Module::updateOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]
        );
    }
    foreach (['modules/Shop', 'modules/Translation'] as $path) {
        test()->artisan('migrate', ['--path' => $path . '/Database/Migrations', '--force' => true]);
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\Translation\Providers\TranslationServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
}

function aplAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

it('shows one language column per language, with a check for the row own locale', function () {
    aplOn();
    Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    $product = Product::create([
        'title' => 'محصول فارسی', 'slug' => 'apl-fa-' . uniqid(),
        'price' => 1000, 'status' => 'published',
    ]);
    $english = ContentDuplicator::translate($product, 'en');

    $html = $this->actingAs(aplAdmin())->get(route('admin.shop.products.index'))
        ->assertOk()
        ->getContent();

    // سرستون هر دو زبان
    expect($html)->toContain('🇬🇧');
    // ردیف فارسی باید لینک ویرایش نسخه‌ی انگلیسی را داشته باشد
    expect($html)->toContain(route('admin.shop.products.edit', $english));
});

it('leaves the table untouched when the site has a single language', function () {
    aplOn();
    Locales::flush();

    Product::create([
        'title' => 'تک‌زبانه', 'slug' => 'apl-single-' . uniqid(),
        'price' => 1000, 'status' => 'published',
    ]);

    // بدون زبان دوم هیچ ستونی اضافه نمی‌شود ⇒ دکمه‌ی «ساخت ترجمه» هم نیست
    $this->actingAs(aplAdmin())->get(route('admin.shop.products.index'))
        ->assertOk()
        ->assertDontSee('artaTranslationPost', false);
});

it('creates the other language version from the list pencil', function () {
    aplOn();
    Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    $product = Product::create([
        'title' => 'بدون ترجمه', 'slug' => 'apl-none-' . uniqid(),
        'price' => 1000, 'status' => 'published',
    ]);

    // همان آدرسی که دکمه‌ی مداد فهرست صدا می‌زند
    $this->actingAs(aplAdmin())
        ->post(route('admin.translations.store', ['product', $product->getKey(), 'en']))
        ->assertRedirect();

    expect(TranslationLinks::translation($product->fresh(), 'en'))->not->toBeNull();
});

it('shows each product once in the default language and lists the English versions with ?lang=en', function () {
    aplOn();
    Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();

    $product = Product::create([
        'title' => 'محصول دوزبانه', 'slug' => 'apl-pair-' . uniqid(),
        'price' => 1000, 'status' => 'published',
    ]);
    $english = ContentDuplicator::translate($product, 'en');
    $english->update(['title' => 'Bilingual product']);
    $admin = aplAdmin();

    // ۲۰۲۶-۱۲-۰۷: پیش‌تر هر دو نسخه دو ردیف جدا بودند
    $this->actingAs($admin)->get(route('admin.shop.products.index'))
        ->assertOk()
        ->assertSee('محصول دوزبانه')
        ->assertDontSee('Bilingual product')
        ->assertSee('مجموع 1 محصول')
        ->assertSee(route('admin.shop.products.edit', $english), false);

    $this->actingAs($admin)->get(route('admin.shop.products.index', ['lang' => 'en']))
        ->assertOk()
        ->assertSee('Bilingual product')
        ->assertDontSee('محصول دوزبانه')
        ->assertSee(route('admin.shop.products.edit', $product), false);

    $this->actingAs($admin)->get(route('admin.shop.products.index', ['lang' => 'all']))
        ->assertOk()
        ->assertSee('Bilingual product')
        ->assertSee('محصول دوزبانه');
});
