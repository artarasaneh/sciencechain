<?php

namespace Modules\Shop\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Listeners\Concerns\SendsInCustomerLocale;
use Modules\Shop\Mail\PaymentSuccessfulMail;
use Modules\Shop\Mail\PaymentFailedMail;

class SendPaymentNotification implements ShouldQueue
{
    use InteractsWithQueue, SendsInCustomerLocale;

    public string $queue = 'notifications';

    public function handleSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;
        $user    = $payment->user;

        // سفارش رایگان (۰ تومان) پرداختی نداشته؛ ایمیل «سفارش ثبت شد» کافی است
        if (! $user?->email || (int) $payment->amount <= 0) {
            return;
        }

        $this->inLocale($this->paymentLocale($payment), fn () => Mail::to($user->email)
            ->send(new PaymentSuccessfulMail($payment)));
    }

    public function handleFailed(PaymentFailed $event): void
    {
        $payment = $event->payment;
        $user    = $payment->user;

        if (! $user?->email) {
            return;
        }

        $this->inLocale($this->paymentLocale($payment), fn () => Mail::to($user->email)
            ->send(new PaymentFailedMail($payment, $event->reason)));
    }

    /**
     * زبان پرداخت؛ برای پرداخت‌های قبل از این نسخه (`locale` خالی) از سفارش خوانده می‌شود.
     */
    private function paymentLocale(\Modules\Shop\Models\Payment $payment): ?string
    {
        return $payment->locale ?: $payment->order?->locale;
    }
}
