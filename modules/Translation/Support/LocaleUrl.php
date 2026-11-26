<?php

namespace Modules\Translation\Support;

use Illuminate\Routing\Route;
use Modules\Translation\Models\Language;

/**
 * آدرس‌دهی زبان‌ها.
 *
 * قرارداد پروژه (تصمیم کاربر ۲۰۲۶-۱۱-۲۶): زبان پیش‌فرض **بدون** پیشوند و بقیه‌ی زبان‌ها زیر
 * پیشوند خودشان ⇒ نصب ماژول روی سایت زنده هیچ آدرس ایندکس‌شده‌ای را عوض نمی‌کند
 * (`/about` همان `/about` می‌ماند و نسخه‌ی انگلیسی‌اش `/en/about-us` می‌شود).
 *
 * تولید آدرس با یک قلاب رسمی لاراول انجام می‌شود: `URL::formatPathUsing()` که تنها نقطه‌ی
 * مشترک `url()` و `route()` است (`UrlGenerator::format()`). پس هیچ‌کدام از هزاران
 * `route(...)`/`url(...)` موجود در هسته و ماژول‌ها لازم نیست عوض شود — همه خودبه‌خود
 * آدرس زبان جاری را می‌سازند. `asset()`/`theme_asset()` از `format()` رد نمی‌شوند، پس
 * فایل‌های استاتیک هرگز پیشوند نمی‌گیرند.
 */
class LocaleUrl
{
    /**
     * بخش‌هایی که هرگز پیشوند زبان نمی‌گیرند: پنل مدیریت، APIها، فایل‌های استاتیک و
     * مسیرهای سرویس‌دهنده‌ی پیش‌نمایش کاستومایزر.
     *
     * @var array<int, string>
     */
    public const EXCLUDED_SEGMENTS = [
        'admin', 'api', '_bsc', 'storage', 'build', 'themes', 'vendor',
        'livewire', 'webhooks', 'up', 'robots.txt', 'artacms',
        // پوشه‌های واقعی روی هاست که وب‌سرور مستقیم سرو می‌کند (هم‌خانواده‌ی
        // App\Support\Permalinks::STATIC_RESERVED) — اگر جایی با url() ساخته شوند نباید پیشوند بگیرند
        'uploads', 'css', 'js', 'images', 'img', 'fonts', 'media', 'favicon.ico',
    ];

    /** @var bool آیا هم‌اکنون داخل `apply()` هستیم؟ (محافظ بازگشت) */
    private static bool $applying = false;

    /**
     * افزودن پیشوند زبان جاری به یک مسیر (قلاب `URL::formatPathUsing`).
     *
     * @param  string  $path  مسیر با اسلش ابتدایی (خروجی `UrlGenerator::format`)
     * @param  Route|null  $route  وقتی آدرس از `route()` ساخته شده
     * @return string
     */
    public static function apply(string $path, ?Route $route = null): string
    {
        // ⚠️ محافظ بازگشت (re-entrancy): خواندن فهرست زبان‌ها ممکن است یک رویداد کش شلیک کند و
        // شنونده‌ی آن رویداد (مثلاً جمع‌کننده‌ی کش Debugbar) دوباره `url()`/`route()` صدا بزند
        // ⇒ حلقه‌ی بی‌پایان و کرش. در فراخوانی تودرتو، مسیر دست‌نخورده برمی‌گردد (آدرس‌های
        // داخلی ابزارهای توسعه هم از قبل جزو مسیرهای مستثنا هستند).
        if (self::$applying) {
            return $path;
        }

        self::$applying = true;

        try {
            return self::prefixed($path, $route);
        } finally {
            self::$applying = false;
        }
    }

    /**
     * منطق واقعی افزودن پیشوند (داخل محافظ بازگشت).
     *
     * @param  string  $path
     * @param  Route|null  $route
     * @return string
     */
    private static function prefixed(string $path, ?Route $route = null): string
    {
        $prefix = Locales::currentPrefix();

        if ($prefix === '' || ! Locales::multilingual()) {
            return $path;
        }
        if (self::isExcluded($path, $route)) {
            return $path;
        }
        if (self::hasPrefix($path, $prefix)) {
            return $path; // از قبل پیشوند دارد (آدرس دستیِ /en/...)
        }

        return '/' . $prefix . ($path === '/' ? '' : $path);
    }

    /**
     * آیا این مسیر/روت از پیشوند زبان مستثناست؟
     *
     * @param  string  $path
     * @param  Route|null  $route
     * @return bool
     */
    public static function isExcluded(string $path, ?Route $route = null): bool
    {
        $name = $route?->getName() ?? '';
        if ($name !== '' && (str_starts_with($name, 'admin.') || str_starts_with($name, 'api.'))) {
            return true;
        }

        $first = strtolower(explode('/', trim($path, '/'))[0] ?? '');

        return $first !== '' && in_array($first, self::EXCLUDED_SEGMENTS, true);
    }

    /**
     * آیا مسیر با این پیشوند شروع می‌شود؟
     *
     * @param  string  $path
     * @param  string  $prefix
     * @return bool
     */
    public static function hasPrefix(string $path, string $prefix): bool
    {
        $trimmed = trim($path, '/');

        return $trimmed === $prefix || str_starts_with($trimmed, $prefix . '/');
    }

    /**
     * جدا کردن پیشوند زبان از ابتدای یک مسیر.
     *
     * @param  string  $path  مسیر درخواست (با یا بدون اسلش ابتدایی)
     * @return array{0: Language|null, 1: string}  [زبان، مسیر بدون پیشوند (با اسلش ابتدایی)]
     */
    public static function split(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return [null, '/'];
        }

        $segments = explode('/', $trimmed);
        $language = Locales::byPrefix($segments[0]);

        if ($language === null) {
            return [null, '/' . $trimmed];
        }

        array_shift($segments);
        $rest = implode('/', $segments);

        return [$language, '/' . $rest];
    }

    /**
     * آدرس مطلق یک مسیر در یک زبان مشخص — مستقل از زبان جاریِ درخواست.
     *
     * @param  string  $path  مسیر بدون پیشوند زبان (مثل `/about-us`)
     * @param  Language  $language
     * @return string
     */
    public static function absolute(string $path, Language $language): string
    {
        $root = rtrim(url('/'), '/');
        // url('/') خودش پیشوند زبان جاری را می‌گیرد؛ آن را برمی‌داریم تا ریشه‌ی خام بماند
        $currentPrefix = Locales::currentPrefix();
        if ($currentPrefix !== '' && str_ends_with($root, '/' . $currentPrefix)) {
            $root = substr($root, 0, -1 * (strlen($currentPrefix) + 1));
        }

        $path = '/' . ltrim($path, '/');
        $prefix = $language->url_prefix !== '' ? '/' . $language->url_prefix : '';

        return $root . $prefix . ($path === '/' ? '' : $path);
    }

    /**
     * آدرس خانه‌ی یک زبان.
     *
     * @param  Language  $language
     * @return string
     */
    public static function home(Language $language): string
    {
        return self::absolute('/', $language) ?: '/';
    }
}
