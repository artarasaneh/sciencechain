<?php

use Illuminate\Http\Request;
use Modules\Shop\Http\Controllers\Front\ShopController;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;

/**
 * فیلتر واقعی `?min_rating=` روی `ShopController::index()` — ستون
 * `rating_avg` (از قبل با `withAvg` محاسبه می‌شه) + `having()`.
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan
 * migrate --path می‌سازیم (همون الگوی بقیه‌ی تست‌های این پروژه). چون
 * route واقعی shop.index ثبت نمی‌شه، کنترلر رو مستقیم (بدون HTTP/route)
 * صدا می‌زنیم — دقیقاً همون چیزی که index() واقعاً روی سرور اجرا می‌کنه.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    // ماژول Shop «فعال» نیست پس ShopServiceProvider::boot() اجرا نمی‌شه
    // و namespace ویوی shop:: ثبت نمی‌شه؛ عیناً همون کاری که خودِ اون
    // provider می‌کرد رو دستی تکرار می‌کنیم تا index() بتونه ویو رو رندر کنه.
    \Illuminate\Support\Facades\View::addNamespace('shop', base_path('modules/Shop/Resources/views'));
});

function srfProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'srf-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

function srfReview(Product $product, int $rating, string $status = 'approved'): ProductReview
{
    return ProductReview::create([
        'product_id' => $product->id,
        'user_id' => \App\Models\User::factory()->create()->id,
        'rating' => $rating,
        'body' => 'نظر تست',
        'status' => $status,
    ]);
}

test('min_rating=4 keeps only products whose approved average is 4 or higher', function () {
    $high = srfProduct(['title' => 'عالی']);
    srfReview($high, 5);
    srfReview($high, 4);

    $low = srfProduct(['title' => 'ضعیف']);
    srfReview($low, 2);

    $none = srfProduct(['title' => 'بدون نظر']);

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['min_rating' => 4]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe(['عالی']);
});

test('a pending (not approved) review never counts toward the average', function () {
    $product = srfProduct(['title' => 'در انتظار تأیید']);
    srfReview($product, 5, 'pending');

    $response = (new ShopController())->index(Request::create('/shop', 'GET', ['min_rating' => 1]));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toBe([]);
});

test('min_rating=0 (or absent) returns every published product regardless of rating', function () {
    srfProduct(['title' => 'الف']);
    $withReview = srfProduct(['title' => 'ب']);
    srfReview($withReview, 1);

    $response = (new ShopController())->index(Request::create('/shop', 'GET'));
    $titles = collect($response->getData()['products']->items())->pluck('title')->values()->all();

    expect($titles)->toHaveCount(2);
});
