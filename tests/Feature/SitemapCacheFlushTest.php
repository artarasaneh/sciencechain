<?php

use App\Models\Module;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectTag;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;

/**
 * کش نقشه‌ی سایت با ذخیره و حذف محصول، دسته‌ی محصول و پروژه پاک می‌شود — ۲۰۲۶-۱۲-۰۸.
 *
 * فقط نوشته، برگه، دسته، برچسب، عضو تیم و تنظیمات کش را پاک می‌کردند؛ نقشه‌ی محصولات و پروژه‌ها تا عمر کش (یک ساعت)
 * محصول یا پروژه‌ی تازه را نشان نمی‌داد و حذف‌شده را نگه می‌داشت.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/** نقشه‌ی محصولات فقط با ماژول سئو سرو می‌شود (تیک «نقشه سایت» هر نوع، پیش‌فرض روشن). */
function scfSeoOn(): void
{
    Module::updateOrCreate(['slug' => 'seo'], ['name' => 'سئو', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    if (! Schema::hasTable('seo_meta')) {
        foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

function scfProduct(string $slug): Product
{
    return Product::create([
        'title' => 'محصول ' . $slug, 'slug' => $slug, 'price' => 90000, 'status' => 'published',
        'published_at' => now()->subDay(), 'manage_stock' => false,
    ]);
}

it('shows a new product in the cached product sitemap and drops a deleted one', function () {
    scfSeoOn();
    $old = scfProduct('scf-old-product');

    expect($this->get('/sitemap-products.xml')->assertOk()->getContent())->toContain('scf-old-product');

    scfProduct('scf-new-product');
    $xml = $this->get('/sitemap-products.xml')->assertOk()->getContent();
    expect($xml)->toContain('scf-new-product');

    $old->delete();
    expect($this->get('/sitemap-products.xml')->assertOk()->getContent())->not->toContain('scf-old-product');
});

it('drops a product category from the cached sitemap when it is deactivated', function () {
    scfSeoOn();
    $category = ProductCategory::create(['name' => 'دسته', 'slug' => 'scf-category', 'is_active' => true]);
    scfProduct('scf-in-category')->categories()->attach($category->id);

    expect($this->get('/sitemap-product-categories.xml')->assertOk()->getContent())->toContain('scf-category');

    $category->update(['is_active' => false]);
    $this->get('/sitemap-product-categories.xml')->assertNotFound();
});

it('flushes the sitemap cache when a project, project category or project tag changes', function () {
    $key = 'sitemap_xml_' . app()->getLocale() . '_projects';
    $category = ProjectCategory::create(['name' => 'دسته پروژه', 'slug' => 'scf-project-category']);
    $tag = ProjectTag::create(['name' => 'برچسب', 'slug' => 'scf-project-tag']);

    foreach ([
        fn () => Project::create(['title' => 'پروژه', 'slug' => 'scf-project', 'status' => 'published', 'published_at' => now()]),
        fn () => $category->update(['name' => 'دسته‌ی تازه']),
        fn () => $tag->delete(),
    ] as $change) {
        Cache::put($key, '<urlset/>', 3600);
        $change();
        expect(Cache::has($key))->toBeFalse();
    }
});
