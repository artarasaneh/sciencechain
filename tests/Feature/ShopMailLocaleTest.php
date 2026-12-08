<?php

use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderShipped;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Listeners\SendOrderNotification;
use Modules\Shop\Listeners\SendPaymentNotification;
use Modules\Shop\Mail\OrderPlacedMail;
use Modules\Shop\Mail\OrderShippedMail;
use Modules\Shop\Mail\OrderStatusChangedMail;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Translation\Models\Language;
use Modules\Translation\Support\Locales;

/**
 * ایمیل‌های فروشگاه در زبان مشتری — ۲۰۲۶-۱۱-۲۷.
 *
 * عنوان و بدنه‌ی هر پنج ایمیل سفارش/پرداخت مستقیم فارسی نوشته شده بود، و چون شنونده‌ها
 * `ShouldQueue` هستند `app()->getLocale()` در لحظه‌ی ارسال زبان کارگر صف است نه مشتری.
 */

beforeEach(function () {
    config(['mail.default' => 'array']);
    Cache::forget('active_modules');
    foreach ([['shop', 'فروشگاه‌ساز', 'modules/Shop'], ['translation', 'چندزبانگی', 'modules/Translation']] as [$slug, $name, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    foreach (glob(base_path('modules/Translation/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    if (! Schema::hasColumn('orders', 'locale')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(\App\Modules\ModuleManager::class)->loadActive();
    Locales::flush();

    Language::updateOrCreate(['code' => 'en'], [
        'url_prefix' => 'en', 'name' => 'انگلیسی', 'native_name' => 'English',
        'locale' => 'en_US', 'hreflang' => 'en', 'direction' => 'ltr', 'flag' => '🇬🇧',
        'is_default' => false, 'is_active' => true, 'order_column' => 1,
    ]);
    Locales::flush();
});

/**
 * عنوان ایمیل‌هایی که واقعاً فرستاده شدند.
 *
 * عمداً `Mail::fake()` نیست: fake هیچ‌وقت Mailable را render نمی‌کند و `envelope()` را
 * در لحظه‌ی assert صدا می‌زند ⇒ زبان آن‌موقع دیگر برگشته و تست چیزی را که در عمل اتفاق
 * می‌افتد نمی‌سنجد. transport ‏`array` مسیر واقعی ارسال را طی می‌کند.
 */
function smlSentSubjects(): array
{
    return collect(Mail::mailer()->getSymfonyTransport()->messages())
        ->map(fn ($sent) => $sent->getOriginalMessage()->getSubject())
        ->all();
}

/** سفارش واقعی با زبان دلخواه و یک کاربر دارای ایمیل. */
function smlOrder(?string $locale, array $extra = []): Order
{
    $user = User::factory()->create();

    return Order::create(array_merge([
        'order_number'   => 'ORD-' . uniqid(),
        'user_id'        => $user->id,
        'locale'         => $locale,
        'status'         => Order::STATUS_PROCESSING,
        'payment_status' => Order::PAYMENT_PAID,
        'subtotal'       => 100000,
        'total'          => 100000,
    ], $extra));
}

it('کلیدهای fa و en فایل ایمیل‌ها دقیقاً یکسان‌اند', function () {
    $flatten = function (array $items, string $prefix = '') use (&$flatten) {
        $keys = [];
        foreach ($items as $key => $value) {
            $full = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            $keys = array_merge($keys, is_array($value) ? $flatten($value, $full) : [$full]);
        }

        return $keys;
    };

    $fa = $flatten(require base_path('modules/Shop/Resources/lang/fa/mail.php'));
    $en = $flatten(require base_path('modules/Shop/Resources/lang/en/mail.php'));
    sort($fa);
    sort($en);

    expect($en)->toBe($fa);
});

it('عنوان و بدنه‌ی ایمیل «سفارش ثبت شد» به زبان جاری ترجمه می‌شود', function () {
    $order = smlOrder('en');

    app()->setLocale('en');
    $mail = new OrderPlacedMail($order);

    expect($mail->envelope()->subject)->toBe('Your order is placed — ' . $order->order_number)
        ->and($mail->render())->toContain('Your order is placed')
        ->and($mail->render())->not->toContain('سفارش شما ثبت شد');

    app()->setLocale('fa');
    expect((new OrderPlacedMail($order))->envelope()->subject)
        ->toBe('سفارش شما ثبت شد — ' . $order->order_number);
});

it('جهت نوشتار ایمیل از زبان گرفته می‌شود', function () {
    $order = smlOrder('en');

    app()->setLocale('en');
    expect((new OrderPlacedMail($order))->render())->toContain('dir="ltr"');

    app()->setLocale('fa');
    expect((new OrderPlacedMail($order))->render())->toContain('dir="rtl"');
});

it('برچسب وضعیت در ایمیل تغییر وضعیت ترجمه می‌شود ولی برچسب پنل مدیریت دست‌نخورده می‌ماند', function () {
    $order = smlOrder('en');

    app()->setLocale('en');
    $mail = new OrderStatusChangedMail($order, 'processing', 'shipped');

    expect($mail->envelope()->subject)->toBe("Order {$order->order_number} status: Shipped")
        ->and($mail->render())->toContain('Shipped')
        // `Order::statusLabel()` که پنل مدیریت از آن استفاده می‌کند هنوز فارسی است
        ->and(Order::statusLabel('shipped'))->toBe('ارسال شده');
});

it('ایمیل سفارش در زبان ذخیره‌شده‌ی سفارش فرستاده می‌شود، نه زبان کارگر صف', function () {
    $order = smlOrder('en', ['tracking_code' => 'TRK-1']);

    // کارگر صف فارسی است
    app()->setLocale('fa');

    (new SendOrderNotification())->handlePlaced(new OrderPlaced($order));
    (new SendOrderNotification())->handleShipped(new OrderShipped($order));
    // «ارسال شده» ایمیل تغییر وضعیت جدا ندارد (۲۰۲۶-۱۲-۰۸)، پس تغییر وضعیت با «تحویل داده شده»
    (new SendOrderNotification())->handleStatusChanged(new OrderStatusChanged($order, 'shipped', 'delivered', ''));

    // زبان بعد از ارسال برمی‌گردد
    expect(app()->getLocale())->toBe('fa');

    expect(smlSentSubjects())->toBe([
        'Your order is placed — ' . $order->order_number,
        'Order ' . $order->order_number . ' has shipped',
        'Order ' . $order->order_number . ' status: Delivered',
    ]);
});

it('سفارش بدون زبان ذخیره‌شده همان زبان جاری را می‌گیرد (سایت‌های قبلی دست‌نخورده)', function () {
    $order = smlOrder(null);

    app()->setLocale('fa');
    (new SendOrderNotification())->handlePlaced(new OrderPlaced($order));

    expect(smlSentSubjects())->toBe(['سفارش شما ثبت شد — ' . $order->order_number]);
});

it('زبانی که جزو زبان‌های فعال نیست نادیده گرفته می‌شود', function () {
    $order = smlOrder('de');

    app()->setLocale('fa');
    (new SendOrderNotification())->handlePlaced(new OrderPlaced($order));

    expect(app()->getLocale())->toBe('fa')
        ->and(smlSentSubjects())->toBe(['سفارش شما ثبت شد — ' . $order->order_number]);
});

it('ایمیل پرداخت از زبان خودِ پرداخت استفاده می‌کند', function () {
    $user = User::factory()->create();
    $payment = Payment::create([
        'user_id' => $user->id, 'locale' => 'en', 'gateway' => 'zarinpal',
        'amount' => 100000, 'currency' => 'IRR', 'status' => Payment::STATUS_COMPLETED,
        'payment_ref' => 'REF-' . uniqid(),
    ]);

    app()->setLocale('fa');
    (new SendPaymentNotification())->handleSucceeded(new PaymentSucceeded($payment));
    (new SendPaymentNotification())->handleFailed(new PaymentFailed($payment, 'card declined'));

    expect(smlSentSubjects())->toBe(['Your payment went through', 'Payment failed'])
        ->and(app()->getLocale())->toBe('fa');
});

it('پرداخت قدیمی بدون زبان، زبان را از سفارشش می‌گیرد', function () {
    $order = smlOrder('en');
    $payment = Payment::create([
        'order_id' => $order->id, 'user_id' => $order->user_id, 'locale' => null,
        'gateway' => 'zarinpal', 'amount' => 100000, 'currency' => 'IRR',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'REF-' . uniqid(),
    ]);

    app()->setLocale('fa');
    (new SendPaymentNotification())->handleSucceeded(new PaymentSucceeded($payment));

    expect(smlSentSubjects())->toBe(['Your payment went through']);
});

it('زبان لحظه‌ی ثبت روی سفارش و پرداخت ذخیره می‌شود', function () {
    expect(Schema::hasColumn('orders', 'locale'))->toBeTrue()
        ->and(Schema::hasColumn('payments', 'locale'))->toBeTrue()
        ->and(in_array('locale', (new Order())->getFillable(), true))->toBeTrue()
        ->and(in_array('locale', (new Payment())->getFillable(), true))->toBeTrue();

    // سرویس‌ها زبان لحظه‌ی ثبت را می‌نویسند (ساخت واقعی سفارش به سبد/درگاه وابسته است)
    expect(file_get_contents(base_path('modules/Shop/Services/OrderService.php')))
        ->toContain("'locale'         => app()->getLocale()")
        ->and(file_get_contents(base_path('modules/Shop/Services/PaymentService.php')))
        ->toContain("'locale'      => app()->getLocale()");
});
