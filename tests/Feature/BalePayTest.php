<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\BalePay\Gateways\BaleGateway;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\PaymentService;

/**
 * پرداخت با کیف پول بله — ماژول `bale-pay`، ۲۰۲۶-۱۱-۳۰.
 *
 * پورت‌شده از پروژه‌ی سایت‌ساز و وفق‌داده‌شده با سفارش ماژول فروشگاه.
 *
 * نکته‌ی ساختاری: برخلاف درگاه‌های معمول، مشتری به سایت **برنمی‌گردد**؛ تأیید
 * از وب‌هوک بله می‌آید. پس این تست‌ها بیشتر روی وب‌هوک تمرکز دارند تا redirect.
 */
function bpModuleOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'bale-pay' => 'modules/BalePay'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\BalePay\Providers\BalePayServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    config(['bale-pay.bot_username' => 'buysellbot', 'bale-pay.bot_token' => 'T', 'bale-pay.webhook_secret' => 'sec-123']);
}

/** یک سفارش پرداخت‌نشده با پرداخت در انتظارِ بله. */
function bpPending(int $amount = 50000): array
{
    $user  = User::factory()->create();
    $order = new Order();
    $order->forceFill([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => $user->id,
        'status' => 'pending', 'payment_status' => Order::PAYMENT_UNPAID,
        'subtotal' => $amount, 'total' => $amount,
    ])->save();

    $payment = Payment::create([
        'order_id' => $order->id, 'user_id' => $user->id, 'gateway' => 'bale',
        'amount' => $amount, 'currency' => 'IRT', 'status' => Payment::STATUS_PENDING,
        'payment_ref' => 'PR-' . uniqid(),
    ]);

    return [$user, $order, $payment];
}

beforeEach(function () {
    bpModuleOn();
    Cache::flush();
});

it('registers itself with the shop without the core knowing it', function () {
    expect(app(PaymentService::class)->resolveGateway('bale'))
        ->toBeInstanceOf(BaleGateway::class);
});

it('sends the buyer to its own page, not an external gateway', function () {
    [, , $payment] = bpPending();

    $response = app(BaleGateway::class)->initiate($payment);

    expect($response->success)->toBeTrue()
        ->and($response->redirectUrl)->toContain('/payment/bale/' . $payment->payment_ref)
        ->and($payment->fresh()->transaction_id)->toStartWith('B');
});

it('refuses to start when the bot is not configured', function () {
    config(['bale-pay.bot_username' => '']);
    [, , $payment] = bpPending();

    expect(app(BaleGateway::class)->initiate($payment)->success)->toBeFalse();
});

it('converts toman to rial for Bale', function () {
    [, , $payment] = bpPending(50000);

    expect(BaleGateway::rials($payment))->toBe(500000);
});

it('gives a stable six-digit code for the same payment', function () {
    [, , $payment] = bpPending();

    $first = BaleGateway::code($payment);

    expect($first)->toMatch('/^\d{6}$/')
        ->and(BaleGateway::code($payment->fresh()))->toBe($first)
        ->and(BaleGateway::findByCode($first)?->id)->toBe($payment->id);
});

it('404s the webhook when the secret is wrong', function () {
    $this->postJson('/webhooks/bale/not-the-secret', ['message' => []])->assertNotFound();
});

it('marks the order paid when Bale reports a successful payment', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);
    [, $order, $payment] = bpPending(50000);
    app(BaleGateway::class)->initiate($payment);
    $authority = $payment->fresh()->transaction_id;

    $this->postJson('/webhooks/bale/sec-123', ['message' => [
        'chat' => ['id' => 55],
        'successful_payment' => [
            'invoice_payload' => $authority,
            'total_amount' => 500000,
            'provider_payment_charge_id' => 'TRK-1',
            'telegram_payment_charge_id' => 'CHG-1',
        ],
    ]])->assertOk();

    expect($payment->fresh()->status)->toBe(Payment::STATUS_COMPLETED)
        ->and($payment->fresh()->ref_id)->toBe('TRK-1')
        ->and($order->fresh()->payment_status)->toBe(Order::PAYMENT_PAID);
});

it('ignores a payment whose amount does not match the invoice', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);
    [, $order, $payment] = bpPending(50000);
    app(BaleGateway::class)->initiate($payment);

    $this->postJson('/webhooks/bale/sec-123', ['message' => [
        'chat' => ['id' => 55],
        'successful_payment' => [
            'invoice_payload' => $payment->fresh()->transaction_id,
            'total_amount' => 10,            // کمتر از فاکتور
            'provider_payment_charge_id' => 'TRK-2',
        ],
    ]])->assertOk();

    expect($payment->fresh()->status)->not->toBe(Payment::STATUS_COMPLETED)
        ->and($order->fresh()->payment_status)->toBe(Order::PAYMENT_UNPAID);
});

it('refuses to reuse one Bale transaction on a second invoice', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);

    [, , $first] = bpPending(50000);
    app(BaleGateway::class)->initiate($first);
    $first->update(['status' => Payment::STATUS_COMPLETED, 'ref_id' => 'TRK-SHARED']);

    [, $order2, $second] = bpPending(50000);
    app(BaleGateway::class)->initiate($second);

    $this->postJson('/webhooks/bale/sec-123', ['message' => [
        'chat' => ['id' => 55],
        'successful_payment' => [
            'invoice_payload' => $second->fresh()->transaction_id,
            'total_amount' => 500000,
            'provider_payment_charge_id' => 'TRK-SHARED',   // همان شناسه
        ],
    ]])->assertOk();

    expect($second->fresh()->status)->not->toBe(Payment::STATUS_COMPLETED)
        ->and($order2->fresh()->payment_status)->toBe(Order::PAYMENT_UNPAID);
});

it('never claims a refund it cannot perform', function () {
    [, , $payment] = bpPending();

    // بله API استرداد ندارد ⇒ وانمود نمی‌کند انجام شده (Honest Gap)
    expect(app(BaleGateway::class)->refund($payment, 1000))->toBeFalse();
});

/*
 * واحد پول (۲۰۲۶-۱۲-۰۷): بله فقط ریال صحیح می‌پذیرد (docs.bale.ai، LabeledPrice) و واحد مبلغ
 * فروشگاه فقط از `shop.currency` معلوم است. پیش از این، درگاه ضریب ثابت ۱۰ داشت و فروشگاه
 * درحالی‌که عددها تومان بودند `IRR` اعلام می‌کرد.
 */
it('declares toman as the shop unit out of the box', function () {
    // همان که فرم محصول («قیمت فروش (تومان)») و ویترین می‌گویند
    expect((require base_path('modules/Shop/Config/config.php'))['currency'])->toBe('IRT');
});

it('multiplies by ten only when the shop counts in toman', function () {
    [, , $payment] = bpPending(50000);

    config(['shop.currency' => 'IRT']);
    expect(BaleGateway::rials($payment))->toBe(500000);

    config(['shop.currency' => 'irr']);
    expect(BaleGateway::rials($payment))->toBe(50000);
});

it('refuses to start a Bale payment in a unit it cannot charge', function () {
    config(['shop.currency' => 'USD']);
    [, , $payment] = bpPending();

    $response = app(BaleGateway::class)->initiate($payment);

    expect($response->success)->toBeFalse()
        ->and($response->errorMessage)->toContain('USD')
        ->and($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
});

it('invoices Bale in rials for a toman shop', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);
    [, , $payment] = bpPending(50000);
    app(BaleGateway::class)->initiate($payment);

    $this->postJson('/webhooks/bale/sec-123', ['message' => [
        'chat' => ['id' => 55], 'text' => '/start ' . $payment->fresh()->transaction_id,
    ]])->assertOk();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendInvoice')
        && $request['prices'][0]['amount'] === 500000);
});

it('labels the amount on the Bale page with the shop unit', function () {
    // پیش از این «تومان» در ویو ثابت بود؛ فروشگاه ریالی هم «تومان» می‌دید
    config(['shop.currency' => 'IRR']);
    [$user, , $payment] = bpPending(50000);
    app(BaleGateway::class)->initiate($payment);

    $this->actingAs($user)->get(route('bale-pay.pay', ['payment_ref' => $payment->payment_ref]))
        ->assertOk()
        ->assertSee('50,000 ریال')
        ->assertDontSee('50,000 تومان');
});

/*
 * 🐛 ۲۰۲۶-۱۲-۰۷: پرداخت بله سفارش نمی‌ساخت. در تسویه‌حساب واقعی پرداخت **پیش از** سفارش ساخته
 * می‌شود (`PaymentController::initiate`) و سفارش را شنونده‌ی `PaymentSucceeded` از سبد می‌سازد؛
 * وب‌هوک بله وضعیت را مستقیم «تکمیل» می‌کرد و رویدادی نمی‌فرستاد. تست‌های بالا سفارش را از قبل
 * می‌ساختند و همین را پنهان می‌کردند.
 */
function bpCheckoutPayment(int $price = 50000): array
{
    config(['mail.default' => 'array']);
    $user    = User::factory()->create();
    $product = Product::create([
        'title' => 'محصول بله', 'slug' => 'bp-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => true,
    ]);
    test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
    $cart = Cart::where('user_id', $user->id)->latest('id')->firstOrFail();

    // همان شکلی که PaymentController::initiate می‌سازد: بدون سفارش، با سبد در gateway_data
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'bale', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_PENDING, 'payment_ref' => 'PR-' . uniqid(),
        'gateway_data' => ['cart_id' => $cart->id],
    ]);
    app(BaleGateway::class)->initiate($payment);

    return [$user, $cart, $payment->fresh()];
}

/** آپدیت `successful_payment` بله برای یک پرداخت. */
function bpPaidUpdate(Payment $payment, string $ref = 'TRK-9'): array
{
    return ['message' => [
        'chat' => ['id' => 55],
        'successful_payment' => [
            'invoice_payload'            => $payment->transaction_id,
            'total_amount'               => BaleGateway::rials($payment),
            'provider_payment_charge_id' => $ref,
            'telegram_payment_charge_id' => 'CHG-' . $ref,
        ],
    ]];
}

it('creates the order from the cart when Bale confirms a checkout payment', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);
    [$user, $cart, $payment] = bpCheckoutPayment(50000);

    $this->postJson('/webhooks/bale/sec-123', bpPaidUpdate($payment))->assertOk();

    $payment->refresh();
    $order = $payment->order_id ? Order::find($payment->order_id) : null;
    expect($payment->status)->toBe(Payment::STATUS_COMPLETED)
        ->and($order)->not->toBeNull()
        ->and($order->user_id)->toBe($user->id)
        ->and($order->payment_status)->toBe(Order::PAYMENT_PAID)
        ->and($order->items()->count())->toBe(1)
        ->and($cart->fresh()->items()->count())->toBe(0);
});

it('takes a repeated Bale confirmation without a second order', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);
    [$user, , $payment] = bpCheckoutPayment();

    $this->postJson('/webhooks/bale/sec-123', bpPaidUpdate($payment))->assertOk();
    $this->postJson('/webhooks/bale/sec-123', bpPaidUpdate($payment))->assertOk();

    expect(Order::where('user_id', $user->id)->count())->toBe(1);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/sendMessage')
        && str_contains((string) $request['text'], 'قبلاً ثبت شده'));
});
