<?php

namespace Modules\Academy\Import;

use Illuminate\Support\Carbon;

/**
 * زمان‌های مبدأ ⇐ Carbon در منطقه‌ی زمانی برنامه — ۲۰۲۶-۱۲-۰۷.
 *
 * دام: `Carbon::createFromTimestamp()` در Carbon 3 بدون منطقه‌ی زمانی، UTC برمی‌گرداند. لاراول
 * همان ساعت دیواری را بی‌منطقه در ستون datetime می‌نویسد و موقع خواندن با `Asia/Tehran` تفسیرش
 * می‌کند ⇒ هر تاریخ وارد‌شده سه و نیم ساعت جابه‌جا می‌شد (تست واردکننده گرفتش).
 */
final class LegacyTime
{
    /**
     * عدد یونیکس (ثانیه) ⇐ زمان در منطقه‌ی زمانی برنامه؛ null برای خالی یا صفر.
     *
     * @param  int|string|null  $unix
     * @return Carbon|null
     */
    public static function fromUnix(int|string|null $unix): ?Carbon
    {
        $unix = (int) $unix;

        return $unix > 0 ? Carbon::createFromTimestamp($unix, (string) config('app.timezone')) : null;
    }

    /**
     * زمان متنی UTC (مثل `post_date_gmt` و `user_registered` وردپرس) ⇐ زمان در منطقه‌ی زمانی برنامه.
     *
     * null برای خالی، `0000-00-00` و سال بیرون از ۱۹۰۰ تا ۲۱۰۰؛ افزونه‌ی تاریخ شمسی گاهی همین ستون‌ها
     * را با سال شمسی (۱۴۰۱…) پر کرده است و آن تاریخ نباید میلادی خوانده شود.
     *
     * @param  string|null  $value
     * @return Carbon|null
     */
    public static function fromUtc(?string $value): ?Carbon
    {
        $value = trim((string) $value);
        if (preg_match('/^(\d{4})-\d{2}-\d{2}/', $value, $m) !== 1 || (int) $m[1] < 1900 || (int) $m[1] > 2100) {
            return null;
        }

        try {
            return Carbon::parse($value, 'UTC')->setTimezone((string) config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
