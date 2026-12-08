<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderStatusHistory;
use Spatie\Permission\Models\Role;

/**
 * کد رهگیری در فرم تغییر وضعیت سفارش پنل — ۲۰۲۶-۱۲-۰۸.
 *
 * فرم کد فعلی را از پیش پر می‌کند و کنترلر هر کد غیرخالی را به `addTracking()` می‌سپرد: وضعیت انتخاب‌شده، یادداشت و تیک
 * اطلاع‌رسانی نادیده می‌ماند، پس سفارشی که کد داشت دیگر از «ارسال شده» جلو نمی‌رفت.
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

function otfOrder(string $status, array $extra = []): Order
{
    return Order::create(array_merge([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => $status, 'payment_status' => Order::PAYMENT_PAID, 'subtotal' => 1000, 'total' => 1000,
    ], $extra));
}

function otfAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

function otfSent(): int
{
    return count(Mail::mailer()->getSymfonyTransport()->messages());
}

it('moves a shipped order on even though the form resends its tracking code', function () {
    $order = otfOrder(Order::STATUS_SHIPPED, ['tracking_code' => 'TRK-100', 'carrier' => 'پست']);
    $admin = otfAdmin();

    $this->actingAs($admin)->get(route('admin.shop.orders.edit', $order))->assertOk()->assertSee('value="TRK-100"', false);
    $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_DELIVERED, 'tracking_code' => 'TRK-100', 'carrier' => 'پست', 'notify_customer' => '0',
    ])->assertRedirect(route('admin.shop.orders.show', $order))->assertSessionHas('success');

    expect($order->fresh()->status)->toBe(Order::STATUS_DELIVERED)
        ->and($order->fresh()->tracking_code)->toBe('TRK-100');
});

it('keeps the comment and the unticked notify of a shipment with a tracking code', function () {
    $order = otfOrder(Order::STATUS_PROCESSING);

    $this->actingAs(otfAdmin())->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_SHIPPED, 'tracking_code' => 'TRK-200', 'carrier' => 'تیپاکس',
        'comment' => 'بسته‌بندی دوتایی', 'notify_customer' => '0',
    ])->assertRedirect(route('admin.shop.orders.show', $order));

    $history = OrderStatusHistory::where('order_id', $order->id)->latest('id')->firstOrFail();
    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPED)
        ->and($order->fresh()->tracking_code)->toBe('TRK-200')
        ->and($order->fresh()->carrier)->toBe('تیپاکس')
        ->and($history->comment)->toBe('بسته‌بندی دوتایی')
        ->and((bool) $history->is_customer_notified)->toBeFalse()
        ->and(otfSent())->toBe(0);
});

it('follows the chosen status instead of shipping whenever a code is typed', function () {
    $order = otfOrder(Order::STATUS_PROCESSING);

    $this->actingAs(otfAdmin())->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_CANCELLED, 'tracking_code' => 'TRK-300', 'notify_customer' => '0',
    ])->assertRedirect(route('admin.shop.orders.show', $order));

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED);
});

it('saves only the tracking code with the no status change option', function () {
    $order = otfOrder(Order::STATUS_SHIPPED, ['tracking_code' => 'TRK-WRONG', 'carrier' => 'پست']);
    $admin = otfAdmin();

    $this->actingAs($admin)->get(route('admin.shop.orders.edit', $order))->assertOk()->assertSee('<option value="">بدون تغییر وضعیت', false);
    $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), [
        'status' => '', 'tracking_code' => 'TRK-RIGHT', 'carrier' => 'پست', 'notify_customer' => '1',
    ])->assertRedirect(route('admin.shop.orders.show', $order))->assertSessionHas('success', 'کد رهگیری ذخیره شد.');

    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPED)
        ->and($order->fresh()->tracking_code)->toBe('TRK-RIGHT')
        ->and(OrderStatusHistory::where('order_id', $order->id)->count())->toBe(0)
        ->and(otfSent())->toBe(0);
});

it('refuses a transition the order does not allow without touching the tracking code', function () {
    $order = otfOrder(Order::STATUS_SHIPPED, ['tracking_code' => 'TRK-1']);

    $this->actingAs(otfAdmin())->from(route('admin.shop.orders.edit', $order))->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_PROCESSING, 'tracking_code' => 'TRK-2', 'notify_customer' => '0',
    ])->assertRedirect(route('admin.shop.orders.edit', $order))->assertSessionHas('error');

    expect($order->fresh()->status)->toBe(Order::STATUS_SHIPPED)
        ->and($order->fresh()->tracking_code)->toBe('TRK-1');
});
