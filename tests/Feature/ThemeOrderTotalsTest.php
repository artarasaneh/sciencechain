<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

/**
 * صفحه‌ی سفارش و پیگیری سفارش قالب bootstrap-classic تخفیف کوپن را نشان می‌دهند — ۲۰۲۶-۱۲-۰۸.
 *
 * هر دو صفحه فقط اقلام (با قیمت پیش از کوپن) و «مبلغ کل» را داشتند؛ مشتریِ کوپن‌دار دوره‌ی ۴۰۰٬۰۰۰ تومانی
 * را با «مبلغ کل ۰ تومان» می‌دید، بی هیچ ردیف تخفیفی.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

function totOrder(User $user, int $subtotal, int $coupon, int $shipping): Order
{
    $order = Order::create([
        'order_number' => 'ORD-TOT-' . strtoupper(uniqid()), 'user_id' => $user->id,
        'status' => Order::STATUS_COMPLETED, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => $subtotal, 'coupon_code' => $coupon > 0 ? 'OFF' : null, 'coupon_discount' => $coupon, 'discount_amount' => $coupon,
        'shipping_cost' => $shipping, 'tax_amount' => 0, 'total' => $subtotal - $coupon + $shipping,
    ]);
    OrderItem::create([
        'order_id' => $order->id, 'product_id' => null, 'product_snapshot' => ['title' => 'دوره‌ی آزمایشی'], 'quantity' => 1,
        'unit_price' => $subtotal, 'subtotal' => $subtotal, 'discount' => 0, 'total' => $subtotal,
    ]);

    return $order;
}

it('shows the coupon discount on the customer order page', function () {
    $user = User::factory()->create();
    $order = totOrder($user, 400000, 400000, 0);

    $this->actingAs($user)->get(route('shop.orders.show', $order))->assertOk()
        ->assertSeeInOrder(['400,000 تومان', 'جمع محصولات', '400,000 تومان', 'تخفیف', '- 400,000 تومان', 'مبلغ کل', '0 تومان'])
        ->assertDontSee('هزینه ارسال');
});

it('shows the coupon discount and shipping on the track-order page', function () {
    $user = User::factory()->create();
    $order = totOrder($user, 200000, 50000, 30000);

    $this->post(route('shop.track-order.track'), ['order_number' => $order->order_number, 'email' => $user->email])->assertOk()
        ->assertSeeInOrder(['جمع محصولات', '200,000 تومان', 'تخفیف', '- 50,000 تومان', 'هزینه ارسال', '30,000 تومان', 'مبلغ کل', '180,000 تومان']);
});

it('keeps the order page unchanged when there is no coupon or shipping', function () {
    $user = User::factory()->create();
    $order = totOrder($user, 150000, 0, 0);

    $this->actingAs($user)->get(route('shop.orders.show', $order))->assertOk()
        ->assertSee('مبلغ کل')->assertDontSee('جمع محصولات')->assertDontSee('- 0 تومان');
});
