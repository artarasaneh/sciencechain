<?php

namespace App\Support;

/**
 * محاسبه‌ی نسخه‌ی روشن‌تر/تیره‌تر یک رنگ hex برای سیستم رنگ‌بندی سفارشی‌سازی
 * قالب (primary/secondary). طراحی اصلی تم default-shop از قرمز روشن
 * (#e52727) برای حالت عادی و قرمز تیره‌تر (#cb1818) برای حالت focus/لینک
 * استفاده می‌کند — نسبت L(HSL) بین این دو تقریباً ۰.۸۵ است؛ برای رنگ ثانویه
 * هم مشکی (#333333) حالت عادی و خاکستری روشن‌تر (#4d4d4d) حالت active است
 * — نسبت L تقریباً ۱.۵ است. همین دو نسبت اینجا برای هر رنگ دلخواه تعمیم
 * داده شده تا با انتخاب رنگ کاربر، نسخه‌های مکمل خودکار ساخته شوند.
 */
class ThemeColor
{
    /** نسخه‌ی تیره‌تر یک رنگ (برای primary-dark) */
    public static function darken(string $hex, float $factor = 0.85): string
    {
        [$h, $s, $l] = self::hexToHsl($hex);
        // حداقل ۸٪ کاهش مطلق تضمین می‌شود تا برای رنگ‌های خیلی تیره هم تفاوت محسوس بماند
        $l = min($l * $factor, max(0, $l - 0.08));

        return self::hslToHex($h, $s, $l);
    }

    /** نسخه‌ی روشن‌تر یک رنگ (برای secondary-light) */
    public static function lighten(string $hex, float $factor = 1.5): string
    {
        [$h, $s, $l] = self::hexToHsl($hex);
        // حداقل ۱۰٪ افزایش مطلق تضمین می‌شود تا برای رنگ‌های خیلی تیره هم تفاوت محسوس بماند
        $l = max(min(1, $l * $factor), min(1, $l + 0.1));

        return self::hslToHex($h, $s, $l);
    }

    /** @return array{0: float, 1: float, 2: float} [hue, saturation, lightness] هرکدام بین ۰ و ۱ */
    private static function hexToHsl(string $hex): array
    {
        [$r, $g, $b] = array_map(fn ($v) => $v / 255, self::hexToRgb($hex));

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;

        if ($max === $min) {
            return [0.0, 0.0, $l];
        }

        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);

        $h = match ($max) {
            $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
            $g => ($b - $r) / $d + 2,
            default => ($r - $g) / $d + 4,
        };

        return [$h / 6, $s, $l];
    }

    private static function hslToHex(float $h, float $s, float $l): string
    {
        if ($s === 0.0) {
            $r = $g = $b = $l;
        } else {
            $hue2rgb = function (float $p, float $q, float $t): float {
                if ($t < 0) $t += 1;
                if ($t > 1) $t -= 1;
                if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
                if ($t < 1 / 2) return $q;
                if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;

                return $p;
            };

            $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
            $p = 2 * $l - $q;
            $r = $hue2rgb($p, $q, $h + 1 / 3);
            $g = $hue2rgb($p, $q, $h);
            $b = $hue2rgb($p, $q, $h - 1 / 3);
        }

        return sprintf('#%02x%02x%02x', (int) round($r * 255), (int) round($g * 255), (int) round($b * 255));
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}
