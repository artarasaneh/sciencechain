<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Theme;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\CanonicalUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * canonical خودارجاع — ۲۰۲۶-۱۲-۰۷ (App\Support\CanonicalUrl + App\Http\Middleware\InjectCanonicalTag).
 *
 * نصب تازه‌ی بای‌سل روی صفحه‌ی محصول (~۴٬۳۶۰ آدرس fa+en)، دسته‌ی محصول، /shop و فروشگاه‌ها هیچ canonical نداشت؛
 * سایت زنده دارد (U3، docs/buysell-migration/03-URL-BEHAVIOR.md). قاعده: مطلق، با پیشوند زبان جاری، فقط ?page=N
 * (N>1) می‌ماند، و صفحه‌ی موجودیت‌دار از نامک ذخیره‌شده (نه آدرسی که با حروف بزرگ تایپ شده).
 */

/**
 * فروشگاه + چندفروشندگی + قالب (الگوی CategoryPageLayoutTest). پیش‌فرض: قالب بای‌سل اگر هست (همین فایل عیناً در
 * ArtaCMS هم اجرا می‌شود که فقط bootstrap-classic دارد).
 */
function ctgOn(?string $theme = null): void
{
    $theme ??= is_dir(resource_path('themes/buysell')) ? 'buysell' : 'bootstrap-classic';
    Cache::forget('active_modules');
    Cache::forget('active_theme');
    foreach (['shop' => 'modules/Shop', 'multi-vendor' => 'modules/MultiVendor'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if (! Schema::hasTable('vendors')) {
        test()->artisan('migrate', ['--path' => 'modules/MultiVendor/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\MultiVendor\Providers\MultiVendorServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    Theme::query()->update(['is_active' => false]);
    Theme::updateOrCreate(['slug' => $theme], ['name' => $theme, 'version' => '1.0.0', 'author' => 'آرتا رسانه', 'is_active' => true]);
    Cache::forget('active_theme');
}

/** زبان دوم /en. */
function ctgEnglishOn(): void
{
    Module::updateOrCreate(['slug' => 'translation'], ['name' => 'چندزبانگی', 'status' => 'active', 'path' => 'modules/Translation', 'activated_at' => now()]);
    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    Language::create([
        'code' => 'en', 'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();
    TranslationLinks::flushMemo();
    Strings::flush();
    PageContext::flush();
    Translatable::flush();
    Cache::flush();
}

function ctgProduct(string $slug, array $extra = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول ' . $slug, 'slug' => $slug, 'price' => 1000,
        'status' => 'published', 'published_at' => now()->subDay(),
    ], $extra));
}

function ctgCategory(string $slug = 'ctg-cat'): ProductCategory
{
    return ProductCategory::create(['name' => 'دسته ' . $slug, 'slug' => $slug, 'is_active' => true]);
}

function ctgVendor(string $slug = 'ctg-store'): Vendor
{
    return Vendor::create(['user_id' => User::factory()->create()->id, 'shop_name' => 'فروشگاه ' . $slug, 'slug' => $slug, 'status' => 'active']);
}

/** مسیر آدرس یک روت (پیشوندها از «پیوندهای یکتا» می‌آیند و در بای‌سل با پیش‌فرض هسته فرق دارند). */
function ctgPath(string $url): string
{
    return (string) parse_url($url, PHP_URL_PATH);
}

/**
 * همه‌ی canonicalهای HTML.
 *
 * @return string[]
 */
function ctgCanonicals(string $html): array
{
    preg_match_all('/<link rel="canonical" href="([^"]*)">/', $html, $m);

    return array_map(fn ($u) => html_entity_decode($u, ENT_QUOTES), $m[1]);
}

// ─────────────────────────────────────────────────────────────────────────────
// صفحه‌ی محصول
// ─────────────────────────────────────────────────────────────────────────────

it('gives a product page exactly one absolute self-referencing canonical', function () {
    ctgOn();
    ctgProduct('ctg-keychain');
    $url = route('shop.show', 'ctg-keychain');

    // تزریق، ویوی پاسخ را از دست نمی‌دهد (setContent به‌تنهایی `original` را رشته می‌کرد و assertViewIs می‌شکست)
    $html = $this->get(ctgPath($url))->assertOk()->assertViewIs('shop::front.shop.show')->getContent();

    expect(ctgCanonicals($html))->toBe([$url])
        ->and($url)->toStartWith('http');
});

it('builds the product canonical from the stored slug and drops every query param', function () {
    ctgOn();
    ctgProduct('ctg-keychain');

    // کولیشن MySQL حروف را یکی می‌گیرد؛ در SQLite تست، نامک بزرگ ۴۰۴ است ⇒ فقط کوئری‌استرینگ این‌جا سنجیده می‌شود
    $html = $this->get(ctgPath(route('shop.show', 'ctg-keychain')) . '?utm_source=tg&sort=price&page=2')->assertOk()->getContent();

    expect(ctgCanonicals($html))->toBe([route('shop.show', 'ctg-keychain')]);
});

it('adds the product canonical on a theme that uses the module view (bootstrap-classic)', function () {
    ctgOn('bootstrap-classic');
    ctgProduct('ctg-classic');

    $html = $this->get(ctgPath(route('shop.show', 'ctg-classic')))->assertOk()->getContent();

    expect(ctgCanonicals($html))->toBe([route('shop.show', 'ctg-classic')]);
});

// ─────────────────────────────────────────────────────────────────────────────
// /shop و دسته‌ی محصول
// ─────────────────────────────────────────────────────────────────────────────

it('keeps only ?page (>1) on the shop listing canonical', function (string $query, string $expected) {
    ctgOn();
    foreach (range(1, 30) as $i) {
        ctgProduct('ctg-p' . $i);
    }

    $html = $this->get('/shop' . $query)->assertOk()->getContent();

    expect(ctgCanonicals($html))->toBe([route('shop.index') . $expected]);
})->with([
    'first page'              => ['', ''],
    'page 2 is self'          => ['?page=2', '?page=2'],
    'sort + per_page dropped' => ['?sort=price-asc&per_page=48', ''],
    'tracking dropped'        => ['?utm_source=tg&utm_medium=x&page=2', '?page=2'],
    'filters dropped'         => ['?in_stock=1&min_price=10', ''],
    'junk page ignored'       => ['?page=abc', ''],
]);

it('points a category listing at the category url, page 2 at itself', function () {
    ctgOn();
    $cat = ctgCategory();
    foreach (range(1, 30) as $i) {
        ctgProduct('ctg-c' . $i)->categories()->attach($cat->id);
    }
    $base = \App\Support\Permalinks::productCategoryUrl('ctg-cat');

    expect(ctgCanonicals($this->get(ctgPath($base))->assertOk()->getContent()))->toBe([$base])
        ->and(ctgCanonicals($this->get(ctgPath($base) . '?page=2&sort=price-asc&utm_source=x')->assertOk()->getContent()))->toBe([$base . '?page=2'])
        // همان فهرست زیر /shop?category= (با پارامتر دیگری که ریدایرکت 301 نمی‌شود) ⇒ آدرس خودِ دسته
        ->and(ctgCanonicals($this->get('/shop?category=ctg-cat&sort=price-asc')->assertOk()->getContent()))->toBe([$base]);
});

// ─────────────────────────────────────────────────────────────────────────────
// فروشگاه‌ها (چندفروشندگی)
// ─────────────────────────────────────────────────────────────────────────────

it('gives the stores list and a store page a self-referencing canonical', function () {
    ctgOn();
    ctgVendor();

    $store = route('shops.show', 'ctg-store');
    expect(ctgCanonicals($this->get(ctgPath($store))->assertOk()->getContent()))->toBe([$store])
        ->and(ctgCanonicals($this->get(ctgPath($store) . '?category=x&utm_source=y')->assertOk()->getContent()))->toBe([$store]);

    if (Route::has('shops.index')) { // فهرست فروشگاه‌ها (/stores) کار بای‌سل است؛ هسته‌ی ArtaCMS ندارد
        $stores = route('shops.index');
        expect(ctgCanonicals($this->get(ctgPath($stores))->assertOk()->getContent()))->toBe([$stores])
            ->and(ctgCanonicals($this->get(ctgPath($stores) . '?page=2&sort=newest')->assertOk()->getContent()))->toBe([$stores . '?page=2']);
    }
});

// ─────────────────────────────────────────────────────────────────────────────
// زبان دوم: هر زبان canonical خودش (U3)
// ─────────────────────────────────────────────────────────────────────────────

it('makes every /en shop page canonical to its own /en url, never to the fa twin', function () {
    ctgOn();
    ctgEnglishOn();
    TranslationLinks::attach(ctgCategory(), 'en'); // محتوای چندزبانه سخت‌گیر است: دسته بی‌پیوند زبان زیر /en ۴۰۴ است
    ctgVendor();

    $paths = ['/en/shop', '/en' . ctgPath(\App\Support\Permalinks::productCategoryUrl('ctg-cat')), '/en' . ctgPath(route('shops.show', 'ctg-store'))];
    if (Route::has('shops.index')) {
        $paths[] = '/en' . ctgPath(route('shops.index'));
    }
    foreach ($paths as $path) {
        $canonicals = ctgCanonicals($this->get($path)->assertOk()->getContent());

        expect($canonicals)->toHaveCount(1)
            ->and($canonicals[0])->toBe(url($path));
    }
    expect(ctgCanonicals($this->get('/en/shop?page=2&sort=x')->assertOk()->getContent()))->toBe([url('/en/shop') . '?page=2'])
        ->and(ctgCanonicals($this->get('/shop')->assertOk()->getContent()))->toBe([url('/shop')]);
});

// ─────────────────────────────────────────────────────────────────────────────
// دست نزدن به چیزهایی که نباید
// ─────────────────────────────────────────────────────────────────────────────

it('leaves a page that already sets its own canonical with exactly that one', function () {
    ctgOn();
    Page::create(['title' => 'درباره', 'slug' => 'ctg-about', 'content' => '<p>x</p>', 'status' => 'published', 'template' => 'default']);

    expect(ctgCanonicals($this->get('/ctg-about?utm_source=x')->assertOk()->getContent()))->toBe([route('page.show', 'ctg-about')]);
});

it('adds no canonical to noindex pages (404, search)', function () {
    ctgOn();

    expect(ctgCanonicals($this->get('/ctg-nope-404')->assertNotFound()->getContent()))->toBe([])
        ->and(ctgCanonicals($this->get('/search?q=x')->assertOk()->getContent()))->toBe([]);
});

it('skips responses that are not a 200 html page or carry an X-Robots-Tag noindex', function () {
    ctgOn();
    $page = '<html><head><title>t</title></head><body>x</body></html>';
    Route::middleware('web')->group(function () use ($page) {
        Route::get('/ctg-html', fn () => response($page));
        Route::get('/ctg-header-noindex', fn () => response($page)->header('X-Robots-Tag', 'noindex'));
        Route::get('/ctg-text', fn () => response($page)->header('Content-Type', 'text/plain'));
        Route::get('/ctg-410', fn () => response($page, 410));
    });
    app('router')->getRoutes()->refreshNameLookups();

    expect(ctgCanonicals($this->get('/ctg-html?utm_source=x')->getContent()))->toBe([url('/ctg-html')])
        ->and(ctgCanonicals($this->get('/ctg-header-noindex')->getContent()))->toBe([])
        ->and(ctgCanonicals($this->get('/ctg-text')->getContent()))->toBe([])
        ->and(ctgCanonicals($this->get('/ctg-410')->getContent()))->toBe([]);
});

it('injects only when the head has no canonical and no noindex robots meta', function () {
    $head = fn (string $tags) => '<html><head>' . $tags . '</head><body><link rel="canonical" href="/in-body"></body></html>';
    $url = 'https://buy-sell.shop/product/a?x=1&y=2';

    expect(CanonicalUrl::inject($head(''), $url))->toContain('<link rel="canonical" href="https://buy-sell.shop/product/a?x=1&amp;y=2">')
        ->and(CanonicalUrl::inject($head("<link rel='canonical' href='/own'>"), $url))->not->toContain('product/a')
        ->and(CanonicalUrl::inject($head('<meta name="robots" content="noindex, follow">'), $url))->not->toContain('product/a')
        ->and(CanonicalUrl::inject($head('<meta content="NOINDEX" name="googlebot">'), $url))->not->toContain('product/a')
        ->and(CanonicalUrl::inject($head('<meta name="robots" content="index, follow">'), $url))->toContain('product/a')
        ->and(CanonicalUrl::inject('<p>fragment</p>', $url))->toBe('<p>fragment</p>')
        ->and(CanonicalUrl::paged('https://x.test/shop', 1))->toBe('https://x.test/shop')
        ->and(CanonicalUrl::paged('https://x.test/shop', 3))->toBe('https://x.test/shop?page=3');
});
