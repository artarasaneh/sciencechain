<?php

use Illuminate\Http\Request;
use Modules\Shop\Http\Controllers\Front\ShopController;
use Modules\Shop\Models\Product;

/**
 * فیلتر واقعی `?price_min=`/`?price_max=` روی `ShopController::index()`.
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan
 * migrate --path می‌سازیم (همون الگوی بقیه‌ی تست‌های این پروژه). چون
 * route واقعی shop.index ثبت نمی‌شه، کنترلر رو مستقیم (بدون HTTP/route)
 * صدا می‌زنیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    \Illuminate\Support\Facades\View::addNamespace('shop', base_path('modules/Shop/Resources/views'));
});

function spfProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'spf-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

test('price_min keeps only products at or above that price', function () {
    spfProduct(['title' => 'ارزان', 'price' => 5000]);
    spfProduct(['title' => 'گران', 'price' => 50000]);

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['price_min' => 10000]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe(['گران']);
});

test('price_max keeps only products at or below that price', function () {
    spfProduct(['title' => 'ارزان', 'price' => 5000]);
    spfProduct(['title' => 'گران', 'price' => 50000]);

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['price_max' => 10000]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe(['ارزان']);
});

test('price_min and price_max together form an inclusive range', function () {
    spfProduct(['title' => 'پایین', 'price' => 1000]);
    spfProduct(['title' => 'وسط', 'price' => 15000]);
    spfProduct(['title' => 'بالا', 'price' => 100000]);

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['price_min' => 10000, 'price_max' => 20000]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe(['وسط']);
});

test('boundary prices are inclusive', function () {
    spfProduct(['title' => 'دقیقا روی مرز', 'price' => 10000]);

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['price_min' => 10000, 'price_max' => 10000]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe(['دقیقا روی مرز']);
});

test('no price filter returns every published product regardless of price', function () {
    spfProduct(['price' => 1]);
    spfProduct(['price' => 999999]);

    $response = (new ShopController())->index(Request::create('/shop', 'GET'));

    expect($response->getData()['products']->items())->toHaveCount(2);
});
