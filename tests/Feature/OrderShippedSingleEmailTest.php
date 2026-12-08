<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Order;
use Modules\Shop\Services\OrderService;
use Spatie\Permission\Models\Role;

/**
 * یک ایمیل برای «ارسال شده» — ۲۰۲۶-۱۲-۰۸.
 *
 * `OrderService::changeStatus()` برای «ارسال شده» هم `OrderStatusChanged` شلیک می‌کند هم `OrderShipped`، و هر دو ایمیل
 * می‌فرستادند: مشتری برای یک ارسال دو ایمیل می‌گرفت («ارسال شد» با کد رهگیری، و «تغییر وضعیت» با یادداشت مدیر).
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    // بی `register(..., true)`: ثبت دوباره‌ی provider شنونده‌ها را دوتایی می‌کند
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

function oseOrder(string $status = Order::STATUS_PROCESSING): Order
{
    return Order::create([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => $status, 'payment_status' => Order::PAYMENT_PAID, 'subtotal' => 1000, 'total' => 1000,
    ]);
}

/** ایمیل‌هایی که واقعاً از transport ‏`array` رد شدند: [عنوان => بدنه‌ی HTML]. */
function oseSent(): array
{
    return collect(Mail::mailer()->getSymfonyTransport()->messages())
        ->mapWithKeys(fn ($sent) => [$sent->getOriginalMessage()->getSubject() => (string) $sent->getOriginalMessage()->getHtmlBody()])
        ->all();
}

it('sends one shipped email with the tracking code and the admin comment', function () {
    $order = oseOrder();
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_SHIPPED, 'tracking_code' => 'TRK-777', 'carrier' => 'تیپاکس',
        'comment' => 'دو بسته جدا می‌رسد', 'notify_customer' => '1',
    ])->assertRedirect(route('admin.shop.orders.show', $order));

    $sent = oseSent();
    expect($sent)->toHaveCount(1)
        ->and(array_key_first($sent))->toBe('سفارش ' . $order->order_number . ' ارسال شد')
        ->and($sent[array_key_first($sent)])->toContain('TRK-777')->toContain('تیپاکس')->toContain('دو بسته جدا می‌رسد');
});

it('sends one shipped email from code that changes the status directly', function () {
    $order = oseOrder();

    app(OrderService::class)->changeStatus($order, Order::STATUS_SHIPPED);

    expect(oseSent())->toHaveCount(1)
        ->and(array_key_first(oseSent()))->toBe('سفارش ' . $order->order_number . ' ارسال شد');
});

it('still sends the status email with its comment for every other status', function () {
    $order = oseOrder(Order::STATUS_SHIPPED);

    app(OrderService::class)->changeStatus($order, Order::STATUS_DELIVERED, 'تحویل نگهبان شد');

    $sent = oseSent();
    expect($sent)->toHaveCount(1)
        ->and(array_key_first($sent))->toContain('تحویل داده شده')
        ->and($sent[array_key_first($sent)])->toContain('تحویل نگهبان شد');
});
