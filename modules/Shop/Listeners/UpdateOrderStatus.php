<?php

namespace Modules\Shop\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Services\OrderService;

class UpdateOrderStatus implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'default';

    public function __construct(private readonly OrderService $orderService) {}

    /**
     * پرداخت موفق — ساخت سفارش از Cart
     */
    public function handleSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;

        try {
            $this->orderService->createFromPayment($payment);
        } catch (\Throwable $e) {
            Log::error('OrderService::createFromPayment failed', [
                'payment_id'  => $payment->id,
                'payment_ref' => $payment->payment_ref,
                'error'       => $e->getMessage(),
            ]);
            $this->fail($e);
        }
    }

    /**
     * پرداخت شکست خورد — اگر سفارش pending وجود داشت لغو کن
     */
    public function handleFailed(PaymentFailed $event): void
    {
        $orderId = $event->payment->order_id;
        if (! $orderId) {
            return;
        }

        $order = Order::find($orderId);
        if ($order?->isPending()) {
            try {
                $this->orderService->cancel($order, 'پرداخت ناموفق بود.');
            } catch (\Throwable $e) {
                Log::warning('Could not cancel order on payment failure', [
                    'order_id' => $orderId,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * استرداد — به‌روزرسانی payment_status سفارش
     */
    public function handleRefunded(PaymentRefunded $event): void
    {
        $orderId = $event->payment->order_id;
        if (! $orderId) {
            return;
        }

        Order::where('id', $orderId)->update(['payment_status' => Order::PAYMENT_REFUNDED]);
    }
}
