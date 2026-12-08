<?php

namespace Modules\Academy\Listeners;

use Closure;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Services\EnrollmentService;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Events\ReturnRefunded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Refund;
use Modules\Shop\Services\OrderService;

/**
 * پل فروشگاه ← دسترسی دوره. فقط وقتی فایل‌های ماژول فروشگاه هست ثبت می‌شود
 * (`AcademyServiceProvider::bootShopBridge`).
 *
 * سفارش از دو راه «پرداخت‌شده» می‌شود و هر دو پوشش داده شده‌اند:
 * - درگاه آنلاین: `PaymentSucceeded` ← شنونده‌ی صف‌دار فروشگاه سفارش را می‌سازد ← `OrderPlaced`
 *   (پرداخت‌شده). در لحظه‌ی `PaymentSucceeded` هنوز سفارشی نیست، پس ثبت‌نام از `OrderPlaced` می‌آید.
 * - کارت‌به‌کارت: سفارش پرداخت‌نشده ساخته می‌شود (`OrderPlaced` بی‌اثر)، و بعد از تأیید فیش
 *   `PaymentSucceeded` با سفارشِ حالا پرداخت‌شده می‌رسد.
 *
 * لغو یا استرداد کامل ⇒ دسترسی همان سفارش لغو می‌شود. استرداد جزئی دسترسی را نمی‌گیرد (اگر لازم
 * شد، مدیر دستی لغو می‌کند). مرجوعیِ یک قلم که پولش برگشته (`ReturnRefunded`، ۲۰۲۶-۱۲-۰۸) فقط دسترسی
 * دوره‌ی همان قلم را می‌بندد، با هر مبلغ و روش استردادی.
 *
 * سفارشی که همه‌ی اقلامش دوره است، بعد از دادن دسترسی «تکمیل شده» می‌شود (۲۰۲۶-۱۲-۰۸) بی ایمیل
 * دوم به مشتری؛ از آن به بعد «مرجوع شده» در پنل دسترسی را می‌بندد (`OrderStateMachine::allowedFor()`).
 * سفارشی که کنار دوره کالای دیگری هم دارد در «در حال پردازش» می‌ماند تا مدیر باقی‌اش را تحویل دهد.
 *
 * عمداً هم‌زمان (نه صف‌دار) است تا دانشجو بلافاصله بعد از پرداخت دوره را ببیند، و هر کارش بعد از
 * commit تراکنش فروشگاه و داخل try اجرا می‌شود: خطای ثبت‌نام هرگز نباید ثبت یک سفارش پرداخت‌شده
 * را برگرداند (`OrderPlaced` داخل تراکنش `OrderService::createFromPayment` شلیک می‌شود).
 */
class ShopEnrollmentSync
{
    /**
     * @param  EnrollmentService  $enrollments
     */
    public function __construct(private readonly EnrollmentService $enrollments) {}

    /**
     * سفارش ثبت شد (پرداخت درگاه آنلاین، یا سفارش در انتظار کارت‌به‌کارت که بی‌اثر می‌ماند).
     *
     * @param  OrderPlaced  $event
     * @return void
     */
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $orderId = (int) $event->order->getKey();
        $this->afterCommit(fn () => $this->enrollForOrder($orderId));
    }

    /**
     * پرداخت موفق: فقط وقتی سفارش از قبل وجود دارد (تأیید فیش کارت‌به‌کارت).
     *
     * @param  PaymentSucceeded  $event
     * @return void
     */
    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $orderId = (int) ($event->payment->order_id ?? 0);
        if ($orderId === 0) {
            return;
        }
        $this->afterCommit(fn () => $this->enrollForOrder($orderId));
    }

    /**
     * تغییر وضعیت سفارش: لغو یا مسترد ⇒ لغو دسترسی همان سفارش.
     *
     * @param  OrderStatusChanged  $event
     * @return void
     */
    public function handleStatusChanged(OrderStatusChanged $event): void
    {
        if (! in_array($event->toStatus, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)) {
            return;
        }
        $orderId = (int) $event->order->getKey();
        $reason = 'order_' . $event->toStatus;
        $this->afterCommit(fn () => $this->enrollments->revokeForOrder($orderId, $reason));
    }

    /**
     * استرداد: فقط وقتی جمع استردادهای تکمیل‌شده به کل مبلغ پرداخت رسیده باشد.
     *
     * @param  PaymentRefunded  $event
     * @return void
     */
    public function handleRefunded(PaymentRefunded $event): void
    {
        $payment = $event->payment;
        $orderId = (int) ($payment->order_id ?? 0);
        if ($orderId === 0) {
            return;
        }

        $this->afterCommit(function () use ($payment, $orderId) {
            $refunded = (int) Refund::query()
                ->where('payment_id', $payment->getKey())
                ->where('status', Refund::STATUS_COMPLETED)
                ->sum('amount');
            if ($refunded >= (int) $payment->amount) {
                $this->enrollments->revokeForOrder($orderId, 'refunded');
            }
        });
    }

    /**
     * مرجوعیِ یک قلم که پولش برگشته: دسترسی دوره‌ی همان قلم بسته می‌شود (۲۰۲۶-۱۲-۰۸).
     *
     * @param  ReturnRefunded  $event
     * @return void
     */
    public function handleReturnRefunded(ReturnRefunded $event): void
    {
        $return = $event->returnRequest;
        $orderId = (int) $return->order_id;
        $productId = (int) OrderItem::query()->whereKey($return->order_item_id)->value('product_id');
        if ($orderId === 0 || $productId === 0) {
            return;
        }

        $this->afterCommit(fn () => $this->enrollments->revokeForOrderProduct($orderId, $productId, 'return_refunded'));
    }

    /**
     * ثبت‌نام در همه‌ی دوره‌هایی که محصولشان در یک سفارش پرداخت‌شده است.
     *
     * @param  int  $orderId
     * @return void
     */
    private function enrollForOrder(int $orderId): void
    {
        /** @var Order|null $order */
        $order = Order::query()->with('items')->find($orderId);
        if ($order === null || ! $order->isPaid() || ! $order->user_id) {
            return;
        }

        $productIds = $order->items->pluck('product_id')->filter()->unique()->values();
        if ($productIds->isEmpty()) {
            return;
        }
        $courses = Course::query()->whereIn('product_id', $productIds)->get()->keyBy('product_id');
        // مبلغ واقعی هر دوره بعد از سهمش از کوپن سفارش (کوپن ۱۰۰٪ ⇐ صفر)؛ جمع قلم پیش از کوپن است
        $paid = $order->paidAmountsByItem();

        foreach ($order->items as $item) {
            $course = $courses->get($item->product_id);
            if ($course === null) {
                continue;
            }
            $this->enrollments->enroll((int) $order->user_id, $course, CourseEnrollment::SOURCE_PURCHASE, [
                'order_id'    => (int) $order->getKey(),
                'amount_paid' => $paid[(int) $item->getKey()] ?? (int) $item->total,
            ]);
        }

        $this->completeIfOnlyCourses($order, $courses);
    }

    /**
     * سفارشِ تماماً دوره که دسترسی‌اش همین الان داده شد ⇒ «تکمیل شده»، بی ایمیل دوم (مشتری ایمیل ثبت سفارش
     * یا تأیید فیش را همین لحظه گرفته). فقط از «در حال پردازش»: اجرای دوباره (رویداد تکراری) کاری نمی‌کند.
     *
     * @param  Order  $order
     * @param  \Illuminate\Support\Collection<int, Course>  $courses  دوره‌ها به کلید شناسه‌ی محصول
     * @return void
     */
    private function completeIfOnlyCourses(Order $order, $courses): void
    {
        if ($order->status !== Order::STATUS_PROCESSING
            || $order->items->isEmpty()
            || ! $order->items->every(fn ($item) => $item->product_id !== null && $courses->has($item->product_id))) {
            return;
        }

        app(OrderService::class)->changeStatus($order, Order::STATUS_COMPLETED, 'دسترسی دوره داده شد.', false);
    }

    /**
     * اجرای کار بعد از commit تراکنش جاری (یا همین حالا اگر تراکنشی باز نیست)، بدون اینکه
     * خطایش به فروشگاه برسد.
     *
     * @param  Closure  $work
     * @return void
     */
    private function afterCommit(Closure $work): void
    {
        DB::afterCommit(function () use ($work) {
            try {
                $work();
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
