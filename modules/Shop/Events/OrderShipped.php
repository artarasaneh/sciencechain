<?php

namespace Modules\Shop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\Order;

class OrderShipped
{
    use Dispatchable, SerializesModels;

    /**
     * @param  bool  $notifyCustomer  همان تیک اطلاع‌رسانی تغییر وضعیت (`OrderStatusChanged`).
     */
    public function __construct(
        public readonly Order $order,
        public readonly bool  $notifyCustomer = true,
    ) {}
}
