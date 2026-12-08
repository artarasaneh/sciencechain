<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Coupon;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Support\VirtualProducts;

/**
 * کوپنِ محدود به محصول یا دسته فقط همان اقلام را تخفیف می‌دهد — ۲۰۲۶-۱۲-۰۸.
 *
 * `CouponService::validate()` محدودیت محصول و دسته (`product_ids`، `category_ids`) را فقط شرط پذیرفتن کوپن
 * می‌دانست و `Cart::couponDiscount()` تخفیف را روی کل سبد حساب می‌کرد: کوپن ۱۰۰٪ یک دوره کتاب کنارش را هم
 * رایگان می‌کرد.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    VirtualProducts::flush();
    foreach ([['shop', 'فروشگاه‌ساز', 'modules/Shop'], ['academy', 'آموزش', 'modules/Academy']] as [$slug, $name, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

function cscProduct(int $price, ?ProductCategory $category = null): Product
{
    $product = Product::create([
        'title' => 'کالای ' . $price, 'slug' => 'csc-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false,
    ]);
    if ($category !== null) {
        $product->categories()->attach($category->id);
    }

    return $product;
}

function cscCategory(): ProductCategory
{
    return ProductCategory::create(['name' => 'دسته‌ی کوپن', 'slug' => 'csc-cat-' . uniqid(), 'is_active' => true]);
}

/** @param  array<string, mixed>  $limits */
function cscCoupon(string $type, int $value, array $limits = []): Coupon
{
    return Coupon::create(array_merge([
        'code' => 'CSC' . strtoupper(uniqid()), 'title' => 'تست', 'type' => $type, 'value' => $value, 'is_active' => true,
    ], $limits));
}

/** سبد واقعی کاربر با کوپن، از همان مسیرهای فروشگاه. */
function cscCart(User $user, array $products, Coupon $coupon): Cart
{
    foreach ($products as $product) {
        test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
    }
    test()->actingAs($user)->post(route('shop.cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHas('success');

    return Cart::with(['items', 'coupon'])->where('user_id', $user->id)->latest('id')->firstOrFail();
}

/** پرداخت موفق درگاه به مبلغ نهایی سبد. */
function cscPay(User $user, Cart $cart): Order
{
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->total(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);
    event(new PaymentSucceeded($payment));

    return Order::with('items')->findOrFail($payment->fresh()->order_id);
}

it('discounts only the products a product-limited coupon names', function () {
    $named = cscProduct(100000);
    $other = cscProduct(200000);
    $cart = cscCart(User::factory()->create(), [$named, $other], cscCoupon('percent', 50, ['product_ids' => [$named->id]]));

    expect($cart->couponDiscount())->toBe(50000)
        ->and($cart->total())->toBe(250000);
});

it('caps a fixed category-limited coupon at the total of that category', function () {
    $category = cscCategory();
    $inside = cscProduct(50000, $category);
    $outside = cscProduct(200000);
    $cart = cscCart(User::factory()->create(), [$inside, $outside], cscCoupon('fixed', 80000, ['category_ids' => [$category->id]]));

    expect($cart->couponDiscount())->toBe(50000)
        ->and($cart->total())->toBe(200000);
});

it('gives the discount to a product matching either limit when both are set', function () {
    $category = cscCategory();
    $named = cscProduct(100000);
    $inCategory = cscProduct(60000, $category);
    $neither = cscProduct(300000);
    $coupon = cscCoupon('percent', 10, ['product_ids' => [$named->id], 'category_ids' => [$category->id]]);
    $cart = cscCart(User::factory()->create(), [$named, $inCategory, $neither], $coupon);

    expect($cart->couponDiscount())->toBe(16000);
});

it('keeps an unlimited coupon on the whole cart', function () {
    $cart = cscCart(User::factory()->create(), [cscProduct(100000), cscProduct(200000)], cscCoupon('percent', 50));

    expect($cart->couponDiscount())->toBe(150000)
        ->and($cart->total())->toBe(150000);
});

it('makes only the course free with a 100% coupon for that course, and charges the book', function () {
    $user = User::factory()->create();
    $courseProduct = cscProduct(400000);
    $course = Course::create([
        'title' => 'دوره‌ی کوپن', 'slug' => 'csc-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => $courseProduct->id,
    ]);
    $book = cscProduct(100000);
    $cart = cscCart($user, [$courseProduct, $book], cscCoupon('percent', 100, ['product_ids' => [$courseProduct->id]]));

    expect($cart->total())->toBe(100000);

    $order = cscPay($user, $cart);
    $paid = $order->paidAmountsByItem();
    $byProduct = $order->items->mapWithKeys(fn ($item) => [(int) $item->product_id => $paid[(int) $item->id]])->all();

    expect((int) $order->coupon_discount)->toBe(400000)
        ->and((int) $order->total)->toBe(100000)
        ->and($byProduct)->toBe([$courseProduct->id => 0, $book->id => 100000])
        ->and(CourseEnrollment::where('user_id', $user->id)->where('course_id', $course->id)->value('amount_paid'))->toBe(0);
});

it('shares the order discount only among the items the coupon covers', function () {
    $user = User::factory()->create();
    $named = cscProduct(100000);
    $other = cscProduct(300000);
    $order = cscPay($user, cscCart($user, [$named, $other], cscCoupon('percent', 30, ['product_ids' => [$named->id]])));
    $paid = $order->paidAmountsByItem();
    $byProduct = $order->items->mapWithKeys(fn ($item) => [(int) $item->product_id => $paid[(int) $item->id]])->all();

    expect((int) $order->coupon_discount)->toBe(30000)
        ->and($byProduct)->toBe([$named->id => 70000, $other->id => 300000]);

    // کوپن پاک‌شده: مثل پیش از این تغییر بین همه‌ی اقلام
    Coupon::where('code', $order->coupon_code)->delete();
    $paid = $order->fresh()->paidAmountsByItem();

    expect(array_sum($paid))->toBe(370000)
        ->and(min($paid))->toBeLessThan(100000);
});
