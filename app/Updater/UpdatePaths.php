<?php

namespace App\Updater;

/**
 * قواعد مسیر فایل‌های بسته‌ی آپدیت — مشترک بین سازنده‌ی بسته (artacms:release)
 * و اجرای آپدیت روی سایت مشتری، تا هر دو دقیقاً یک تعریف از «مسیر امن» و
 * «مسیر محافظت‌شده» داشته باشند.
 */
class UpdatePaths
{
    /**
     * @param  string  $basePath    ریشه‌ی پروژه روی همین سرور
     * @param  string  $publicPath  پوشه‌ی public واقعی (روی بعضی هاست‌ها public_html است)
     * @param  array<int, string>  $protected  الگوهای config('updater.protected')
     */
    public function __construct(
        private readonly string $basePath,
        private readonly string $publicPath,
        private readonly array $protected,
    ) {}

    /**
     * نمونه‌ی پیش‌فرض بر اساس همین نصب.
     *
     * @return self
     */
    public static function forApp(): self
    {
        return new self(base_path(), public_path(), (array) config('updater.protected', []));
    }

    /**
     * مسیر نسبی‌ای که از RecursiveDirectoryIterator ساخته شده ⇒ با جداکننده‌ی `/` بسته.
     * روی ویندوز، iterator مسیر زیرپوشه‌ها را با `\` برمی‌گرداند (`vendor/fresh\New.php`)؛ بی این
     * تبدیل، کلیدهای مانیفست (`vendor/fresh/New.php`) هرگز با فایل روی دیسک جور نمی‌شوند. روی
     * لینوکس/مک `\` یک حرف مجاز نام فایل است، پس فقط وقتی جداکننده‌ی سیستم `\` است تبدیل می‌شود.
     *
     * @param  string  $relative   بخش نسبی مسیر، همان‌طور که سیستم‌عامل داد
     * @param  string  $separator  جداکننده‌ی سیستم (برای تست قابل تعیین)
     * @return string
     */
    public static function fromFilesystem(string $relative, string $separator = DIRECTORY_SEPARATOR): string
    {
        return $separator === '\\' ? str_replace('\\', '/', $relative) : $relative;
    }

    /**
     * نرمال‌سازی و اعتبارسنجی یک مسیر نسبی داخل بسته (جلوگیری از Zip Slip).
     * مسیر مطلق، `..`، `.`، بک‌اسلش، بایت null و بخش خالی = ناامن (null).
     *
     * @param  string  $path
     * @return string|null
     */
    public static function normalize(string $path): ?string
    {
        if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
            return null;
        }
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) === 1) {
            return null;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $path;
    }

    /**
     * آیا مسیر با یکی از الگوها تطابق دارد؟
     * - پایان با `/`: کل پوشه
     * - دارای `*`: fnmatch با FNM_PATHNAME (پس `*.md` فقط فایل‌های ریشه)
     * - بقیه: خودِ مسیر یا هر چیزی زیر آن
     *
     * @param  string  $path
     * @param  array<int, string>  $patterns
     * @return bool
     */
    public static function matches(string $path, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (str_ends_with($pattern, '/')) {
                if (str_starts_with($path, $pattern) || $path === rtrim($pattern, '/')) {
                    return true;
                }
                continue;
            }

            if (str_contains($pattern, '*')) {
                if (fnmatch($pattern, $path, FNM_PATHNAME)) {
                    return true;
                }
                continue;
            }

            if ($path === $pattern || str_starts_with($path, $pattern . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * آیا آپدیت اجازه‌ی نوشتن/حذف این مسیر را ندارد؟
     *
     * @param  string  $path
     * @return bool
     */
    public function isProtected(string $path): bool
    {
        return self::matches($path, $this->protected);
    }

    /**
     * ریشه‌ی پروژه‌ای که آپدیت روی آن اعمال می‌شود.
     *
     * @return string
     */
    public function basePath(): string
    {
        return rtrim($this->basePath, '/');
    }

    /**
     * مسیر مطلق مقصد روی همین سرور. فایل‌های `public/...` به پوشه‌ی public
     * واقعی نصب نگاشت می‌شوند (نه لزوماً base_path('public')).
     *
     * @param  string  $relative
     * @return string
     */
    public function target(string $relative): string
    {
        if (str_starts_with($relative, 'public/')) {
            return rtrim($this->publicPath, '/') . '/' . substr($relative, strlen('public/'));
        }

        return rtrim($this->basePath, '/') . '/' . $relative;
    }
}
