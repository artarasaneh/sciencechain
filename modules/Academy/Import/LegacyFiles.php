<?php

namespace Modules\Academy\Import;

use Illuminate\Support\Facades\Storage;

/**
 * کپی فایل‌های بارگذاری‌شده‌ی سامانه‌ی قبلی (`/store/…`) به دیسک `public` — ۲۰۲۶-۱۲-۰۷.
 *
 * مقصد همان ساختار مسیر را زیر `legacy/` نگه می‌دارد (`/store/1/a.jpg` ⇐ `legacy/store/1/a.jpg`)،
 * پس یک ریدایرکت ساده‌ی `/store/(.*)` ⇐ `/storage/legacy/store/$1` همه‌ی آدرس‌های قدیمی را زنده
 * نگه می‌دارد، و تصویرها روی دیسک `storage` می‌مانند که `ImageAttrs` اندازه و WebP‌شان را می‌شناسد.
 *
 * فقط فایلی کپی می‌شود که ردیف واردشده به آن اشاره کند: پوشه‌ی `store` سایت قدیمی فایل‌های
 * شخصی دیگر (آواتار کاربر واردنشده، مدارک) هم دارد که نباید یکجا عمومی شوند. مسیری که از
 * پوشه‌ی مبدأ بیرون بزند (`..`) یا بیرون از `/store/` باشد هرگز خوانده نمی‌شود.
 *
 * قاعده‌ی ایمنی همان `artacms:relocate-legacy-images`: مسیر فقط وقتی برگردانده می‌شود که فایل
 * واقعاً هست؛ ستون تصویر هیچ‌وقت به فایلی ناموجود اشاره نمی‌کند.
 * فایلی که اجرای قبلی کپی کرده بدون پوشه‌ی مبدأ هم شناخته می‌شود، پس اجرای دوباره بی `--files`
 * تصویرها را پاک نمی‌کند.
 */
final class LegacyFiles
{
    /** پوشه‌ی مقصد داخل دیسک */
    public const DIRECTORY = 'legacy';

    /** پیشوند مسیرهای بارگذاری سامانه‌ی قبلی */
    private const STORE = 'store/';

    /**
     * @param  string|null  $root  ریشه‌ی وب سایت قدیمی (پوشه‌ای که `store/` داخلش است)؛ null یعنی بدون فایل
     * @param  bool  $dryRun  فقط وجود فایل سنجیده می‌شود، چیزی کپی نمی‌شود
     * @param  string  $disk
     */
    public function __construct(
        private readonly ?string $root,
        private readonly bool $dryRun = false,
        private readonly string $disk = 'public',
    ) {}

    /**
     * آیا پوشه‌ی فایل‌ها داده شده است؟
     *
     * @return bool
     */
    public function enabled(): bool
    {
        return $this->root !== null && $this->root !== '';
    }

    /**
     * فایل را کپی می‌کند و مسیر نسبی دیسک را برمی‌گرداند؛ null اگر نشد (دلیلش در گزارش).
     *
     * @param  string|null  $value  مسیر یا آدرس کامل ذخیره‌شده در مبدأ
     * @param  ImportReport  $report
     * @param  string  $section  بخش گزارش، مثلاً «تصویر دوره»
     * @return string|null
     */
    public function import(?string $value, ImportReport $report, string $section): ?string
    {
        $relative = self::storePath($value);

        if ($relative === null) {
            if (trim((string) $value) !== '') {
                $report->add($section, 'بیرون از /store/ (وارد نشد)');
            }

            return null;
        }

        $target = self::DIRECTORY . '/' . $relative;
        $storage = Storage::disk($this->disk);

        // اجرای دوباره بدون --files (یا فایلی که از آرشیو تازه افتاده) نشانی کپی قبلی را نگه می‌دارد
        $source = $this->enabled() ? $this->sourceFile($relative) : null;
        if ($source === null) {
            if ($storage->exists($target)) {
                $report->add($section, 'فایل از قبل بود');

                return $target;
            }
            $report->add($section, $this->enabled() ? 'در فایل‌های مبدأ نبود' : 'بدون --files (وارد نشد)');

            return null;
        }

        if ($storage->exists($target) && $storage->size($target) === filesize($source)) {
            $report->add($section, 'فایل از قبل بود');

            return $target;
        }

        if (! $this->dryRun) {
            $stream = fopen($source, 'rb');
            try {
                $storage->writeStream($target, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        $report->add($section, 'فایل کپی شد');

        return $target;
    }

    /**
     * مسیر نسبی زیر `store/` از مقدار مبدأ، یا null اگر بیرون از آن یا مشکوک است.
     *
     * فقط مسیر نسبی به ریشه (`/store/…`) فایل همین سایت است. آدرس کامل با دامنه پذیرفته نمی‌شود،
     * حتی اگر مسیرش `/store/` باشد: ممکن است فایل هاست دیگری باشد (مثلاً هاست دانلود) که فقط
     * هم‌نام است. در دامپ ساینس‌چین هیچ آدرس کاملی به `/store/` نبود.
     *
     * @param  string|null  $value
     * @return string|null
     */
    public static function storePath(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || preg_match('#^[a-z][a-z0-9+.-]*:|^//#i', $value) === 1) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', rawurldecode(strtok($value, '?#') ?: '')), '/');

        if (! str_starts_with($path, self::STORE) || str_contains($path, "\0")) {
            return null;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..' || $segment === '.') {
                return null;
            }
        }

        return $path === self::STORE ? null : $path;
    }

    /**
     * مسیر واقعی فایل مبدأ، فقط اگر هست و داخل ریشه‌ی داده‌شده است.
     *
     * @param  string  $relative
     * @return string|null
     */
    private function sourceFile(string $relative): ?string
    {
        $root = realpath((string) $this->root);
        $file = realpath($root . '/' . $relative);

        if ($root === false || $file === false || ! is_file($file)) {
            return null;
        }

        // پیوند نمادینی که بیرون از ریشه برود هم رد می‌شود
        return str_starts_with($file, rtrim($root, '/') . '/') ? $file : null;
    }
}
