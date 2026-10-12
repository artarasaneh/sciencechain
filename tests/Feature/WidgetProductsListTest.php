<?php

use App\Support\WidgetProductsList;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فهرست محصولات» (App\Support\WidgetProductsList) — فهرست واقعی
 * Product، با display (همه/برجسته/فروش ویژه)، sortBy (تاریخ/قیمت/
 * تصادفی/فروش ویژه) + order (نزولی/صعودی)، hideFree، showHidden —
 * همه از روی ستون/اسکوپ‌های واقعی (RULES.md ۴.۵، بدون معیار جعلی).
 *
 * ماژول Shop در محیط تست «فعال» نیست (دقیقاً همون توضیح
 * WidgetProductCategoriesTest)؛ جدول‌ها رو مستقیم با artisan migrate
 * --path می‌سازیم. بدون module_active() guard داخل build() (عیناً
 * تصمیم WidgetProductCategories — guard در این خانواده از ابزارک‌ها
 * در لایه‌ی بالاتر/ثبت نوع زندست، نه داخل خودِ کلاس build).
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wplProduct(array $attrs = []): Product
{
    return Product::create(array_merge([
        'title' => 'محصول تست',
        'slug' => 'wpl-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ], $attrs));
}

test('by default only published products with published_at are shown', function () {
    wplProduct();
    wplProduct(['status' => 'draft', 'published_at' => null]);
    wplProduct(['status' => 'published', 'published_at' => null]);

    $list = WidgetProductsList::build([]);

    expect($list)->toHaveCount(1);
});

test('showHidden true includes draft/unpublished products too', function () {
    wplProduct();
    wplProduct(['status' => 'draft', 'published_at' => null]);

    $list = WidgetProductsList::build(['showHidden' => true]);

    expect($list)->toHaveCount(2);
});

test('display=featured only returns is_featured products', function () {
    wplProduct(['is_featured' => true]);
    wplProduct(['is_featured' => false]);

    $list = WidgetProductsList::build(['display' => 'featured']);

    expect($list)->toHaveCount(1);
});

test('display=sale only returns products where compare_price is greater than price', function () {
    wplProduct(['price' => 800, 'compare_price' => 1000]);
    wplProduct(['price' => 800, 'compare_price' => null]);
    wplProduct(['price' => 800, 'compare_price' => 500]);

    $list = WidgetProductsList::build(['display' => 'sale']);

    expect($list)->toHaveCount(1);
});

test('hideFree true excludes price=0 products', function () {
    wplProduct(['price' => 0]);
    wplProduct(['price' => 1000]);

    $list = WidgetProductsList::build(['hideFree' => true]);

    expect($list)->toHaveCount(1);
});

test('hideFree false (default) still includes free products', function () {
    wplProduct(['price' => 0]);

    $list = WidgetProductsList::build([]);

    expect($list)->toHaveCount(1);
});

test('sortBy=price orders ascending/descending by price', function () {
    wplProduct(['title' => 'ارزان', 'price' => 500]);
    wplProduct(['title' => 'گران', 'price' => 2000]);

    $asc = WidgetProductsList::build(['sortBy' => 'price', 'order' => 'asc'])->pluck('title')->values()->all();
    $desc = WidgetProductsList::build(['sortBy' => 'price', 'order' => 'desc'])->pluck('title')->values()->all();

    expect($asc)->toBe(['ارزان', 'گران'])
        ->and($desc)->toBe(['گران', 'ارزان']);
});

test('sortBy=date (default) orders by published_at', function () {
    wplProduct(['title' => 'قدیمی', 'published_at' => now()->subDays(5)]);
    wplProduct(['title' => 'جدید', 'published_at' => now()]);

    $desc = WidgetProductsList::build(['sortBy' => 'date', 'order' => 'desc'])->pluck('title')->values()->all();
    $asc = WidgetProductsList::build(['sortBy' => 'date', 'order' => 'asc'])->pluck('title')->values()->all();

    expect($desc)->toBe(['جدید', 'قدیمی'])
        ->and($asc)->toBe(['قدیمی', 'جدید']);
});

test('sortBy=sale orders by discount percentage (exact ShopController formula)', function () {
    wplProduct(['title' => 'کم‌تخفیف', 'price' => 900, 'compare_price' => 1000]);
    wplProduct(['title' => 'پرتخفیف', 'price' => 500, 'compare_price' => 1000]);
    wplProduct(['title' => 'بدون‌تخفیف', 'price' => 1000, 'compare_price' => null]);

    $desc = WidgetProductsList::build(['sortBy' => 'sale', 'order' => 'desc'])->pluck('title')->values()->all();

    expect($desc)->toBe(['پرتخفیف', 'کم‌تخفیف', 'بدون‌تخفیف']);
});

test('sortBy=random runs without error and returns the full set', function () {
    wplProduct();
    wplProduct();
    wplProduct();

    $list = WidgetProductsList::build(['sortBy' => 'random']);

    expect($list)->toHaveCount(3);
});

test('count limits the number of results', function () {
    wplProduct();
    wplProduct();
    wplProduct();

    $list = WidgetProductsList::build(['count' => 2]);

    expect($list)->toHaveCount(2);
});

test('url falls back to # when the shop module route is not registered', function () {
    $p = wplProduct(['title' => 'محصول نمونه']);

    $item = WidgetProductsList::build([])->first();

    expect($item['id'])->toBe($p->id)
        ->and($item['title'])->toBe('محصول نمونه')
        ->and($item['price'])->toContain('تومان')
        ->and($item['url'])->toBe('#');
});
