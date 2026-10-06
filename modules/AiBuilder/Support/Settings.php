<?php

namespace Modules\AiBuilder\Support;

/**
 * خواندن تنظیمات ماژول از config('ai-builder.*').
 * در تست‌های Unit بدون اپلیکیشن لاراول (config بایند نشده) مقدار پیش‌فرض برمی‌گردد.
 */
final class Settings
{
    /**
     * @param string $key     کلید داخل config/ai-builder (مثلاً 'parser')
     * @param mixed  $default مقدار پیش‌فرض وقتی config در دسترس نیست
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (function_exists('app') && app()->bound('config')) {
            return config("ai-builder.{$key}", $default);
        }
        return $default;
    }

    /**
     * @param string $key     کلید بولی
     * @param bool   $default مقدار پیش‌فرض
     */
    public static function bool(string $key, bool $default): bool
    {
        return filter_var(self::get($key, $default), FILTER_VALIDATE_BOOLEAN);
    }
}
