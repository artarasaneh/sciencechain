<?php

namespace Modules\Academy\Import;

/**
 * یکسان‌سازی شماره‌ی موبایل ایران از داده‌ی قدیمی — ۲۰۲۶-۱۲-۰۷.
 *
 * دامپ‌ها شماره را به هر شکلی دارند: `09…`، `989…`، `+98…`، `0098…`، با رقم فارسی یا عربی، با
 * فاصله و خط تیره، و حتی `9809…` (کد کشور چسبیده به صفر). همه به `09xxxxxxxxx` برمی‌گردند. شماره‌ای
 * که موبایل ایران نیست ولی شبیه شماره است (مثلاً خارجی یا ثابت) دست‌نخورده نگه داشته می‌شود؛ چیزی
 * که اصلاً شماره نیست (ایمیل در فیلد موبایل) کنار می‌رود.
 */
final class PhoneNumber
{
    /**
     * شماره‌ی یکسان‌شده، شماره‌ی خام تمیز، یا null.
     *
     * @param  string|null  $value
     * @return string|null
     */
    public static function normalize(?string $value): ?string
    {
        $mobile = self::iranMobile($value);
        if ($mobile !== null) {
            return $mobile;
        }

        $raw = trim(self::latinDigits((string) $value));
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        // فقط شکلی که واقعاً شماره است: رقم، فاصله، + و خط تیره و پرانتز، و دست‌کم ۷ رقم
        return preg_match('/^\+?[\d\s()\-]+$/', $raw) === 1 && strlen($digits) >= 7 ? $raw : null;
    }

    /**
     * فقط موبایل ایران به شکل `09xxxxxxxxx`، یا null.
     *
     * @param  string|null  $value
     * @return string|null
     */
    public static function iranMobile(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', self::latinDigits((string) $value)) ?? '';

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }

        $digits = ltrim($digits, '0');

        return preg_match('/^9\d{9}$/', $digits) === 1 ? '0' . $digits : null;
    }

    /**
     * رقم فارسی و عربی ⇐ لاتین.
     *
     * @param  string  $value
     * @return string
     */
    private static function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }
}
