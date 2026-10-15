<?php

use App\Models\User;
use App\Models\Widget;
use App\Support\WidgetRecentReviews;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;

/**
 * ابزارک «نقدهای محصول اخیر» (App\Support\WidgetRecentReviews) — آخرین نظرهای
 * تأییدشده‌ی واقعی روی محصولات منتشرشده (RULES.md ۴.۵).
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan migrate --path می‌سازیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wrrProduct(string $title, array $attrs = []): Product
{
    return Product::create(array_merge(['title' => $title, 'slug' => 'wrr-' . uniqid(), 'price' => 1000, 'status' => 'published', 'published_at' => now()], $attrs));
}

function wrrReview(Product $product, int $rating, string $status = 'approved', ?string $author = null, $at = null): ProductReview
{
    $r = ProductReview::create([
        'product_id' => $product->id,
        'user_id' => User::factory()->create(['name' => $author ?? 'کاربر'])->id,
        'rating' => $rating,
        'body' => 'نظر تست',
        'status' => $status,
    ]);
    if ($at) {
        $r->forceFill(['created_at' => $at])->save();
    }

    return $r;
}

test('no approved reviews means an empty list (Honest Gap)', function () {
    wrrReview(wrrProduct('الف'), 5, 'pending');

    expect(WidgetRecentReviews::build())->toBeEmpty();
});

test('latest approved reviews first, with product, rating and author', function () {
    $a = wrrProduct('کفش');
    $b = wrrProduct('کیف');
    wrrReview($a, 3, 'approved', 'مریم', now()->subDays(2));
    wrrReview($b, 5, 'approved', 'علی', now()->subDay());

    $items = WidgetRecentReviews::build();

    expect($items->map(fn ($i) => [$i['title'], $i['rating'], $i['author']])->all())
        ->toBe([['کیف', 5, 'علی'], ['کفش', 3, 'مریم']]);
});

test('reviews on unpublished products and pending/rejected reviews are excluded', function () {
    wrrReview(wrrProduct('پیش‌نویس', ['status' => 'draft', 'published_at' => null]), 5);
    $p = wrrProduct('واقعی');
    wrrReview($p, 1, 'rejected');
    wrrReview($p, 4);

    $items = WidgetRecentReviews::build();

    expect($items)->toHaveCount(1)->and($items->first()['rating'])->toBe(4);
});

test('count limits the list (default 10)', function () {
    $p = wrrProduct('الف');
    foreach (range(1, 12) as $i) {
        wrrReview($p, 5);
    }

    expect(WidgetRecentReviews::build())->toHaveCount(10)
        ->and(WidgetRecentReviews::build(['count' => '3']))->toHaveCount(3);
});

test('the widget renders review rows with stars and author', function () {
    wrrReview(wrrProduct('کفش'), 4, 'approved', 'مریم');
    $widget = Widget::create(['title' => 'آخرین دیدگاه‌ها', 'type' => 'product-recent-reviews', 'content' => json_encode(['count' => 10]), 'is_active' => true]);

    $html = view('widgets.types.product-recent-reviews', ['widget' => $widget])->render();

    expect($html)->toContain('data-widget-type="product-recent-reviews"')
        ->and($html)->toContain('کفش')
        ->and($html)->toContain('توسط مریم')
        ->and(substr_count($html, 'fa-solid fa-star'))->toBe(4);
});
