<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

/**
 * آزادسازی کمیسیون فروشنده برای سفارش «تکمیل شده» — ۲۰۲۶-۱۲-۰۸.
 *
 * `CommissionService::clearDueCommissions()` فقط سفارش «تحویل داده شده» را می‌دید؛ کمیسیونِ سفارشی که «تکمیل شده» شده بود
 * (بعد از تحویل یا مستقیم، مثل سفارش تماماً دوره) برای همیشه «در انتظار» می‌ماند.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'multi-vendor' => 'modules/MultiVendor'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if (! Schema::hasTable('vendors')) {
        $this->artisan('migrate', ['--path' => 'modules/MultiVendor/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\MultiVendor\Providers\MultiVendorServiceProvider::class, true);
    app(Kernel::class)->setArtisan(null);   // فرمان‌های ماژول در Artisan تازه
    config(['multi-vendor.commission_clear_days' => 14]);
});

/** سفارش یک فروشنده با یک قلم و کمیسیونِ «در انتظار»؛ روزها = چند روز پیش. */
function ccmCommission(string $status, ?int $deliveredDaysAgo = null, ?int $completedDaysAgo = null): VendorCommission
{
    $vendor = Vendor::create([
        'user_id' => User::factory()->create()->id, 'shop_name' => 'فروشگاه', 'slug' => 'ccm-' . uniqid(), 'status' => 'active',
    ]);
    $order = Order::create([
        'order_number' => 'ORD-' . strtoupper(uniqid()), 'user_id' => User::factory()->create()->id, 'vendor_id' => $vendor->id,
        'status' => $status, 'payment_status' => Order::PAYMENT_PAID, 'subtotal' => 100000, 'total' => 100000,
        'delivered_at' => $deliveredDaysAgo === null ? null : now()->subDays($deliveredDaysAgo),
        'completed_at' => $completedDaysAgo === null ? null : now()->subDays($completedDaysAgo),
    ]);
    $item = OrderItem::create([
        'order_id' => $order->id, 'vendor_id' => $vendor->id, 'product_snapshot' => ['title' => 'کالا'],
        'quantity' => 1, 'unit_price' => 100000, 'subtotal' => 100000, 'total' => 100000,
    ]);

    return VendorCommission::create([
        'order_id' => $order->id, 'order_item_id' => $item->id, 'vendor_id' => $vendor->id,
        'gross_amount' => 100000, 'commission_rate' => 10, 'commission_amount' => 10000, 'net_amount' => 90000,
        'status' => VendorCommission::STATUS_PENDING,
    ]);
}

it('clears the commission of an order completed straight away once the holding period passes', function () {
    $due = ccmCommission(Order::STATUS_COMPLETED, completedDaysAgo: 20);
    $early = ccmCommission(Order::STATUS_COMPLETED, completedDaysAgo: 3);

    $this->artisan('vendor:clear-commissions')->assertSuccessful();

    expect($due->fresh()->status)->toBe(VendorCommission::STATUS_CLEARED)
        ->and($due->fresh()->cleared_at)->not->toBeNull()
        ->and($early->fresh()->status)->toBe(VendorCommission::STATUS_PENDING);
});

it('counts the holding period of a delivered-then-completed order from delivery', function () {
    $due = ccmCommission(Order::STATUS_COMPLETED, deliveredDaysAgo: 15, completedDaysAgo: 2);
    $early = ccmCommission(Order::STATUS_COMPLETED, deliveredDaysAgo: 5, completedDaysAgo: 1);

    $this->artisan('vendor:clear-commissions')->assertSuccessful();

    expect($due->fresh()->status)->toBe(VendorCommission::STATUS_CLEARED)
        ->and($early->fresh()->status)->toBe(VendorCommission::STATUS_PENDING);
});

it('still clears delivered orders and holds the rest', function () {
    $delivered = ccmCommission(Order::STATUS_DELIVERED, deliveredDaysAgo: 20);
    $recent = ccmCommission(Order::STATUS_DELIVERED, deliveredDaysAgo: 3);
    $disputed = ccmCommission(Order::STATUS_REFUND_REQUESTED, deliveredDaysAgo: 30);
    $refunded = ccmCommission(Order::STATUS_REFUNDED, deliveredDaysAgo: 30, completedDaysAgo: 25);
    $undated = ccmCommission(Order::STATUS_COMPLETED);

    $this->artisan('vendor:clear-commissions')->assertSuccessful();

    expect($delivered->fresh()->status)->toBe(VendorCommission::STATUS_CLEARED);
    foreach ([$recent, $disputed, $refunded, $undated] as $held) {
        expect($held->fresh()->status)->toBe(VendorCommission::STATUS_PENDING);
    }
});
