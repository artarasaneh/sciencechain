<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Mail\PaymentSuccessfulMail;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\FreeOrderService;

/**
 * خرید محصول رایگان — ۲۰۲۶-۱۲-۰۷.
 *
 * فروشگاهی که محصول رایگان دارد (بای‌سل: ۹۳۰ محصول) باید آن را با «۰ تومان»
 * و تحویلِ فوری بدهد. دو چیز خراب بود:
 *
 * ۱. تسویه‌حساب با 302 به `payment/initiate` می‌رفت که فقط POST است ⇒ مرورگر
 *    GET می‌زد ⇒ ۴۰۴. یعنی **هیچ** سفارشی، رایگان یا پولی، به درگاه نمی‌رسید.
 *    تست‌های قبلی initiate را مستقیم POST می‌کردند و این را نمی‌دیدند.
 * ۲. مبلغ ۰ مثل هر مبلغی به درگاه می‌رفت (بله/زرین‌پال رد می‌کنند؛
 *    کارت‌به‌کارت فیش ۰ تومانی می‌خواست).
 */
function foShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    $kernel = app(\Illuminate\Contracts\Console\Kernel::class);
    $kernel->registerCommand(app(\Modules\Shop\Console\Commands\CancelUnpaidOrdersCommand::class));
}

function foProduct(int $price = 0): Product
{
    return Product::create([
        'title' => $price === 0 ? 'الگوی رایگان' : 'الگوی پولی', 'slug' => 'fo-' . uniqid(),
        'price' => $price, 'status' => 'published', 'manage_stock' => false, 'is_downloadable' => true,
    ]);
}

/**
 * مسیر کامل مرورگر: افزودن به سبد ⇒ «ثبت سفارش» گام بازبینی ⇒ 307 ⇒ POST دوباره به initiate.
 *
 * فریم‌ورک تست ریدایرکت را خودش دنبال نمی‌کند؛ پس 307 همین‌جا با POST دوباره‌ی
 * همان بدنه شبیه‌سازی می‌شود (کاری که مرورگر می‌کند).
 */
function foCheckout(User $customer, Product $product, array $form = [])
{
    test()->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

    $form += ['accept_terms' => '1'];
    $toInitiate = test()->actingAs($customer)->post(route('shop.checkout.place-order'), $form);
    $toInitiate->assertStatus(307)->assertRedirect(route('shop.payment.initiate'));

    return test()->actingAs($customer)->post(route('shop.payment.initiate'), $form);
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();   // شمارنده‌های RateLimiter هم در همین کش‌اند
    foShopOn();
});

it('keeps POST on the way from checkout to the payment step (no more 404)', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => foProduct(50000)->id, 'quantity' => 1]);

    // 302 مرورگر را با GET به یک روت فقط-POST می‌فرستاد ⇒ ۴۰۴
    $this->actingAs($customer)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])
        ->assertStatus(307);

    expect(app('router')->getRoutes()->getByName('shop.payment.initiate')->methods())->not->toContain('GET');
});

it('places a free order without any gateway, already paid', function () {
    $customer = User::factory()->create();
    $product  = foProduct(0);

    $response = foCheckout($customer, $product, ['gateway' => 'offline']);

    $payment = Payment::where('user_id', $customer->id)->sole();
    $response->assertRedirect(route('shop.payment.success', ['payment_ref' => $payment->payment_ref]));

    expect($payment->gateway)->toBe(FreeOrderService::GATEWAY)
        ->and($payment->amount)->toBe(0)
        ->and($payment->status)->toBe(Payment::STATUS_COMPLETED);

    $order = Order::findOrFail($payment->order_id);
    expect($order->payment_status)->toBe(Order::PAYMENT_PAID)
        ->and($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and((int) $order->total)->toBe(0)
        ->and($order->items()->pluck('product_id')->all())->toBe([$product->id]);

    // سبد خالی و صفحه‌ی موفقیت در دسترس
    expect(app(\Modules\Shop\Services\CartService::class)->getCart()->fresh()->items)->toBeEmpty();
    $this->actingAs($customer)->get(route('shop.payment.success', ['payment_ref' => $payment->payment_ref]))->assertOk();
});

it('never sends a zero-total order to a gateway, whichever one was chosen', function (string $gateway) {
    $customer = User::factory()->create();

    foCheckout($customer, foProduct(0), ['gateway' => $gateway])->assertRedirect();

    expect(Payment::where('user_id', $customer->id)->pluck('gateway')->all())->toBe([FreeOrderService::GATEWAY])
        ->and(Payment::where('user_id', $customer->id)->where('status', Payment::STATUS_AWAITING_REVIEW)->exists())->toBeFalse();
})->with(['offline', 'zarinpal']);

it('does not email a "payment successful" receipt for a free order', function () {
    Mail::fake();
    $customer = User::factory()->create();

    foCheckout($customer, foProduct(0));

    Mail::assertNotSent(PaymentSuccessfulMail::class);
    Mail::assertNotQueued(PaymentSuccessfulMail::class);
});

it('does not create a second order for free products the buyer already owns', function () {
    $customer = User::factory()->create();
    $product  = foProduct(0);

    foCheckout($customer, $product);
    foCheckout($customer, $product)->assertRedirect(route('shop.orders.index'));

    expect(Order::where('user_id', $customer->id)->count())->toBe(1);
});

it('caps how many free orders one account can place per hour', function () {
    config(['shop.free_orders_per_hour' => 2]);
    $customer = User::factory()->create();

    foCheckout($customer, foProduct(0));
    foCheckout($customer, foProduct(0));
    foCheckout($customer, foProduct(0))->assertRedirect(route('shop.cart.index'))->assertSessionHas('error');

    expect(Order::where('user_id', $customer->id)->count())->toBe(2);
});

it('leaves free orders alone when unpaid orders are auto-cancelled', function () {
    $customer = User::factory()->create();
    foCheckout($customer, foProduct(0));
    $order = Order::where('user_id', $customer->id)->sole();

    $this->travel(3)->days();
    $this->artisan('shop:cancel-unpaid', ['--hours' => 24])->assertSuccessful();

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING)
        ->and($order->fresh()->payment_status)->toBe(Order::PAYMENT_PAID);
});

it('refuses a gateway that is not enabled, even in a hand-made request', function () {
    config(['payment.gateways.zarinpal.enabled' => false]);
    $customer = User::factory()->create();

    // زرین‌پالِ غیرفعال (روی sandbox) قبلاً با یک POST دستی ساخته می‌شد
    foCheckout($customer, foProduct(50000), ['gateway' => 'zarinpal'])
        ->assertRedirect(route('shop.checkout.review'))
        ->assertSessionHas('error');

    expect(Payment::where('user_id', $customer->id)->exists())->toBeFalse();
});

it('still sends a paid order to the chosen gateway', function () {
    config(['payment.gateways.offline.enabled' => true, 'payment.gateways.offline.bank_accounts.0.card' => '6104-1234-5678-9012']);
    $customer = User::factory()->create();

    $response = foCheckout($customer, foProduct(50000), ['gateway' => 'offline']);

    $payment = Payment::where('user_id', $customer->id)->sole();
    expect($payment->gateway)->toBe('offline')->and($payment->amount)->toBe(50000);
    $response->assertRedirect();
});
