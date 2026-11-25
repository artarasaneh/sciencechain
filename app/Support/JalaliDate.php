<?php

namespace App\Support;

use DateTimeInterface;

/**
 * تاریخ شمسی (جلالی) بدون وابستگی خارجی — برای متای «تاریخ شمسی» و «زمان مطالعه»ی ویجت «نوشته‌ها»
 * آرت‌منتور (۲۰۲۶-۱۱-۰۷، تصمیم کاربر). الگوریتم استاندارد تبدیل میلادی ⇒ جلالی (jdf).
 */
class JalaliDate
{
    /**
     * میلادی ⇒ [سال، ماه، روز] شمسی.
     *
     * @return array{0:int,1:int,2:int}
     */
    public static function fromGregorian(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $jm = $days < 186 ? 1 + intdiv($days, 31) : 7 + intdiv($days - 186, 30);
        $jd = 1 + ($days < 186 ? $days % 31 : ($days - 186) % 30);

        return [$jy, $jm, $jd];
    }

    /**
     * «۱۴۰۵/۰۸/۰۸» — تاریخ شمسی با ارقام فارسی.
     */
    public static function format(DateTimeInterface $date): string
    {
        [$y, $m, $d] = self::fromGregorian((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));

        return self::faDigits(sprintf('%04d/%02d/%02d', $y, $m, $d));
    }

    /** نام ماه‌های شمسی. */
    private const MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

    /**
     * «۴ آذر ۱۴۰۵» — تاریخ شمسی با نام ماه (هم‌ارز Intl.DateTimeFormat('fa-IR', {day,month:'long',year})).
     * ویجت «مشخصات نوشته»ی آرت‌منتور از این استفاده می‌کند (۲۰۲۶-۱۱-۲۵، رفع CLS: تاریخ‌ها قبلاً
     * سمت مرورگر با Intl ساخته می‌شدند و بعد از نمایش اول متن را پایین می‌پراندند).
     */
    public static function formatLong(DateTimeInterface $date): string
    {
        [$y, $m, $d] = self::fromGregorian((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));

        return self::faDigits($d . ' ' . self::MONTHS[$m - 1] . ' ' . $y);
    }

    /**
     * ارقام لاتین ⇒ فارسی.
     */
    public static function faDigits(string $s): string
    {
        return strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /**
     * زمان مطالعه (دقیقه) از متن HTML: تعداد واژه‌ها ÷ ۲۰۰، حداقل ۱.
     */
    public static function readMinutes(?string $html): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags(str_replace('<', ' <', (string) $html))), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) round(count($words) / 200));
    }
}
