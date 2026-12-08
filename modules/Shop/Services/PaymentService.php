<?php

namespace Modules\Shop\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentInitiated;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Refund;
use Modules\Shop\Payments\Gateways\IDPayGateway;
use Modules\Shop\Payments\Gateways\OfflineGateway;
use Modules\Shop\Payments\Gateways\StripeGateway;
use Modules\Shop\Payments\Gateways\ZarinpalGateway;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;
use RuntimeException;

class PaymentService
{
    /** @var array<string, class-string<PaymentGatewayInterface>> درگاه‌های داخلی ماژول */
    private array $gateways = [
        'zarinpal' => ZarinpalGateway::class,
        'idpay'    => IDPayGateway::class,
        'stripe'   => StripeGateway::class,
        'offline'  => OfflineGateway::class,
    ];

    /**
     * درگاه‌هایی که ماژول‌های دیگر ثبت کرده‌اند.
     *
     * بدون این، افزودن یک درگاه تازه یعنی ویرایش همین آرایه‌ی خصوصی — یعنی هر
     * درگاهِ ماژولی مجبور بود هسته را دست بزند. حالا ماژول در provider خودش
     * `PaymentService::extend()` را صدا می‌زند و هسته دست‌نخورده می‌ماند.
     *
     * @var array<string, class-string<PaymentGatewayInterface>>
     */
    private static array $extensions = [];

    /**
     * ثبت یک درگاه از بیرونِ ماژول فروشگاه.
     *
     * @param  class-string<PaymentGatewayInterface>  $class
     */
    public static function extend(string $name, string $class): void
    {
        self::$extensions[strtolower($name)] = $class;
    }

    /** برداشتن یک درگاه ثبت‌شده (غیرفعال‌شدن ماژول، تست‌ها) */
    public static function forget(string $name): void
    {
        unset(self::$extensions[strtolower($name)]);
    }

    /**
     * همه‌ی درگاه‌های در دسترس: داخلی + ثبت‌شده‌ی ماژول‌ها.
     *
     * @return array<string, class-string<PaymentGatewayInterface>>
     */
    private function allGateways(): array
    {
        return $this->gateways + self::$extensions;
    }

    /**
     * ساخت Payment جدید و شروع فرایند پرداخت
     */
    public function initiate(
        int     $amount,
        string  $gateway,
        ?int    $userId  = null,
        ?int    $orderId = null,
        string  $currency = 'IRR',
    ): PaymentResponse {
        $gateway = strtolower($gateway);
        $instance = $this->resolveGateway($gateway);

        $payment = Payment::create([
            'order_id'    => $orderId,
            'user_id'     => $userId,
            // زبان مشتری در لحظه‌ی شروع پرداخت (ایمیل‌های صف در همین زبان ساخته می‌شوند)
            'locale'      => app()->getLocale(),
            'gateway'     => $gateway,
            'amount'      => $amount,
            'currency'    => $currency,
            'status'      => Payment::STATUS_PENDING,
            'payment_ref' => $this->generateRef(),
        ]);

        event(new PaymentInitiated($payment));

        $response = $instance->initiate($payment);

        if (! $response->success) {
            $payment->update([
                'status'        => Payment::STATUS_FAILED,
                'error_message' => $response->errorMessage,
            ]);
            event(new PaymentFailed($payment, $response->errorMessage));
        }

        return $response;
    }

    /**
     * تایید پرداخت پس از بازگشت از درگاه
     */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        // جلوگیری از تایید مجدد
        if ($payment->isCompleted()) {
            return VerifyResponse::success(
                transactionId: (string) $payment->transaction_id,
                refId:         (string) $payment->ref_id,
                cardNumber:    (string) $payment->card_number,
            );
        }

        $instance = $this->resolveGateway($payment->gateway);
        $response = $instance->verify($request, $payment);

        // دریافت شد، ولی پرداخت‌شده نیست (فیش کارت‌به‌کارت): نه رویداد موفقیت،
        // نه شکست — تا ادمین تأیید/رد کند (`OfflinePaymentReviewService`).
        if ($response->pending) {
            $payment->update([
                'status'        => Payment::STATUS_AWAITING_REVIEW,
                'gateway_data'  => array_merge($payment->gateway_data ?? [], $response->gatewayData),
                'error_message' => null,
            ]);

            return $response;
        }

        if ($response->success) {
            $payment->update([
                'status'         => Payment::STATUS_COMPLETED,
                'transaction_id' => $response->transactionId,
                'ref_id'         => $response->refId,
                'card_number'    => $response->cardNumber,
                'gateway_data'   => array_merge($payment->gateway_data ?? [], $response->gatewayData),
                'paid_at'        => now(),
                'error_message'  => null,
            ]);
            event(new PaymentSucceeded($payment));
        } else {
            $payment->update([
                'status'        => Payment::STATUS_FAILED,
                'error_message' => $response->errorMessage,
            ]);
            event(new PaymentFailed($payment, $response->errorMessage));
        }

        return $response;
    }

    /**
     * استرداد وجه
     */
    public function refund(Payment $payment, int $amount, string $reason = ''): Refund
    {
        if (! $payment->isCompleted()) {
            throw new RuntimeException('فقط پرداخت‌های تکمیل‌شده قابل استرداد هستند.');
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'order_id'   => $payment->order_id,
            'amount'     => $amount,
            'reason'     => $reason,
            'status'     => Refund::STATUS_PROCESSING,
        ]);

        $instance = $this->resolveGateway($payment->gateway);
        $success  = $instance->refund($payment, $amount);

        if ($success) {
            $refund->update(['status' => Refund::STATUS_COMPLETED, 'processed_at' => now()]);
            $payment->update(['status' => Payment::STATUS_REFUNDED]);
            event(new PaymentRefunded($payment, $refund));
        } else {
            $refund->update(['status' => Refund::STATUS_FAILED]);
        }

        return $refund;
    }

    /**
     * پیدا کردن payment با payment_ref
     */
    public function findByRef(string $ref): Payment
    {
        return Payment::where('payment_ref', $ref)->firstOrFail();
    }

    /**
     * بازگشت نمونه درگاه بر اساس نام
     */
    public function resolveGateway(string $name): PaymentGatewayInterface
    {
        $class = $this->allGateways()[strtolower($name)] ?? null;

        if (! $class) {
            throw new RuntimeException("درگاه پرداخت '{$name}' پشتیبانی نمی‌شود.");
        }

        return app($class);
    }

    /**
     * لیست درگاه‌های فعال از config
     * @return array<string, string>
     */
    public function getActiveGateways(): array
    {
        $configured = config('payment.gateways', []);
        $result     = [];

        foreach ($configured as $name => $settings) {
            if (! empty($settings['enabled']) && isset($this->allGateways()[$name])) {
                $result[$name] = $settings['label'] ?? $name;
            }
        }

        return $result;
    }

    private function generateRef(): string
    {
        return 'PAY-' . strtoupper(Str::random(12));
    }
}
