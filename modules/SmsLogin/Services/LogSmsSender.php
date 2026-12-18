<?php

namespace Modules\SmsLogin\Services;

use Illuminate\Support\Facades\Log;
use Modules\SmsLogin\Contracts\SmsSender;

/**
 * فرستنده‌ی «بدون پیامک» برای توسعه و تست دستی: کد فقط در لاگ نوشته می‌شود.
 *
 * با `SMS_DRIVER=log` در `.env` روشن می‌شود (config `sms-login.driver`) — تا روی
 * لپ‌تاپ بشود ورود را صد بار امتحان کرد بی‌آنکه از اعتبار پنل SMS.ir کم شود.
 * روی production هرگز: آن‌جا هیچ کدی به کاربر نمی‌رسد.
 */
class LogSmsSender implements SmsSender
{
    public function sendOtp(string $phone, string $code): void
    {
        Log::info("[sms-login:log] کد ورود برای {$phone}: {$code}");
    }

    public function sendNotice(string $phone, string $template, array $tokens): void
    {
        Log::info("[sms-login:log] پیام [{$template}] برای {$phone}", $tokens);
    }
}
