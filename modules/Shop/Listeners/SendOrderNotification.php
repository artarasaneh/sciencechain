<?php

namespace Modules\Shop\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderShipped;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Mail\OrderPlacedMail;
use Modules\Shop\Mail\OrderShippedMail;
use Modules\Shop\Listeners\Concerns\SendsInCustomerLocale;
use Modules\Shop\Mail\OrderStatusChangedMail;
use Modules\Shop\Models\Order;

class SendOrderNotification implements ShouldQueue
{
    use InteractsWithQueue, SendsInCustomerLocale;

    public string $queue = 'notifications';

    public function handlePlaced(OrderPlaced $event): void
    {
        $email = $event->order->user?->email;
        if ($email) {
            $this->inLocale($event->order->locale, fn () => Mail::to($email)
                ->send(new OrderPlacedMail($event->order)));
        }
    }

    /**
     * ایمیل تغییر وضعیت. «ارسال شده» را نمی‌فرستد (۲۰۲۶-۱۲-۰۸): همان تغییر `OrderShipped` را هم شلیک می‌کند و ایمیل
     * «ارسال شد» (با کد رهگیری و یادداشت) تنها ایمیلش است؛ پیش از این مشتری برای یک ارسال دو ایمیل می‌گرفت.
     *
     * @param  OrderStatusChanged  $event
     * @return void
     */
    public function handleStatusChanged(OrderStatusChanged $event): void
    {
        if (! $event->notifyCustomer || $event->toStatus === Order::STATUS_SHIPPED) {
            return;
        }

        $email = $event->order->user?->email;
        if ($email) {
            $this->inLocale($event->order->locale, fn () => Mail::to($email)->send(
                new OrderStatusChangedMail(
                    $event->order,
                    $event->fromStatus,
                    $event->toStatus,
                    $event->comment,
                )
            ));
        }
    }

    public function handleShipped(OrderShipped $event): void
    {
        if (! $event->notifyCustomer) {
            return;
        }

        $email = $event->order->user?->email;
        if ($email) {
            $this->inLocale($event->order->locale, fn () => Mail::to($email)
                ->send(new OrderShippedMail($event->order, $event->comment)));
        }
    }
}
