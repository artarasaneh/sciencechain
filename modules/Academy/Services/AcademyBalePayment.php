<?php

namespace Modules\Academy\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\Academy\Models\AcademyOrder;
use Modules\BalePay\Services\BaleClient;

class AcademyBalePayment
{
    public function __construct(private readonly BaleClient $client, private readonly AcademyCheckout $checkout) {}

    public static function configured(): bool
    {
        return Route::has('bale-pay.webhook') && config('bale-pay.enabled')
            && preg_match('/^[a-zA-Z0-9_]+$/D', self::bot()) === 1
            && filled(config('bale-pay.bot_token')) && filled(config('bale-pay.provider_token'))
            && filled(config('bale-pay.webhook_secret'));
    }

    public static function rials(AcademyOrder $order): int
    {
        return match ($order->currency) {
            'IRR' => $order->amount,
            'IRT' => $order->amount <= intdiv(PHP_INT_MAX, 10) ? $order->amount * 10 : 0,
            default => 0,
        };
    }

    public function begin(AcademyOrder $order): void
    {
        abort_unless(self::configured(), 404);

        DB::transaction(function () use ($order): void {
            $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->status === 'pending' && self::rials($locked) > 0 && $locked->course->isPublished(), 409);
            $attempt = $locked->bale_attempt ?? [];
            if (! $locked->awaitingBale() && ! self::attemptIsCurrent($attempt)) {
                $payload = 'A'.bin2hex(random_bytes(16));
                $expires = now()->addHours(2);
                for ($i = 0; $i < 25; $i++) {
                    $code = (string) random_int(100000, 999999);
                    if (Cache::add('bale:code:'.$code, ['academy' => $payload], $expires)) {
                        $attempt = ['code' => $code, 'until' => $expires->timestamp];
                        $locked->update(['bale_attempt' => $attempt, 'bale_payload' => $payload]);
                        break;
                    }
                }
                abort_unless(self::attemptIsCurrent($attempt), 503);
            }
        }, 3);
    }

    /** @return array{url:string, code:string}|null */
    public static function details(AcademyOrder $order): ?array
    {
        $attempt = $order->bale_attempt ?? [];
        if (! self::configured() || $order->status !== 'pending' || $order->awaitingBale() || ! self::attemptIsCurrent($attempt)) {
            return null;
        }

        return [
            'url' => 'https://ble.ir/'.self::bot().'?start='.$order->bale_payload,
            'code' => $attempt['code'],
        ];
    }

    public function invoice(string $payload, int|string $chatId): void
    {
        $order = $this->find($payload);
        $ready = $order && DB::transaction(function () use ($order, $chatId): bool {
            $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
            $attempt = $locked->bale_attempt ?? [];
            if (! $this->payable($locked) || $locked->awaitingBale()
                || (isset($attempt['chat']) && $attempt['chat'] !== (string) $chatId)) {
                return false;
            }
            $locked->update(['bale_attempt' => ['chat' => (string) $chatId] + $attempt]);

            return true;
        }, 3);

        if (! $ready) {
            $this->client->sendMessage($chatId, 'این فاکتور دوره دیگر قابل پرداخت نیست.');
            return;
        }

        $title = mb_substr($order->course->title, 0, 32);
        $this->client->call('sendInvoice', [
            'chat_id' => $chatId, 'title' => $title, 'description' => 'خرید دوره: '.$title,
            'payload' => $payload, 'provider_token' => (string) config('bale-pay.provider_token'),
            'prices' => [['label' => $title, 'amount' => self::rials($order)]],
        ]);
    }

    public function preCheckout(array $query): void
    {
        $order = $this->find((string) ($query['invoice_payload'] ?? ''));
        $id = (string) ($query['id'] ?? '');
        if ($id === '' || strlen($id) > 191) {
            return;
        }

        $accepted = $order && DB::transaction(function () use ($order, $query, $id): bool {
            $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
            $attempt = $locked->bale_attempt ?? [];
            if (! $this->payable($locked) || ! isset($attempt['chat']) || $attempt['chat'] !== (string) ($query['from']['id'] ?? '')
                || ($query['currency'] ?? '') !== 'IRR' || self::rials($locked) !== (int) ($query['total_amount'] ?? 0)
                || (isset($attempt['authorization']) && $attempt['authorization'] !== $id)) {
                return false;
            }

            $locked->update(['bale_attempt' => ['authorization' => $id] + $attempt]);

            return true;
        }, 3);

        $this->client->call('answerPreCheckoutQuery', [
            'pre_checkout_query_id' => $id, 'ok' => $accepted,
        ] + ($accepted ? [] : ['error_message' => 'فاکتور دوره یا مبلغ آن دیگر معتبر نیست.']));
    }

    public function paid(int|string $chatId, array $payment): void
    {
        $order = $this->find((string) ($payment['invoice_payload'] ?? ''));
        $charge = (string) ($payment['telegram_payment_charge_id'] ?? '');
        $tracking = (string) ($payment['provider_payment_charge_id'] ?? '');
        if (! $order || ($payment['currency'] ?? '') !== 'IRR' || $charge === '' || strlen($charge) > 191 || strlen($tracking) > 191
            || ! $this->checkout->confirmBale($order, $charge, $tracking, (string) $chatId, (int) ($payment['total_amount'] ?? 0))) {
            $this->client->sendMessage($chatId, 'پرداخت دوره قابل تطبیق نبود. اگر مبلغی کسر شده، با پشتیبانی تماس بگیرید.');
            return;
        }

        $this->client->sendMessage($chatId, 'پرداخت دوره ثبت شد. وضعیت و دسترسی دوره را در خریدهای آموزشی سایت ببینید.');
    }

    public function refresh(AcademyOrder $order): string
    {
        $attempt = $order->bale_attempt ?? [];
        if (! $order->awaitingBale()) {
            return 'وضعیت سفارش به‌روز است.';
        }

        $id = $attempt['authorization'];
        $transaction = $this->client->call('inquireTransaction', ['transaction_id' => $id]);
        if (! is_array($transaction) || ($transaction['id'] ?? '') !== $id
            || (string) ($transaction['userID'] ?? '') !== $attempt['chat']
            || (int) ($transaction['amount'] ?? 0) !== self::rials($order)) {
            return 'تراکنش هنوز قابل تأیید نیست. اگر مبلغی کسر شده، با پشتیبانی تماس بگیرید.';
        }

        if (($transaction['status'] ?? '') === 'paid' && $this->checkout->confirmBale($order, $id, '', $attempt['chat'], self::rials($order))) {
            return 'پرداخت دوره تأیید شد.';
        }

        if (in_array($transaction['status'] ?? '', ['failed', 'rejected'], true)) {
            DB::transaction(function () use ($order, $id): void {
                $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
                if ($locked->awaitingBale() && $locked->bale_attempt['authorization'] === $id) {
                    $locked->update(['bale_attempt' => null, 'bale_payload' => null]);
                }
            }, 3);

            return 'این تراکنش در بله ناموفق بود. می‌توانید دوباره روش پرداخت را انتخاب کنید.';
        }

        return 'بله هنوز نتیجهٔ پرداخت را اعلام نکرده است.';
    }

    private function payable(AcademyOrder $order): bool
    {
        return self::configured() && $order->status === 'pending' && $order->user_id
            && $order->course->isPublished() && self::rials($order) > 0 && self::attemptIsCurrent($order->bale_attempt ?? []);
    }

    private static function attemptIsCurrent(array $attempt): bool
    {
        return ($attempt['until'] ?? 0) > now()->timestamp;
    }

    private static function bot(): string
    {
        return ltrim((string) config('bale-pay.bot_username'), '@');
    }

    private function find(string $payload): ?AcademyOrder
    {
        if (! preg_match('/^A[a-f0-9]{32}$/D', $payload)) {
            return null;
        }

        return AcademyOrder::where('bale_payload', $payload)->first();
    }
}
