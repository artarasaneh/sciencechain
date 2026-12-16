<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\OrderNote;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\ManualPaymentService;
use Modules\Shop\Services\OrderService;
use Modules\Shop\Services\OrderStateMachine;
use Spatie\Permission\Models\Role;

/**
 * تأیید دستی پرداخت ⇒ پرداخت‌شده + «در حال پردازش» — ۲۰۲۶-۱۲-۰۸، اول در fork بای‌سل.
 *
 * تحویل (دانلود/دسترسی) فقط با `payment_status = paid` باز می‌شود و تغییر وضعیت سفارش هرگز به
 * آن دست نمی‌زد. سه نتیجه‌ی واقعی:
 *  - «در انتظار ⇒ در حال پردازش» در پنل، سفارش را پرداخت‌نشده نگه می‌داشت؛
 *  - رسیدن به «تکمیل» از مسیر ارسال/تحویل هم همین‌طور ⇒ مشتری ایمیل «تکمیل شد»
 *    می‌گرفت و چیزی تحویل نمی‌گرفت؛
 *  - سفارش منتقل‌شده‌ای که پولش بعد از انتقال برسد هیچ راهی برای
 *    پرداخت‌شده‌شدن نداشت.
 */
function mcShopOn(): void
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

function mcAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/**
 * سفارش یک محصول دانلودی. بدون `$gateway` پرداختی ندارد — مثل
 * سفارش منتقل‌شده از سایت قبلی.
 *
 * @return array{0: Order, 1: null, 2: User}
 */
function mcOrder(string $status = Order::STATUS_PENDING, ?string $gateway = null, string $paymentStatus = Payment::STATUS_PENDING, array $gatewayData = []): array
{
    $slug = 'mc-' . uniqid();

    $customer = User::factory()->create();
    $product  = Product::create([
        'title' => 'الگو', 'slug' => $slug, 'price' => 50000,
        'status' => 'published', 'published_at' => now(), 'is_downloadable' => true,
    ]);
    $file = null;   // هسته مسیر دانلود فایل ندارد؛ ملاک تحویل همان payment_status = paid است

    $order = new Order();
    $order->forceFill([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => $customer->id, 'locale' => 'fa',
        'status' => $status, 'payment_status' => Order::PAYMENT_UNPAID,
        'subtotal' => 50000, 'total' => 50000,
    ])->save();

    OrderItem::create([
        'order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1,
        'unit_price' => 50000, 'subtotal' => 50000, 'total' => 50000,
        'product_snapshot' => ['title' => 'الگو'],
    ]);

    if ($gateway !== null) {
        Payment::create([
            'order_id' => $order->id, 'user_id' => $customer->id, 'gateway' => $gateway,
            'amount' => 50000, 'currency' => 'IRR', 'status' => $paymentStatus,
            'payment_ref' => 'PAY-' . strtoupper(uniqid()), 'gateway_data' => $gatewayData,
        ]);
    }

    return [$order, $file, $customer];
}

beforeEach(function () {
    $this->withoutVite();
    mcShopOn();
});

it('confirms the payment when an admin moves an unpaid order to processing', function () {
    [$order] = mcOrder();

    $this->actingAs(mcAdmin())
        ->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_PROCESSING, 'comment' => 'فیش رسید'])
        ->assertRedirect(route('admin.shop.orders.show', $order))
        ->assertSessionHas('success');

    $order = $order->fresh();
    expect($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and($order->isPaid())->toBeTrue();
});

it('records which admin confirmed the payment and when', function () {
    [$order] = mcOrder();
    $admin = mcAdmin();

    $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_PROCESSING]);

    $payment = Payment::where('order_id', $order->id)->sole();
    expect($payment->gateway)->toBe(ManualPaymentService::GATEWAY)
        ->and($payment->status)->toBe(Payment::STATUS_COMPLETED)
        ->and((int) $payment->amount)->toBe(50000)
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->gateway_data['manual_confirmation']['by'])->toBe($admin->id)
        ->and($payment->gateway_data['manual_confirmation']['at'])->not->toBeEmpty();

    $note = OrderNote::where('order_id', $order->id)->sole();
    expect((int) $note->user_id)->toBe($admin->id)->and($note->is_private)->toBeTrue();

    $history = $order->statusHistory()->get()->last();
    expect($history->to_status)->toBe(Order::STATUS_PROCESSING)
        ->and((int) $history->changed_by)->toBe($admin->id);
});

it('confirms a card-to-card order whose receipt still waits for review, like an approval', function () {
    [$order] = mcOrder(Order::STATUS_PENDING, 'offline', Payment::STATUS_AWAITING_REVIEW, [
        'receipt_path' => 'payment-receipts/x.png', 'receipt_disk' => 'local', 'order_cart_id' => 9,
    ]);
    Event::fake([PaymentSucceeded::class]);

    $this->actingAs(mcAdmin())->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_PROCESSING]);

    $payment = Payment::where('order_id', $order->id)->sole();
    expect($payment->status)->toBe(Payment::STATUS_COMPLETED)
        ->and($payment->gateway)->toBe('offline')
        ->and($payment->transaction_id)->toBe("MANUAL-{$payment->payment_ref}")
        ->and($payment->gateway_data['review']['decision'])->toBe('approved')
        ->and($payment->gateway_data['manual_confirmation']['previous_status'])->toBe(Payment::STATUS_AWAITING_REVIEW)
        ->and($payment->gateway_data['receipt_path'])->toBe('payment-receipts/x.png')
        ->and($order->fresh()->status)->toBe(Order::STATUS_PROCESSING)
        ->and($order->fresh()->isPaid())->toBeTrue();
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

it('takes the cart off the payment so stock of the next cart is not touched', function () {
    [$order] = mcOrder(Order::STATUS_PENDING, 'offline', Payment::STATUS_PENDING, ['cart_id' => 77]);

    app(ManualPaymentService::class)->confirm($order, null);

    $data = Payment::where('order_id', $order->id)->sole()->gateway_data;
    expect($data)->not->toHaveKey('cart_id')->and($data['order_cart_id'])->toBe(77);
});

it('keeps a physical order on the shipping path after a manual confirmation', function () {
    [$order] = mcOrder();
    $admin = mcAdmin();

    $this->actingAs($admin)->get(route('admin.shop.orders.show', $order))
        ->assertOk()
        ->assertSee(route('admin.shop.orders.confirm-payment', $order), false)
        ->assertSee('تأیید پرداخت');

    $this->actingAs($admin)->post(route('admin.shop.orders.confirm-payment', $order))
        ->assertRedirect(route('admin.shop.orders.show', $order))
        ->assertSessionHas('success');

    $order = $order->fresh();
    expect($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and($order->isPaid())->toBeTrue()
        ->and(app(OrderStateMachine::class)->allowedFor($order))->not->toContain(Order::STATUS_COMPLETED);

    // بعد از تأیید دکمه دیگر نیست و کسی که آن را زده دیده می‌شود
    $this->actingAs($admin)->get(route('admin.shop.orders.show', $order))
        ->assertDontSee(route('admin.shop.orders.confirm-payment', $order), false)
        ->assertSee($admin->name);
});

it('marks a migrated order that is already completed but unpaid as paid, leaving its status', function () {
    [$order] = mcOrder(Order::STATUS_COMPLETED);

    $this->actingAs(mcAdmin())->post(route('admin.shop.orders.confirm-payment', $order))->assertSessionHas('success');

    expect($order->fresh()->isPaid())->toBeTrue()->and($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);
});

it('confirms a payment only once', function () {
    [$order] = mcOrder();
    $admin = mcAdmin();
    Event::fake([PaymentSucceeded::class]);

    $this->actingAs($admin)->post(route('admin.shop.orders.confirm-payment', $order))->assertSessionHas('success');
    $this->actingAs($admin)->post(route('admin.shop.orders.confirm-payment', $order))->assertSessionHas('error');

    expect(Payment::where('order_id', $order->id)->count())->toBe(1);
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

it('refuses to mark a cancelled order as paid', function () {
    [$order] = mcOrder(Order::STATUS_CANCELLED);

    $this->actingAs(mcAdmin())->post(route('admin.shop.orders.confirm-payment', $order))->assertSessionHas('error');

    expect($order->fresh()->isPaid())->toBeFalse();
});

it('keeps manual confirmation away from customers', function () {
    [$order, , $customer] = mcOrder();

    $this->actingAs($customer)->post(route('admin.shop.orders.confirm-payment', $order))->assertRedirect(route('login'));
    $this->actingAs($customer)->patch(route('admin.shop.orders.update', $order), ['status' => Order::STATUS_PROCESSING])
        ->assertRedirect(route('login'));

    expect($order->fresh()->isPaid())->toBeFalse()->and($order->fresh()->status)->toBe(Order::STATUS_PENDING);
});

it('never completes an unpaid order through changeStatus', function () {
    [$order] = mcOrder(Order::STATUS_DELIVERED);

    expect(fn () => app(OrderService::class)->changeStatus($order, Order::STATUS_COMPLETED))
        ->toThrow(RuntimeException::class);
    expect($order->fresh()->status)->toBe(Order::STATUS_DELIVERED);
});

it('does not complete unpaid orders in a bulk complete', function () {
    [$unpaid] = mcOrder(Order::STATUS_DELIVERED);
    [$paid]   = mcOrder(Order::STATUS_DELIVERED);
    $paid->forceFill(['payment_status' => Order::PAYMENT_PAID])->save();

    $this->actingAs(mcAdmin())
        ->post(route('admin.shop.orders.bulk'), ['ids' => [$unpaid->id, $paid->id], 'action' => 'complete'])
        ->assertSessionHas('success', fn ($m) => str_contains($m, '1 سفارش به‌روز شد') && str_contains($m, '1 سفارش پرداخت‌نشده'));

    expect($paid->fresh()->status)->toBe(Order::STATUS_COMPLETED)
        ->and($unpaid->fresh()->status)->toBe(Order::STATUS_DELIVERED)
        ->and($unpaid->fresh()->isPaid())->toBeFalse();
});

it('tells the admin on the edit form that processing confirms the payment', function () {
    [$order] = mcOrder();

    $this->actingAs(mcAdmin())->get(route('admin.shop.orders.edit', $order))
        ->assertOk()
        ->assertSee('value="processing"', false)
        ->assertDontSee('value="completed"', false)
        ->assertSee('دستی تأییدشده ثبت می‌کند');
});
