<?php

namespace Modules\Shop\Payments\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Modules\Shop\Contracts\PaymentGatewayInterface;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\ValueObjects\PaymentResponse;
use Modules\Shop\Payments\ValueObjects\VerifyResponse;

class ZarinpalGateway implements PaymentGatewayInterface
{
    private const BASE_PRODUCTION = 'https://www.zarinpal.com/pg/v4/payment';
    private const BASE_SANDBOX    = 'https://sandbox.zarinpal.com/pg/v4/payment';
    private const START_PRODUCTION = 'https://www.zarinpal.com/pg/StartPay/';
    private const START_SANDBOX    = 'https://sandbox.zarinpal.com/pg/StartPay/';

    private string $merchantId;
    private bool   $sandbox;
    private string $callbackUrl;

    public function __construct()
    {
        $this->merchantId  = (string) config('payment.gateways.zarinpal.merchant_id');
        $this->sandbox     = (bool)   config('payment.gateways.zarinpal.sandbox', true);
        $this->callbackUrl = route('shop.payment.callback', ['gateway' => 'zarinpal']);
    }

    /**
     * @inheritDoc
     */
    public function initiate(Payment $payment): PaymentResponse
    {
        $response = $this->http()
            ->post("{$this->baseUrl()}/request.json", [
                'merchant_id'  => $this->merchantId,
                'amount'       => $payment->amount,
                'currency'     => 'IRR',
                'description'  => "پرداخت سفارش — {$payment->payment_ref}",
                'callback_url' => $this->callbackUrl . "?payment_ref={$payment->payment_ref}",
            ]);

        $data = $response->json();

        if (($data['data']['code'] ?? -1) === 100) {
            $authority = $data['data']['authority'];
            $payment->update([
                'status'       => Payment::STATUS_PROCESSING,
                'transaction_id' => $authority,
                'initiated_at' => now(),
                'gateway_data' => $data['data'],
            ]);

            return PaymentResponse::success(
                redirectUrl: $this->startUrl() . $authority,
                authority:   $authority,
            );
        }

        $message = $data['errors']['message'] ?? 'خطا در اتصال به زرین‌پال';

        return PaymentResponse::failure($message);
    }

    /**
     * @inheritDoc
     */
    public function verify(Request $request, Payment $payment): VerifyResponse
    {
        // درگاه Authority و Status را در query string می‌فرستد
        if ($request->input('Status') !== 'OK') {
            return VerifyResponse::failure('پرداخت توسط کاربر لغو شد.');
        }

        $response = $this->http()
            ->post("{$this->baseUrl()}/verify.json", [
                'merchant_id' => $this->merchantId,
                'amount'      => $payment->amount,
                'authority'   => $payment->transaction_id,
            ]);

        $data = $response->json();
        $code = $data['data']['code'] ?? -1;

        if ($code === 100 || $code === 101) {
            return VerifyResponse::success(
                transactionId: (string) ($data['data']['ref_id'] ?? ''),
                refId:         (string) ($data['data']['ref_id'] ?? ''),
                cardNumber:    (string) ($data['data']['card_pan'] ?? ''),
                gatewayData:   $data['data'] ?? [],
            );
        }

        $message = $data['errors']['message'] ?? "کد خطا: {$code}";

        return VerifyResponse::failure($message);
    }

    /**
     * @inheritDoc
     * زرین‌پال استرداد مستقیم API ندارد — از طریق پنل انجام می‌شود
     */
    public function refund(Payment $payment, int $amount): bool
    {
        return false;
    }

    public function getGatewayName(): string
    {
        return 'zarinpal';
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function baseUrl(): string
    {
        return $this->sandbox ? self::BASE_SANDBOX : self::BASE_PRODUCTION;
    }

    private function startUrl(): string
    {
        return $this->sandbox ? self::START_SANDBOX : self::START_PRODUCTION;
    }

    private function http(): PendingRequest
    {
        return Http::withHeaders([
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ])->timeout(30);
    }
}
