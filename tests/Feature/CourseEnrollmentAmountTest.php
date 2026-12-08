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
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Support\VirtualProducts;

/**
 * مبلغ پرداختی ثبت‌نام دوره بعد از کوپن سفارش — ۲۰۲۶-۱۲-۰۸.
 *
 * جمع هر قلم سفارش پیش از کوپن است و تخفیف کوپن فقط روی سفارش ثبت می‌شود. پل فروشگاه همان جمع قلم را
 * `amount_paid` ثبت‌نام می‌گذاشت: دوره‌ای که با کوپن ۱۰۰٪ رایگان گرفته شده بود «پرداخت با قیمت کامل» ثبت می‌شد.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    VirtualProducts::flush();   // تابع ماژول آموزش موقع boot دوباره ثبت می‌شود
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

function ceaCourse(int $price): Course
{
    $product = Product::create([
        'title' => 'دوره‌ی ' . $price, 'slug' => 'cea-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false,
    ]);

    return Course::create([
        'title' => 'دوره‌ی ' . $price, 'slug' => 'cea-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => $product->id,
    ]);
}

/** سبد واقعی کاربر، با کوپن اگر داده شده. */
function ceaCart(User $user, array $productIds, ?Coupon $coupon = null): Cart
{
    foreach ($productIds as $id) {
        test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $id, 'quantity' => 1])->assertRedirect();
    }
    if ($coupon !== null) {
        test()->actingAs($user)->post(route('shop.cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHas('success');
    }

    return Cart::with(['items', 'coupon'])->where('user_id', $user->id)->latest('id')->firstOrFail();
}

/** پرداخت موفق درگاه به مبلغ نهایی سبد (بعد از کوپن). */
function ceaPay(User $user, Cart $cart): Order
{
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->total(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);

    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

function ceaCoupon(string $type, int $value): Coupon
{
    return Coupon::create(['code' => 'CEA' . strtoupper(uniqid()), 'title' => 'تست', 'type' => $type, 'value' => $value, 'is_active' => true]);
}

function ceaEnrollment(User $user, Course $course): CourseEnrollment
{
    return CourseEnrollment::where('user_id', $user->id)->where('course_id', $course->id)->firstOrFail();
}

it('records zero paid for a course taken with a 100% coupon, still as a purchase', function () {
    $user = User::factory()->create();
    $course = ceaCourse(250000);
    ceaCart($user, [(int) $course->product_id], ceaCoupon('percent', 100));
    $this->actingAs($user)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])->assertRedirect();
    $this->actingAs($user)->post(route('shop.payment.initiate'), ['accept_terms' => '1'])->assertRedirect();

    $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    $enrollment = ceaEnrollment($user, $course);

    expect((int) $order->total)->toBe(0)
        ->and((int) $enrollment->amount_paid)->toBe(0)
        ->and($enrollment->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and((int) $enrollment->order_id)->toBe((int) $order->id);
});

it('splits a percent coupon across two courses by their prices', function () {
    $user = User::factory()->create();
    $big = ceaCourse(100000);
    $small = ceaCourse(50000);

    $order = ceaPay($user, ceaCart($user, [(int) $big->product_id, (int) $small->product_id], ceaCoupon('percent', 30)));

    expect((int) $order->coupon_discount)->toBe(45000)
        ->and((int) ceaEnrollment($user, $big)->amount_paid)->toBe(70000)
        ->and((int) ceaEnrollment($user, $small)->amount_paid)->toBe(35000)
        ->and(70000 + 35000)->toBe((int) $order->total);
});

it('gives a course in a mixed cart only its share of a fixed coupon', function () {
    $user = User::factory()->create();
    $course = ceaCourse(120000);
    $book = Product::create(['title' => 'کتاب', 'slug' => 'cea-book-' . uniqid(), 'price' => 80000, 'status' => 'published', 'manage_stock' => false]);

    ceaPay($user, ceaCart($user, [(int) $course->product_id, $book->id], ceaCoupon('fixed', 50000)));

    // سهم دوره: ۵۰٬۰۰۰ × ۱۲۰٬۰۰۰ ÷ ۲۰۰٬۰۰۰ = ۳۰٬۰۰۰
    expect((int) ceaEnrollment($user, $course)->amount_paid)->toBe(90000);
});

it('keeps the full line total when the order has no coupon', function () {
    $user = User::factory()->create();
    $course = ceaCourse(150000);

    ceaPay($user, ceaCart($user, [(int) $course->product_id]));

    expect((int) ceaEnrollment($user, $course)->amount_paid)->toBe(150000);
});

it('allocates every unit of the discount and never goes below zero', function () {
    $order = Order::create([
        'order_number' => 'CEA-' . uniqid(), 'status' => Order::STATUS_PROCESSING, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 30000, 'coupon_discount' => 10000, 'discount_amount' => 10000, 'shipping_cost' => 0, 'tax_amount' => 0, 'total' => 20000,
    ]);
    $items = collect([10000, 10000, 10000, 0])->map(fn (int $total) => OrderItem::create([
        'order_id' => $order->id, 'product_id' => null, 'product_snapshot' => ['title' => 'x'], 'quantity' => 1,
        'unit_price' => $total, 'subtotal' => $total, 'discount' => 0, 'total' => $total,
    ]));
    [$a, $b, $c, $free] = $items->pluck('id')->all();

    // ۱۰٬۰۰۰ ÷ ۳: باقی‌مانده‌ی برابر ⇐ یک واحد به قلم اول
    expect($order->paidAmountsByItem())->toBe([$a => 6666, $b => 6667, $c => 6667, $free => 0]);

    $order->update(['coupon_discount' => 90000]); // داده‌ی خراب: تخفیف بیش از جمع
    expect($order->fresh()->paidAmountsByItem())->toBe([$a => 0, $b => 0, $c => 0, $free => 0]);

    $order->update(['coupon_discount' => 0]);
    expect($order->fresh()->paidAmountsByItem())->toBe([$a => 10000, $b => 10000, $c => 10000, $free => 0]);
});

it('does not overflow on very large amounts', function () {
    $order = Order::create([
        'order_number' => 'CEA-' . uniqid(), 'status' => Order::STATUS_PROCESSING, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 10000000000, 'coupon_discount' => 4000000000, 'discount_amount' => 4000000000, 'shipping_cost' => 0,
        'tax_amount' => 0, 'total' => 6000000000,
    ]);
    foreach ([5000000000, 5000000000] as $total) {
        OrderItem::create(['order_id' => $order->id, 'product_id' => null, 'product_snapshot' => ['title' => 'x'], 'quantity' => 1,
            'unit_price' => $total, 'subtotal' => $total, 'discount' => 0, 'total' => $total]);
    }

    expect(array_values($order->paidAmountsByItem()))->toBe([3000000000, 3000000000]);
});
