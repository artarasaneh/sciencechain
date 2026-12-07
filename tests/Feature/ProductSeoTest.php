<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\Theme;
use App\Modules\ModuleManager;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Models\ProductImage;
use Modules\Shop\Support\ProductSeo;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\ContentDuplicator;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\PageContext;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;
use Modules\Translation\Support\TranslationLinks;

/**
 * سئوی صفحه‌ی محصول — ۲۰۲۶-۱۲-۰۷ (Modules\Shop\Support\ProductSeo).
 *
 * سایت زنده (Botble) روی هر صفحه‌ی محصول اسکیمای Product + BreadcrumbList و عنوان/توضیح سئوی دستی دارد؛ نصب تازه
 * هیچ‌کدام را نداشت (ویوهای فروشگاه از `frontend.layouts.theme` ارث می‌برند که SEOMeta را چاپ نمی‌کند).
 * قیمت اسکیما = همان قیمت صفحه: تومان × ۱۰ با IRR (Botble عدد تومانی را IRR اعلام می‌کرد)، /en دلار با USD.
 * همین فایل عیناً در هسته‌ی ArtaCMS هم اجرا می‌شود (بدون قیمت دلاری ⇒ دو تست آن skip).
 */

/** فروشگاه + قالب (الگوی CanonicalTagTest؛ پیش‌فرض بای‌سل اگر هست، وگرنه bootstrap-classic). */
function pseoOn(?string $theme = null): void
{
    $theme ??= is_dir(resource_path('themes/buysell')) ? 'buysell' : 'bootstrap-classic';
    // زبان جاری/فهرست زبان‌ها static است و از تست قبلیِ همین پردازه نشت می‌کرد ⇒ صفحه‌ی فارسی قیمت را دلاری نشان می‌داد
    Locales::flush();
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
function pseoEnglishOn(): void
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

function pseoProduct(string $slug, array $extra = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول ' . $slug, 'slug' => $slug, 'price' => 58000, 'sku' => 'SKU-' . $slug,
        'short_description' => '<p>خط اول</p><p>خط دوم</p>', 'stock_status' => 'in_stock', 'manage_stock' => false,
        'status' => 'published', 'published_at' => now()->subDay(),
    ], $extra));
}

/** مسیر آدرس یک روت (پیشوندها از «پیوندهای یکتا» می‌آیند). */
function pseoPath(string $url): string
{
    return (string) parse_url($url, PHP_URL_PATH);
}

/**
 * گره‌های @graph صفحه، کلید = @type.
 *
 * @return array<string, array<string, mixed>>
 */
function pseoGraph(string $html): array
{
    preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
    expect($m[1])->toHaveCount(1);
    $out = [];
    foreach (json_decode($m[1][0], true)['@graph'] as $node) {
        $out[$node['@type']] = $node;
    }

    return $out;
}

/** محتوای یک تگ meta (name یا property)؛ همه‌ی موارد. */
function pseoMeta(string $html, string $name): array
{
    preg_match_all('~<meta (?:name|property)="' . preg_quote($name, '~') . '" content="([^"]*)"~', $html, $m);

    return array_map(fn ($v) => html_entity_decode($v, ENT_QUOTES), $m[1]);
}

it('emits one Product node whose IRR price is the toman price times ten', function () {
    pseoOn();
    $cat = ProductCategory::create(['name' => 'بنر', 'slug' => 'pseo-banner', 'is_active' => true]);
    $p = pseoProduct('pseo-banner-psd');
    $p->categories()->attach($cat->id);
    ProductImage::create(['product_id' => $p->id, 'image_path' => 'products/pseo.jpg', 'is_main' => true, 'order_column' => 0]);
    $url = route('shop.show', 'pseo-banner-psd');

    $graph = pseoGraph($this->get(pseoPath($url))->assertOk()->getContent());

    expect($graph)->toHaveKey('Product')
        ->and($graph['Product'])->toMatchArray([
            '@id' => $url . '#product', 'name' => 'محصول pseo-banner-psd', 'url' => $url, 'sku' => 'SKU-pseo-banner-psd',
            'category' => 'بنر', 'description' => 'خط اول خط دوم', 'image' => [asset('storage/products/pseo.jpg')],
        ])
        ->and($graph['Product']['offers'])->toMatchArray([
            '@type' => 'Offer', 'url' => $url, 'price' => 580000, 'priceCurrency' => 'IRR',
            'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition',
        ])
        ->and($graph['Product']['offers'])->not->toHaveKey('priceValidUntil')
        // راهنمای مسیر: خانه › فروشگاه › دسته › محصول (سایت زنده هم دارد)
        ->and(array_column($graph['BreadcrumbList']['itemListElement'], 'name'))->toBe(['خانه', 'فروشگاه', 'بنر', 'محصول pseo-banner-psd'])
        ->and(end($graph['BreadcrumbList']['itemListElement'])['item'])->toBe($url);
});

it('offers a free product at price 0, and drops the offer when the theme asks to call for price', function () {
    pseoOn();
    pseoProduct('pseo-free', ['price' => 0]);
    $path = pseoPath(route('shop.show', 'pseo-free'));

    expect(pseoGraph($this->get($path)->assertOk()->getContent())['Product']['offers'])
        ->toMatchArray(['price' => 0, 'priceCurrency' => 'IRR']);

    Setting::set('bootstrap_theme_shop_single_priced_or_numeric', '0');
    Cache::flush();

    expect(pseoGraph($this->get($path)->assertOk()->getContent())['Product'])->not->toHaveKey('offers');
});

it('renders the custom SEO title, description and image from the product SEO box', function () {
    pseoOn();
    $p = pseoProduct('pseo-custom');
    $p->meta()->create(['meta_title' => 'عنوان سئوی دستی', 'meta_description' => "توضیح\nسئوی دستی", 'og_image' => 'seohelpers/pseo.webp']);

    $html = $this->get(pseoPath(route('shop.show', 'pseo-custom')))->assertOk()->getContent();

    expect($html)->toMatch('~<title>عنوان سئوی دستی \| [^<]+</title>~')
        ->and(pseoMeta($html, 'description'))->toBe(['توضیح سئوی دستی'])
        ->and(pseoMeta($html, 'og:description'))->toBe(['توضیح سئوی دستی'])
        ->and(pseoMeta($html, 'og:image'))->toBe([asset('storage/seohelpers/pseo.webp')])
        ->and(pseoMeta($html, 'og:type'))->toBe(['product'])
        // نام اسکیما همان نام محصول است، نه عنوان سئو (مثل Botble)
        ->and(pseoGraph($html)['Product']['name'])->toBe('محصول pseo-custom');
});

it('falls back to a spaced excerpt of the product text and the main image', function () {
    pseoOn();
    $p = pseoProduct('pseo-plain', ['short_description' => '<ul><li>یک</li><li>دو</li></ul>']);
    ProductImage::create(['product_id' => $p->id, 'image_path' => 'products/pseo-main.jpg', 'is_main' => true, 'order_column' => 0]);

    $html = $this->get(pseoPath(route('shop.show', 'pseo-plain')))->assertOk()->getContent();

    expect($html)->toMatch('~<title>محصول pseo-plain \| [^<]+</title>~')
        ->and(pseoMeta($html, 'description'))->toBe(['یک دو'])
        ->and(pseoMeta($html, 'og:image'))->toBe([asset('storage/products/pseo-main.jpg')]);
});

it('renders the custom SEO title and description of a product category', function () {
    pseoOn();
    ProductCategory::create(['name' => 'کیف چرم', 'slug' => 'pseo-bags', 'is_active' => true,
        'meta_title' => 'الگوی کیف چرم [corel + pdf]', 'meta_description' => 'دانلود الگوی کیف چرم']);

    $html = $this->get(pseoPath(\App\Support\Permalinks::productCategoryUrl('pseo-bags')))->assertOk()->getContent();

    expect($html)->toMatch('~<title>الگوی کیف چرم \[corel \+ pdf\] \| [^<]+</title>~')
        ->and(pseoMeta($html, 'description'))->toBe(['دانلود الگوی کیف چرم']);
});

it('serves noindex, nofollow and leaves the sitemap for a category the SEO module marks noindex', function () {
    // سایت زنده /category/website را «noindex, nofollow» می‌دهد؛ buysell:import --only=seo-meta آن را به seo_meta می‌آورد
    pseoOn();
    Module::updateOrCreate(['slug' => 'seo'], ['name' => 'سئو', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    if (! Schema::hasTable('seo_meta')) {
        foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    $hidden = ProductCategory::create(['name' => 'سایت', 'slug' => 'pseo-website', 'is_active' => true]);
    ProductCategory::create(['name' => 'فتوشاپ', 'slug' => 'pseo-photoshop', 'is_active' => true]);
    \Modules\Seo\Models\SeoMeta::create(['seoable_type' => $hidden->getMorphClass(), 'seoable_id' => $hidden->id,
        'robots_noindex' => true, 'robots_nofollow' => true]);

    $html = $this->get(pseoPath(\App\Support\Permalinks::productCategoryUrl('pseo-website')))->assertOk()->getContent();
    expect(pseoMeta($html, 'robots'))->toBe(['noindex, nofollow'])
        ->and($html)->not->toContain('rel="canonical"');   // canonical کنار noindex دو سیگنال متناقض است (CanonicalUrl)

    $open = $this->get(pseoPath(\App\Support\Permalinks::productCategoryUrl('pseo-photoshop')))->assertOk()->getContent();
    expect(pseoMeta($open, 'robots'))->toBe([])
        ->and($open)->toContain('rel="canonical"');

    \App\Http\Controllers\Front\SitemapController::flushCache();
    $xml = $this->get('/sitemap-product-categories.xml')->assertOk()->getContent();
    expect($xml)->toContain('pseo-photoshop')->not->toContain('pseo-website');
});

it('also gives the module view (bootstrap-classic) the Product node and the SEO title', function () {
    pseoOn('bootstrap-classic');
    pseoProduct('pseo-classic')->meta()->create(['meta_title' => 'عنوان کلاسیک']);

    $html = $this->get(pseoPath(route('shop.show', 'pseo-classic')))->assertOk()->getContent();

    expect(pseoGraph($html)['Product']['offers']['price'])->toBe(580000)
        ->and($html)->toMatch('~<title>عنوان کلاسیک \| [^<]+</title>~');
});

it('prices the /en product in the same USD the page shows', function () {
    pseoOn();
    pseoEnglishOn();
    $slugs = [];
    foreach (['pseo-usd' => ['price_usd' => 26], 'pseo-rate' => ['price' => 50000]] as $faSlug => $extra) {
        $fa = pseoProduct($faSlug, $extra);
        $fa->sku = null; // ستون یکتا؛ نسخه‌ی ترجمه همان مقدار را کپی می‌کرد (مثل buysell:import)
        $en = ContentDuplicator::translate($fa, 'en');
        Product::withoutGlobalScopes()->whereKey($en->getKey())->update(['status' => 'published', 'published_at' => $fa->published_at]);
        $slugs[$faSlug] = (string) Product::withoutGlobalScopes()->whereKey($en->getKey())->value('slug'); // نامک مشترک بین زبان‌ها پیش‌فرض خاموش است
    }

    foreach ([$slugs['pseo-usd'] => 26, $slugs['pseo-rate'] => Money::usd(50000)] as $slug => $usd) {
        $html = $this->get('/en' . pseoPath(route('shop.show', $slug)))->assertOk()->getContent();
        $offer = pseoGraph($html)['Product']['offers'];

        expect($offer['priceCurrency'])->toBe('USD')
            ->and((float) $offer['price'])->toBe(round($usd, Money::usdDecimals($usd)))
            ->and($html)->toContain('$' . number_format($usd, Money::usdDecimals($usd)))
            ->and($offer['url'])->toBe(url('/en' . pseoPath(route('shop.show', $slug))));
    }
})->skip(! class_exists(Money::class), 'قیمت دلاری (App\\Support\\Money) کار بای‌سل است؛ هسته‌ی ArtaCMS ندارد');

it('adds aggregateRating only when there are approved reviews, and priceValidUntil only for an active flash sale', function () {
    pseoOn();
    $p = pseoProduct('pseo-rated');
    $url = route('shop.show', 'pseo-rated');

    $bare = ProductSeo::schema($p, $url);
    $rich = ProductSeo::schema($p, $url, ['reviewCount' => 3, 'reviewAvg' => 4.666, 'flashEndsAt' => now()->addDays(2)->getTimestamp()]);
    $expired = ProductSeo::schema($p, $url, ['flashEndsAt' => now()->subDay()->getTimestamp()]);

    expect($bare)->not->toHaveKey('aggregateRating')
        ->and($rich['aggregateRating'])->toBe(['@type' => 'AggregateRating', 'ratingValue' => 4.7, 'reviewCount' => 3, 'bestRating' => 5, 'worstRating' => 1])
        ->and($rich['offers']['priceValidUntil'])->toBe(now()->addDays(2)->format('Y-m-d'))
        ->and($expired['offers'])->not->toHaveKey('priceValidUntil');
});

it('keeps Money::format and the numeric usd value in step', function () {
    expect(Money::usd(0))->toBe(0.0)
        ->and(Money::usd(50000, 26.0))->toBe(26.0)
        ->and(Money::usd(1, null))->toBe(Money::min()) // کف فقط روی قیمت نرخ‌محاسبه
        ->and(Money::usdDecimals(9.5))->toBe(2)
        ->and(Money::usdDecimals(26.0))->toBe(0);
})->skip(! class_exists(Money::class), 'قیمت دلاری (App\\Support\\Money) کار بای‌سل است؛ هسته‌ی ArtaCMS ندارد');
