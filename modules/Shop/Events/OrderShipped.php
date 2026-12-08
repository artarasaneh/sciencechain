<?php

namespace Modules\Shop\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\Order;

class OrderShipped
{
    use Dispatchable, SerializesModels;

    /**
     * @param  bool    $notifyCustomer  همان تیک اطلاع‌رسانی تغییر وضعیت (`OrderStatusChanged`).
     * @param  string  $comment         یادداشت همان تغییر وضعیت (۲۰۲۶-۱۲-۰۸): ایمیل «ارسال شد» تنها ایمیلِ این تغییر است
     *                                  و یادداشت مدیر را هم می‌برد.
     */
    public function __construct(
        public readonly Order  $order,
        public readonly bool   $notifyCustomer = true,
        public readonly string $comment = '',
    ) {}
}
