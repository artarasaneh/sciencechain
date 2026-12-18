<?php

namespace Modules\SmsLogin\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SmsLogin\Contracts\SmsSender;
use RuntimeException;

/**
 * ارسال پیامک با SMS.ir — سرویس «send/verify» (قالب‌محور، بدون نیاز به خط اختصاصی).
 *
 * پورت‌شده از پروژه‌ی سایت‌ساز، با یک تفاوت: کلیدها به‌جای فایل config از
 * «تنظیمات» خوانده می‌شوند تا مدیر بتواند از پنل عوضشان کند بدون دیپلوی.
 */
class SmsIrSender implements SmsSender
{
    private const ENDPOINT = 'https://api.sms.ir/v1/send/verify';

    /**
     * @param  string  $apiKey  کلید API پنل SMS.ir (هدر X-API-KEY)
     * @param  int  $otpTemplateId  شناسه‌ی قالب کد ورود
     * @param  string  $otpParameter  نام جای‌گذاری کد در همان قالب (`#CODE#` ⇒ `CODE`)
     * @param  array<string, array{id: int, parameters: list<string>}>  $templates  قالب‌های دیگر
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly int $otpTemplateId,
        private readonly string $otpParameter = 'CODE',
        private readonly array $templates = [],
    ) {}

    public function sendOtp(string $phone, string $code): void
    {
        if ($this->apiKey === '' || $this->otpTemplateId <= 0) {
            throw new RuntimeException('ورود با پیامک پیکربندی نشده است (کلید API یا شناسه‌ی قالب خالی است).');
        }

        $this->send($phone, $this->otpTemplateId, [$this->otpParameter => $code]);
    }

    public function sendNotice(string $phone, string $template, array $tokens): void
    {
        $config = $this->templates[$template] ?? null;

        // قالب در پنل SMS.ir ساخته نشده ⇒ این پیام ارسال نمی‌شود، ولی ورود با
        // کد باید همچنان کار کند؛ پس استثنا پرتاب نمی‌شود، فقط لاگ می‌خورد.
        if ($config === null || (int) ($config['id'] ?? 0) <= 0) {
            Log::warning("SMS.ir: قالب [{$template}] تنظیم نشده؛ پیام به {$phone} ارسال نشد.");

            return;
        }

        $values     = array_values($tokens);
        $parameters = [];
        foreach ($config['parameters'] as $i => $name) {
            $parameters[$name] = (string) ($values[$i] ?? '');
        }

        $this->send($phone, (int) $config['id'], $parameters);
    }

    /**
     * @param  array<string, string>  $parameters  نام جای‌گذاری ⇒ مقدار
     */
    private function send(string $phone, int $templateId, array $parameters): void
    {
        $response = Http::timeout(10)
            ->withHeaders(['X-API-KEY' => $this->apiKey])
            ->acceptJson()
            ->post(self::ENDPOINT, [
                'mobile'     => $phone,
                'templateId' => $templateId,
                'parameters' => collect($parameters)
                    ->map(fn ($value, $name) => ['name' => $name, 'value' => $value])
                    ->values()->all(),
            ])
            ->throw();

        // SMS.ir خطای منطقی (قالب نامعتبر، اعتبار ناکافی…) را هم گاهی با
        // HTTP 200 و status ≠ 1 برمی‌گرداند، پس کد وضعیت HTTP کافی نیست.
        if ((int) $response->json('status') !== 1) {
            throw new RuntimeException('SMS.ir: ' . ($response->json('message') ?? 'خطای نامشخص'));
        }
    }
}
