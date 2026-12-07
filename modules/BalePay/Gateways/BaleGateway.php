<?php

namespace Modules\BalePay\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

/**
 * پرداخت با کیف پول بله از طریق بازوی بله — بدون قرارداد PSP.
 *
 * جریان: مشتری با لینک `ble.ir/{bot}?start={authority}` وارد بازو می‌شود ⇒ بازو
 * فاکتور (`sendInvoice`) می‌فرستد ⇒ پرداخت با کیف پول ⇒ `pre_checkout_query`
 * (تأیید مبلغ) ⇒ `successful_payment` ⇒ وب‌هوک پرداخت را نهایی می‌کند.
 * منطق بازو در `BaleUpdateHandler` است.
 *
 * ⚠️ برخلاف درگاه‌های معمول، مشتری به **سایت برنمی‌گردد**؛ تأیید از سمت بله
 * می‌آید. پس `initiate()` به یک صفحه‌ی خودِ سایت می‌رود که لینک بازو و کد
 * ۶ رقمی را نشان می‌دهد، و `verify()` فقط وضعیتِ از قبل ثبت‌شده را گزارش
 * می‌کند — تأیید واقعی در وب‌هوک انجام شده است.
 */
class BaleGateway implements PaymentGatewayInterface
{
    public function getGatewayName(): string
    {
        return 'bale';
    }

    /** تومان ⇒ ریال (بله مبلغ را صحیح و به ریال می‌خواهد) */
    public static function rials(Payment $payment): int
    {
        return (int) $payment->amount * (int) config('bale-pay.rial_multiplier', 10);
    }

    /** لینکی که بازو را با `/start {authority}` باز می‌کند */
    public static function deepLink(Payment $payment): string
    {
        $bot = (string) config('bale-pay.bot_username', '');

        return $bot === '' ? '' : "https://ble.ir/{$bot}?start={$payment->transaction_id}";
    }

    /**
     * کد ۶ رقمی برای وقتی که کلاینت بله پارامتر `start` را می‌اندازد
     * (بله‌ی وب روی چتِ از قبل شروع‌شده گاهی فقط «/start» خالی می‌فرستد).
     * دو ساعت معتبر است.
     */
    public static function code(Payment $payment): string
    {
        $existing = $payment->gateway_data['bale_code'] ?? null;

        if ($existing && Cache::get("bale:code:{$existing}") === $payment->id) {
            return $existing;
        }

        do {
            $code = (string) random_int(100000, 999999);
        } while (! Cache::add("bale:code:{$code}", $payment->id, now()->addHours(2)));

        $payment->update(['gateway_data' => ['bale_code' => $code] + ($payment->gateway_data ?? [])]);

        return $code;
    }

    /** پرداخت در انتظارِ یک کد، یا null */
    public static function findByCode(string $code): ?Payment
    {
        $id = Cache::get("bale:code:{$code}");

        return $id ? Payment::where('gateway', 'bale')->find($id) : null;
    }

    public function initiate(Payment $payment): PaymentResponse
    {
        if ((string) config('bale-pay.bot_username', '') === '') {
            return PaymentResponse::failure('پرداخت با بله پیکربندی نشده است.');
        }

        // فقط [A-Za-z0-9] تا در پارامتر `start` بی‌دردسر باشد
        $authority = 'B' . Str::lower(Str::random(32));

        $payment->update([
            'status'         => Payment::STATUS_PROCESSING,
            'transaction_id' => $authority,
            'initiated_at'   => now(),
        ]);

        return PaymentResponse::success(
            redirectUrl: route('bale-pay.pay', ['payment_ref' => $payment->payment_ref]),
            authority:   $authority,
        );
    }

    /**
     * وضعیت پرداخت.
     *
     * تأیید واقعی در وب‌هوک (`BaleUpdateHandler`) انجام می‌شود، چون مشتری از
     * بله به سایت برنمی‌گردد. این متد فقط همان نتیجه را گزارش می‌کند.
     */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        if ($payment->status === Payment::STATUS_COMPLETED) {
            return VerifyResponse::success(
                transactionId: (string) $payment->transaction_id,
                refId:         (string) $payment->ref_id,
                gatewayData:   $payment->gateway_data ?? [],
            );
        }

        return VerifyResponse::failure('پرداخت هنوز از سمت بله تأیید نشده است.');
    }

    /**
     * استرداد از سمت بله API ندارد ⇒ دستی.
     *
     * عمداً `false` برمی‌گرداند و وانمود نمی‌کند انجام شده (Honest Gap).
     */
    public function refund(Payment $payment, int $amount): bool
    {
        return false;
    }
}
