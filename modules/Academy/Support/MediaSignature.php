<?php

namespace Modules\Academy\Support;

/**
 * الگوریتم امضای لینک موقت فایل جلسه.
 *
 * ⚠️ دروازه‌ی روی هاست فایل‌ها (`Resources/download-gate/gate.php`) همین محاسبه را بدون لاراول
 * تکرار می‌کند؛ هر تغییری اینجا باید آنجا هم انجام شود (تست `AcademyMediaUrlTest` برابری
 * هر دو را می‌سنجد).
 *
 * امضا = HMAC-SHA256(کلید، «مسیرِ رمزگشایی‌شده|زمان انقضا»)، با base64 امن برای آدرس.
 * مسیر قبل از امضا رمزگشایی می‌شود تا «%D8%A7» و «ا» یا «%20» و فاصله یک امضا بدهند؛ مرورگر
 * هر شکلی را که بفرستد، دروازه همان را می‌سازد.
 */
class MediaSignature
{
    /**
     * امضای یک مسیر تا یک زمان انقضا.
     *
     * @param  string  $path  بخش مسیر آدرس (رمزگشایی‌شده یا نشده)
     * @param  int  $expires  زمان انقضا (unix)
     * @param  string  $secret
     * @return string
     */
    public static function sign(string $path, int $expires, string $secret): string
    {
        $mac = hash_hmac('sha256', rawurldecode($path) . '|' . $expires, $secret, true);

        return rtrim(strtr(base64_encode($mac), '+/', '-_'), '=');
    }

    /**
     * بررسی امضا (برای تست و هر دروازه‌ی PHP دیگر).
     *
     * @param  string  $path
     * @param  string  $expires
     * @param  string  $signature
     * @param  string  $secret
     * @param  int  $now
     * @return bool
     */
    public static function verify(string $path, string $expires, string $signature, string $secret, int $now): bool
    {
        if ($secret === '' || $signature === '' || ! ctype_digit($expires) || (int) $expires < $now) {
            return false;
        }

        return hash_equals(self::sign($path, (int) $expires, $secret), $signature);
    }
}
