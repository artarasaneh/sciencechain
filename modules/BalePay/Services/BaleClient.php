<?php

namespace Modules\BalePay\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * کلاینت کمینه‌ی Bot API بله (`https://tapi.bale.ai/bot<token>/<method>`).
 *
 * پورت‌شده از پروژه‌ی سایت‌ساز.
 */
class BaleClient
{
    /**
     * @param  string  $token  توکن بازو از botfather
     * @param  string  $base   آدرس پایه‌ی API
     */
    public function __construct(
        private readonly string $token,
        private readonly string $base = 'https://tapi.bale.ai',
    ) {}

    /**
     * فراخوانی یک متد Bot API و بازگشت `result`.
     *
     * @param  array<string, mixed>  $params
     *
     * @throws RuntimeException
     */
    public function call(string $method, array $params = [], int $timeout = 10): mixed
    {
        if ($this->token === '') {
            throw new RuntimeException('پرداخت با بله پیکربندی نشده است (توکن بازو خالی است).');
        }

        $response = Http::acceptJson()->timeout($timeout)
            ->post(rtrim($this->base, '/') . "/bot{$this->token}/{$method}", $params);

        if (! $response->json('ok')) {
            throw new RuntimeException("بله {$method}: " . ($response->json('description') ?? 'HTTP ' . $response->status()));
        }

        return $response->json('result');
    }

    /**
     * ثبت وب‌هوک — ۲۰۲۶-۱۲-۰۹.
     *
     * ⚠️ بله برای `setWebhook` پارامتر `url` را از بدنه‌ی JSON نمی‌خواند و با
     * این حال `ok: true` برمی‌گرداند — یعنی بی‌صدا وب‌هوک را **خالی** می‌کند
     * (روی سایت زنده دیده شد: دکمه «موفق» می‌گفت و بازو هیچ آپدیتی نمی‌فرستاد).
     * پس به‌صورت فرم می‌فرستیم و نتیجه را با `getWebhookInfo` می‌سنجیم؛ «موفق»
     * فقط وقتی است که بله واقعاً همین آدرس را ثبت کرده باشد.
     *
     * @throws RuntimeException
     */
    public function setWebhook(string $url): void
    {
        if ($this->token === '') {
            throw new RuntimeException('پرداخت با بله پیکربندی نشده است (توکن بازو خالی است).');
        }

        $response = Http::acceptJson()->asForm()->timeout(10)
            ->post(rtrim($this->base, '/') . "/bot{$this->token}/setWebhook", ['url' => $url]);

        if (! $response->json('ok')) {
            throw new RuntimeException('بله setWebhook: ' . ($response->json('description') ?? 'HTTP ' . $response->status()));
        }

        $registered = (string) (((array) $this->call('getWebhookInfo'))['url'] ?? '');
        if (! hash_equals($url, $registered)) {
            throw new RuntimeException('بله درخواست را پذیرفت ولی آدرس وب‌هوک را ثبت نکرد.');
        }
    }

    /**
     * ارسال پیام متنی ساده.
     *
     * @param  array<string, mixed>  $extra  مثلاً reply_markup
     */
    public function sendMessage(int|string $chatId, string $text, array $extra = []): void
    {
        $this->call('sendMessage', ['chat_id' => $chatId, 'text' => $text] + $extra);
    }
}
