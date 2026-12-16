<?php

namespace Modules\MultiVendor\Listeners;

use Modules\MultiVendor\Services\VendorSaleService;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;

/**
 * ورودی‌های رویدادیِ {@see VendorSaleService} — چرایی سه ورودی همان‌جاست.
 *
 * عمداً **هم‌زمان** (نه ShouldQueue): `OrderPlaced` داخل تراکنشِ ساخت سفارش
 * می‌آید و کمیسیون باید با همان تراکنش commit یا rollback شود.
 */
class RecordVendorSale
{
    public function __construct(private readonly VendorSaleService $sales) {}

    /** سفارش تازه: فروشنده همیشه؛ کمیسیون اگر همان لحظه پرداخت‌شده است */
    public function handleOrderPlaced(OrderPlaced $event): void
    {
        $this->sales->recordPaid($event->order);
    }

    /** پرداختی که سفارشش از قبل بود و با query builder پرداخت‌شده شد (بی‌رویداد مدل) */
    public function handlePaymentSucceeded(PaymentSucceeded $event): void
    {
        $orderId = $event->payment->fresh()?->order_id;

        if ($orderId && $order = Order::find($orderId)) {
            $this->sales->recordPaid($order);
        }
    }

    public function handlePaymentRefunded(PaymentRefunded $event): void
    {
        if ($event->payment->order_id && $order = Order::find($event->payment->order_id)) {
            $this->sales->reverse($order);
        }
    }

    public function handleStatusChanged(OrderStatusChanged $event): void
    {
        if (in_array($event->toStatus, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)) {
            $this->sales->reverse($event->order);
        }
    }
}
