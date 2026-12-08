<?php

namespace Modules\Shop\Support;

use Closure;
use Throwable;

/**
 * محصولی که ارسال فیزیکی ندارد (۲۰۲۶-۱۲-۰۸).
 *
 * سبدی که همه‌ی اقلامش مجازی است (`Cart::needsShipping()`) در تسویه‌حساب از گام «آدرس تحویل» و
 * «روش ارسال» رد می‌شود و سفارشش بی‌آدرس و بی‌هزینه‌ی ارسال ساخته می‌شود. مجازی یعنی یا
 * `is_downloadable` محصول روشن است، یا ماژولی آن را از آنِ خود اعلام کرده؛ مثل ماژول آموزش برای
 * محصول هر دوره، که واردکننده و پنل آن را بی‌علامت دانلودی می‌سازند.
 *
 * ماژول در boot خود `register()` می‌کند. تابعش شناسه‌های محصول را می‌گیرد و آن‌هایی را که مجازی
 * می‌داند برمی‌گرداند. تابعی که خطا بدهد گزارش و نادیده گرفته می‌شود، یعنی محصول فیزیکی حساب می‌شود:
 * پرسیدن آدرسِ اضافه بی‌خطرتر از رد شدن از آدرسی است که لازم بود.
 */
final class VirtualProducts
{
    /** @var array<string, Closure(array<int, int>): iterable<int|string>> */
    private static array $resolvers = [];

    /**
     * ثبت تابع تشخیص (ثبت دوباره با همان کلید جای قبلی را می‌گیرد).
     *
     * @param  string  $key  نام ماژول
     * @param  Closure(array<int, int>): iterable<int|string>  $resolver
     * @return void
     */
    public static function register(string $key, Closure $resolver): void
    {
        self::$resolvers[$key] = $resolver;
    }

    /**
     * حذف تابع یک ماژول.
     *
     * @param  string  $key
     * @return void
     */
    public static function forget(string $key): void
    {
        unset(self::$resolvers[$key]);
    }

    /**
     * پاک‌کردن همه‌ی تابع‌ها (فقط برای تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$resolvers = [];
    }

    /**
     * شناسه‌هایی از این فهرست که هیچ ماژولی مجازی‌شان نمی‌داند.
     *
     * @param  array<int, int|string>  $productIds
     * @return array<int, int>
     */
    public static function unclaimed(array $productIds): array
    {
        $left = array_values(array_unique(array_map('intval', $productIds)));

        foreach (self::$resolvers as $resolver) {
            if ($left === []) {
                break;
            }

            try {
                $claimed = [];
                foreach ($resolver($left) as $id) {
                    $claimed[] = (int) $id;
                }
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            $left = array_values(array_diff($left, $claimed));
        }

        return $left;
    }
}
