<?php

namespace Modules\Translation\Support;

use Illuminate\Support\Facades\Schema;
use Modules\Translation\Models\TranslationString;
use Throwable;

/**
 * ترجمه‌ی رشته‌ها در هر زبان:
 *
 * ۱. **مقدار تنظیمات** (`group=setting`): هر کلید جدول `settings` می‌تواند در هر زبان مقدار
 *    دیگری داشته باشد — عنوان سایت، شعار، متن دکمه‌های کاستومایزر، برچسب‌های سئو و … .
 *    خواندن از دل `Setting::get()` انجام می‌شود (قلاب `Setting::resolveValueUsing`)، پس هر
 *    جای هسته/قالب/ماژول که آن تنظیم را می‌خواند خودبه‌خود ترجمه را می‌گیرد؛ هیچ ویوی
 *    قالبی لازم نیست عوض شود.
 * ۲. **متن ثابت قالب** (`group=theme`): رشته‌هایی که در `settings` نیستند، با `t_string()`.
 *
 * همه‌ی ترجمه‌های یک زبان با **یک** کوئری در هر درخواست خوانده و حافظه می‌شوند (همان الگوی
 * `App\Support\SettingsMemo` هسته).
 */
class Strings
{
    /** @var array<string, array<string, string>> locale|group ⇒ [key ⇒ value] */
    private static array $memo = [];

    /** @var bool آیا الان داخل resolver هستیم؟ (جلوگیری از بازگشت بی‌پایان) */
    private static bool $resolving = false;

    /**
     * فهرست ترجمه‌های یک زبان در یک گروه.
     *
     * @param  string  $locale
     * @param  string  $group
     * @return array<string, string>
     */
    public static function map(string $locale, string $group = TranslationString::GROUP_SETTING): array
    {
        $cacheKey = $locale . '|' . $group;

        if (isset(self::$memo[$cacheKey])) {
            return self::$memo[$cacheKey];
        }

        self::$memo[$cacheKey] = [];

        try {
            if (! Schema::hasTable('translation_strings')) {
                return self::$memo[$cacheKey];
            }

            self::$memo[$cacheKey] = TranslationString::query()
                ->where('locale', $locale)
                ->where('group', $group)
                ->pluck('value', 'key')
                ->map(fn ($v) => (string) $v)
                ->all();
        } catch (Throwable) {
            // دیتابیس در دسترس نیست (migrate/نصب تازه)
        }

        return self::$memo[$cacheKey];
    }

    /**
     * قلاب `Setting::resolveValueUsing` — مقدار ترجمه‌شده‌ی یک تنظیم در زبان جاری.
     *
     * فقط رشته‌ها ترجمه می‌شوند؛ مقادیر عددی/بولی/آرایه‌ای (تنظیمات رفتاری) دست‌نخورده
     * می‌مانند تا یک ترجمه‌ی اشتباه رفتار سایت را عوض نکند.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    public static function resolveSetting(string $key, mixed $value): mixed
    {
        if (self::$resolving || ! is_string($value)) {
            return $value;
        }
        if (! Locales::multilingual() || Locales::onDefault()) {
            return $value;
        }

        self::$resolving = true;
        try {
            $translated = self::map(Locales::currentCode())[$key] ?? null;
        } finally {
            self::$resolving = false;
        }

        return ($translated !== null && $translated !== '') ? $translated : $value;
    }

    /**
     * ترجمه‌ی یک متن ثابت قالب (`t_string()`): اگر ترجمه نداشت، همان متن پیش‌فرض.
     *
     * @param  string  $key
     * @param  string|null  $default
     * @return string
     */
    public static function theme(string $key, ?string $default = null): string
    {
        $fallback = $default ?? $key;

        if (! Locales::multilingual() || Locales::onDefault()) {
            return $fallback;
        }

        $value = self::map(Locales::currentCode(), TranslationString::GROUP_THEME)[$key] ?? null;

        return ($value !== null && $value !== '') ? $value : $fallback;
    }

    /**
     * ذخیره‌ی یک ترجمه (مقدار خالی = حذف ترجمه ⇒ برگشت به مقدار زبان پیش‌فرض).
     *
     * @param  string  $locale
     * @param  string  $group
     * @param  string  $key
     * @param  string|null  $value
     * @return void
     */
    public static function put(string $locale, string $group, string $key, ?string $value): void
    {
        if ($value === null || trim($value) === '') {
            TranslationString::query()
                ->where('locale', $locale)->where('group', $group)->where('key', $key)
                ->delete();
        } else {
            TranslationString::query()->updateOrCreate(
                ['locale' => $locale, 'group' => $group, 'key' => $key],
                ['value' => $value]
            );
        }

        self::$memo = [];
    }

    /**
     * خالی‌کردن حافظه (بعد از ذخیره در پنل / در تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$memo = [];
    }
}
