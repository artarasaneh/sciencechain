<?php

namespace Modules\Shop\Contracts;

use Illuminate\Http\Request;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

interface PaymentGatewayInterface
{
    /**
     * شروع پرداخت — بازگشت URL ریدایرکت به درگاه
     */
    public function initiate(Payment $payment): PaymentResponse;

    /**
     * تایید پرداخت پس از برگشت مشتری از درگاه
     */
    public function verify(Request $request, Payment $payment): VerifyResponse;

    /**
     * استرداد وجه
     */
    public function refund(Payment $payment, int $amount): bool;

    /**
     * نام یکتای درگاه (مثل zarinpal, idpay)
     */
    public function getGatewayName(): string;
}
