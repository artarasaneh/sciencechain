<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;

/**
 * «فروشگاه ‹ کاتالوگ محصول» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این بخش فقط audit اول (۲۰۲۶-۱۰-۰۳، سطح ۴.۸: PHP سه‌متدی + Blade partial)
 * داشت؛ سمت JS هنوز داخل مونولیت بود (هیچ GSE_TARGETS ندارد). تست‌های زیر هم آن audit
 * قدیمی را با regression واقعی ثابت می‌کنند هم جداسازی JS تازه را.
 */
function scatActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function scatBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

function scatEnsureShopModule($test): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('product_categories')) {
        $test->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
}

test('the customizer panel page loads with all 3 shop-catalog dropdowns', function () {
    scatActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-catalog"')
        ->and($html)->toContain('id="pbcShopCatalogShopViewBtn"')
        ->and($html)->toContain('id="pbcShopCatalogCategoryViewBtn"')
        ->and($html)->toContain('id="pbcShopCatalogDefaultSortBtn"');
});

test('"shop view" toggles the category cards block on the real /shop page (no honest gap)', function () {
    scatActingAdmin($this);
    scatEnsureShopModule($this);

    ProductCategory::create(['name' => 'دسته تست کاتالوگ', 'slug' => 'scat-cat-' . uniqid(), 'status' => 'active']);

    Setting::set('bootstrap_theme_shop_catalog_shop_view', 'categories');
    $html = $this->get('/shop')->assertOk()->getContent();
    preg_match('/<div id="bsCatCards"[^>]*>/', $html, $cardsTag);
    expect($cardsTag[0] ?? null)->not->toContain('style="display:none"');

    Setting::set('bootstrap_theme_shop_catalog_shop_view', 'products');
    $html = $this->get('/shop')->assertOk()->getContent();
    preg_match('/<div id="bsCatCards"[^>]*>/', $html, $cardsTag2);
    expect($cardsTag2[0] ?? null)->toContain('style="display:none"');
});

test('"default sort" actually orders products on the real /shop page (no honest gap)', function () {
    scatActingAdmin($this);
    scatEnsureShopModule($this);

    $cheap = Product::create(['title' => 'محصول ارزان کاتالوگ', 'slug' => 'scat-cheap-' . uniqid(), 'price' => 1000, 'status' => 'published', 'published_at' => now()]);
    $expensive = Product::create(['title' => 'محصول گران کاتالوگ', 'slug' => 'scat-expensive-' . uniqid(), 'price' => 9000, 'status' => 'published', 'published_at' => now()]);

    Setting::set('bootstrap_theme_shop_catalog_default_sort', 'price-asc');
    $html = $this->get('/shop')->assertOk()->getContent();
    expect(strpos($html, $cheap->title))->toBeLessThan(strpos($html, $expensive->title));

    Setting::set('bootstrap_theme_shop_catalog_default_sort', 'price-desc');
    $html = $this->get('/shop')->assertOk()->getContent();
    expect(strpos($html, $expensive->title))->toBeLessThan(strpos($html, $cheap->title));
});

test('publishing an invalid enum value is rejected (422), a valid one is saved', function () {
    scatActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scatBase() + [
        'shop_catalog_shop_view' => 'not-a-real-option',
    ])->assertStatus(422)->assertJsonValidationErrors('shop_catalog_shop_view');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scatBase() + [
        'shop_catalog_shop_view' => 'products-categories',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_shop_catalog_shop_view'))->toBe('products-categories');
});

test('a publish without the shop_catalog_* keys leaves them untouched', function () {
    scatActingAdmin($this);
    Setting::set('bootstrap_theme_shop_catalog_default_sort', 'discount-desc');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', scatBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_catalog_default_sort'))->toBe('discount-desc');
});
