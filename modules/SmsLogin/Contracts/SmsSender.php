<?php

namespace Modules\SmsLogin\Contracts;

/**
 * کانال ارسال پیامک.
 *
 * عمداً یک قرارداد است نه کلاس مستقیم SMS.ir: اگر فردا سرویس عوض شد (کاوه‌نگار،
 * ملی‌پیامک…) فقط یک پیاده‌سازی تازه اضافه می‌شود و هیچ‌جای دیگر دست نمی‌خورد.
 */
interface SmsSender
{
    /**
     * ارسال کد یک‌بارمصرف ورود.
     *
     * @throws \RuntimeException وقتی ارسال ناموفق باشد
     */
    public function sendOtp(string $phone, string $code): void;

    /**
     * ارسال یک پیام قالب‌دار (یادآوری، اطلاع‌رسانی سفارش و …).
     *
     * @param  string  $template  کلید قالب در تنظیمات ماژول
     * @param  array<string, string>  $tokens  مقدار جای‌گذاری‌ها
     */
    public function sendNotice(string $phone, string $template, array $tokens): void;
}
