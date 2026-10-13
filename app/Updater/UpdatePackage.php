<?php

namespace App\Updater;

use App\Support\AppVersion;
use RuntimeException;
use ZipArchive;

/**
 * خواندن و اعتبارسنجی یک بسته‌ی زیپ آپدیت.
 *
 * ساختار بسته (ساخته‌شده با `php artisan artacms:release`):
 *   update.json       مانیفست: product, version, min_version, php, released_at,
 *                     notes, files {path: {sha256, size}}, deleted [paths],
 *                     mirror [dirs]
 *   update.json.sig   امضای Ed25519 (base64) روی بایت‌های دقیق update.json
 *   files/...         فایل‌های کد، با مسیر نسبی به ریشه‌ی پروژه
 *
 * چون هش هر فایل داخل مانیفست است و مانیفست امضا شده، امضا کل بسته را
 * پوشش می‌دهد؛ هش هر فایل موقع استخراج دوباره چک می‌شود.
 */
class UpdatePackage
{
    public const MANIFEST = 'update.json';

    public const SIGNATURE = 'update.json.sig';

    public const FILES_PREFIX = 'files/';

    /** @var array<string, mixed> */
    private array $manifest;

    /**
     * @param  string  $zipPath
     * @param  array<string, mixed>  $manifest
     */
    private function __construct(private readonly string $zipPath, array $manifest)
    {
        $this->manifest = $manifest;
    }

    /**
     * باز کردن و اعتبارسنجی کامل بسته (امضا، محصول، نسخه، ساختار، مسیرها).
     * هر مشکلی = RuntimeException با پیام فارسی قابل نمایش به مدیر سایت.
     *
     * @param  string  $zipPath
     * @param  string  $publicKey       کلید عمومی base64
     * @param  string  $currentVersion  نسخه‌ی نصب‌شده
     * @return self
     */
    public static function open(string $zipPath, string $publicKey, string $currentVersion): self
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('افزونه‌ی zip روی PHP این سرور فعال نیست.');
        }
        if (trim($publicKey) === '') {
            throw new RuntimeException('کلید عمومی آپدیت در config/updater.php تنظیم نشده؛ این نصب هنوز آپدیت نمی‌پذیرد.');
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('فایل انتخاب‌شده یک زیپ معتبر نیست.');
        }

        try {
            $raw       = $zip->getFromName(self::MANIFEST);
            $signature = $zip->getFromName(self::SIGNATURE);

            if ($raw === false || $signature === false) {
                throw new RuntimeException('این فایل بسته‌ی آپدیت ArtaCMS نیست (update.json یا امضا پیدا نشد).');
            }
            if (! UpdateSignature::verify($raw, $signature, $publicKey)) {
                throw new RuntimeException('امضای بسته معتبر نیست — بسته دستکاری شده یا از منبع رسمی نیست.');
            }

            $manifest = json_decode($raw, true);
            if (! is_array($manifest)) {
                throw new RuntimeException('مانیفست بسته خراب است.');
            }

            self::validateManifest($manifest, $currentVersion);
            self::validateEntries($zip, $manifest);
        } finally {
            $zip->close();
        }

        return new self($zipPath, $manifest);
    }

    /**
     * @param  array<string, mixed>  $m
     * @param  string  $currentVersion
     * @return void
     */
    private static function validateManifest(array $m, string $currentVersion): void
    {
        if (($m['product'] ?? null) !== config('updater.product')) {
            throw new RuntimeException('این بسته برای محصول دیگری ساخته شده است.');
        }

        $version = (string) ($m['version'] ?? '');
        if (! AppVersion::isValid($version)) {
            throw new RuntimeException('شماره‌ی نسخه‌ی بسته نامعتبر است.');
        }
        if (AppVersion::compare($version, $currentVersion) <= 0) {
            throw new RuntimeException("نسخه‌ی بسته ({$version}) جدیدتر از نسخه‌ی نصب‌شده ({$currentVersion}) نیست.");
        }

        $min = $m['min_version'] ?? null;
        if ($min !== null && $min !== '' && AppVersion::compare($currentVersion, (string) $min) < 0) {
            throw new RuntimeException("این بسته فقط روی نسخه‌ی {$min} یا بالاتر نصب می‌شود؛ نسخه‌ی فعلی {$currentVersion} است. اول آپدیت‌های قبلی را نصب کنید.");
        }

        $php = $m['php'] ?? null;
        if ($php !== null && $php !== '' && version_compare(PHP_VERSION, (string) $php, '<')) {
            throw new RuntimeException("این نسخه به PHP {$php} یا بالاتر نیاز دارد؛ نسخه‌ی PHP سرور " . PHP_VERSION . ' است.');
        }

        if (! is_array($m['files'] ?? null) || $m['files'] === []) {
            throw new RuntimeException('بسته هیچ فایلی ندارد.');
        }
        if (isset($m['deleted']) && ! is_array($m['deleted'])) {
            throw new RuntimeException('فهرست فایل‌های حذفی بسته نامعتبر است.');
        }
        if (isset($m['mirror']) && ! is_array($m['mirror'])) {
            throw new RuntimeException('فهرست پوشه‌های هم‌شکل بسته نامعتبر است.');
        }

        foreach (array_merge(array_keys($m['files']), $m['deleted'] ?? [], $m['mirror'] ?? []) as $path) {
            if (! is_string($path) || UpdatePaths::normalize($path) === null) {
                throw new RuntimeException('بسته شامل مسیر ناامن است: ' . (is_string($path) ? $path : '?'));
            }
        }
        foreach ($m['files'] as $path => $meta) {
            if (! is_array($meta) || ! is_string($meta['sha256'] ?? null) || ! is_int($meta['size'] ?? null)) {
                throw new RuntimeException("مشخصات فایل {$path} در مانیفست ناقص است.");
            }
        }
    }

    /**
     * محتوای زیپ باید دقیقاً همان فایل‌های مانیفست باشد؛ بدون لینک نمادین.
     *
     * @param  ZipArchive  $zip
     * @param  array<string, mixed>  $m
     * @return void
     */
    private static function validateEntries(ZipArchive $zip, array $m): void
    {
        $expected = $m['files'];
        $seen     = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);

            if ($name === self::MANIFEST || $name === self::SIGNATURE || str_ends_with($name, '/')) {
                continue;
            }

            $opsys = 0;
            $attr  = 0;
            $zip->getExternalAttributesIndex($i, $opsys, $attr);
            if ($opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                throw new RuntimeException("بسته شامل لینک نمادین است: {$name}");
            }

            if (! str_starts_with($name, self::FILES_PREFIX)) {
                throw new RuntimeException("فایل ناشناخته در بسته: {$name}");
            }
            $relative = substr($name, strlen(self::FILES_PREFIX));
            if (! isset($expected[$relative])) {
                throw new RuntimeException("فایل خارج از مانیفست در بسته: {$relative}");
            }
            $seen++;
        }

        if ($seen !== count($expected)) {
            throw new RuntimeException('بسته ناقص است — بعضی فایل‌های مانیفست داخل زیپ نیستند.');
        }
    }

    /**
     * @return string
     */
    public function version(): string
    {
        return (string) $this->manifest['version'];
    }

    /**
     * @return array<string, array{sha256: string, size: int}>
     */
    public function files(): array
    {
        return $this->manifest['files'];
    }

    /**
     * @return array<int, string>
     */
    public function deleted(): array
    {
        return array_values($this->manifest['deleted'] ?? []);
    }

    /**
     * پوشه‌هایی (مثل vendor و public/build) که روی سایت دقیقاً هم‌شکل بسته
     * می‌شوند: فایلی که آنجا هست ولی در بسته نیست، حذف می‌شود.
     *
     * @return array<int, string>
     */
    public function mirror(): array
    {
        return array_values($this->manifest['mirror'] ?? []);
    }

    /**
     * یادداشت‌های انتشار برای نمایش به مدیر.
     *
     * @return array<int, string>
     */
    public function notes(): array
    {
        $notes = $this->manifest['notes'] ?? [];

        return array_values(array_filter((array) $notes, 'is_string'));
    }

    /**
     * @return string|null
     */
    public function releasedAt(): ?string
    {
        return $this->manifest['released_at'] ?? null;
    }

    /**
     * @return string
     */
    public function zipPath(): string
    {
        return $this->zipPath;
    }
}
