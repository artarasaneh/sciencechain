<?php

namespace App\Support;

/**
 * نسخه‌ی نصب‌شده‌ی ArtaCMS — تک منبع حقیقت: فایل `VERSION` در ریشه‌ی پروژه.
 *
 * عمداً مستقیم از فایل خوانده می‌شود (نه config('artacms.version')) تا بلافاصله
 * بعد از جایگذاری فایل‌های یک آپدیت، حتی اگر config کش شده باشد، نسخه‌ی
 * واقعی روی دیسک برگردد.
 */
class AppVersion
{
    /**
     * نسخه‌ی فعلی؛ سایتی که هنوز فایل VERSION ندارد (قبل از نسخه‌گذاری) `0.0.0` است.
     *
     * @param  string|null  $basePath  ریشه‌ی پروژه (پیش‌فرض: base_path())
     * @return string
     */
    public static function current(?string $basePath = null): string
    {
        $file = rtrim($basePath ?? base_path(), '/') . '/VERSION';
        $raw  = is_file($file) ? trim((string) file_get_contents($file)) : '';

        return self::isValid($raw) ? $raw : '0.0.0';
    }

    /**
     * آیا رشته یک نسخه‌ی معتبر Semantic Versioning ساده (X.Y.Z) است؟
     *
     * @param  string  $version
     * @return bool
     */
    public static function isValid(string $version): bool
    {
        return preg_match('/^\d+\.\d+\.\d+$/', $version) === 1;
    }

    /**
     * مقایسه‌ی دو نسخه — منفی/صفر/مثبت مثل version_compare.
     *
     * @param  string  $a
     * @param  string  $b
     * @return int
     */
    public static function compare(string $a, string $b): int
    {
        return version_compare($a, $b);
    }
}
