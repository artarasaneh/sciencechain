<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Modules\Shop\Jobs\ProcessWebhookJob;
use Modules\Shop\Payments\Gateways\StripeGateway;

/**
 * دریافت و تایید وبهوک‌های async درگاه‌های پرداخت
 */
class WebhookController extends Controller
{
    /**
     * نقطه ورودی وبهوک — تشخیص درگاه و تایید امضا
     */
    public function handle(Request $request, string $gateway): Response
    {
        $payload = $request->getContent();

        if (! $this->verifySignature($request, $gateway, $payload)) {
            Log::warning('Webhook: invalid signature', ['gateway' => $gateway]);
            return response('Unauthorized', 401);
        }

        $data       = json_decode($payload, true) ?? [];
        $paymentRef = $this->extractPaymentRef($gateway, $data, $request);

        if ($paymentRef) {
            ProcessWebhookJob::dispatch($gateway, $paymentRef, $data)
                ->onQueue('webhooks');
        }

        // همیشه ۲۰۰ برمی‌گردد تا درگاه retry نکند
        return response('OK', 200);
    }

    /**
     * تایید signature هر درگاه
     */
    private function verifySignature(Request $request, string $gateway, string $payload): bool
    {
        return match ($gateway) {
            'stripe'   => $this->verifyStripe($request, $payload),
            'zarinpal' => true, // زرین‌پال IP whitelist دارد — در production از IP فیلتر کنید
            'idpay'    => $this->verifyIDPay($request),
            'offline'  => true,
            default    => false,
        };
    }

    private function verifyStripe(Request $request, string $payload): bool
    {
        $sig = $request->header('Stripe-Signature', '');

        if (! $sig) {
            return false;
        }

        return app(StripeGateway::class)->verifyWebhookSignature($payload, $sig);
    }

    private function verifyIDPay(Request $request): bool
    {
        // IDPay هدر X-IDPAY-SIGNATURE ارسال می‌کند
        $sig    = $request->header('X-IDPAY-SIGNATURE', '');
        $secret = (string) config('payment.gateways.idpay.webhook_secret', '');

        if (! $sig || ! $secret) {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $sig);
    }

    /**
     * استخراج payment_ref از payload هر درگاه
     */
    private function extractPaymentRef(string $gateway, array $data, Request $request): ?string
    {
        return match ($gateway) {
            'stripe'   => $data['data']['object']['metadata']['payment_ref'] ?? null,
            'zarinpal' => $request->query('payment_ref'),
            'idpay'    => $data['order_id'] ?? null,
            default    => null,
        };
    }
}
