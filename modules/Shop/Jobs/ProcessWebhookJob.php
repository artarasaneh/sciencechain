<?php

namespace Modules\Shop\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Shop\Models\Payment;
use Modules\Shop\Services\PaymentService;

/**
 * پردازش async وبهوک‌های درگاه پرداخت
 */
class ProcessWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int    $tries   = 3;
    public int    $timeout = 60;
    public string $queue   = 'webhooks';

    public function __construct(
        private readonly string $gateway,
        private readonly string $paymentRef,
        private readonly array  $payload,
    ) {}

    public function handle(PaymentService $paymentService): void
    {
        $payment = Payment::where('payment_ref', $this->paymentRef)->first();

        if (! $payment) {
            Log::warning('Webhook: payment not found', ['ref' => $this->paymentRef]);
            return;
        }

        // جلوگیری از پردازش مجدد
        if ($payment->isCompleted()) {
            return;
        }

        Log::info('Webhook: processing', [
            'gateway' => $this->gateway,
            'ref'     => $this->paymentRef,
            'payload' => $this->payload,
        ]);

        // تایید مستقیم از طریق gateway_data payload
        // هر درگاه منطق تایید خودش را دارد — اینجا فقط لاگ می‌کنیم
        // تایید واقعی از طریق PaymentController::callback انجام می‌شود
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Webhook job failed', [
            'gateway' => $this->gateway,
            'ref'     => $this->paymentRef,
            'error'   => $e->getMessage(),
        ]);
    }
}
