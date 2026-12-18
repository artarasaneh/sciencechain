<?php

namespace Modules\SmsLogin\Support;

/** شماره‌های موبایل ایران را به قالب 09xxxxxxxxx تبدیل می‌کند. */
final class IranMobile
{
    private const DIGITS = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /**
     * شکل متعارف `09xxxxxxxxx`، یا null وقتی موبایل ایران نیست.
     */
    public static function normalize(?string $input): ?string
    {
        $input = self::latinDigits((string) $input);
        if (! preg_match('/^[+0-9()\s-]+$/', $input)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '98')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && $digits[0] === '9') {
            $digits = '0' . $digits;
        }

        return preg_match('/^09\d{9}$/', $digits) === 1 ? $digits : null;
    }

    public static function latinDigits(string $input): string
    {
        return strtr($input, self::DIGITS);
    }
}
