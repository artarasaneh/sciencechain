<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Coupon;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\ShopAnalytics\Services\ReportService;

/**
 * گزارش ROI تخفیف هر سفارش را یک بار می‌شمرد — ۲۰۲۶-۱۲-۰۸.
 *
 * فروشگاه `discount_amount` (کل تخفیف) و `coupon_discount` (سهم کوپن) را هر دو با مبلغ کوپن پر می‌کند و
 * `ReportService::getRoiReport()` جمع این دو را تخفیف می‌گرفت: تخفیف کوپن دو برابر.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

/** خرید واقعی: سبد، کوپن و پرداخت موفق درگاه. */
function srdCouponOrder(int $price, int $percent): Order
{
    $user = User::factory()->create();
    $product = Product::create(['title' => 'کالا', 'slug' => 'srd-' . uniqid(), 'price' => $price, 'status' => 'published', 'manage_stock' => false]);
    $coupon = Coupon::create(['code' => 'SRD' . strtoupper(uniqid()), 'title' => 'تست', 'type' => 'percent', 'value' => $percent, 'is_active' => true]);

    test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
    test()->actingAs($user)->post(route('shop.cart.coupon.apply'), ['code' => $coupon->code])->assertSessionHas('success');
    $cart = Cart::where('user_id', $user->id)->latest('id')->firstOrFail();

    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->total(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);
    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

function srdReport(): array
{
    return app(ReportService::class)->getRoiReport(now()->subDay(), now());
}

it('counts the coupon discount of a checkout order once', function () {
    $order = srdCouponOrder(200000, 25);

    expect($order->discount_amount)->toBe(50000)
        ->and($order->coupon_discount)->toBe(50000)
        ->and(srdReport())->toMatchArray(['revenue' => 150000, 'discount' => 50000, 'discount_pct' => 25.0]);
});

it('counts an order that fills only one of the two discount columns', function () {
    srdCouponOrder(100000, 10);
    foreach ([['discount_amount' => 30000, 'coupon_discount' => 0], ['discount_amount' => 0, 'coupon_discount' => 20000]] as $i => $columns) {
        Order::create(array_merge([
            'order_number' => 'IMP-' . $i . uniqid(), 'user_id' => User::factory()->create()->id, 'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID, 'subtotal' => 100000, 'total' => 80000,
        ], $columns));
    }

    expect(srdReport())->toMatchArray(['revenue' => 250000, 'discount' => 60000]);
});
