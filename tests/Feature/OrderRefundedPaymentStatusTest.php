<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\SitemapTypes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Support\CatalogExclusions;
use Modules\Shop\Support\ProductImages;
use Modules\Shop\Support\VirtualProducts;
use Modules\ShopAnalytics\Services\ReportService;
use Spatie\Permission\Models\Role;

/**
 * سفارش «مرجوع شده» وضعیت پرداخت را هم «مرجوع» می‌کند — ۲۰۲۶-۱۲-۰۸.
 *
 * تغییر وضعیت سفارش به «مرجوع شده» `payment_status` را «پرداخت‌شده» نگه می‌داشت: گزارش‌های فروش پول برگشته را
 * درآمد می‌شمردند، و پنل هر وضعیتی جز «پرداخت‌شده» را «پرداخت‌نشده» می‌نوشت.
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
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

// ماژول آموزش موقع boot در رجیستری‌های ایستا ثبت می‌کند و آن‌ها بین تست‌ها می‌مانند (مثلاً نوع نقشه‌ی «courses» برای
// SeoModuleSettingsTest که بعد از این فایل اجرا می‌شود)
afterEach(function () {
    VirtualProducts::flush();
    CatalogExclusions::flush();
    ProductImages::flush();
    SitemapTypes::flush();
});

function orpProduct(int $price): Product
{
    return Product::create([
        'title' => 'کالای ' . $price, 'slug' => 'orp-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false,
    ]);
}

/** سبد واقعی و پرداخت موفق درگاه. */
function orpOrder(User $user, int ...$productIds): Order
{
    foreach ($productIds as $id) {
        test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $id, 'quantity' => 1])->assertRedirect();
    }
    $cart = Cart::where('user_id', $user->id)->latest('id')->firstOrFail();
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);
    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

function orpAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/** تغییر وضعیت از فرم پنل، پشت سر هم. */
function orpMove(User $admin, Order $order, string ...$statuses): Order
{
    foreach ($statuses as $status) {
        test()->actingAs($admin)->patch(route('admin.shop.orders.update', $order), ['status' => $status, 'notify_customer' => '0'])
            ->assertRedirect(route('admin.shop.orders.show', $order))->assertSessionHas('success');
    }

    return $order->fresh();
}

it('marks the payment refunded when the admin refunds a completed course order', function () {
    $product = orpProduct(300000);
    Course::create(['title' => 'دوره', 'slug' => 'orp-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED, 'product_id' => $product->id]);
    $order = orpOrder(User::factory()->create(), $product->id);
    $admin = orpAdmin();
    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);

    $order = orpMove($admin, $order, Order::STATUS_REFUNDED);

    expect($order->status)->toBe(Order::STATUS_REFUNDED)
        ->and($order->payment_status)->toBe(Order::PAYMENT_REFUNDED);
    $this->actingAs($admin)->get(route('admin.shop.orders.show', $order))->assertOk()->assertSee('مرجوع')->assertDontSee('پرداخت‌نشده');
});

it('takes a refunded shipped order out of the sales revenue', function () {
    $user = User::factory()->create();
    $kept = orpOrder($user, orpProduct(100000)->id);
    $refunded = orpOrder($user, orpProduct(250000)->id);
    $admin = orpAdmin();

    $refunded = orpMove($admin, $refunded, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_REFUND_REQUESTED, Order::STATUS_REFUNDED);

    expect($refunded->payment_status)->toBe(Order::PAYMENT_REFUNDED)
        ->and($kept->fresh()->payment_status)->toBe(Order::PAYMENT_PAID)
        ->and(app(ReportService::class)->getRoiReport(now()->subDay(), now())['revenue'])->toBe(100000);
});

it('turns a partial refund into a full one when the order is refunded', function () {
    $order = orpOrder(User::factory()->create(), orpProduct(90000)->id);
    $admin = orpAdmin();
    $order = orpMove($admin, $order, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_REFUND_REQUESTED);
    $order->update(['payment_status' => Order::PAYMENT_PARTIAL_REFUND]);

    expect(orpMove($admin, $order, Order::STATUS_REFUNDED)->payment_status)->toBe(Order::PAYMENT_REFUNDED);
});

it('keeps the payment paid on every other status change', function () {
    $order = orpOrder(User::factory()->create(), orpProduct(70000)->id);
    $admin = orpAdmin();

    $order = orpMove($admin, $order, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED);

    expect($order->payment_status)->toBe(Order::PAYMENT_PAID);
});

it('labels every payment status in the admin order list', function () {
    $user = User::factory()->create();
    $paid = orpOrder($user, orpProduct(50000)->id);
    $partial = orpOrder($user, orpProduct(60000)->id);
    $partial->update(['payment_status' => Order::PAYMENT_PARTIAL_REFUND]);

    $this->actingAs(orpAdmin())->get(route('admin.shop.orders.index'))->assertOk()
        ->assertSee('پرداخت‌شده')->assertSee('مرجوع جزئی');
    expect(Order::paymentStatusLabel(Order::PAYMENT_REFUNDED))->toBe('مرجوع')
        ->and(Order::paymentStatusLabel(Order::PAYMENT_UNPAID))->toBe('پرداخت‌نشده')
        ->and(Order::paymentStatusLabel(null))->toBe('پرداخت‌نشده');
});
