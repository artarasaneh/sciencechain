<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Services\EnrollmentService;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ReturnRequest;
use Modules\Shop\Models\Wallet;
use Modules\Shop\Support\VirtualProducts;
use Spatie\Permission\Models\Role;

/**
 * مرجوعیِ قلم دوره با استرداد، دسترسی همان دوره را می‌بندد — ۲۰۲۶-۱۲-۰۸.
 *
 * `ReturnService::processRefund()` پول را به کیف پول (یا روش دیگر) برمی‌گرداند و درخواست را «استرداد شده»
 * می‌کرد، ولی هیچ رویدادی نداشت: مشتری هم پول دوره را پس می‌گرفت هم دوره را می‌دید.
 */
beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    VirtualProducts::flush();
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

function crrProduct(int $price): Product
{
    return Product::create([
        'title' => 'محصول ' . $price, 'slug' => 'crr-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false,
    ]);
}

function crrCourse(int $price): Course
{
    return Course::create([
        'title' => 'دوره‌ی ' . $price, 'slug' => 'crr-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => crrProduct($price)->id,
    ]);
}

/** سبد واقعی و پرداخت موفق درگاه؛ شنونده‌ی فروشگاه سفارش را می‌سازد. */
function crrOrder(User $user, int ...$productIds): Order
{
    foreach ($productIds as $id) {
        test()->actingAs($user)->post(route('shop.cart.add'), ['product_id' => $id, 'quantity' => 1])->assertRedirect();
    }
    $cart = Cart::where('user_id', $user->id)->latest('id')->firstOrFail();
    $payment = Payment::create([
        'user_id' => $user->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);
    event(new PaymentSucceeded($payment));

    return Order::findOrFail($payment->fresh()->order_id);
}

function crrAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

/** درخواست مرجوعی مشتری، و تأیید و دریافت مدیر از مسیرهای واقعی پنل؛ استرداد فقط اگر $method داده شود. */
function crrReturn(User $user, Order $order, int $productId, ?string $method = 'wallet'): ReturnRequest
{
    $item = $order->items()->where('product_id', $productId)->firstOrFail();
    test()->actingAs($user)->post(route('shop.account.returns.store'), ['order_item_id' => $item->id, 'reason' => 'changed_mind'])
        ->assertRedirect(route('shop.account.returns'));
    $return = ReturnRequest::where('order_item_id', $item->id)->firstOrFail();

    $admin = crrAdmin();
    test()->actingAs($admin)->post(route('admin.shop.returns.approve', $return), ['admin_note' => 'پذیرفته شد'])->assertRedirect();
    test()->actingAs($admin)->post(route('admin.shop.returns.received', $return))->assertRedirect();
    if ($method !== null) {
        test()->actingAs($admin)->post(route('admin.shop.returns.refund', $return), [
            'refund_amount' => (int) $item->total, 'refund_method' => $method,
        ])->assertSessionHas('success');
    }

    return $return->fresh();
}

it('takes back only the returned course when its refund goes to the wallet', function () {
    $user = User::factory()->create();
    $kept = crrCourse(150000);
    $returned = crrCourse(250000);
    $order = crrOrder($user, (int) $kept->product_id, (int) $returned->product_id);
    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);

    $return = crrReturn($user, $order, (int) $returned->product_id);

    $enrollments = app(EnrollmentService::class);
    expect($return->status)->toBe(ReturnRequest::STATUS_REFUNDED)
        ->and((int) Wallet::where('user_id', $user->id)->value('balance'))->toBe(250000)
        ->and($enrollments->hasAccess($user, $returned))->toBeFalse()
        ->and(CourseEnrollment::where('user_id', $user->id)->where('course_id', $returned->id)->value('revoke_reason'))->toBe('return_refunded')
        ->and($enrollments->hasAccess($user, $kept))->toBeTrue();
});

it('takes the course back when the refund goes out by bank transfer', function () {
    $user = User::factory()->create();
    $course = crrCourse(180000);
    $order = crrOrder($user, (int) $course->product_id);

    crrReturn($user, $order, (int) $course->product_id, 'bank');

    expect(app(EnrollmentService::class)->hasAccess($user, $course))->toBeFalse()
        ->and(Wallet::where('user_id', $user->id)->exists())->toBeFalse();
});

it('keeps access while the return is only approved and received, before any refund', function () {
    $user = User::factory()->create();
    $course = crrCourse(120000);
    $order = crrOrder($user, (int) $course->product_id);

    $return = crrReturn($user, $order, (int) $course->product_id, null);

    expect($return->status)->toBe(ReturnRequest::STATUS_RECEIVED)
        ->and(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue();
});

it('leaves the course alone when another item of the same order is returned', function () {
    $user = User::factory()->create();
    $course = crrCourse(200000);
    $book = crrProduct(90000);
    $order = crrOrder($user, (int) $course->product_id, $book->id);
    $admin = crrAdmin();
    foreach ([Order::STATUS_SHIPPED, Order::STATUS_DELIVERED] as $status) {
        $this->actingAs($admin)->patch(route('admin.shop.orders.update', $order), ['status' => $status, 'notify_customer' => '0'])
            ->assertRedirect(route('admin.shop.orders.show', $order));
    }

    crrReturn($user, $order->fresh(), $book->id);

    expect(app(EnrollmentService::class)->hasAccess($user, $course))->toBeTrue();
});
