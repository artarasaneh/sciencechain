<?php

namespace Modules\Shop\Support;

use Closure;
use Modules\Shop\Models\Product;
use Throwable;

/**
 * تصویر محصولی که خودش تصویری ندارد، از ماژولی که صاحب آن است (۲۰۲۶-۱۲-۰۸).
 *
 * محصول هر دوره‌ی ماژول آموزش بی‌تصویر ساخته می‌شود و تصویرش جلد دوره است؛ بدون این رجیستری سبد، صفحه‌ی
 * مرور، سبد کوچک سربرگ و پنل تصویر جایگزین نشان می‌دادند. ماژول در boot خود `register()` می‌کند؛ تابعش
 * محصول را می‌گیرد و مسیر تصویر روی دیسک `public` را برمی‌گرداند (همان شکل `ProductImage::image_path`)
 * یا null. تابعی که خطا بدهد گزارش و نادیده گرفته می‌شود.
 */
final class ProductImages
{
    /** @var array<string, Closure(Product): ?string> */
    private static array $resolvers = [];

    /**
     * ثبت تابع (ثبت دوباره با همان کلید جای قبلی را می‌گیرد).
     *
     * @param  string  $key  نام ماژول
     * @param  Closure(Product): ?string  $resolver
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
     * مسیر تصویری که یک ماژول برای این محصول می‌دهد (دیسک `public`)، یا null.
     *
     * @param  Product  $product
     * @return string|null
     */
    public static function pathFor(Product $product): ?string
    {
        foreach (self::$resolvers as $resolver) {
            try {
                $path = $resolver($product);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if (is_string($path) && $path !== '') {
                return $path;
            }
        }

        return null;
    }
}
