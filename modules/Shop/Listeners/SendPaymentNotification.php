<?php

namespace Modules\Shop\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Mail\PaymentSuccessfulMail;
use Modules\Shop\Mail\PaymentFailedMail;

class SendPaymentNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handleSucceeded(PaymentSucceeded $event): void
    {
        $payment = $event->payment;
        $user    = $payment->user;

        if (! $user?->email) {
            return;
        }

        Mail::to($user->email)->send(new PaymentSuccessfulMail($payment));
    }

    public function handleFailed(PaymentFailed $event): void
    {
        $payment = $event->payment;
        $user    = $payment->user;

        if (! $user?->email) {
            return;
        }

        Mail::to($user->email)->send(new PaymentFailedMail($payment, $event->reason));
    }
}
