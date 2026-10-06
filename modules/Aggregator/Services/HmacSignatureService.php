<?php

namespace Modules\Aggregator\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * امضا و تایید HMAC-SHA256 برای درخواست‌های TouchVers.
 *
 * نکته امنیتی: تایید HMAC نیازمند بازیابی کلید خام (raw secret) روی سرور است،
 * بنابراین کلید مخفی با رمزنگاری reversible (Laravel Crypt / APP_KEY) ذخیره
 * می‌شود — نه با یک هش یک‌طرفه مثل bcrypt که اصلاً قابل بازیابی نیست و امکان
 * محاسبه‌ی مجدد امضا را از بین می‌برد.
 */
class HmacSignatureService
{
    /** امضای HMAC-SHA256 بدنه خام درخواست با کلید مخفی */
    public function sign(string $rawBody, string $secretKey): string
    {
        return hash_hmac('sha256', $rawBody, $secretKey);
    }

    /** تایید امضا با مقایسه‌ی زمان-ثابت (constant-time) */
    public function verify(string $rawBody, ?string $providedSignature, string $secretKey): bool
    {
        if (empty($providedSignature)) {
            return false;
        }

        $expected = $this->sign($rawBody, $secretKey);

        return hash_equals($expected, $providedSignature);
    }

    /** رمزنگاری کلید مخفی برای ذخیره در دیتابیس */
    public function encryptSecretKey(string $secretKey): string
    {
        return Crypt::encryptString($secretKey);
    }

    /** بازیابی کلید مخفی خام از مقدار رمزنگاری‌شده */
    public function decryptSecretKey(string $encrypted): string
    {
        return Crypt::decryptString($encrypted);
    }

    /** تولید کلید مخفی جدید (۶۴ کاراکتر تصادفی) */
    public function generateSecretKey(): string
    {
        return Str::random(64);
    }

    /** تولید site_id عمومی و یکتا */
    public function generateSiteId(): string
    {
        return 'site_' . Str::lower(Str::random(24));
    }
}
