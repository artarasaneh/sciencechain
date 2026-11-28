<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * رجیستری «چه چیزهایی ترجمه‌شدنی‌اند».
 *
 * افزودن یک نوع محتوای تازه (مثلاً یک مدل از یک ماژول جدید) = یک ردیف در `TYPES`؛
 * هیچ جای دیگر ماژول لازم نیست عوض شود (scope سراسری، جعبه‌ی ترجمه، hreflang، سوییچر و
 * نقشه‌ی سایت همه از همین فهرست می‌خوانند).
 *
 * - `route`: نام روت صفحه‌ی عمومی (null = محتوای بدون آدرس عمومی، مثل منو/ابزارک)
 * - `scope`: آیا کوئری‌های سمت سایت باید به زبان جاری محدود شوند؟
 * - `fallback`: رکورد بدون زبان در **همه‌ی** زبان‌ها دیده شود (نه فقط زبان پیش‌فرض). برای منو و
 *   ابزارک لازم است: سایتی که تازه زبان دوم اضافه کرده هنوز منوی انگلیسی نساخته، و منویش
 *   نباید از صفحه‌های انگلیسی ناپدید شود. برای محتوا (نوشته/برگه/محصول) باید false بماند،
 *   وگرنه محتوای فارسی در آدرس‌های انگلیسی هم باز می‌شد (محتوای تکراری از نگاه گوگل).
 * - `module`: ماژولی که باید فعال باشد (null = هسته)
 */
class Translatable
{
    /** @var array<string, array<string, mixed>>|null حافظه‌ی درخواست‌محور `available()` */
    private static ?array $memo = null;

    /**
     * @var array<string, array{model: class-string, label: string, route: string|null, admin: string|null, scope: bool, module: string|null}>
     */
    public const TYPES = [
        'page' => [
            'model' => \App\Models\Page::class,
            'label' => 'برگه', 'route' => 'page.show', 'admin' => 'admin.pages.edit', 'scope' => true, 'module' => null, 'fallback' => false,
        ],
        'post' => [
            'model' => \App\Models\Post::class,
            'label' => 'نوشته', 'route' => 'blog.show', 'admin' => 'admin.posts.edit', 'scope' => true, 'module' => null, 'fallback' => false,
        ],
        'category' => [
            'model' => \App\Models\Category::class,
            'label' => 'دسته‌بندی نوشته', 'route' => 'category.show', 'admin' => 'admin.categories.edit', 'scope' => true, 'module' => null, 'fallback' => false,
        ],
        'tag' => [
            'model' => \App\Models\Tag::class,
            'label' => 'برچسب', 'route' => 'tag.show', 'admin' => 'admin.tags.edit', 'scope' => true, 'module' => null, 'fallback' => false,
        ],
        'project' => [
            'model' => \App\Models\Project::class,
            'label' => 'پروژه', 'route' => 'projects.show', 'admin' => 'admin.projects.edit', 'scope' => true, 'module' => null, 'fallback' => false,
        ],
        'product' => [
            'model' => \Modules\Shop\Models\Product::class,
            'label' => 'محصول', 'route' => 'shop.show', 'admin' => 'admin.shop.products.edit', 'scope' => true, 'module' => 'shop', 'fallback' => false,
        ],
        'product_category' => [
            'model' => \Modules\Shop\Models\ProductCategory::class,
            'label' => 'دسته‌بندی محصول', 'route' => 'shop.category', 'admin' => 'admin.shop.categories.edit', 'scope' => true, 'module' => 'shop', 'fallback' => false,
        ],
        'menu' => [
            'model' => \App\Models\Menu::class,
            'label' => 'منو', 'route' => null, 'admin' => 'admin.menus.edit', 'scope' => true, 'module' => null, 'fallback' => true,
        ],
        'widget' => [
            'model' => \App\Models\Widget::class,
            'label' => 'ابزارک', 'route' => null, 'admin' => 'admin.widgets.edit', 'scope' => true, 'module' => null, 'fallback' => true,
        ],
    ];

    /**
     * نوع‌هایی که در این نصب واقعاً در دسترس‌اند (کلاس مدل وجود دارد و ماژولش فعال است).
     *
     * @return array<string, array{model: class-string, label: string, route: string|null, admin: string|null, scope: bool, module: string|null}>
     */
    public static function available(): array
    {
        // ⚠️ حافظه‌ی درخواست‌محور لازم است: این متد در هر `keyOf`/`urlOf`/`adminUrlOf` صدا
        // زده می‌شود و `module_active()` هر بار یک کوئری به جدول `modules` می‌زند — روی
        // صفحه‌ی «وضعیت ترجمه‌ها» (هر ردیف چند فراخوانی) ده‌ها کوئری اضافه می‌شد.
        if (self::$memo !== null) {
            return self::$memo;
        }

        $out = [];
        foreach (self::TYPES as $key => $meta) {
            if (! class_exists($meta['model'])) {
                continue;
            }
            if ($meta['module'] !== null && ! module_active($meta['module'])) {
                continue;
            }
            $out[$key] = $meta;
        }

        self::$memo = $out;

        return $out;
    }

    /**
     * خالی‌کردن حافظه (تست‌ها / بعد از فعال یا غیرفعال‌شدن یک ماژول).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$memo = null;
    }

    /**
     * کلاس‌های مدلی که باید در سمت سایت به زبان جاری محدود شوند.
     *
     * @return array<int, class-string>
     */
    public static function scopedModels(): array
    {
        return array_values(array_map(
            fn (array $m) => $m['model'],
            array_filter(self::available(), fn (array $m) => $m['scope'])
        ));
    }

    /**
     * کلید نوع یک رکورد (post/page/product/…)، یا null اگر ترجمه‌شدنی نباشد.
     *
     * @param  Model  $model
     * @return string|null
     */
    public static function keyOf(Model $model): ?string
    {
        foreach (self::available() as $key => $meta) {
            if ($model instanceof $meta['model']) {
                return $key;
            }
        }

        return null;
    }

    /**
     * برچسب فارسی نوع یک رکورد.
     *
     * @param  Model  $model
     * @return string
     */
    public static function labelOf(Model $model): string
    {
        $key = self::keyOf($model);

        return $key !== null ? self::TYPES[$key]['label'] : 'محتوا';
    }

    /**
     * آدرس ویرایش یک رکورد در پنل مدیریت (null وقتی روتش وجود ندارد).
     *
     * @param  Model  $model
     * @return string|null
     */
    public static function adminUrlOf(Model $model): ?string
    {
        $key = self::keyOf($model);
        if ($key === null) {
            return null;
        }

        $routeName = self::TYPES[$key]['admin'] ?? null;

        if ($routeName === null || ! Route::has($routeName)) {
            return null;
        }

        return route($routeName, $model->getKey());
    }

    /**
     * آدرس عمومی یک رکورد در یک زبان مشخص (null وقتی آدرس عمومی ندارد).
     *
     * آدرس با روتِ خودِ همان نوع ساخته می‌شود (یعنی همه‌ی تنظیمات «پیوندهای یکتا» رعایت
     * می‌شود) و فقط پیشوند زبان عوض می‌شود — `Locales::using`.
     *
     * @param  Model  $model
     * @param  \Modules\Translation\Models\Language|null  $language
     * @return string|null
     */
    public static function urlOf(Model $model, $language = null): ?string
    {
        $key = self::keyOf($model);
        if ($key === null) {
            return null;
        }

        $routeName = self::TYPES[$key]['route'];
        $slug = (string) ($model->slug ?? '');

        if ($routeName === null || $slug === '' || ! Route::has($routeName)) {
            return null;
        }

        return Locales::using($language, fn () => route($routeName, $slug));
    }
}
