<?php

use App\Support\WidgetProductRatingFilter;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;

/**
 * ابزارک «فیلتر محصولات بر اساس امتیاز» (App\Support\WidgetProductRatingFilter)
 * — لینک‌های واقعی ۱ تا ۵ ستاره، فقط سطوحی که واقعاً حداقل یک محصول
 * منتشرشده دارن (RULES.md ۴.۵، بدون سطح جعلیِ خالی).
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan
 * migrate --path می‌سازیم (همون الگوی بقیه‌ی تست‌های این پروژه).
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wprfProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'wprf-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

function wprfReview(Product $product, int $rating, string $status = 'approved'): ProductReview
{
    return ProductReview::create([
        'product_id' => $product->id,
        'user_id' => \App\Models\User::factory()->create()->id,
        'rating' => $rating,
        'body' => 'نظر تست',
        'status' => $status,
    ]);
}

test('no approved reviews anywhere means an entirely empty list (Honest Gap)', function () {
    wprfProduct();

    expect(WidgetProductRatingFilter::build())->toHaveCount(0);
});

test('a 5-star product also counts toward every lower tier (1 through 5)', function () {
    $p = wprfProduct();
    wprfReview($p, 5);

    $tiers = WidgetProductRatingFilter::build()->pluck('rating')->values()->all();

    expect($tiers)->toBe([5, 4, 3, 2, 1]);
});

test('a 2-star product only counts toward tiers 1 and 2', function () {
    $p = wprfProduct();
    wprfReview($p, 2);

    $tiers = WidgetProductRatingFilter::build()->pluck('rating')->values()->all();

    expect($tiers)->toBe([2, 1]);
});

test('counts are correct per tier with a mix of products', function () {
    $five = wprfProduct();
    wprfReview($five, 5);
    $three = wprfProduct();
    wprfReview($three, 3);
    $two = wprfProduct();
    wprfReview($two, 2);

    $byRating = WidgetProductRatingFilter::build()->keyBy('rating');

    expect($byRating[5]['count'])->toBe(1)
        ->and($byRating[3]['count'])->toBe(2)
        ->and($byRating[1]['count'])->toBe(3);
});

test('a pending (not approved) review never counts toward any tier', function () {
    $p = wprfProduct();
    wprfReview($p, 5, 'pending');

    expect(WidgetProductRatingFilter::build())->toHaveCount(0);
});

test('a draft product with a 5-star review never appears', function () {
    $p = wprfProduct(['status' => 'draft', 'published_at' => null]);
    wprfReview($p, 5);

    expect(WidgetProductRatingFilter::build())->toHaveCount(0);
});

test('each tier links to shop.index with the right min_rating query param', function () {
    $p = wprfProduct();
    wprfReview($p, 5);

    $tier = WidgetProductRatingFilter::build()->first();

    expect($tier['url'])->toBe(route('shop.index', ['min_rating' => 5]));
});
