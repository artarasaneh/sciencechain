<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderStatusHistory;
use Modules\Shop\Services\OrderService;
use Spatie\Permission\Models\Role;

/**
 * تیک «ارسال ایمیل اطلاع‌رسانی به مشتری» در فرم تغییر وضعیت سفارش — ۲۰۲۶-۱۲-۰۸.
 *
 * دو ایراد روی هم بود: چک‌باکسِ تیک‌نخورده چیزی نمی‌فرستد و کنترلر نبودنش را «بله» می‌خواند،
 * و شنونده‌ی ایمیل این انتخاب را اصلاً نمی‌دید (فقط در تاریخچه‌ی وضعیت ذخیره می‌شد) ⇒ مشتری
 * همیشه ایمیل می‌گرفت.
 */
function oncShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    // بدون `register(..., true)`: ثبت دوباره‌ی provider شنونده‌ها را دوتایی می‌کند و هر ایمیل دوبار شمرده می‌شود
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

/** سفارش پرداخت‌شده‌ی یک کاربر دارای ایمیل. */
function oncOrder(string $status = Order::STATUS_PROCESSING): Order
{
    return Order::create([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => $status, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 1000, 'total' => 1000,
    ]);
}

function oncAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/** تعداد ایمیل‌هایی که واقعاً از transport ‏`array` رد شدند. */
function oncSent(): int
{
    return count(Mail::mailer()->getSymfonyTransport()->messages());
}

beforeEach(function () {
    config(['mail.default' => 'array']);
    oncShopOn();
});

it('sends no email when the admin unticks notify (the form sends only the hidden 0)', function () {
    $order = oncOrder();

    $this->actingAs(oncAdmin())
        ->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_CANCELLED, 'notify_customer' => '0'])
        ->assertRedirect(route('admin.shop.orders.show', $order));

    $history = OrderStatusHistory::where('order_id', $order->id)->latest('id')->first();
    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and(oncSent())->toBe(0)
        ->and((bool) $history->is_customer_notified)->toBeFalse();
});

it('skips the shipped email too when notify is unticked', function () {
    $order = oncOrder();

    $this->actingAs(oncAdmin())
        ->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_SHIPPED, 'notify_customer' => '0'])
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPED)
        ->and(oncSent())->toBe(0);
});

it('still emails the customer when notify stays ticked', function () {
    $order = oncOrder();

    $this->actingAs(oncAdmin())
        ->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_CANCELLED, 'notify_customer' => '1'])
        ->assertRedirect();

    expect(oncSent())->toBe(1);
});

it('keeps emailing by default for code that does not pass the flag', function () {
    $order = oncOrder();

    app(OrderService::class)->changeStatus($order, Order::STATUS_CANCELLED, 'لغو');

    expect(oncSent())->toBe(1);
});

it('renders the hidden 0 before the checkbox in the status form', function () {
    $order = oncOrder();

    $html = $this->actingAs(oncAdmin())->get(route('admin.shop.orders.edit', $order))->assertOk()->getContent();

    $hidden = strpos($html, '<input type="hidden" name="notify_customer" value="0">');
    $box = strpos($html, 'type="checkbox" name="notify_customer"');
    expect($hidden)->not->toBeFalse()
        ->and($box)->not->toBeFalse()
        ->and($hidden)->toBeLessThan($box);
});
