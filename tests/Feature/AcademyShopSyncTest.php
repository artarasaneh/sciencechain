<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Services\EnrollmentService;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\Refund;
use Modules\Shop\Services\OfflinePaymentReviewService;
use Modules\Shop\Services\OrderService;

/**
 * پل فروشگاه ← دسترسی دوره (۲۰۲۶-۱۲-۰۷): پرداخت با درگاه، کارت‌به‌کارت، لغو و استرداد، با
 * مسیر واقعی فروشگاه (سبد ← سفارش ← رویداد)، نه رویداد ساختگی، جز استرداد که به درگاه واقعی
 * نیاز دارد.
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    foreach ([['shop', 'فروشگاه‌ساز', 'modules/Shop'], ['academy', 'آموزش', 'modules/Academy']] as [$slug, $name, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('payments')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
});

/** محصول مجازی و دوره‌ی متصل به آن. */
function acsCourse(int $price = 150000, ?int $accessDays = null): Course
{
    $product = Product::create([
        'title' => 'دوره‌ی فروشی', 'slug' => 'acs-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => true,
    ]);

    return Course::create([
        'title' => 'دوره‌ی فروشی', 'slug' => 'acs-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => $product->id, 'access_days' => $accessDays,
    ]);
}

/** سبد واقعی کاربر با یک محصول (از مسیر افزودن به سبد فروشگاه). */
function acsCartWith(User $user, int $productId): Cart
{
    test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $productId, 'quantity' => 1])->assertRedirect();

    return Cart::where('user_id', $user->id)->latest('id')->firstOrFail();
}

/** پرداخت موفق درگاه آنلاین؛ شنونده‌ی فروشگاه از رویدادش سفارش می‌سازد. */
function acsPayByGateway(User $user, Course $course): Order
{
    $cart = acsCartWith($user, (int) $course->product_id);
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(), 'currency' => 'IRR',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);

    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

it('enrolls the buyer when a gateway payment creates the order', function () {
    $user = User::factory()->create();
    $course = acsCourse(150000, 90);

    $order = acsPayByGateway($user, $course);

    $enrollment = CourseEnrollment::where('user_id', $user->id)->firstOrFail();
    expect($order->isPaid())->toBeTrue()
        ->and($enrollment->course_id)->toBe($course->id)
        ->and($enrollment->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($enrollment->order_id)->toBe($order->id)
        ->and($enrollment->amount_paid)->toBe(150000)
        ->and($enrollment->expires_at->toDateString())->toBe(now()->addDays(90)->toDateString());
});

it('enrolls the buyer when Bale confirms the payment from its webhook', function () {
    // بله: مشتری به سایت برنمی‌گردد و تأیید از وب‌هوک می‌آید (پیش از ۲۰۲۶-۱۲-۰۷ هیچ سفارشی نمی‌ساخت)
    Module::updateOrCreate(['slug' => 'bale-pay'], ['name' => 'bale-pay', 'status' => 'active', 'path' => 'modules/BalePay', 'activated_at' => now()]);
    app()->register(\Modules\BalePay\Providers\BalePayServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
    config(['bale-pay.bot_username' => 'acsbot', 'bale-pay.bot_token' => 'T', 'bale-pay.webhook_secret' => 'acs-sec', 'shop.currency' => 'IRT']);
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => []])]);

    $user = User::factory()->create();
    $course = acsCourse(150000);
    $cart = acsCartWith($user, (int) $course->product_id);
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'bale', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_PENDING, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id],
    ]);
    app(\Modules\BalePay\Gateways\BaleGateway::class)->initiate($payment);

    $this->postJson('/webhooks/bale/acs-sec', ['message' => ['chat' => ['id' => 7], 'successful_payment' => [
        'invoice_payload' => $payment->fresh()->transaction_id, 'total_amount' => 1500000,
        'provider_payment_charge_id' => 'TRK-A', 'telegram_payment_charge_id' => 'CHG-A',
    ]]])->assertOk();

    $enrollment = CourseEnrollment::where('user_id', $user->id)->where('course_id', $course->id)->first();
    expect($enrollment)->not->toBeNull()
        ->and($enrollment->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($enrollment->amount_paid)->toBe(150000);
});

it('gives card-to-card buyers access only after the receipt is approved', function () {
    $user = User::factory()->create();
    $course = acsCourse();
    acsCartWith($user, (int) $course->product_id);
    $this->actingAs($user)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])
        ->assertRedirect(route('shop.payment.initiate'));
    $this->actingAs($user)->post(route('shop.payment.initiate'), ['gateway' => 'offline'])->assertRedirect();
    $payment = Payment::where('user_id', $user->id)->latest('id')->firstOrFail();

    app(OfflinePaymentReviewService::class)->openOrder($payment);
    $payment->update(['status' => Payment::STATUS_AWAITING_REVIEW]);
    expect(Order::findOrFail($payment->fresh()->order_id)->isPaid())->toBeFalse()
        ->and(CourseEnrollment::count())->toBe(0);

    app(OfflinePaymentReviewService::class)->approve($payment->fresh());

    expect(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue()
        ->and(CourseEnrollment::firstOrFail()->order_id)->toBe($payment->fresh()->order_id);
});

it('takes the access back when the order is cancelled', function () {
    // از ۲۰۲۶-۱۲-۰۸ سفارشِ تماماً دوره بعد از پرداخت «تکمیل شده» می‌شود و لغو ندارد (راهش «مرجوع شده»
    // است: CourseOrderLifecycleTest)؛ لغو برای سفارشی می‌ماند که کنار دوره کالای دیگری هم دارد
    $user = User::factory()->create();
    $course = acsCourse();
    $book = Product::create(['title' => 'کتاب', 'slug' => 'acs-book-' . uniqid(), 'price' => 1000,
        'status' => 'published', 'manage_stock' => false]);
    acsCartWith($user, $book->id);
    $order = acsPayByGateway($user, $course);
    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);

    app(OrderService::class)->cancel($order->fresh(), 'لغو آزمایشی');

    $enrollment = CourseEnrollment::firstOrFail();
    expect($enrollment->revoked_at)->not->toBeNull()
        ->and($enrollment->revoke_reason)->toBe('order_cancelled')
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeFalse();
});

it('keeps access after a partial refund and removes it once the full amount is refunded', function () {
    $user = User::factory()->create();
    $course = acsCourse(150000);
    $order = acsPayByGateway($user, $course);
    $payment = Payment::where('order_id', $order->id)->firstOrFail();
    $refund = fn (int $amount) => Refund::create(['payment_id' => $payment->id, 'order_id' => $order->id,
        'amount' => $amount, 'reason' => 'آزمایشی', 'status' => Refund::STATUS_COMPLETED, 'processed_at' => now()]);

    event(new PaymentRefunded($payment->fresh(), $refund(50000)));
    expect(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue();

    event(new PaymentRefunded($payment->fresh(), $refund(100000)));
    expect(app(EnrollmentService::class)->hasAccess($user, $course))->toBeFalse()
        ->and(CourseEnrollment::firstOrFail()->revoke_reason)->toBe('refunded');
});

it('enrolls nobody for an order without a course product', function () {
    $user = User::factory()->create();
    $plain = Product::create(['title' => 'کتاب', 'slug' => 'acs-book-' . uniqid(), 'price' => 1000,
        'status' => 'published', 'manage_stock' => false]);
    $cart = acsCartWith($user, $plain->id);
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => 1000, 'currency' => 'IRR',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);

    event(new PaymentSucceeded($payment));

    expect($payment->fresh()->order_id)->not->toBeNull()
        ->and(CourseEnrollment::count())->toBe(0);
});

it('never rolls back a paid order when enrollment fails', function () {
    Exceptions::fake();
    $this->mock(EnrollmentService::class)->shouldReceive('enroll')->once()->andThrow(new RuntimeException('boom'));
    $user = User::factory()->create();
    $course = acsCourse();

    $order = acsPayByGateway($user, $course);

    expect($order->exists)->toBeTrue()
        ->and($order->isPaid())->toBeTrue()
        ->and(CourseEnrollment::count())->toBe(0);
    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'boom');
});
