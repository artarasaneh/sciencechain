<?php

namespace Modules\Shop\Payments\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

class IDPayGateway implements PaymentGatewayInterface
{
    private const BASE_URL = 'https://api.idpay.ir/v1.1';

    private string $apiKey;
    private bool   $sandbox;

    public function __construct()
    {
        $this->apiKey  = (string) config('payment.gateways.idpay.api_key');
        $this->sandbox = (bool)   config('payment.gateways.idpay.sandbox', true);
    }

    /** @inheritDoc */
    public function initiate(Payment $payment): PaymentResponse
    {
        $response = Http::withHeaders($this->headers())
            ->post(self::BASE_URL . '/payment', [
                'order_id' => $payment->payment_ref,
                'amount'   => $payment->amount,
                'callback' => route('shop.payment.callback', ['gateway' => 'idpay'])
                              . "?payment_ref={$payment->payment_ref}",
                'desc'     => "پرداخت سفارش — {$payment->payment_ref}",
            ]);

        $data = $response->json();

        if ($response->successful() && isset($data['id'], $data['link'])) {
            $payment->update([
                'status'         => Payment::STATUS_PROCESSING,
                'transaction_id' => $data['id'],
                'initiated_at'   => now(),
                'gateway_data'   => $data,
            ]);

            return PaymentResponse::success(
                redirectUrl: $data['link'],
                authority:   $data['id'],
            );
        }

        $message = $data['error_message'] ?? 'خطا در اتصال به آیدی‌پی';

        return PaymentResponse::failure($message);
    }

    /** @inheritDoc */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        if ($request->input('status') !== '100') {
            return VerifyResponse::failure('پرداخت ناموفق بود — وضعیت: ' . $request->input('status'));
        }

        $response = Http::withHeaders($this->headers())
            ->post(self::BASE_URL . '/payment/verify', [
                'order_id' => $payment->payment_ref,
                'id'       => $payment->transaction_id,
            ]);

        $data = $response->json();

        if ($response->successful() && ($data['status'] ?? 0) === 100) {
            return VerifyResponse::success(
                transactionId: (string) ($data['track_id'] ?? ''),
                refId:         (string) ($data['payment']['track_id'] ?? ''),
                cardNumber:    (string) ($data['payment']['card_no'] ?? ''),
                gatewayData:   $data,
            );
        }

        return VerifyResponse::failure($data['error_message'] ?? 'تایید پرداخت ناموفق بود.');
    }

    /** @inheritDoc */
    public function refund(Payment $payment, int $amount): bool
    {
        // IDPay استرداد مستقیم از API ندارد
        return false;
    }

    public function getGatewayName(): string
    {
        return 'idpay';
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Content-Type' => 'application/json',
            'X-API-KEY'    => $this->apiKey,
            'X-SANDBOX'    => $this->sandbox ? '1' : '0',
        ];
    }
}
