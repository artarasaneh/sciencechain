<?php

namespace Modules\Shop\Payments\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

/**
 * پرداخت آفلاین — انتقال بانکی با آپلود رسید
 * تایید توسط ادمین انجام می‌شود
 */
class OfflineGateway implements PaymentGatewayInterface
{
    /** @inheritDoc */
    public function initiate(Payment $payment): PaymentResponse
    {
        $payment->update([
            'status'       => Payment::STATUS_PROCESSING,
            'initiated_at' => now(),
        ]);

        // ریدایرکت به صفحه آپلود رسید (نه درگاه خارجی)
        return PaymentResponse::success(
            redirectUrl: route('shop.payment.offline.form', ['payment_ref' => $payment->payment_ref]),
        );
    }

    /**
     * آپلود رسید و منتظر تایید ادمین ماندن
     * @inheritDoc
     */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $request->file('receipt')?->store('payment-receipts', 'public');

        $payment->update([
            'gateway_data' => array_merge($payment->gateway_data ?? [], [
                'receipt_path'  => $path,
                'account_number'=> $request->input('account_number', ''),
                'transfer_date' => $request->input('transfer_date', ''),
                'submitted_at'  => now()->toDateTimeString(),
            ]),
            // وضعیت processing — تا تایید ادمین تغییر نمی‌کند
        ]);

        // پیام موفقیت بدون تایید واقعی
        return VerifyResponse::success(
            transactionId: "OFFLINE-{$payment->payment_ref}",
            refId:         '',
            gatewayData:   ['status' => 'awaiting_admin_approval'],
        );
    }

    /** @inheritDoc */
    public function refund(Payment $payment, int $amount): bool
    {
        // استرداد آفلاین — دستی توسط ادمین
        return false;
    }

    public function getGatewayName(): string
    {
        return 'offline';
    }
}
