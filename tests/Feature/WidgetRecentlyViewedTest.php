<?php

use App\Support\WidgetRecentlyViewed;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فهرست محصولات اخیراً مشاهده‌شده» (App\Support\WidgetRecentlyViewed)
 * — بدون ردیاب موازی: مستقیم همون سشن واقعی `bs_recent_products` رو
 * می‌خونه که `ShopController::show()` از قبل پر می‌کنه (RULES.md ۴.۵).
 *
 * ماژول Shop در محیط تست «فعال» نیست (دقیقاً همون توضیح
 * WidgetProductCategoriesTest/WidgetProductsListTest)؛ جدول‌ها رو
 * مستقیم با artisan migrate --path می‌سازیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wrvProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'wrv-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

test('an empty session (nothing viewed yet) returns an empty list', function () {
    expect(WidgetRecentlyViewed::build([]))->toHaveCount(0);
});

test('returns the products whose ids are in the session, most-recent-first', function () {
    $old = wrvProduct(['title' => 'قدیمی']);
    $new = wrvProduct(['title' => 'جدید']);
    session(['bs_recent_products' => [$new->id, $old->id]]);

    $list = WidgetRecentlyViewed::build([])->pluck('title')->values()->all();

    expect($list)->toBe(['جدید', 'قدیمی']);
});

test('a product no longer published is silently excluded', function () {
    $visible = wrvProduct(['title' => 'منتشرشده']);
    $draft = wrvProduct(['title' => 'پیش‌نویس', 'status' => 'draft']);
    session(['bs_recent_products' => [$draft->id, $visible->id]]);

    $list = WidgetRecentlyViewed::build([]);

    expect($list)->toHaveCount(1)
        ->and($list->first()['title'])->toBe('منتشرشده');
});

test('a product id in the session that no longer exists is silently skipped', function () {
    $visible = wrvProduct(['title' => 'موجود']);
    session(['bs_recent_products' => [999999, $visible->id]]);

    $list = WidgetRecentlyViewed::build([]);

    expect($list)->toHaveCount(1)
        ->and($list->first()['title'])->toBe('موجود');
});

test('count limits the number of results while preserving session order', function () {
    $p1 = wrvProduct(['title' => 'یک']);
    $p2 = wrvProduct(['title' => 'دو']);
    $p3 = wrvProduct(['title' => 'سه']);
    session(['bs_recent_products' => [$p3->id, $p2->id, $p1->id]]);

    $list = WidgetRecentlyViewed::build(['count' => 2])->pluck('title')->values()->all();

    expect($list)->toBe(['سه', 'دو']);
});

test('each item exposes id/title/image/price and a # url fallback without the shop route', function () {
    $p = wrvProduct(['title' => 'محصول نمونه']);
    session(['bs_recent_products' => [$p->id]]);

    $item = WidgetRecentlyViewed::build([])->first();

    expect($item['id'])->toBe($p->id)
        ->and($item['title'])->toBe('محصول نمونه')
        ->and($item['price'])->toContain('تومان')
        ->and($item['url'])->toBe('#');
});
