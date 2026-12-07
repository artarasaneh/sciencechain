<?php

namespace Modules\Shop\Payments\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\OfflineReceipts;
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
     * ثبت فیش — پرداخت نیست، فقط ادعای پرداخت است.
     *
     * 🐛 قبلاً `VerifyResponse::success()` برمی‌گرداند ⇒ `PaymentService` پرداخت
     * را completed و سفارش را paid می‌کرد و دانلود محصول دیجیتال فوراً باز
     * می‌شد: هر عکسی به‌جای فیش = خرید رایگان. حالا `pending` است و فقط
     * `OfflinePaymentReviewService::approve()` پرداخت را کامل می‌کند.
     *
     * @inheritDoc
     */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        $request->validate([
            'receipt'        => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'transfer_date'  => ['nullable', 'string', 'max:50'],
        ]);

        // فیش اطلاعات بانکی مشتری است ⇒ دیسک خصوصی، نه `public` (زیر ریشه‌ی وب)
        $previous = OfflineReceipts::locate($payment);
        $receipt  = OfflineReceipts::store($request->file('receipt'));

        $payment->update([
            'gateway_data' => array_merge($payment->gateway_data ?? [], $receipt, [
                'account_number'=> (string) $request->input('account_number', ''),
                'transfer_date' => (string) $request->input('transfer_date', ''),
                'submitted_at'  => now()->toDateTimeString(),
            ]),
        ]);

        // فیش دوباره پیش از بررسی ادمین: فیش قبلی جایگزین می‌شود، یتیم نمی‌ماند
        if ($previous !== null && $previous['path'] !== $receipt['receipt_path']) {
            Storage::disk($previous['disk'])->delete($previous['path']);
        }

        return VerifyResponse::pending(['status' => 'awaiting_admin_approval']);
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
