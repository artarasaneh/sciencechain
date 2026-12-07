<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Payments\OfflineReceipts;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;
use Modules\Shop\Services\OfflinePaymentReviewService;
use Spatie\Permission\Models\Role;

/**
 * پرداخت کارت‌به‌کارت — ۲۰۲۶-۱۲-۰۶. دو حفره، یک فایل تست:
 *
 * ۱. فیش روی دیسک `public` بود (`store('payment-receipts', 'public')`) و ریشه‌ی
 *    آن دیسک در این پروژه مستقیم زیر ریشه‌ی وب است ⇒ فیش (نام، کارت، مبلغ
 *    مشتری) بدون احراز هویت با `/storage/payment-receipts/...` باز می‌شد.
 * ۲. ثبت فیش، پرداخت را completed و سفارش را paid می‌کرد ⇒ هر عکسی به‌جای
 *    فیش = دانلود رایگان محصول دیجیتال. حالا تا تأیید ادمین معلق است.
 */
function orShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    // دستورهای ماژول در اجرای واقعی پیش از شروع Artisan ثبت می‌شوند؛ اینجا
    // ماژول بعد از بوت فعال شد، پس دستی به کرنل داده می‌شوند.
    $kernel = app(\Illuminate\Contracts\Console\Kernel::class);
    $kernel->registerCommand(app(\Modules\Shop\Console\Commands\SecureOfflineReceiptsCommand::class));
    $kernel->registerCommand(app(\Modules\Shop\Console\Commands\CancelUnpaidOrdersCommand::class));
}

/** پرداخت آفلاین با سفارش؛ $data روی gateway_data می‌نشیند. */
function orOfflinePayment(array $data = [], string $status = Payment::STATUS_PROCESSING): Payment
{
    $user  = User::factory()->create();
    $order = new Order();
    $order->forceFill([
        'order_number' => 'ORD-' . uniqid(), 'user_id' => $user->id,
        'status' => 'processing', 'payment_status' => Order::PAYMENT_PAID,
        'subtotal' => 50000, 'total' => 50000,
    ])->save();

    return Payment::create([
        'order_id' => $order->id, 'user_id' => $user->id, 'gateway' => 'offline',
        'amount' => 50000, 'currency' => 'IRR', 'status' => $status,
        'payment_ref' => 'PAY-' . strtoupper(uniqid()), 'gateway_data' => $data,
    ]);
}

function orAdmin(): User
{
    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    return $admin;
}

beforeEach(function () {
    $this->withoutVite();
    orShopOn();
    Storage::fake('local');
    Storage::fake('public');
});

/** مشتری با یک محصول در سبد، تا صفحه‌ی آپلود فیش جلو می‌رود. */
function orCheckoutOffline(array $product = []): array
{
    $customer = User::factory()->create();
    $item     = Product::create($product + [
        'title' => 'فایل دانلودی', 'slug' => 'or-' . uniqid(), 'price' => 50000,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => true,
    ]);

    test()->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $item->id, 'quantity' => 1])->assertRedirect();
    // گام‌به‌گام (place-order)، نه تسویه‌ی تک‌صفحه‌ای: هسته فقط همین را دارد
    test()->actingAs($customer)->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])
        ->assertRedirect(route('shop.payment.initiate'));
    test()->actingAs($customer)->post(route('shop.payment.initiate'), ['gateway' => 'offline'])->assertRedirect();

    $payment = Payment::where('user_id', $customer->id)->latest('id')->firstOrFail();
    expect($payment->gateway)->toBe('offline');

    return [$customer, $payment, $item];
}

function orUpload(User $customer, Payment $payment)
{
    return test()->actingAs($customer)
        ->post(route('shop.payment.offline.store') . '?payment_ref=' . $payment->payment_ref, [
            'receipt'        => UploadedFile::fake()->image('fish.jpg'),
            'account_number' => '123456',
        ]);
}

it('stores a new receipt on the private disk, never on public', function () {
    [$customer, $payment] = orCheckoutOffline();

    orUpload($customer, $payment)->assertRedirect();

    $data = $payment->fresh()->gateway_data;

    expect($data['receipt_disk'])->toBe('local')
        ->and($data['receipt_path'])->toStartWith('payment-receipts/')
        ->and($data['account_number'])->toBe('123456');
    Storage::disk('local')->assertExists($data['receipt_path']);
    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

it('does not unlock the order just because a receipt was uploaded', function () {
    Event::fake([PaymentSucceeded::class]);
    [$customer, $payment] = orCheckoutOffline();

    orUpload($customer, $payment)->assertRedirect();

    $payment = $payment->fresh();
    $order   = Order::findOrFail($payment->order_id);

    expect($payment->status)->toBe(Payment::STATUS_AWAITING_REVIEW)
        ->and($payment->paid_at)->toBeNull()
        ->and($order->status)->toBe(Order::STATUS_PENDING)
        ->and($order->isPaid())->toBeFalse()
        ->and($order->items)->toHaveCount(1);
    Event::assertNotDispatched(PaymentSucceeded::class);

    // صفحه‌ی «پرداخت موفق» هم برای فیش بررسی‌نشده باز نمی‌شود
    $this->actingAs($customer)->get(route('shop.payment.success', ['payment_ref' => $payment->payment_ref]))
        ->assertRedirect(route('shop.payment.failed'));
});

it('sends the customer to their pending order after the upload', function () {
    [$customer, $payment] = orCheckoutOffline();

    $res = orUpload($customer, $payment);

    $res->assertRedirect(route('shop.orders.show', $payment->fresh()->order_id))
        ->assertSessionHas('success');
});

it('keeps the order items even though the cart is emptied and reused', function () {
    [$customer, $payment, $item] = orCheckoutOffline();
    orUpload($customer, $payment);

    // سبد بعد از ثبت فیش خالی و دوباره پر می‌شود؛ سفارش نباید از سبد جدید ساخته شود
    $other = Product::create(['title' => 'محصول دیگر', 'slug' => 'or-x-' . uniqid(), 'price' => 9, 'status' => 'published', 'manage_stock' => false]);
    $this->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $other->id, 'quantity' => 1]);

    app(OfflinePaymentReviewService::class)->approve($payment->fresh());

    $order = Order::with('items')->findOrFail($payment->fresh()->order_id);
    expect($order->items->pluck('product_id')->all())->toBe([$item->id])
        ->and($order->isPaid())->toBeTrue();
});

it('unlocks the order only when an admin approves the receipt', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    $admin = orAdmin();

    Event::fake([PaymentSucceeded::class]);
    $this->actingAs($admin)->post(route('admin.shop.payments.approve', $payment))->assertSessionHas('success');

    $payment = $payment->fresh();
    $order   = Order::findOrFail($payment->order_id);

    expect($payment->status)->toBe(Payment::STATUS_COMPLETED)
        ->and($payment->paid_at)->not->toBeNull()
        ->and($payment->gateway_data['review']['decision'])->toBe('approved')
        ->and($payment->gateway_data['review']['by'])->toBe($admin->id)
        ->and($order->isPaid())->toBeTrue()
        ->and($order->status)->toBe(Order::STATUS_PROCESSING);
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

it('cancels the order and tells the customer when the receipt is rejected', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);

    Event::fake([PaymentFailed::class]);
    $this->actingAs(orAdmin())->post(route('admin.shop.payments.reject', $payment), ['reason' => 'مبلغ واریز کمتر است'])
        ->assertSessionHas('success');

    $payment = $payment->fresh();
    $order   = Order::findOrFail($payment->order_id);

    expect($payment->status)->toBe(Payment::STATUS_FAILED)
        ->and($payment->error_message)->toBe('مبلغ واریز کمتر است')
        ->and($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->isPaid())->toBeFalse();
    Event::assertDispatched(PaymentFailed::class, fn ($e) => $e->reason === 'مبلغ واریز کمتر است');
});

it('demands a reason before rejecting', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);

    $this->actingAs(orAdmin())->post(route('admin.shop.payments.reject', $payment), ['reason' => ''])
        ->assertSessionHasErrors('reason');
    expect($payment->fresh()->status)->toBe(Payment::STATUS_AWAITING_REVIEW);
});

it('reviews a receipt only once', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    $admin = orAdmin();

    Event::fake([PaymentSucceeded::class, PaymentFailed::class]);
    $this->actingAs($admin)->post(route('admin.shop.payments.approve', $payment))->assertSessionHas('success');
    $this->actingAs($admin)->post(route('admin.shop.payments.approve', $payment))->assertSessionHas('error');
    $this->actingAs($admin)->post(route('admin.shop.payments.reject', $payment), ['reason' => 'x'])->assertSessionHas('error');

    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
    Event::assertNotDispatched(PaymentFailed::class);
    expect($payment->fresh()->status)->toBe(Payment::STATUS_COMPLETED);
});

it('will not approve a receipt whose order was cancelled meanwhile', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    Order::whereKey($payment->fresh()->order_id)->update(['status' => Order::STATUS_CANCELLED]);

    $this->actingAs(orAdmin())->post(route('admin.shop.payments.approve', $payment))->assertSessionHas('error');

    expect($payment->fresh()->status)->toBe(Payment::STATUS_AWAITING_REVIEW)
        ->and(Order::find($payment->fresh()->order_id)->isPaid())->toBeFalse();
});

it('reserves stock on upload, returns it on rejection, never takes it twice', function () {
    [$customer, $payment, $item] = orCheckoutOffline(['manage_stock' => true, 'stock' => 5]);
    orUpload($customer, $payment);
    expect($item->fresh()->stock)->toBe(4);

    app(OfflinePaymentReviewService::class)->reject($payment->fresh(), 'جعلی');
    expect($item->fresh()->stock)->toBe(5);

    [$customer2, $payment2, $item2] = orCheckoutOffline(['manage_stock' => true, 'stock' => 5]);
    orUpload($customer2, $payment2);
    app(OfflinePaymentReviewService::class)->approve($payment2->fresh());
    expect($item2->fresh()->stock)->toBe(4);
});

it('lets only the payer upload a receipt for a payment', function () {
    [, $payment] = orCheckoutOffline();
    $stranger = User::factory()->create();

    orUpload($stranger, $payment)->assertNotFound();
    $this->actingAs($stranger)->get(route('shop.payment.offline.form') . '?payment_ref=' . $payment->payment_ref)
        ->assertNotFound();
    expect($payment->fresh()->gateway_data)->not->toHaveKey('receipt_path');
});

it('takes no new receipt once the payment was rejected', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    app(OfflinePaymentReviewService::class)->reject($payment->fresh(), 'جعلی');

    orUpload($customer, $payment)->assertRedirect(route('shop.cart.index'));
    expect($payment->fresh()->status)->toBe(Payment::STATUS_FAILED);
});

it('replaces the receipt file when the customer re-uploads before review', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    $first = $payment->fresh()->gateway_data['receipt_path'];

    orUpload($customer, $payment);
    $second = $payment->fresh()->gateway_data['receipt_path'];

    expect($second)->not->toBe($first);
    Storage::disk('local')->assertMissing($first);
    Storage::disk('local')->assertExists($second);
    expect(Order::where('user_id', $customer->id)->count())->toBe(1);
});

it('does not auto-cancel an order whose receipt waits for review', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    $orderId = $payment->fresh()->order_id;
    Order::whereKey($orderId)->update(['created_at' => now()->subDays(3)]);

    $this->artisan('shop:cancel-unpaid', ['--hours' => 24])->assertSuccessful();

    expect(Order::find($orderId)->status)->toBe(Order::STATUS_PENDING);
});

it('keeps approve and reject away from non-admins', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);

    $this->actingAs($customer)->post(route('admin.shop.payments.approve', $payment))->assertRedirect(route('login'));
    expect($payment->fresh()->status)->toBe(Payment::STATUS_AWAITING_REVIEW);
});

it('marks a pending verify result as not successful', function () {
    $r = VerifyResponse::pending(['x' => 1]);

    expect($r->success)->toBeFalse()->and($r->pending)->toBeTrue();
});

it('defaults the receipt disk to a private one', function () {
    expect(OfflineReceipts::disk())->toBe('local')
        ->and(config('filesystems.disks.local.root'))->not->toContain('public');
});

it('serves the receipt to an admin with hardened headers', function () {
    Storage::disk('local')->put('payment-receipts/a.png', UploadedFile::fake()->image('a.png')->getContent());
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/a.png', 'receipt_disk' => 'local']);

    $res = $this->actingAs(orAdmin())->get(route('admin.shop.payments.receipt', $payment));

    $res->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'image/png');
    expect($res->headers->get('Content-Security-Policy'))->toContain('sandbox')
        ->and($res->headers->get('Cache-Control'))->toContain('no-store')
        ->and($res->headers->get('Content-Disposition'))->toStartWith('inline');
});

it('sends a pdf receipt as a download, not inline', function () {
    Storage::disk('local')->put('payment-receipts/a.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/a.pdf', 'receipt_disk' => 'local']);

    $res = $this->actingAs(orAdmin())->get(route('admin.shop.payments.receipt', $payment));

    $res->assertOk();
    expect($res->headers->get('Content-Disposition'))->toStartWith('attachment');
});

it('keeps the receipt away from the paying customer and from guests', function () {
    Storage::disk('local')->put('payment-receipts/a.png', 'x');
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/a.png', 'receipt_disk' => 'local']);
    $url = route('admin.shop.payments.receipt', $payment);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($payment->user)->get($url)->assertRedirect(route('login'));
});

it('answers 404 when there is no receipt or the file is gone', function () {
    $admin = orAdmin();

    $none = orOfflinePayment();
    $gone = orOfflinePayment(['receipt_path' => 'payment-receipts/gone.png', 'receipt_disk' => 'local']);

    $this->actingAs($admin)->get(route('admin.shop.payments.receipt', $none))->assertNotFound();
    $this->actingAs($admin)->get(route('admin.shop.payments.receipt', $gone))->assertNotFound();
});

it('never turns the receipt path into an arbitrary file read', function () {
    Storage::disk('local')->put('secret.txt', 'top-secret');
    Storage::disk('local')->put('payment-receipts/ok.png', 'x');
    $admin = orAdmin();

    foreach (['secret.txt', 'payment-receipts/../secret.txt', 'payment-receipts\\..\\secret.txt'] as $path) {
        $payment = orOfflinePayment(['receipt_path' => $path, 'receipt_disk' => 'local']);
        $this->actingAs($admin)->get(route('admin.shop.payments.receipt', $payment))->assertNotFound();
    }

    $bogusDisk = orOfflinePayment(['receipt_path' => 'payment-receipts/ok.png', 'receipt_disk' => 'no-such-disk']);
    $this->actingAs($admin)->get(route('admin.shop.payments.receipt', $bogusDisk))->assertNotFound();
});

it('still finds a legacy receipt that sits on the public disk', function () {
    Storage::disk('public')->put('payment-receipts/old.png', 'x');
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/old.png']);

    $this->actingAs(orAdmin())->get(route('admin.shop.payments.receipt', $payment))->assertOk();
});

it('moves legacy receipts off the public disk and relinks their payments', function () {
    Storage::disk('public')->put('payment-receipts/old.png', 'receipt-bytes');
    Storage::disk('public')->put('payment-receipts/orphan.jpg', 'orphan-bytes');
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/old.png']);

    $this->artisan('shop:secure-offline-receipts')->assertSuccessful();

    Storage::disk('public')->assertMissing('payment-receipts/old.png');
    Storage::disk('public')->assertMissing('payment-receipts/orphan.jpg');
    expect(Storage::disk('local')->get('payment-receipts/old.png'))->toBe('receipt-bytes')
        ->and(Storage::disk('local')->get('payment-receipts/orphan.jpg'))->toBe('orphan-bytes')
        ->and($payment->fresh()->gateway_data['receipt_disk'])->toBe('local');

    // تکرارپذیر: اجرای دوم کاری نمی‌کند و چیزی را خراب نمی‌کند
    $this->artisan('shop:secure-offline-receipts')->assertSuccessful();
    $this->actingAs(orAdmin())->get(route('admin.shop.payments.receipt', $payment))->assertOk();
});

it('changes nothing on a dry run', function () {
    Storage::disk('public')->put('payment-receipts/old.png', 'x');
    $payment = orOfflinePayment(['receipt_path' => 'payment-receipts/old.png']);

    $this->artisan('shop:secure-offline-receipts', ['--dry-run' => true])->assertSuccessful();

    Storage::disk('public')->assertExists('payment-receipts/old.png');
    Storage::disk('local')->assertMissing('payment-receipts/old.png');
    expect($payment->fresh()->gateway_data)->not->toHaveKey('receipt_disk');
});

it('refuses to "secure" receipts onto the public disk', function () {
    config(['payment.gateways.offline.receipt_disk' => 'public']);
    Storage::disk('public')->put('payment-receipts/old.png', 'x');

    $this->artisan('shop:secure-offline-receipts')->assertFailed();
    Storage::disk('public')->assertExists('payment-receipts/old.png');
});

it('links the receipt from the admin order page', function () {
    Storage::disk('local')->put('payment-receipts/a.png', 'x');
    $payment = orOfflinePayment([
        'receipt_path' => 'payment-receipts/a.png', 'receipt_disk' => 'local',
        'account_number' => '998877', 'transfer_date' => '۱۴۰۵/۰۹/۱۵',
    ]);

    $this->actingAs(orAdmin())
        ->get(route('admin.shop.orders.show', $payment->order_id))
        ->assertOk()
        ->assertSee(route('admin.shop.payments.receipt', $payment), false)
        ->assertSee('998877')
        ->assertDontSee('/storage/payment-receipts/', false);
});

it('shows approve and reject on the admin order page while the receipt waits', function () {
    [$customer, $payment] = orCheckoutOffline();
    orUpload($customer, $payment);
    $admin = orAdmin();

    $this->actingAs($admin)->get(route('admin.shop.orders.show', $payment->fresh()->order_id))
        ->assertOk()
        ->assertSee(route('admin.shop.payments.approve', $payment), false)
        ->assertSee(route('admin.shop.payments.reject', $payment), false);

    $this->actingAs($admin)->get(route('admin.shop.orders.index', ['payment_status' => 'awaiting_review']))
        ->assertOk()
        ->assertSee(Order::find($payment->fresh()->order_id)->order_number);

    app(OfflinePaymentReviewService::class)->approve($payment->fresh());

    $this->actingAs($admin)->get(route('admin.shop.orders.show', $payment->fresh()->order_id))
        ->assertOk()
        ->assertDontSee(route('admin.shop.payments.approve', $payment), false);
});
