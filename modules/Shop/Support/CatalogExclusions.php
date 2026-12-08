<?php

namespace Modules\Shop\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Modules\Shop\Models\Product;
use Throwable;

/**
 * محصولی که ماژولش آن را در صفحه‌های خودش می‌فروشد و فهرست‌های فروشگاه نشانش نمی‌دهند (۲۰۲۶-۱۲-۰۸).
 *
 * محصول هر دوره‌ی ماژول آموزش فقط حامل قیمت و سبد است؛ ویترینش صفحه‌ی دوره است. بی این رجیستری همان
 * محصول در فهرست و جستجوی فروشگاه، ابزارک‌ها، جستجوی سربرگ و نقشه‌ی سایت محصولات هم پیدا می‌شد، و صفحه‌ی
 * فروشگاهی جدایی داشت.
 *
 * ماژول در boot خود `register()` می‌کند:
 * - `$constraint` پرس‌وجوی محصولات را می‌گیرد و محصولات خودش را از آن کنار می‌گذارد (ستون را با نام جدول
 *   بنویسید، `products.id`: در شمارش دسته‌ها پرس‌وجو join دارد). `Product::scopePublished()` آن را اعمال
 *   می‌کند، پس هر فهرستی که «منتشرشده» می‌خواهد خودبه‌خود آن‌ها را نمی‌بیند. سبد، سفارش و پنل از
 *   `published()` استفاده نمی‌کنند و دست‌نخورده‌اند.
 * - `$url` آدرس صفحه‌ی ماژول برای یک محصول را می‌دهد؛ صفحه‌ی محصول فروشگاه به آن ۳۰۱ می‌دهد (null ⇐ ۴۰۴).
 *
 * تابعی که خطا بدهد گزارش و نادیده گرفته می‌شود: محصول در فروشگاه دیده می‌شود، که بی‌خطرتر از
 * از کار افتادن فهرست فروشگاه است.
 */
final class CatalogExclusions
{
    /** @var array<string, array{constraint: Closure(Builder): void, url: (Closure(Product): ?string)|null}> */
    private static array $modules = [];

    /**
     * ثبت یک ماژول (ثبت دوباره با همان کلید جای قبلی را می‌گیرد).
     *
     * @param  string  $key  نام ماژول
     * @param  Closure(Builder): void  $constraint
     * @param  (Closure(Product): ?string)|null  $url
     * @return void
     */
    public static function register(string $key, Closure $constraint, ?Closure $url = null): void
    {
        self::$modules[$key] = ['constraint' => $constraint, 'url' => $url];
    }

    /**
     * حذف یک ماژول.
     *
     * @param  string  $key
     * @return void
     */
    public static function forget(string $key): void
    {
        unset(self::$modules[$key]);
    }

    /**
     * پاک‌کردن همه (فقط برای تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$modules = [];
    }

    /**
     * کنارگذاشتن محصولات همه‌ی ماژول‌ها از این پرس‌وجو.
     *
     * @param  Builder  $query
     * @return void
     */
    public static function apply(Builder $query): void
    {
        foreach (self::$modules as $module) {
            try {
                // where تودرتو تا orWhere تابع ماژول به باقی پرس‌وجو نشت نکند
                $query->where(static fn (Builder $nested) => ($module['constraint'])($nested));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * این محصول منتشرشده را ماژولی از فروشگاه کنار گذاشته است؟
     *
     * @param  Product  $product
     * @return bool
     */
    public static function hides(Product $product): bool
    {
        return self::$modules !== []
            && ! Product::query()->whereKey($product->getKey())->published()->exists();
    }

    /**
     * آدرس صفحه‌ای که ماژول این محصول را در آن می‌فروشد، یا null.
     *
     * @param  Product  $product
     * @return string|null
     */
    public static function urlFor(Product $product): ?string
    {
        foreach (self::$modules as $module) {
            if ($module['url'] === null) {
                continue;
            }

            try {
                $url = ($module['url'])($product);
            } catch (Throwable $e) {
                report($e);

                continue;
            }

            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return null;
    }
}
