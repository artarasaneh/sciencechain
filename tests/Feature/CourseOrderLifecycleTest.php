<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Services\EnrollmentService;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\OrderStatusHistory;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\OfflinePaymentReviewService;
use Modules\Shop\Services\OrderService;
use Modules\Shop\Services\OrderStateMachine;
use Modules\Shop\Support\VirtualProducts;
use Spatie\Permission\Models\Role;

/**
 * چرخه‌ی سفارشِ تماماً دوره — ۲۰۲۶-۱۲-۰۸ (انتخاب کاربر: «تکمیل + امکان مرجوع»).
 *
 * سفارش دوره بعد از پرداخت «در حال پردازش» می‌ماند، چون state machine فروشگاه فقط چرخه‌ی ارسال را
 * می‌شناخت. حالا ماژول آموزش بعد از دادن دسترسی آن را «تکمیل شده» می‌کند و مدیر تکمیل‌شده را «مرجوع
 * شده» می‌کند تا دسترسی بسته شود. سفارش فیزیکی و فایل دانلودیِ فروشگاه همان چرخه‌ی قبلی را دارند.
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    VirtualProducts::flush();   // تابع ماژول آموزش موقع boot دوباره ثبت می‌شود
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

/** دوره با محصول فروشگاهیِ بی‌علامت دانلودی، مثل محصولی که پنل و واردکننده‌ی آموزش می‌سازند. */
function colCourse(int $price = 150000): Course
{
    $product = Product::create([
        'title' => 'دوره‌ی آزمایشی', 'slug' => 'col-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false,
    ]);

    return Course::create([
        'title' => 'دوره‌ی آزمایشی', 'slug' => 'col-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => $product->id,
    ]);
}

function colProduct(bool $downloadable): Product
{
    return Product::create([
        'title' => $downloadable ? 'فایل' : 'کتاب', 'slug' => 'col-p-' . uniqid(), 'price' => 1000,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => $downloadable,
    ]);
}

/** سبد واقعی کاربر از مسیر افزودن به سبد فروشگاه. */
function colCart(User $user, int ...$productIds): Cart
{
    foreach ($productIds as $id) {
        test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $id, 'quantity' => 1])->assertRedirect();
    }

    return Cart::where('user_id', $user->id)->latest('id')->firstOrFail();
}

/** پرداخت موفق درگاه؛ شنونده‌ی فروشگاه از رویدادش سفارش می‌سازد. */
function colPay(User $user, Cart $cart): Order
{
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);

    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

function colAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/** عنوان ایمیل‌هایی که واقعاً فرستاده شدند. */
function colSubjects(): array
{
    return collect(Mail::mailer()->getSymfonyTransport()->messages())
        ->map(fn ($sent) => $sent->getOriginalMessage()->getSubject())
        ->all();
}

it('completes a course-only order once access is granted, without a status email', function () {
    $user = User::factory()->create();
    $course = colCourse();

    $order = colPay($user, colCart($user, (int) $course->product_id))->fresh();

    $last = OrderStatusHistory::where('order_id', $order->id)->orderByDesc('id')->first();
    expect($order->status)->toBe(Order::STATUS_COMPLETED)
        ->and($order->completed_at)->not->toBeNull()
        ->and($last->from_status)->toBe(Order::STATUS_PROCESSING)
        ->and($last->comment)->toBe('دسترسی دوره داده شد.')
        ->and((bool) $last->is_customer_notified)->toBeFalse()
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue()
        ->and(collect(colSubjects())->filter(fn ($s) => str_starts_with($s, 'وضعیت سفارش'))->all())->toBe([]);
});

it('completes the order after a card-to-card receipt is approved', function () {
    $user = User::factory()->create();
    $course = colCourse();
    colCart($user, (int) $course->product_id);
    $this->actingAs($user)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])->assertRedirect();
    $this->actingAs($user)->post(route('shop.payment.initiate'), ['gateway' => 'offline'])->assertRedirect();
    $payment = Payment::where('user_id', $user->id)->latest('id')->firstOrFail();
    app(OfflinePaymentReviewService::class)->openOrder($payment);
    $payment->update(['status' => Payment::STATUS_AWAITING_REVIEW]);
    expect(Order::findOrFail($payment->fresh()->order_id)->status)->toBe(Order::STATUS_PENDING);

    app(OfflinePaymentReviewService::class)->approve($payment->fresh());

    expect(Order::findOrFail($payment->fresh()->order_id)->status)->toBe(Order::STATUS_COMPLETED);
});

it('completes a zero-total course order placed without a gateway', function () {
    $user = User::factory()->create();
    $course = colCourse(0);
    colCart($user, (int) $course->product_id);
    $this->actingAs($user)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])->assertRedirect();
    $this->actingAs($user)->post(route('shop.payment.initiate'))->assertRedirect();

    $order = Order::where('user_id', $user->id)->latest('id')->firstOrFail();
    expect($order->status)->toBe(Order::STATUS_COMPLETED)
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue();
});

it('leaves an order that also holds a physical item in processing', function () {
    $user = User::factory()->create();
    $course = colCourse();

    $order = colPay($user, colCart($user, (int) $course->product_id, colProduct(false)->id))->fresh();

    expect($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and(app(OrderStateMachine::class)->allowedFor($order))->toBe([Order::STATUS_SHIPPED, Order::STATUS_CANCELLED])
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue();
});

it('keeps the shipping lifecycle for downloadable files no module delivers', function () {
    // MultiVendor آزادکردن کمیسیون را به «تحویل داده شده» بسته است؛ تکمیل مستقیم آن را برای همیشه نگه می‌داشت
    $user = User::factory()->create();
    $order = colPay($user, colCart($user, colProduct(true)->id))->fresh();
    $machine = app(OrderStateMachine::class);

    expect($order->status)->toBe(Order::STATUS_PROCESSING)
        ->and($machine->allowedFor($order))->toBe([Order::STATUS_SHIPPED, Order::STATUS_CANCELLED]);

    $order->update(['status' => Order::STATUS_COMPLETED]);
    expect($machine->allowedFor($order->fresh()))->toBe([])
        ->and(fn () => app(OrderService::class)->changeStatus($order->fresh(), Order::STATUS_REFUNDED))
        ->toThrow(RuntimeException::class);
});

it('lets the admin mark a completed course order refunded, which takes the access back', function () {
    $user = User::factory()->create();
    $course = colCourse();
    $order = colPay($user, colCart($user, (int) $course->product_id))->fresh();
    $admin = colAdmin();

    $this->actingAs($admin)->get(route('admin.shop.orders.edit', $order))
        ->assertOk()->assertSee('value="refunded"', false);
    $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), [
        'status' => Order::STATUS_REFUNDED, 'comment' => 'بازپرداخت دستی', 'notify_customer' => '1',
    ])->assertRedirect(route('admin.shop.orders.show', $order));

    $enrollment = CourseEnrollment::where('user_id', $user->id)->firstOrFail();
    expect($order->fresh()->status)->toBe(Order::STATUS_REFUNDED)
        ->and($enrollment->revoke_reason)->toBe('order_refunded')
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeFalse();
});

it('offers refunded for an imported completed course order too', function () {
    $course = colCourse();
    $order = Order::create([
        'order_number' => 'WC-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => Order::STATUS_COMPLETED, 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 150000, 'total' => 150000, 'completed_at' => now(),
    ]);
    OrderItem::create([
        'order_id' => $order->id, 'product_id' => $course->product_id, 'product_snapshot' => ['title' => 'دوره'],
        'quantity' => 1, 'unit_price' => 150000, 'subtotal' => 150000, 'total' => 150000,
    ]);

    expect(app(OrderStateMachine::class)->allowedFor($order))->toBe([Order::STATUS_REFUNDED]);
});

it('treats an item whose product was deleted as not module-delivered', function () {
    $course = colCourse();
    $order = Order::create([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => User::factory()->create()->id,
        'status' => Order::STATUS_COMPLETED, 'payment_status' => Order::PAYMENT_PAID, 'subtotal' => 2, 'total' => 2,
    ]);
    foreach ([$course->product_id, null] as $productId) {
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $productId, 'product_snapshot' => ['title' => 'x'],
            'quantity' => 1, 'unit_price' => 1, 'subtotal' => 1, 'total' => 1,
        ]);
    }

    expect($order->fulfilledByModules())->toBeFalse()
        ->and(app(OrderStateMachine::class)->allowedFor($order))->toBe([]);
});

it('leaves the order in processing when enrollment fails, so the admin sees it', function () {
    Exceptions::fake();
    $this->mock(EnrollmentService::class)->shouldReceive('enroll')->once()->andThrow(new RuntimeException('boom'));
    $user = User::factory()->create();
    $course = colCourse();

    $order = colPay($user, colCart($user, (int) $course->product_id));

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING)
        ->and($order->fresh()->isPaid())->toBeTrue();
    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'boom');
});
