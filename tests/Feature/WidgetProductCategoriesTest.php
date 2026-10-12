<?php

use App\Support\WidgetProductCategories;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;

/**
 * ابزارک «دسته‌های محصولات» (App\Support\WidgetProductCategories) —
 * فهرست واقعی ProductCategory، با sortBy/hideEmpty/hierarchy/maxDepth/
 * currentChildrenOnly واقعاً به‌صورت چک‌باکس قابل‌کنترل (نه هاردکد).
 *
 * ماژول Shop در محیط تست «فعال» نیست (ردیف Module موقع boot خونده
 * می‌شه، قبل از این‌که تست بتونه ردیفی اضافه کنه)، پس
 * ShopServiceProvider::boot() هیچ‌وقت loadMigrationsFrom رو صدا نمی‌زنه؛
 * جدول‌های ماژول رو مستقیم با artisan migrate --path می‌سازیم (دقیقاً
 * همون الگویی که بقیه‌ی تست‌های این پروژه برای محیط Shop استفاده می‌کنن).
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('product_categories')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

function wpcCategory(string $name, ?int $parentId = null): ProductCategory
{
    return ProductCategory::create([
        'name' => $name,
        'slug' => 'wpc-cat-' . uniqid(),
        'is_active' => true,
        'parent_id' => $parentId,
    ]);
}

function wpcPublishedProduct(int $categoryId): Product
{
    $product = Product::create([
        'title' => 'محصول تست',
        'slug' => 'wpc-product-' . uniqid(),
        'price' => 1000,
        'status' => 'published',
        'published_at' => now(),
    ]);
    $product->categories()->attach($categoryId);

    return $product;
}

test('by default (hideEmpty off) an empty category still appears', function () {
    wpcCategory('خالی');

    $list = WidgetProductCategories::build([]);

    expect($list)->toHaveCount(1)
        ->and($list->first()['count'])->toBe(0);
});

test('hideEmpty true removes a category with zero published products', function () {
    wpcCategory('خالی');
    $cat = wpcCategory('پر');
    wpcPublishedProduct($cat->id);

    $list = WidgetProductCategories::build(['hideEmpty' => true]);

    expect($list)->toHaveCount(1)
        ->and($list->first()['name'])->toBe('پر');
});

test('a draft product never counts toward the category', function () {
    $cat = wpcCategory('اخبار');
    $p = Product::create(['title' => 'پیش‌نویس', 'slug' => 'wpc-draft-' . uniqid(), 'price' => 1000, 'status' => 'draft']);
    $p->categories()->attach($cat->id);

    $list = WidgetProductCategories::build([]);

    expect($list->first()['count'])->toBe(0);
});

test('hierarchy nests a visible child under its visible parent', function () {
    $parent = wpcCategory('والد');
    $child = wpcCategory('فرزند', $parent->id);
    wpcPublishedProduct($parent->id);
    wpcPublishedProduct($child->id);

    $tree = WidgetProductCategories::build(['hierarchy' => true])->values();

    expect($tree)->toHaveCount(2)
        ->and($tree[0]['name'])->toBe('والد')
        ->and($tree[0]['depth'])->toBe(0)
        ->and($tree[1]['name'])->toBe('فرزند')
        ->and($tree[1]['depth'])->toBe(1);
});

test('hierarchy + hideEmpty re-homes a visible child whose parent is empty', function () {
    $parent = wpcCategory('والد خالی');
    $child = wpcCategory('فرزند پر', $parent->id);
    wpcPublishedProduct($child->id);

    $tree = WidgetProductCategories::build(['hierarchy' => true, 'hideEmpty' => true])->values();

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['name'])->toBe('فرزند پر')
        ->and($tree[0]['depth'])->toBe(0);
});

test('hierarchy without hideEmpty keeps the real tree, empty parent included', function () {
    $parent = wpcCategory('والد خالی');
    $child = wpcCategory('فرزند پر', $parent->id);
    wpcPublishedProduct($child->id);

    $tree = WidgetProductCategories::build(['hierarchy' => true])->values();

    expect($tree)->toHaveCount(2)
        ->and($tree[0]['name'])->toBe('والد خالی')
        ->and($tree[0]['count'])->toBe(0)
        ->and($tree[1]['name'])->toBe('فرزند پر')
        ->and($tree[1]['depth'])->toBe(1);
});

test('maxDepth 1 shows only root categories', function () {
    $parent = wpcCategory('والد');
    $child = wpcCategory('فرزند', $parent->id);
    wpcPublishedProduct($parent->id);
    wpcPublishedProduct($child->id);

    $tree = WidgetProductCategories::build(['hierarchy' => true, 'maxDepth' => 1])->values();

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['name'])->toBe('والد');
});

test('maxDepth 0 means no limit', function () {
    $parent = wpcCategory('والد');
    $child = wpcCategory('فرزند', $parent->id);
    $grandchild = wpcCategory('نوه', $child->id);
    wpcPublishedProduct($parent->id);
    wpcPublishedProduct($child->id);
    wpcPublishedProduct($grandchild->id);

    $tree = WidgetProductCategories::build(['hierarchy' => true, 'maxDepth' => 0])->values();

    expect($tree)->toHaveCount(3);
});

test('currentChildrenOnly restricts the list to descendants of the given current category', function () {
    $parent = wpcCategory('والد');
    $child = wpcCategory('فرزند', $parent->id);
    $unrelated = wpcCategory('نامرتبط');
    wpcPublishedProduct($parent->id);
    wpcPublishedProduct($child->id);
    wpcPublishedProduct($unrelated->id);

    $list = WidgetProductCategories::build([
        'currentChildrenOnly' => true,
        'currentCategorySlug' => $parent->slug,
    ])->values();

    expect($list)->toHaveCount(1)
        ->and($list[0]['name'])->toBe('فرزند');
});

test('currentChildrenOnly with no current category context falls back to the full list', function () {
    $parent = wpcCategory('والد');
    $child = wpcCategory('فرزند', $parent->id);
    wpcPublishedProduct($parent->id);
    wpcPublishedProduct($child->id);

    $list = WidgetProductCategories::build(['currentChildrenOnly' => true])->values();

    expect($list)->toHaveCount(2);
});

test('sortBy name orders alphabetically, sortBy custom orders by order_column', function () {
    ProductCategory::create(['name' => 'ب', 'slug' => 'wpc-b', 'is_active' => true, 'order_column' => 1]);
    ProductCategory::create(['name' => 'آ', 'slug' => 'wpc-a', 'is_active' => true, 'order_column' => 2]);

    $byName = WidgetProductCategories::build(['sortBy' => 'name'])->pluck('name')->values()->all();
    $byCustom = WidgetProductCategories::build(['sortBy' => 'custom'])->pluck('name')->values()->all();

    expect($byName)->toBe(['آ', 'ب'])
        ->and($byCustom)->toBe(['ب', 'آ']);
});

test('an inactive category never appears', function () {
    ProductCategory::create(['name' => 'غیرفعال', 'slug' => 'wpc-inactive', 'is_active' => false]);

    expect(WidgetProductCategories::build([]))->toHaveCount(0);
});
