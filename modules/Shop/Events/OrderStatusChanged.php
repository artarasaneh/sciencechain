<?php

namespace Modules\Shop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\Order;

class OrderStatusChanged
{
    use Dispatchable, SerializesModels;

    /**
     * @param  bool  $notifyCustomer  تیک «ارسال ایمیل اطلاع‌رسانی به مشتری» در پنل؛ فقط ایمیل
     *                                مشتری را تعیین می‌کند، نه کار شنونده‌های دیگر.
     */
    public function __construct(
        public readonly Order  $order,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly string $comment = '',
        public readonly bool   $notifyCustomer = true,
    ) {}
}
