<?php

use App\Models\ProductCategory;
use Illuminate\Support\Facades\Schema;

/**
 * `legacy_product_categories` قبلاً ستون `order_column` نداشت در حالی که
 * `resources/views/components/theme/headers/classic-1.blade.php` (کامپوننت پایه‌ی `<x-theme.header />`،
 * قبل از override تم فعال) با `ProductCategory::orderBy('order_column')` به آن ارجاع می‌داد و با
 * `Column not found: 1054` ۵۰۰ می‌شد — migration `2026_10_10_000001` این ستون را اضافه کرد.
 */
test('legacy_product_categories has the order_column column', function () {
    expect(Schema::hasColumn('legacy_product_categories', 'order_column'))->toBeTrue();
});

test('ordering top-level product categories by order_column no longer crashes', function () {
    $second = ProductCategory::create(['name' => 'دسته دوم', 'slug' => 'poc-cat-2', 'order_column' => 2]);
    $first = ProductCategory::create(['name' => 'دسته اول', 'slug' => 'poc-cat-1', 'order_column' => 1]);

    $categories = ProductCategory::whereNull('parent_id')->with('children')->orderBy('order_column')->limit(12)->get();

    expect($categories->pluck('id')->all())->toBe([$first->id, $second->id]);
});

test('children relation is ordered by order_column', function () {
    $parent = ProductCategory::create(['name' => 'والد', 'slug' => 'poc-parent']);
    $childB = ProductCategory::create(['name' => 'ب', 'slug' => 'poc-child-b', 'parent_id' => $parent->id, 'order_column' => 2]);
    $childA = ProductCategory::create(['name' => 'آ', 'slug' => 'poc-child-a', 'parent_id' => $parent->id, 'order_column' => 1]);

    expect($parent->children()->pluck('id')->all())->toBe([$childA->id, $childB->id]);
});
