<?php

use Modules\Shop\Models\Product;
use Modules\Shop\Services\ProductService;

/**
 * گالری و توضیحات اختصاصی هر متغیر محصول.
 *
 * syncVariations() هر بار همه‌ی متغیرها را حذف و از نو می‌سازد؛ قبلاً
 * description اصلاً ذخیره نمی‌شد (نه در fillable، نه در سرویس) و با هر ذخیره‌ی
 * فرم محصول پاک می‌شد. images = [عکس اصلی متغیر، ...گالری متغیر].
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/**
 * @param  array<int, array<string, mixed>>  $rows
 * @return \Illuminate\Support\Collection<int, \Modules\Shop\Models\ProductVariation>
 */
function pvgSync(array $rows): \Illuminate\Support\Collection
{
    $product = Product::create([
        'title' => 'محصول متغیردار', 'slug' => 'pvg-' . uniqid(), 'price' => 1000, 'status' => 'published',
    ]);
    // ماژول Shop در تست فعال نیست (binding مخزن ثبت نشده)؛ syncVariations از مخزن استفاده نمی‌کند
    $repo = Mockery::mock(\Modules\Shop\Repositories\Contracts\ProductRepositoryInterface::class);
    (new ProductService($repo))->syncVariations($product, $rows);

    return $product->variations()->orderBy('id')->get();
}

test('variation description is saved and empty description is stored as null', function () {
    $vars = pvgSync([
        ['price' => 1000, 'description' => "ابعاد: ۱۵ در ۱۵\nجنس جلد: مخمل"],
        ['price' => 2000, 'description' => '   '],
    ]);

    expect($vars[0]->description)->toBe("ابعاد: ۱۵ در ۱۵\nجنس جلد: مخمل")
        ->and($vars[1]->description)->toBeNull();
});

test('variation gallery is stored after the main image, without duplicates or blanks', function () {
    $vars = pvgSync([[
        'price' => 1000,
        'existing_image' => 'uploads/products/main.jpg',
        'gallery_paths' => ['uploads/products/g1.jpg', '', 'uploads/products/main.jpg', 'uploads/products/g2.jpg'],
    ]]);

    expect($vars[0]->images)->toBe(['uploads/products/main.jpg', 'uploads/products/g1.jpg', 'uploads/products/g2.jpg']);
});

test('without a main image the first gallery image becomes the main one', function () {
    $vars = pvgSync([['price' => 1000, 'gallery_paths' => ['uploads/products/g1.jpg']]]);

    expect($vars[0]->images)->toBe(['uploads/products/g1.jpg']);
});

test('variation without main image or gallery keeps images null', function () {
    $vars = pvgSync([['price' => 1000]]);

    expect($vars[0]->images)->toBeNull();
});
