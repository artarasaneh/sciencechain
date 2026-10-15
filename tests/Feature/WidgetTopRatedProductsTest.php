<?php

use App\Models\Widget;
use App\Support\WidgetTopRatedProducts;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;

/**
 * ابزارک «محصولات بر اساس لیست امتیاز» (App\Support\WidgetTopRatedProducts) —
 * پرامتیازترین محصولات منتشرشده با نظر تأییدشده‌ی واقعی (RULES.md ۴.۵).
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan migrate --path می‌سازیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wtrReview(Product $product, int $rating, string $status = 'approved'): ProductReview
{
    return ProductReview::create([
        'product_id' => $product->id,
        'user_id' => \App\Models\User::factory()->create()->id,
        'rating' => $rating,
        'body' => 'نظر تست',
        'status' => $status,
    ]);
}

function wtrProduct(string $title, array $ratings = [], array $attrs = [], string $status = 'approved'): Product
{
    $p = Product::create(array_merge(['title' => $title, 'slug' => 'wtr-' . uniqid(), 'price' => 1000, 'status' => 'published', 'published_at' => now()], $attrs));
    foreach ($ratings as $r) {
        wtrReview($p, $r, $status);
    }

    return $p;
}

test('no approved reviews anywhere means an empty list (Honest Gap)', function () {
    wtrProduct('بی‌نظر');
    wtrProduct('فقط در انتظار', [5], [], 'pending');

    expect(WidgetTopRatedProducts::build())->toBeEmpty();
});

test('products are ordered by real approved average rating, best first', function () {
    wtrProduct('متوسط', [3, 4]);
    wtrProduct('عالی', [5, 5]);
    wtrProduct('ضعیف', [1]);

    $items = WidgetTopRatedProducts::build();

    expect($items->pluck('title')->all())->toBe(['عالی', 'متوسط', 'ضعیف'])
        ->and($items->pluck('rating')->all())->toBe([5.0, 3.5, 1.0]);
});

test('drafts and pending reviews never count', function () {
    wtrProduct('پیش‌نویس', [5], ['status' => 'draft', 'published_at' => null]);
    $p = wtrProduct('واقعی', [2]);
    wtrReview($p, 5, 'pending');

    $items = WidgetTopRatedProducts::build();

    expect($items->pluck('title')->all())->toBe(['واقعی'])->and($items->first()['rating'])->toBe(2.0);
});

test('count limits the list (default 5)', function () {
    foreach (range(1, 7) as $i) {
        wtrProduct('p' . $i, [5]);
    }

    expect(WidgetTopRatedProducts::build())->toHaveCount(5)
        ->and(WidgetTopRatedProducts::build(['count' => '2']))->toHaveCount(2);
});

test('the widget renders product rows with stars', function () {
    wtrProduct('عالی', [4]);
    $widget = Widget::create(['title' => 'پرامتیازترین محصولات', 'type' => 'product-top-rated', 'content' => json_encode(['count' => 5]), 'is_active' => true]);

    $html = view('widgets.types.product-top-rated', ['widget' => $widget])->render();

    expect($html)->toContain('data-widget-type="product-top-rated"')
        ->and($html)->toContain('عالی')
        ->and(substr_count($html, 'fa-solid fa-star'))->toBe(4)
        ->and(substr_count($html, 'fa-regular fa-star'))->toBe(1);
});
