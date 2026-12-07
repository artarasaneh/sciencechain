<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use RuntimeException;

/**
 * چرخه‌ی پرداخت کارت‌به‌کارت: ثبت فیش ⇒ سفارش «در انتظار» ⇒ تأیید یا رد ادمین.
 *
 * تا پیش از `approve()` نه پرداخت completed است و نه سفارش paid ⇒
 * `DigitalDeliveryService` (که فقط `payment_status = paid` را می‌شناسد) هیچ
 * دانلودی باز نمی‌کند.
 */
class OfflinePaymentReviewService
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * سفارش «در انتظار» برای فیشی که همین الان ثبت شد — یک‌بار برای هر پرداخت.
     *
     * باید **پیش از خالی‌شدن سبد** صدا زده شود: اقلام از سبد خوانده می‌شوند و
     * سبدِ کاربر بعداً دوباره پر می‌شود. موجودی همین‌جا رزرو و `cart_id` از
     * پرداخت برداشته می‌شود تا `StockReservation` موقع تأیید، موجودیِ سبدِ
     * *فعلی* کاربر را کم نکند؛ رد شدن (`cancel()`) همین رزرو را برمی‌گرداند.
     *
     * @throws \Throwable
     */
    public function openOrder(Payment $payment): Order
    {
        if ($payment->order_id && $order = Order::find($payment->order_id)) {
            return $order;
        }

        return DB::transaction(function () use ($payment) {
            $order = $this->orders->createFromPayment($payment, paid: false);

            foreach ($order->items()->with('product', 'variation')->get() as $item) {
                if ($item->variation) {
                    if ($item->variation->manage_stock) {
                        $item->variation->decrement('stock', $item->quantity);
                    }
                } elseif ($item->product?->manage_stock) {
                    $item->product->decrement('stock', $item->quantity);
                }
            }

            $data = $payment->fresh()->gateway_data ?? [];
            $payment->update(['gateway_data' => Arr::except($data, ['cart_id']) + [
                'order_cart_id' => $data['cart_id'] ?? null,
            ]]);

            return $order;
        });
    }

    /** تأیید فیش: پرداخت کامل، سفارش پرداخت‌شده، دانلود باز. */
    public function approve(Payment $payment, ?int $adminId = null): Payment
    {
        $payment = DB::transaction(function () use ($payment, $adminId) {
            [$payment, $order] = $this->lockForReview($payment);

            $payment->update([
                'status'         => Payment::STATUS_COMPLETED,
                'transaction_id' => "OFFLINE-{$payment->payment_ref}",
                'paid_at'        => now(),
                'error_message'  => null,
                'gateway_data'   => array_merge($payment->gateway_data ?? [], [
                    'status' => 'approved',
                    'review' => ['decision' => 'approved', 'by' => $adminId, 'at' => now()->toDateTimeString()],
                ]),
            ]);

            $order->update(['payment_status' => Order::PAYMENT_PAID]);
            $this->orders->changeStatus($order, Order::STATUS_PROCESSING, 'فیش کارت‌به‌کارت تأیید شد.', true, $adminId);

            return $payment;
        });

        // بعد از commit: شنونده‌های صف‌دار باید وضعیت نهایی را ببینند
        event(new PaymentSucceeded($payment));

        return $payment;
    }

    /** رد فیش: پرداخت ناموفق، سفارش لغو و موجودی برمی‌گردد. */
    public function reject(Payment $payment, string $reason, ?int $adminId = null): Payment
    {
        $payment = DB::transaction(function () use ($payment, $reason, $adminId) {
            [$payment, $order] = $this->lockForReview($payment);

            $payment->update([
                'status'        => Payment::STATUS_FAILED,
                'error_message' => $reason,
                'gateway_data'  => array_merge($payment->gateway_data ?? [], [
                    'status' => 'rejected',
                    'review' => ['decision' => 'rejected', 'by' => $adminId, 'at' => now()->toDateTimeString(), 'reason' => $reason],
                ]),
            ]);

            $this->orders->cancel($order, "فیش کارت‌به‌کارت رد شد: {$reason}", $adminId);

            return $payment;
        });

        event(new PaymentFailed($payment, $reason));

        return $payment;
    }

    /**
     * قفل ردیف‌ها تا دو کلیک هم‌زمان (یا دو ادمین) یک فیش را دوبار بررسی نکنند.
     *
     * @return array{0: Payment, 1: Order}
     */
    private function lockForReview(Payment $payment): array
    {
        /** @var Payment $locked */
        $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

        if ($locked->gateway !== 'offline' || ! $locked->isAwaitingReview()) {
            throw new RuntimeException('این پرداخت در انتظار بررسی فیش نیست.');
        }

        $order = $locked->order_id ? Order::whereKey($locked->order_id)->lockForUpdate()->first() : null;

        if (! $order || $order->status !== Order::STATUS_PENDING) {
            throw new RuntimeException('سفارش این پرداخت دیگر در انتظار نیست (احتمالاً لغو شده).');
        }

        return [$locked, $order];
    }
}
