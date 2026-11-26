<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductAttributeValue;
use Modules\Shop\Services\ProductService;

/**
 * `ProductService::syncVariations()` — ۲۰۲۶-۱۱-۲۶.
 *
 * باگ باز از ۲۰۲۶-۱۰-۱۳: هر ذخیره‌ی محصول همه‌ی متغیرها را حذف و از نو می‌ساخت ⇒ `variation_id`
 * عوض می‌شد. کلید خارجی `cart_items`/`wishlists`/`stock_movements`/`stock_alerts` روی
 * `nullOnDelete` است و `order_items` اصلاً کلید خارجی ندارد ⇒ تاریخچه‌ی انبار پاک، متغیرِ
 * سبدهای باز گم، و ارجاع سفارش‌ها معلق می‌شد.
 */

beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    if (! Schema::hasTable('product_variations')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/** محصول با دو متغیر «رنگ: قرمز» و «رنگ: آبی». */
function pvsProductWithTwoVariations(): array
{
    $attribute = ProductAttribute::create(['name' => 'رنگ', 'slug' => 'color-' . uniqid(), 'type' => 'select']);
    $red = ProductAttributeValue::create(['attribute_id' => $attribute->id, 'value' => 'قرمز']);
    $blue = ProductAttributeValue::create(['attribute_id' => $attribute->id, 'value' => 'آبی']);

    $product = Product::create(['title' => 'تیشرت', 'slug' => 'tshirt-' . uniqid(), 'price' => 100000, 'status' => 'published']);

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 3, 'manage_stock' => true, 'is_active' => true],
    ]);

    return [$product->fresh(), $red, $blue];
}

test('saving a product again keeps the same variation ids instead of recreating them', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $before = $product->variations()->orderBy('id')->pluck('id')->all();
    expect($before)->toHaveCount(2);

    // همان دو متغیر، فقط با قیمت/موجودی تازه (دقیقاً کاری که فرم ادمین می‌کند)
    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 125000, 'stock' => 9, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 0, 'manage_stock' => true, 'is_active' => true],
    ]);

    $after = $product->variations()->orderBy('id')->pluck('id')->all();

    expect($after)->toBe($before);                                   // شناسه‌ها دست‌نخورده
    expect($product->variations()->orderBy('id')->first()->price)->toBe(125000); // مقدار تازه اعمال شد
    expect($product->variations()->orderBy('id')->get()[1]->stock_status)->toBe('out_of_stock');
});

test('an open cart keeps pointing at the right variation after the product is saved', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $variation = $product->variations()->orderBy('id')->first();

    $cartId = DB::table('carts')->insertGetId(['session_id' => 'pvs-session', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('cart_items')->insert(['cart_id' => $cartId, 'product_id' => $product->id,
        'variation_id' => $variation->id, 'quantity' => 1, 'price' => 100000, 'original_price' => 100000,
        'created_at' => now(), 'updated_at' => now()]);

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 3, 'manage_stock' => true, 'is_active' => true],
    ]);

    expect(DB::table('cart_items')->where('cart_id', $cartId)->value('variation_id'))->toBe($variation->id);
});

test('a variation that is dropped from the form is deleted only when nothing references it', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $kept = $product->variations()->orderBy('id')->first();      // قرمز
    $dropped = $product->variations()->orderBy('id')->get()[1];  // آبی — بدون ارجاع

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
    ]);

    expect($product->variations()->pluck('id')->all())->toBe([$kept->id]);
    expect(Modules\Shop\Models\ProductVariation::find($dropped->id))->toBeNull();
});

test('a referenced variation dropped from the form is deactivated, never deleted', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $dropped = $product->variations()->orderBy('id')->get()[1]; // آبی

    // یک سفارش قدیمی به همین متغیر ارجاع دارد (order_items کلید خارجی ندارد ⇒ ارجاع معلق می‌شد)
    $orderId = DB::table('orders')->insertGetId(['order_number' => 'PVS-1', 'status' => 'completed',
        'subtotal' => 0, 'total' => 0, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('order_items')->insert(['order_id' => $orderId, 'product_id' => $product->id,
        'variation_id' => $dropped->id, 'product_snapshot' => json_encode(['title' => 'تیشرت']),
        'quantity' => 1, 'unit_price' => 110000, 'subtotal' => 110000, 'total' => 110000,
        'created_at' => now(), 'updated_at' => now()]);

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
    ]);

    $still = Modules\Shop\Models\ProductVariation::find($dropped->id);

    expect($still)->not->toBeNull();                 // حذف نشد
    expect($still->is_active)->toBeFalse();          // فقط غیرفعال شد
    expect($still->stock_status)->toBe('out_of_stock');
    expect(DB::table('order_items')->where('order_id', $orderId)->value('variation_id'))->toBe($dropped->id);
});

test('stock movement history of a variation survives a product save', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $variation = $product->variations()->orderBy('id')->first();

    $warehouseId = DB::table('warehouses')->insertGetId(['name' => 'انبار مرکزی', 'code' => 'W-PVS',
        'created_at' => now(), 'updated_at' => now()]);
    DB::table('stock_movements')->insert(['product_id' => $product->id, 'variation_id' => $variation->id,
        'warehouse_id' => $warehouseId, 'type' => 'purchase', 'quantity' => 5,
        'quantity_before' => 0, 'quantity_after' => 5, 'created_at' => now()]);

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 3, 'manage_stock' => true, 'is_active' => true],
    ]);

    expect(DB::table('stock_movements')->where('product_id', $product->id)->value('variation_id'))->toBe($variation->id);
});

test('a brand-new attribute combination is added without touching the existing rows', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    $before = $product->variations()->orderBy('id')->pluck('id')->all();
    $green = ProductAttributeValue::create([
        'attribute_id' => ProductAttributeValue::find($red->id)->attribute_id, 'value' => 'سبز',
    ]);

    app(ProductService::class)->syncVariations($product, [
        ['value_ids' => [$red->id], 'price' => 100000, 'stock' => 5, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 3, 'manage_stock' => true, 'is_active' => true],
        ['value_ids' => [$green->id], 'price' => 120000, 'stock' => 7, 'manage_stock' => true, 'is_active' => true],
    ]);

    $after = $product->variations()->orderBy('id')->pluck('id')->all();

    expect(array_slice($after, 0, 2))->toBe($before);
    expect($after)->toHaveCount(3);
});

test('saving through the real admin product form keeps the variation ids too', function () {
    [$product, $red, $blue] = pvsProductWithTwoVariations();

    app('router')->getRoutes()->refreshNameLookups();

    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $before = $product->variations()->orderBy('id')->pluck('id')->all();

    $this->actingAs($admin)
        ->from(route('admin.shop.products.edit', $product))
        ->put(route('admin.shop.products.update', $product), [
            'title' => 'تیشرت', 'slug' => $product->slug, 'price' => 100000, 'status' => 'published',
            'stock' => 10, 'stock_status' => 'in_stock',
            'variations' => [
                ['value_ids' => [$red->id], 'price' => 130000, 'stock' => 4, 'manage_stock' => '1', 'is_active' => '1'],
                ['value_ids' => [$blue->id], 'price' => 110000, 'stock' => 3, 'manage_stock' => '1', 'is_active' => '1'],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $after = $product->variations()->orderBy('id')->pluck('id')->all();

    expect($after)->toBe($before);
    expect($product->variations()->orderBy('id')->first()->price)->toBe(130000);
});
