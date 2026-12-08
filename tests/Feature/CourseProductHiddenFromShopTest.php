<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Product;
use Modules\Shop\Support\CatalogExclusions;

/**
 * محصول دوره در فروشگاه دیده نمی‌شود — ۲۰۲۶-۱۲-۰۸.
 *
 * ویترین دوره صفحه‌ی خودش است؛ محصولش فقط قیمت و سبد را می‌برد. پیش از این همان محصول (واردکننده
 * «منتشرشده» می‌سازدش) در فهرست و جستجوی فروشگاه، جستجوی سربرگ و نقشه‌ی سایت محصولات هم بود و صفحه‌ی
 * فروشگاهی جدا داشت.
 */
function chsModulesOn(bool $academy = true): void
{
    Cache::forget('active_modules');
    CatalogExclusions::flush();   // ماژول آموزش موقع boot دوباره ثبت می‌کند
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if ($academy) {
        Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
        foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

/** محصول منتشرشده، مثل آنچه واردکننده برای دوره‌ی پولی می‌سازد. */
function chsProduct(string $title): Product
{
    return Product::create([
        'title' => $title, 'slug' => 'chs-' . uniqid(), 'price' => 150000, 'status' => 'published',
        'published_at' => now()->subDay(), 'manage_stock' => false,
    ]);
}

function chsCourse(Product $product, string $status = Course::STATUS_PUBLISHED): Course
{
    return Course::create([
        'title' => $product->title, 'slug' => 'chs-course-' . uniqid(), 'status' => $status,
        'product_id' => $product->id, 'published_at' => now()->subDay(),
    ]);
}

it('keeps course products out of the shop list and its search', function () {
    chsModulesOn();
    $course = chsCourse(chsProduct('دوره پایتون مقدماتی'));
    chsProduct('کتاب پایتون مقدماتی');

    $list = $this->get(route('shop.index'))->assertOk()->getContent();
    $search = $this->get(route('shop.index', ['q' => 'پایتون']))->assertOk()->getContent();

    foreach ([$list, $search] as $html) {
        expect($html)->toContain('کتاب پایتون مقدماتی')
            ->and($html)->not->toContain('دوره پایتون مقدماتی');
    }
    expect(Product::published()->pluck('id')->all())->not->toContain($course->product_id);
});

it('keeps course products out of the header live search', function () {
    chsModulesOn();
    chsCourse(chsProduct('دوره جاوااسکریپت'));
    chsProduct('کتاب جاوااسکریپت');

    $live = $this->get(route('bsc.search', ['q' => 'جاوااسکریپت', 'p' => '1']))->assertOk()->getContent();

    expect($live)->toContain('کتاب جاوااسکریپت')
        ->and($live)->not->toContain('دوره جاوااسکریپت');
});

it('keeps course products out of the product sitemap', function () {
    // نقشه‌ی محصولات فقط با ماژول سئو (تیک «نقشه سایت» هر نوع) سرو می‌شود
    chsModulesOn();
    Module::updateOrCreate(['slug' => 'seo'], ['name' => 'سئو', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    if (! Schema::hasTable('seo_meta')) {
        foreach (glob(base_path('modules/Seo/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    $courseProduct = chsProduct('دوره جاوااسکریپت');
    chsCourse($courseProduct);
    $book = chsProduct('کتاب جاوااسکریپت');
    \App\Http\Controllers\Front\SitemapController::flushCache();

    $sitemap = $this->get('/sitemap-products.xml')->assertOk()->getContent();

    expect($sitemap)->toContain($book->slug)
        ->and($sitemap)->not->toContain($courseProduct->slug);
});

it('sends the shop page of a course product to the course page with a 301', function () {
    chsModulesOn();
    $product = chsProduct('دوره لاراول');
    $course = chsCourse($product);

    $this->get(route('shop.show', $product->slug))
        ->assertStatus(301)
        ->assertRedirect(route('academy.course', $course->slug));
});

it('answers 404 for the shop page of a course that is not published', function () {
    chsModulesOn();
    $product = chsProduct('دوره پیش‌نویس');
    chsCourse($product, Course::STATUS_DRAFT);

    $this->get(route('shop.show', $product->slug))->assertNotFound();
});

it('still sells the course through the cart', function () {
    chsModulesOn();
    $product = chsProduct('دوره فروشی');
    $course = chsCourse($product);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('academy.buy', $course->slug))->assertRedirect(route('shop.cart.index'));

    $cart = Cart::where('user_id', $user->id)->latest('id')->firstOrFail();
    expect($cart->items()->pluck('product_id')->all())->toBe([$product->id]);
    $this->actingAs($user)->get(route('shop.cart.index'))->assertOk()->assertSee('دوره فروشی');
});

it('changes nothing on a site without the academy module', function () {
    chsModulesOn(false);
    $product = chsProduct('محصول عادی');

    expect(Product::published()->pluck('id')->all())->toContain($product->id);
    $this->get(route('shop.show', $product->slug))->assertOk();
});

it('still lists products when a module exclusion fails', function () {
    chsModulesOn(false);
    Exceptions::fake();
    CatalogExclusions::register('broken', fn () => throw new RuntimeException('exclusion down'));
    $product = chsProduct('محصول عادی');

    expect(Product::published()->pluck('id')->all())->toContain($product->id);
    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'exclusion down');
});
