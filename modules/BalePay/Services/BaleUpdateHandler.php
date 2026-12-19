<?php

namespace Modules\BalePay\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Modules\Academy\Services\AcademyBalePayment;
use Modules\BalePay\Gateways\BaleGateway;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Throwable;

/**
 * پردازش آپدیت‌های بازوی بله برای پرداخت با کیف پول.
 *
 * پورت‌شده از پروژه‌ی سایت‌ساز و وفق‌داده‌شده با سفارش ماژول فروشگاه
 * (به‌جای «پلن سایت»).
 */
class BaleUpdateHandler
{
    public function __construct(private readonly BaleClient $bale) {}

    /**
     * یک آپدیت.
     *
     * @param  array<string, mixed>  $update
     */
    public function handle(array $update): void
    {
        if (isset($update['pre_checkout_query'])) {
            $query = $update['pre_checkout_query'];
            if (str_starts_with((string) ($query['invoice_payload'] ?? ''), 'A') && module_active('academy')) {
                app(AcademyBalePayment::class)->preCheckout($query);
            } elseif (module_active('shop')) {
                $this->preCheckout($query);
            } else {
                $this->bale->call('answerPreCheckoutQuery', [
                    'pre_checkout_query_id' => $query['id'], 'ok' => false, 'error_message' => 'فاکتور در دسترس نیست.',
                ]);
            }

            return;
        }

        $message = $update['message'] ?? null;
        if (! isset($message['chat']['id'])) {
            return;
        }

        if (isset($message['successful_payment'])) {
            $payment = $message['successful_payment'];
            if (str_starts_with((string) ($payment['invoice_payload'] ?? ''), 'A') && module_active('academy')) {
                app(AcademyBalePayment::class)->paid($message['chat']['id'], $payment);
            } elseif (module_active('shop')) {
                $this->paid($message['chat']['id'], $payment);
            }

            return;
        }

        $chatId = $message['chat']['id'];
        $text   = trim($this->latinDigits((string) ($message['text'] ?? '')));

        if (module_active('academy') && ($message['chat']['type'] ?? 'private') === 'private') {
            if (preg_match('#^/start\s+(A[a-f0-9]{32})$#D', $text, $match)) {
                app(AcademyBalePayment::class)->invoice($match[1], $chatId);

                return;
            }

            if (preg_match('#^\d{6}$#D', $text)) {
                $code = Cache::get('bale:code:'.$text);
                if (is_array($code) && isset($code['academy'])) {
                    app(AcademyBalePayment::class)->invoice($code['academy'], $chatId);

                    return;
                }
            }
        }

        if (module_active('shop')) {
            if (preg_match('#^/start\s+(B[a-z0-9]{32})$#', $text, $m)) {
                $this->sendInvoice($chatId, $m[1]);

                return;
            }
            if (preg_match('#^\D*(\d{6})\D*$#', $text, $m)) {
                $payment = BaleGateway::findByCode($m[1]);
                if ($payment) {
                    $this->sendInvoice($chatId, (string) $payment->transaction_id);
                } else {
                    $this->bale->sendMessage($chatId, 'این کد پیدا نشد یا منقضی شده است. در صفحه‌ی پرداخت سایت، کد تازه را ببینید.');
                }

                return;
            }
        }

        $this->bale->sendMessage($chatId, 'سلام! کد ۶ رقمی‌ای را که در صفحه‌ی «پرداخت با کیف پول بله» می‌بینید همین‌جا بفرستید تا فاکتور برایتان ارسال شود.');
    }

    /** ارقام فارسی/عربی ⇒ لاتین، تا کد ۶ رقمی تایپ‌شده با کیبورد فارسی هم خوانده شود */
    private function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /** ارسال فاکتور یک پرداخت در انتظار */
    private function sendInvoice(int|string $chatId, string $authority): void
    {
        $payment = Payment::where('gateway', 'bale')->where('transaction_id', $authority)->first();

        if (! $payment || $payment->status === Payment::STATUS_COMPLETED) {
            $this->bale->sendMessage($chatId, $payment?->status === Payment::STATUS_COMPLETED
                ? 'این فاکتور قبلاً پرداخت شده است.'
                : 'فاکتور پیدا نشد یا منقضی شده است. از سبد خرید دوباره «پرداخت با بله» را بزنید.');

            return;
        }

        $order = Order::find($payment->order_id);
        $title = 'سفارش ' . ($order?->order_number ?? $payment->payment_ref);

        $payment->update(['gateway_data' => ['bale_chat_id' => $chatId] + ($payment->gateway_data ?? [])]);

        $this->bale->call('sendInvoice', [
            'chat_id'        => $chatId,
            'title'          => mb_substr($title, 0, 32),
            'description'    => mb_substr('پرداخت ' . $title . ' در ' . config('app.name'), 0, 255),
            'payload'        => $authority,
            'provider_token' => (string) config('bale-pay.provider_token'),
            'prices'         => [['label' => $title, 'amount' => BaleGateway::rials($payment)]],
        ]);
    }

    /**
     * تأیید مبلغ پیش از پرداخت — **باید ظرف ۱۰ ثانیه** پاسخ داده شود.
     *
     * @param  array<string, mixed>  $query
     */
    private function preCheckout(array $query): void
    {
        $payment = Payment::where('gateway', 'bale')
            ->where('transaction_id', $query['invoice_payload'] ?? '')->first();

        $error = match (true) {
            ! $payment => 'فاکتور پیدا نشد.',
            $payment->status === Payment::STATUS_COMPLETED => 'این فاکتور دیگر قابل پرداخت نیست.',
            (int) ($query['total_amount'] ?? 0) !== BaleGateway::rials($payment) => 'مبلغ فاکتور تغییر کرده است.',
            default => null,
        };

        $this->bale->call('answerPreCheckoutQuery', array_filter([
            'pre_checkout_query_id' => $query['id'],
            'ok'                    => $error === null,
            'error_message'         => $error,
        ], fn ($v) => $v !== null));
    }

    /**
     * پرداخت موفق: استعلام، ثبت، و اطلاع در چت.
     *
     * @param  array<string, mixed>  $sp  SuccessfulPayment
     */
    private function paid(int|string $chatId, array $sp): void
    {
        $payment = Payment::where('gateway', 'bale')
            ->where('transaction_id', $sp['invoice_payload'] ?? '')->first();

        if (! $payment) {
            Log::error('بله: پرداخت موفق بدون فاکتور متناظر', ['payload' => $sp]);
            $this->bale->sendMessage($chatId, 'پرداخت دریافت شد ولی فاکتورش پیدا نشد. با پشتیبانی تماس بگیرید.');

            return;
        }

        // تأیید تکراری (بله یا شبکه آپدیت را دوباره بفرستد): نه رویداد دوم، نه سفارش دوم
        if ($payment->status === Payment::STATUS_COMPLETED) {
            $this->bale->sendMessage($chatId, "این پرداخت قبلاً ثبت شده است.\nکد پیگیری: {$payment->ref_id}");

            return;
        }

        if ((int) ($sp['total_amount'] ?? 0) !== BaleGateway::rials($payment)) {
            $this->bale->sendMessage($chatId, 'مبلغ پرداخت‌شده با فاکتور یکی نیست. با پشتیبانی تماس بگیرید.');

            return;
        }

        $tracking = (string) ($sp['provider_payment_charge_id'] ?? '');
        $charge   = (string) ($sp['telegram_payment_charge_id'] ?? '');

        // یک تراکنش بله فقط یک‌بار قابل استفاده است (جلوگیری از replay روی فاکتور دیگر)
        $reused = Payment::where('gateway', 'bale')
            ->whereKeyNot($payment->id)
            ->where('ref_id', $tracking ?: $charge)
            ->exists();

        if ($reused) {
            Log::error('بله: شناسه‌ی تراکنش تکراری', ['payment' => $payment->id, 'ref' => $tracking ?: $charge]);
            $this->bale->sendMessage($chatId, 'این تراکنش قبلاً ثبت شده است.');

            return;
        }

        try {
            $this->complete($payment, $tracking ?: $charge, $sp);
        } catch (Throwable $e) {
            Log::error('بله: ثبت پرداخت ناموفق', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            $this->bale->sendMessage($chatId, 'پرداخت دریافت شد ولی ثبت آن با خطا روبه‌رو شد. با پشتیبانی تماس بگیرید.');

            return;
        }

        $this->bale->sendMessage($chatId, "✅ پرداخت موفق بود.\nکد پیگیری: {$payment->ref_id}");
    }

    /**
     * ثبت پرداخت، از همان مسیر استاندارد فروشگاه.
     *
     * در تسویه‌حساب واقعی پرداخت پیش از سفارش ساخته می‌شود و سفارش را شنونده‌ی
     * `PaymentSucceeded` از سبدِ `gateway_data.cart_id` می‌سازد (ایمیل، موجودی و دسترسی دوره‌ی
     * ماژول آموزش هم از همین رویداد می‌آیند). تا ۲۰۲۶-۱۲-۰۷ این متد فقط وضعیت را عوض می‌کرد و
     * رویدادی نمی‌فرستاد ⇒ خریدار پول می‌داد و هیچ سفارشی ساخته نمی‌شد.
     *
     * @param  array<string, mixed>  $sp
     */
    private function complete(Payment $payment, string $refId, array $sp): void
    {
        $payment->update([
            'status'       => Payment::STATUS_COMPLETED,
            'ref_id'       => $refId,
            'paid_at'      => now(),
            'gateway_data' => [
                'bale_charge_id' => $sp['telegram_payment_charge_id'] ?? null,
                'bale_tracking'  => $sp['provider_payment_charge_id'] ?? null,
            ] + ($payment->gateway_data ?? []),
        ]);

        // سفارشی که از قبل به پرداخت وصل است (نه مسیر تسویه‌حساب) همین‌جا پرداخت‌شده می‌شود؛
        // سفارش دیجیتال بلافاصله پس از پرداخت قابل تحویل است.
        if ($payment->order_id) {
            Order::find($payment->order_id)?->update(['payment_status' => Order::PAYMENT_PAID]);
        }

        event(new PaymentSucceeded($payment));

        $this->clearConvertedCart($payment->fresh());
    }

    /**
     * خالی‌کردن سبدی که به سفارش تبدیل شد.
     *
     * مشتری بله به سایت برنمی‌گردد، پس `PaymentController::callback` که در درگاه‌های دیگر سبد را
     * خالی می‌کند اجرا نمی‌شود. فقط وقتی سفارش واقعاً ساخته شده: با صف ناهم‌زمان، شنونده بعداً از
     * همین سبد سفارش می‌سازد و خالی‌کردن زودهنگام آن را می‌شکند.
     */
    private function clearConvertedCart(Payment $payment): void
    {
        $cartId = $payment->gateway_data['cart_id'] ?? null;

        if (! $payment->order_id || ! $cartId) {
            return;
        }

        $cart = Cart::find($cartId);
        $cart?->items()->delete();
        $cart?->update(['coupon_id' => null]);
    }
}
