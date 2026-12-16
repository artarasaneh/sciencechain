<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\OrderService;

/**
 * پنل فروشنده سفارش تازه را می‌بیند — ۲۰۲۶-۱۲-۰۸.
 *
 * فهرست سفارش و داشبورد (و `VendorOrderList` وقتی Livewire نصب است) فقط `is_sub_order = true` را نشان می‌دادند، ولی هیچ مسیری زیرسفارش
 * نمی‌سازد ⇒ پنل همیشه خالی بود. حالا `Order::ofVendor()`: سر سفارش یا اقلام. موتور فروش: `VendorSaleCommissionTest`.
 */
function vpoOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'multi-vendor' => 'modules/MultiVendor'] as $slug => $path) {
        Module::updateOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]
        );
    }
    if (! Schema::hasTable('orders')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if (! Schema::hasTable('vendors')) {
        test()->artisan('migrate', ['--path' => 'modules/MultiVendor/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\MultiVendor\Providers\MultiVendorServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

function vpoVendor(string $name): Vendor
{
    return Vendor::create([
        'user_id'   => User::factory()->create()->id,
        'shop_name' => $name,
        'slug'      => 'vpo-' . uniqid(),
        'status'    => Vendor::STATUS_ACTIVE,
    ]);
}

/** سفارش پرداخت‌شده از درگاه با این محصولات (قیمت ⇒ فروشنده؛ null = محصول خود سایت) */
function vpoSale(array $prices, ?User $customer = null): Order
{
    $customer ??= User::factory()->create();
    $cart = Cart::create(['user_id' => $customer->id]);
    foreach ($prices as $price => $vendor) {
        $product = Product::create([
            'title' => 'فایل ' . $price, 'slug' => 'vpo-p-' . uniqid(), 'price' => $price,
            'status' => 'published', 'manage_stock' => false, 'is_downloadable' => true,
            'seller_id' => $vendor?->user_id,
        ]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'price' => $price, 'original_price' => $price]);
    }
    $cart->load('items');

    return app(OrderService::class)->createFromPayment(Payment::create([
        'user_id' => $customer->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(),
        'currency' => 'IRR', 'status' => Payment::STATUS_COMPLETED,
        'payment_ref' => 'PAY-' . uniqid(), 'paid_at' => now(),
        'gateway_data' => ['cart_id' => $cart->id],
    ]));
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    vpoOn();
});

it('lists a new sale in the vendor order list and on the dashboard', function () {
    $vendor = vpoVendor('فروشگاه');
    $order  = vpoSale([150000 => $vendor]);

    $this->actingAs($vendor->user)->get(route('vendor.orders.index'))
        ->assertOk()->assertSee($order->order_number)->assertSee('150,000');
    $this->actingAs($vendor->user)->get(route('vendor.dashboard'))
        ->assertOk()->assertSee($order->order_number);
    $this->actingAs($vendor->user)->get(route('vendor.orders.show', $order))
        ->assertOk()->assertSee('جمع کل')->assertSee('تغییر وضعیت');
});

it('shows a mixed-cart order to each vendor with only its own items and share', function () {
    $a = vpoVendor('فروشگاه الف');
    $b = vpoVendor('فروشگاه ب');
    $order = vpoSale([100000 => $a, 50000 => $b, 20000 => null]);

    $this->actingAs($a->user)->get(route('vendor.orders.index'))
        ->assertOk()->assertSee($order->order_number)->assertSee('100,000')->assertDontSee('170,000');
    $this->actingAs($b->user)->get(route('vendor.dashboard'))
        ->assertOk()->assertSee($order->order_number)->assertSee('50,000')->assertDontSee('170,000');

    $this->actingAs($a->user)->get(route('vendor.orders.show', $order))
        ->assertOk()->assertSee('فایل 100000')->assertDontSee('فایل 50000')->assertDontSee('فایل 20000')
        ->assertSee('جمع اقلام شما')->assertDontSee('تغییر وضعیت');

    // وضعیت سفارش مشترک را یک فروشنده عوض نمی‌کند
    $this->actingAs($a->user)->patch(route('vendor.orders.update-status', $order), ['status' => 'shipped'])
        ->assertForbidden();

    // فروشنده‌ی سوم هیچ‌چیز نمی‌بیند
    $c = vpoVendor('فروشگاه ج');
    $this->actingAs($c->user)->get(route('vendor.orders.show', $order))->assertForbidden();
});
