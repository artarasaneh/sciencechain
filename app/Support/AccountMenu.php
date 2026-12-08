<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * پیوندهای منوی حساب کاربری که ماژول‌ها اضافه می‌کنند (۲۰۲۶-۱۲-۰۷).
 *
 * منوی حساب در ویوی فروشگاه و بازنویسی هر قالب (`shop::front.account._sidebar`) فهرست ثابتی داشت و
 * ماژولی مثل آموزش راهی برای افزودن «دوره‌های من» نداشت. ماژول در boot خود `add()` می‌کند و هر ویوی
 * منو فهرست خودش را از `merge()` رد می‌کند. پیوندی که مسیرش ثبت نشده (ماژول غیرفعال) نشان داده نمی‌شود.
 */
final class AccountMenu
{
    /** @var array<string, array{label: string, icon: string, after: string|null}> */
    private static array $items = [];

    /**
     * ثبت یک پیوند (ثبت دوباره‌ی همان مسیر جای قبلی را می‌گیرد).
     *
     * @param  string  $route  نام مسیر
     * @param  string  $label
     * @param  string  $icon  کلاس آیکون Font Awesome (مثل `fa-graduation-cap`)
     * @param  string|null  $after  نام مسیری که پیوند بعد از آن می‌آید؛ null یعنی آخر فهرست
     * @return void
     */
    public static function add(string $route, string $label, string $icon = 'fa-circle', ?string $after = null): void
    {
        self::$items[$route] = ['label' => $label, 'icon' => $icon, 'after' => $after];
    }

    /**
     * پیوندهای ثبت‌شده‌ای که مسیرشان وجود دارد.
     *
     * @return array<string, array{label: string, icon: string, after: string|null}>
     */
    public static function items(): array
    {
        return array_filter(self::$items, fn (string $route) => Route::has($route), ARRAY_FILTER_USE_KEY);
    }

    /**
     * افزودن پیوندهای ماژول‌ها به فهرست یک ویوی منو با شکل `[نام مسیر => [برچسب، آدرس، آیکون]]`.
     *
     * @param  array<string, array{0: string, 1: string, 2: string}>  $links
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function merge(array $links): array
    {
        foreach (self::items() as $route => $item) {
            if (isset($links[$route])) {
                continue;
            }

            $entry = [$route => [$item['label'], route($route), $item['icon']]];
            $position = $item['after'] !== null ? array_search($item['after'], array_keys($links), true) : false;

            $links = $position === false
                ? $links + $entry
                : array_slice($links, 0, $position + 1, true) + $entry + array_slice($links, $position + 1, null, true);
        }

        return $links;
    }

    /**
     * پاک‌کردن همه‌ی پیوندها (فقط برای تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$items = [];
    }
}
