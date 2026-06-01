<?php

namespace Modules\Shop\Payments\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

/**
 * Stripe Checkout Sessions — ارزی (دلار / یورو)
 * نیاز به stripe/stripe-php ندارد؛ مستقیم با HTTP کار می‌کند
 */
class StripeGateway implements PaymentGatewayInterface
{
    private const BASE_URL = 'https://api.stripe.com/v1';

    private string $secretKey;
    private string $webhookSecret;
    private string $currency;

    public function __construct()
    {
        $this->secretKey     = (string) config('payment.gateways.stripe.secret_key');
        $this->webhookSecret = (string) config('payment.gateways.stripe.webhook_secret');
        $this->currency      = (string) config('payment.gateways.stripe.currency', 'usd');
    }

    /** @inheritDoc */
    public function initiate(Payment $payment): PaymentResponse
    {
        // مبلغ به cents / smallest unit
        $amount = $payment->amount;

        $response = Http::withToken($this->secretKey)
            ->asForm()
            ->post(self::BASE_URL . '/checkout/sessions', [
                'payment_method_types[]'        => 'card',
                'mode'                          => 'payment',
                'line_items[0][quantity]'       => 1,
                'line_items[0][price_data][currency]'                    => $this->currency,
                'line_items[0][price_data][unit_amount]'                 => $amount,
                'line_items[0][price_data][product_data][name]'          => "سفارش {$payment->payment_ref}",
                'success_url' => route('shop.payment.callback', ['gateway' => 'stripe'])
                                 . "?payment_ref={$payment->payment_ref}&session_id={CHECKOUT_SESSION_ID}",
                'cancel_url'  => route('shop.payment.cancel', ['payment_ref' => $payment->payment_ref]),
                'metadata[payment_ref]' => $payment->payment_ref,
            ]);

        $data = $response->json();

        if ($response->successful() && isset($data['id'], $data['url'])) {
            $payment->update([
                'status'         => Payment::STATUS_PROCESSING,
                'transaction_id' => $data['id'], // session id
                'initiated_at'   => now(),
                'gateway_data'   => ['session_id' => $data['id']],
            ]);

            return PaymentResponse::success(
                redirectUrl: $data['url'],
                authority:   $data['id'],
            );
        }

        return PaymentResponse::failure($data['error']['message'] ?? 'خطا در ساخت جلسه پرداخت Stripe');
    }

    /** @inheritDoc */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        $sessionId = $request->input('session_id') ?? $payment->transaction_id;

        $response = Http::withToken($this->secretKey)
            ->get(self::BASE_URL . "/checkout/sessions/{$sessionId}");

        $data = $response->json();

        if ($response->successful() && ($data['payment_status'] ?? '') === 'paid') {
            // گرفتن PaymentIntent برای ref_id
            $intentId = $data['payment_intent'] ?? '';

            return VerifyResponse::success(
                transactionId: $sessionId,
                refId:         $intentId,
                cardNumber:    '',
                gatewayData:   $data,
            );
        }

        return VerifyResponse::failure('پرداخت Stripe تایید نشد — وضعیت: ' . ($data['payment_status'] ?? 'unknown'));
    }

    /**
     * استرداد از طریق Stripe Refunds API
     * @inheritDoc
     */
    public function refund(Payment $payment, int $amount): bool
    {
        $intentId = $payment->ref_id;
        if (! $intentId) {
            return false;
        }

        $response = Http::withToken($this->secretKey)
            ->asForm()
            ->post(self::BASE_URL . '/refunds', [
                'payment_intent' => $intentId,
                'amount'         => $amount,
            ]);

        return $response->successful() && isset($response->json()['id']);
    }

    public function getGatewayName(): string
    {
        return 'stripe';
    }

    /**
     * تایید signature وبهوک Stripe
     */
    public function verifyWebhookSignature(string $payload, string $sigHeader): bool
    {
        $parts = [];
        foreach (explode(',', $sigHeader) as $part) {
            [$k, $v] = explode('=', $part, 2);
            $parts[$k][] = $v;
        }

        $timestamp = $parts['t'][0] ?? 0;
        $expected  = hash_hmac('sha256', "{$timestamp}.{$payload}", $this->webhookSecret);

        foreach ($parts['v1'] ?? [] as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }
}
