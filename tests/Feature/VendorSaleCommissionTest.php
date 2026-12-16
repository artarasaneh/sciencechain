<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\MultiVendor\Models\CommissionRule;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\MultiVendor\Services\CommissionService;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Coupon;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\Refund;
use Modules\Shop\Services\OfflinePaymentReviewService;
use Modules\Shop\Services\OrderService;

/**
 * فروش تازه ⇒ فروشنده و کمیسیون — ۲۰۲۶-۱۲-۰۸.
 *
 * تا امروز هیچ مسیر فروشی نه `vendor_id` می‌نشاند و نه کمیسیون می‌ساخت
 * (`OrderSplittingService::split()` هیچ‌جا صدا زده نمی‌شد) ⇒ فروشنده هیچ فروش یا
 * درآمد تازه‌ای نمی‌دید. پنل فروشنده: `VendorPanelOrdersTest`.
 */
function vscOn(): void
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

function vscVendor(string $name = 'فروشگاه'): Vendor
{
    return Vendor::create([
        'user_id'   => User::factory()->create()->id,
        'shop_name' => $name,
        'slug'      => 'vsc-' . uniqid(),
        'status'    => Vendor::STATUS_ACTIVE,
    ]);
}

function vscProduct(?Vendor $vendor, int $price, bool $digital = true): Product
{
    return Product::create([
        'title' => 'فایل ' . $price, 'slug' => 'vsc-p-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => $digital,
        'seller_id' => $vendor?->user_id,
    ]);
}

/**
 * پرداختی که سبدش این محصولات است — مثل بازگشت از درگاه.
 *
 * @param  array<int, Product>  $products
 */
function vscPayment(User $customer, array $products, ?Coupon $coupon = null, string $gateway = 'zarinpal'): Payment
{
    $cart = Cart::create(['user_id' => $customer->id, 'coupon_id' => $coupon?->id]);
    foreach ($products as $p) {
        $cart->items()->create(['product_id' => $p->id, 'quantity' => 1, 'price' => (int) $p->price, 'original_price' => (int) $p->price]);
    }
    $cart->load('items', 'coupon');

    return Payment::create([
        'user_id' => $customer->id, 'gateway' => $gateway,
        'amount' => max(0, $cart->subtotal() - $cart->couponDiscount()),
        'currency' => 'IRR', 'status' => Payment::STATUS_COMPLETED,
        'payment_ref' => 'PAY-' . uniqid(), 'paid_at' => now(),
        'gateway_data' => ['cart_id' => $cart->id],
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    vscOn();

    // پیش‌فرضِ هر تست: کارمزد ۰٪ و آزادسازی فوری (مثل سایتی که این‌طور تنظیم کرده)؛
    // پیش‌فرض ماژول (۱۰٪، ۱۴ روز) در تست «charges the configured rate».
    config(['multi-vendor.commission_clear_days' => 0]);
    CommissionRule::where('type', CommissionRule::TYPE_GLOBAL)->update(['rate' => 0]);
});

it('attributes a gateway sale to the vendor and records its share, cleared at once with 0% fee', function () {
    $vendor  = vscVendor();
    $product = vscProduct($vendor, 150000);

    $order = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [$product]));

    expect($order->fresh()->vendor_id)->toBe($vendor->id)
        ->and($order->items()->first()->vendor_id)->toBe($vendor->id);

    $c = VendorCommission::sole();
    expect($c->vendor_id)->toBe($vendor->id)
        ->and($c->order_item_id)->toBe($order->items()->first()->id)
        ->and($c->gross_amount)->toBe(150000)
        ->and((float) $c->commission_rate)->toBe(0.0)
        ->and($c->net_amount)->toBe(150000)
        ->and($c->status)->toBe(VendorCommission::STATUS_CLEARED)
        ->and($c->cleared_at)->not->toBeNull();

    $svc = app(CommissionService::class);
    expect($svc->getAvailableBalance($vendor))->toBe(150000)
        ->and($svc->getPendingBalance($vendor))->toBe(0);
});

it('does not record twice when the same sale is signalled again', function () {
    $vendor  = vscVendor();
    $payment = vscPayment(User::factory()->create(), [vscProduct($vendor, 90000)]);
    $order   = app(OrderService::class)->createFromPayment($payment);

    event(new PaymentSucceeded($payment->fresh()));
    $order->fresh()->update(['payment_status' => Order::PAYMENT_UNPAID]);
    $order->fresh()->update(['payment_status' => Order::PAYMENT_PAID]);

    expect(VendorCommission::count())->toBe(1);
});

it('keeps an already imported commission instead of adding a second one', function () {
    $vendor  = vscVendor();
    $product = vscProduct($vendor, 40000);
    $order   = Order::create([
        'order_number' => '10069999', 'user_id' => User::factory()->create()->id, 'vendor_id' => $vendor->id,
        'status' => 'completed', 'payment_status' => 'unpaid', 'subtotal' => 40000, 'total' => 40000,
    ]);
    $item = OrderItem::create([
        'order_id' => $order->id, 'product_id' => $product->id, 'vendor_id' => $vendor->id,
        'product_snapshot' => ['name' => 'x'], 'quantity' => 1, 'unit_price' => 40000, 'subtotal' => 40000, 'total' => 40000,
    ]);
    DB::table('vendor_commissions')->insert([
        'order_id' => $order->id, 'order_item_id' => $item->id, 'vendor_id' => $vendor->id, 'product_id' => $product->id,
        'gross_amount' => 40000, 'commission_rate' => 0, 'commission_amount' => 0, 'net_amount' => 40000,
        'status' => 'paid', 'created_at' => now(), 'updated_at' => now(),
    ]);

    // پرداخت سفارش منتقل‌شده بعداً دستی تأیید می‌شود
    $order->update(['payment_status' => Order::PAYMENT_PAID]);

    expect(VendorCommission::count())->toBe(1)
        ->and(VendorCommission::sole()->status)->toBe('paid');
});

it('opens a card-to-card order for the vendor at once but pays the vendor only on approval', function () {
    $vendor  = vscVendor();
    $payment = vscPayment(User::factory()->create(), [vscProduct($vendor, 70000)], gateway: 'offline');
    $payment->update(['status' => Payment::STATUS_AWAITING_REVIEW]);

    $review = app(OfflinePaymentReviewService::class);
    $order  = $review->openOrder($payment->fresh());

    expect($order->fresh()->vendor_id)->toBe($vendor->id)
        ->and(VendorCommission::count())->toBe(0);

    $review->approve($payment->fresh());

    expect(VendorCommission::sole()->net_amount)->toBe(70000)
        ->and(VendorCommission::sole()->status)->toBe(VendorCommission::STATUS_CLEARED);
});

it('records a sale whose order was marked paid outside Eloquent, on PaymentSucceeded (Bale, existing order)', function () {
    $vendor  = vscVendor();
    $payment = vscPayment(User::factory()->create(), [vscProduct($vendor, 30000)], gateway: 'offline');
    $order   = app(OrderService::class)->createFromPayment($payment, paid: false);
    expect(VendorCommission::count())->toBe(0);

    Order::whereKey($order->id)->update(['payment_status' => Order::PAYMENT_PAID]);   // بدون رویداد مدل
    event(new PaymentSucceeded($payment->fresh()));

    expect(VendorCommission::sole()->net_amount)->toBe(30000);
});

it('splits a mixed cart by item and pays each vendor only its own share', function () {
    $a = vscVendor('فروشگاه الف');
    $b = vscVendor('فروشگاه ب');
    $pa = vscProduct($a, 100000);
    $pb = vscProduct($b, 50000);
    $site = vscProduct(null, 20000);   // محصول خودِ سایت

    $order = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [$pa, $pb, $site]));

    expect($order->fresh()->vendor_id)->toBeNull()
        ->and(VendorCommission::where('vendor_id', $a->id)->sum('net_amount'))->toEqual(100000)
        ->and(VendorCommission::where('vendor_id', $b->id)->sum('net_amount'))->toEqual(50000)
        ->and(VendorCommission::count())->toBe(2)
        ->and(Order::ofVendor($a->id)->pluck('id')->all())->toBe([$order->id])
        ->and(Order::ofVendor($b->id)->pluck('id')->all())->toBe([$order->id])
        ->and($order->items()->whereNull('vendor_id')->value('product_id'))->toBe($site->id);
});

it('gives each vendor its share of what the customer paid when a coupon applies', function () {
    $a = vscVendor();
    $b = vscVendor();
    $coupon = Coupon::create(['code' => 'OFF30', 'title' => '۳۰ هزار', 'type' => 'fixed', 'value' => 30000, 'is_active' => true]);

    $order = app(OrderService::class)->createFromPayment(
        vscPayment(User::factory()->create(), [vscProduct($a, 100000), vscProduct($b, 50000)], $coupon)
    );

    expect((int) $order->total)->toBe(120000)
        ->and((int) VendorCommission::where('vendor_id', $a->id)->value('gross_amount'))->toBe(80000)
        ->and((int) VendorCommission::where('vendor_id', $b->id)->value('gross_amount'))->toBe(40000)
        ->and((int) VendorCommission::sum('net_amount'))->toBe(120000);
});

it('shows a free download as a vendor order but creates no zero commission', function () {
    $vendor = vscVendor();
    $order  = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [vscProduct($vendor, 0)], gateway: 'free'));

    expect($order->fresh()->vendor_id)->toBe($vendor->id)
        ->and(VendorCommission::count())->toBe(0)
        ->and(Order::ofVendor($vendor->id)->count())->toBe(1);
});

it('reverses an unpaid-out commission when the payment is refunded or the order cancelled', function () {
    $vendor  = vscVendor();
    $payment = vscPayment(User::factory()->create(), [vscProduct($vendor, 60000)]);
    $order   = app(OrderService::class)->createFromPayment($payment);

    $refund = Refund::create(['payment_id' => $payment->id, 'order_id' => $order->id, 'amount' => 60000, 'status' => Refund::STATUS_COMPLETED]);
    event(new PaymentRefunded($payment->fresh(), $refund));

    expect(VendorCommission::sole()->status)->toBe(VendorCommission::STATUS_REFUNDED)
        ->and(app(CommissionService::class)->getAvailableBalance($vendor))->toBe(0);

    $other = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [vscProduct($vendor, 10000)]));
    app(OrderService::class)->cancel($other->fresh(), 'test');

    expect(VendorCommission::where('order_id', $other->id)->value('status'))->toBe(VendorCommission::STATUS_REFUNDED);
});

it('charges the configured rate and holds the share when a hold period is set', function () {
    config(['multi-vendor.commission_clear_days' => 14]);
    CommissionRule::where('type', CommissionRule::TYPE_GLOBAL)->update(['rate' => 10]);

    $vendor  = vscVendor();
    $order   = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [vscProduct($vendor, 200000)]));
    $c       = VendorCommission::sole();

    expect($c->status)->toBe(VendorCommission::STATUS_PENDING)
        ->and($c->commission_amount)->toBe(20000)
        ->and($c->net_amount)->toBe(180000);

    // سفارش دانلودی هرگز «تحویل» نمی‌شود؛ قبلاً همین برای همیشه pending می‌ماند
    $svc = app(CommissionService::class);
    expect($svc->clearDueCommissions())->toBe(0);

    $this->travel(15)->days();
    expect($svc->clearDueCommissions())->toBe(1)
        ->and($c->fresh()->status)->toBe(VendorCommission::STATUS_CLEARED)
        ->and($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);
});

it('clears a physical sale only after delivery or completion', function () {
    config(['multi-vendor.commission_clear_days' => 14]);

    $vendor = vscVendor();
    $order  = app(OrderService::class)->createFromPayment(vscPayment(User::factory()->create(), [vscProduct($vendor, 50000, digital: false)]));
    $svc    = app(CommissionService::class);

    $this->travel(30)->days();
    expect($svc->clearDueCommissions())->toBe(0);   // هنوز تحویل نشده

    $order->fresh()->update(['status' => Order::STATUS_COMPLETED, 'completed_at' => now()]);
    $this->travel(15)->days();

    expect($svc->clearDueCommissions())->toBe(1);
});
