<?php

namespace App\Support;

use App\Http\Controllers\Front\SitemapController;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;

/**
 * نوع‌های نقشه‌ی سایت که ماژول‌ها اضافه می‌کنند (۲۰۲۶-۱۲-۰۸).
 *
 * نوع‌های نقشه در `Front\SitemapController::TYPES` ثابت بودند و ماژولی مثل آموزش راهی برای آوردن
 * دوره‌هایش به نقشه نداشت. ماژول در boot خود `register()` می‌کند و نوعش:
 * - نقشه‌ی `/sitemap-{type}.xml` می‌گیرد و وقتی آدرسی دارد در `/sitemap.xml` فهرست می‌شود؛
 * - بی ماژول سئو همیشه روشن است (چهار نوع پیش‌فرض هسته دست نمی‌خورند)؛
 * - با ماژول سئو در «سئو ‹ نقشه سایت» تیک دارد، و تا مدیر آن را در آن فرم ندیده روشن است
 *   (`Modules\Seo\Support\SeoSettings::sitemapTypes()`).
 *
 * تابع آدرس‌ها سقف تعداد را می‌گیرد و ردیف‌های `['loc' => string, 'lastmod' => DateTimeInterface|string|null,
 * 'image' => ?string]` را برمی‌گرداند. تابعی که خطا بدهد گزارش می‌شود و نوعش خالی می‌ماند؛ بقیه‌ی نقشه
 * کار می‌کند. کش نقشه با ذخیره‌ی مدل‌های هسته پاک می‌شود؛ ماژول با ذخیره و حذف مدل‌های خودش
 * `SitemapController::flushCache()` را صدا می‌زند.
 */
final class SitemapTypes
{
    /** @var array<string, array{label: string, urls: Closure(int): iterable<int, array<string, mixed>>}> */
    private static array $types = [];

    /**
     * ثبت یک نوع (ثبت دوباره‌ی همان نوع جای قبلی را می‌گیرد).
     *
     * @param  string  $type  کلید آدرس نقشه: حروف کوچک لاتین و خط تیره، غیر از نوع‌های هسته
     * @param  string  $label  برچسب تیکِ صفحه‌ی تنظیمات سئو
     * @param  Closure(int): iterable<int, array<string, mixed>>  $urls
     * @return void
     *
     * @throws InvalidArgumentException
     */
    public static function register(string $type, string $label, Closure $urls): void
    {
        // «index» کلید کش فهرست نقشه‌هاست
        if (preg_match('/^[a-z][a-z-]*$/', $type) !== 1 || $type === 'index' || in_array($type, SitemapController::TYPES, true)) {
            throw new InvalidArgumentException("Sitemap type [{$type}] is not a valid new type.");
        }

        self::$types[$type] = ['label' => $label, 'urls' => $urls];
    }

    /**
     * حذف یک نوع.
     *
     * @param  string  $type
     * @return void
     */
    public static function forget(string $type): void
    {
        unset(self::$types[$type]);
    }

    /**
     * پاک‌کردن همه (فقط برای تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$types = [];
    }

    /**
     * کلید نوع‌های ثبت‌شده به ترتیب ثبت.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::$types);
    }

    /**
     * برچسب نوع‌های ثبت‌شده.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_map(fn (array $entry): string => $entry['label'], self::$types);
    }

    /**
     * آدرس‌های یک نوع با lastmod به شکل ISO؛ نوع ثبت‌نشده یا تابع خطادار ⇐ خالی.
     *
     * @param  string  $type
     * @param  int  $limit
     * @return Collection<int, array{loc: string, lastmod: ?string, image: ?string}>
     */
    public static function urls(string $type, int $limit): Collection
    {
        if (! isset(self::$types[$type])) {
            return collect();
        }

        try {
            return collect((self::$types[$type]['urls'])($limit))->take($limit)->map(function (array $row): array {
                $lastmod = $row['lastmod'] ?? null;

                return [
                    'loc'     => (string) $row['loc'],
                    'lastmod' => $lastmod instanceof DateTimeInterface ? Carbon::instance($lastmod)->toAtomString() : $lastmod,
                    'image'   => $row['image'] ?? null,
                ];
            })->values();
        } catch (Throwable $e) {
            report($e);

            return collect();
        }
    }
}
