<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Mail\OrderPlacedMail;
use Modules\Shop\Mail\PaymentSuccessfulMail;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Payment;
use Spatie\Permission\Models\Role;

/**
 * برچسب واحد کنار مبلغ‌ها از `Currency::label()` می‌آید — ۲۰۲۶-۱۲-۰۷.
 *
 * مبلغ‌های فروشگاه تومان‌اند (`shop.currency` پیش‌فرض IRT)، ولی ایمیل سفارش و پرداخت، فاکتور PDF
 * (که مشتری هم دانلودش می‌کند) و صفحه‌های سفارش پنل کنارشان «ریال» می‌نوشتند ⇒ دوره‌ی ۵۰۰ هزار
 * تومانی «۵۰۰٬۰۰۰ ریال» دیده می‌شد.
 */
function sclShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

/** سفارش پرداخت‌شده‌ی ۱۲۳٬۴۵۰ با یک قلم و پرداخت تکمیل‌شده. */
function sclOrder(): Order
{
    $order = Order::create([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => Order::STATUS_PROCESSING, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 123450, 'total' => 123450,
    ]);
    OrderItem::create([
        'order_id' => $order->id, 'product_snapshot' => ['title' => 'دوره‌ی آزمایشی'], 'quantity' => 1,
        'unit_price' => 123450, 'subtotal' => 123450, 'total' => 123450,
    ]);
    Payment::create([
        'order_id' => $order->id, 'user_id' => $order->user_id, 'gateway' => 'bale',
        'amount' => 123450, 'currency' => 'IRT', 'status' => Payment::STATUS_COMPLETED,
        'payment_ref' => 'PR-' . uniqid(),
    ]);

    return $order->fresh(['items', 'user', 'payment']);
}

beforeEach(function () {
    sclShopOn();
});

it('labels the order and payment mails with the shop unit', function (string $code, string $unit, string $wrong) {
    config(['shop.currency' => $code]);
    $order = sclOrder();

    foreach ([(new OrderPlacedMail($order))->render(), (new PaymentSuccessfulMail($order->payment))->render()] as $html) {
        expect($html)->toContain("123,450 {$unit}")->not->toContain("123,450 {$wrong}");
    }
})->with([
    'toman shop' => ['IRT', 'تومان', 'ریال'],
    'rial shop' => ['IRR', 'ریال', 'تومان'],
]);

it('labels the invoice with the shop unit', function () {
    config(['shop.currency' => 'IRT']);
    $order = sclOrder();

    $html = view('shop::pdf.invoice', [
        'order' => $order, 'shopName' => 'ArtaCMS', 'shopAddress' => '', 'shopPhone' => '', 'shopLogo' => '',
    ])->render();

    expect($html)->toContain('قیمت واحد (تومان)')->toContain('جمع (تومان)')->toContain('123,450 تومان')
        ->not->toContain('ریال');
});

it('labels the admin order pages with the shop unit', function () {
    config(['shop.currency' => 'IRT']);
    $order = sclOrder();
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    foreach ([route('admin.shop.orders.index'), route('admin.shop.orders.show', $order)] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
        expect($html)->toContain('123,450 تومان')->not->toContain('123,450 ریال');
    }
});
