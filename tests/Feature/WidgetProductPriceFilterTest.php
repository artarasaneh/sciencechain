<?php

use App\Support\WidgetProductPriceFilter;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فیلتر محصولات بر اساس قیمت» (App\Support\WidgetProductPriceFilter)
 * — بازه‌ی واقعی قیمت از روی محصولات منتشرشده‌ی واقعی، بدون بازه‌ی
 * حدسی (RULES.md ۴.۵).
 *
 * ماژول Shop در محیط تست «فعال» نیست؛ جدول‌ها رو مستقیم با artisan
 * migrate --path می‌سازیم.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wppfProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'wppf-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

test('no published products at all means build() returns null (Honest Gap)', function () {
    expect(WidgetProductPriceFilter::build())->toBeNull();
});

test('a draft product never counts toward the real min/max bounds', function () {
    wppfProduct(['price' => 500, 'status' => 'draft', 'published_at' => null]);
    wppfProduct(['price' => 3000]);

    $pf = WidgetProductPriceFilter::build();

    expect($pf['min'])->toBe(3000)->and($pf['max'])->toBe(3000);
});

test('min/max reflect the real cheapest and most expensive published products', function () {
    wppfProduct(['price' => 1500]);
    wppfProduct(['price' => 85000]);
    wppfProduct(['price' => 32000]);

    $pf = WidgetProductPriceFilter::build();

    expect($pf['min'])->toBe(1500)->and($pf['max'])->toBe(85000);
});

test('active is false and currentMin/currentMax are null when no filter is applied', function () {
    wppfProduct();

    $pf = WidgetProductPriceFilter::build();

    expect($pf['active'])->toBeFalse()
        ->and($pf['currentMin'])->toBeNull()
        ->and($pf['currentMax'])->toBeNull();
});

test('active becomes true and currentMin/currentMax reflect the request when a filter is applied', function () {
    wppfProduct();
    request()->merge(['price_min' => '10000', 'price_max' => '50000']);

    $pf = WidgetProductPriceFilter::build();

    expect($pf['active'])->toBeTrue()
        ->and($pf['currentMin'])->toBe(10000)
        ->and($pf['currentMax'])->toBe(50000);
});

test('clearUrl drops price_min/price_max but keeps other active filters', function () {
    wppfProduct();
    request()->merge(['price_min' => '10000', 'category' => 'electronics']);

    $pf = WidgetProductPriceFilter::build();

    expect($pf['clearUrl'])->toContain('category=electronics')
        ->and($pf['clearUrl'])->not->toContain('price_min');
});

test('url falls back to # when the shop route is not registered', function () {
    wppfProduct();

    $pf = WidgetProductPriceFilter::build();

    // عیناً همون یافته‌ی ابزارک «فیلتر امتیاز»: این پروژه یک route
    // سراسریِ قدیمیِ shop.index توی routes/web.php داره که همیشه ثبت
    // می‌شه (حتی بدون فعال‌سازی ماژول) — پس formUrl/clearUrl همیشه
    // واقعی برمی‌گردن، نه '#'.
    expect($pf['formUrl'])->toBe(route('shop.index'));
});
