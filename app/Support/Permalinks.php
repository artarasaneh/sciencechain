<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * پیوندهای یکتا (Permalinks) — مثل وردپرس: برگه‌ها، نوشته‌ها و محصولات همه
 * به‌طور پیش‌فرض مستقیم با نامک و بدون پیشوند (/{slug}) باز می‌شوند؛ نوشته‌ها و
 * محصولات می‌توانند پیشوند اختیاری بگیرند (پیش‌فرض خالی) و دسته‌بندی نوشته/محصول
 * همیشه پیشوند دارند — همه از «تنظیمات ‹ پیوندهای یکتا» قابل تغییرند.
 *
 * چون هر سه نوع محتوا یک فضای آدرس مشترک دارند، نامک باید بین هر سه (و
 * کلمات رزرو مسیرهای سیستم مثل cart/blog/admin) یکتا باشد — HasGlobalPermalink
 * این را موقع ذخیره با پسوند -2، -3 ... تضمین می‌کند.
 */
class Permalinks
{
    public const DEFAULT_POST_CATEGORY_BASE    = 'category';
    public const DEFAULT_PRODUCT_CATEGORY_BASE = 'product-category';

    public const KEY_POST_CATEGORY_BASE    = 'permalink_post_category_base';
    public const KEY_PRODUCT_CATEGORY_BASE = 'permalink_product_category_base';

    /** پیشوند اختیاری نوشته‌ها/محصولات — پیش‌فرض خالی یعنی /{slug} بدون پیشوند */
    public const KEY_POST_BASE    = 'permalink_post_base';
    public const KEY_PRODUCT_BASE = 'permalink_product_base';

    /** الگوی مجاز پیشوند: حروف فارسی/انگلیسی، عدد و خط تیره (مثل نامک نوشته‌ها) */
    public const BASE_REGEX = '/^[\p{L}\p{N}]+(-[\p{L}\p{N}]+)*$/u';

    /**
     * کلماتی که همیشه رزرو هستند، مستقل از مسیرها — پوشه‌های واقعی روی هاست
     * (سرور مستقیم سرویسشان می‌دهد و هرگز به لاراول نمی‌رسند).
     *
     * @var array<int, string>
     */
    private const STATIC_RESERVED = [
        'admin', 'api', 'artacms', 'build', 'storage', 'themes', 'vendor',
        'index.php', 'cgi-bin', 'tinymce', 'css', 'js', 'images', 'uploads',
    ];

    /** @var array<int, string>|null */
    private static ?array $reservedCache = null;

    /**
     * پیشوند دسته‌بندی نوشته‌ها (پیش‌فرض category)
     */
    public static function postCategoryBase(): string
    {
        // مقدار ذخیره‌شده‌ی دقیقاً خالی = «حذف پیشوند دسته‌بندی» (مثل Yoast/وردپرس و Botble) ⇒ /{slug}؛
        // نبودن تنظیم (نصب تازه) همچنان پیش‌فرض category است
        try {
            $raw = Cache::remember('settings.key.' . self::KEY_POST_CATEGORY_BASE . '.raw', 86400,
                fn () => Setting::get(self::KEY_POST_CATEGORY_BASE, null) ?? false);
        } catch (Throwable) {
            $raw = false;
        }
        if (is_string($raw) && trim($raw) === '') {
            return '';
        }

        return self::readBase(self::KEY_POST_CATEGORY_BASE, self::DEFAULT_POST_CATEGORY_BASE);
    }

    /**
     * پیشوند دسته‌بندی محصولات (پیش‌فرض product-category)
     */
    public static function productCategoryBase(): string
    {
        return self::readBase(self::KEY_PRODUCT_CATEGORY_BASE, self::DEFAULT_PRODUCT_CATEGORY_BASE);
    }

    /**
     * پیشوند اختیاری نوشته‌ها — '' (پیش‌فرض) یعنی نوشته‌ها در /{slug}؛
     * مثلاً «blog» یعنی /blog/{slug}
     */
    public static function postBase(): string
    {
        return self::readBase(self::KEY_POST_BASE, '');
    }

    /**
     * پیشوند اختیاری محصولات — '' (پیش‌فرض) یعنی محصولات در /{slug}؛
     * مثلاً «product» یعنی /product/{slug}
     */
    public static function productBase(): string
    {
        return self::readBase(self::KEY_PRODUCT_BASE, '');
    }

    /**
     * خواندن امن یک پیشوند — این متد هنگام ثبت مسیرها (قبل از هر درخواست)
     * صدا زده می‌شود؛ اگر جدول settings هنوز وجود ندارد (نصب تازه) یا مقدار
     * نامعتبر است، پیش‌فرض برمی‌گردد تا مسیرها هرگز خراب نشوند.
     */
    private static function readBase(string $key, string $default): string
    {
        try {
            $value = Cache::remember("settings.key.{$key}", 86400, fn () => Setting::get($key, $default));
        } catch (Throwable) {
            return $default;
        }

        $value = is_string($value) ? trim($value) : '';

        return $value !== '' && preg_match(self::BASE_REGEX, $value) ? $value : $default;
    }

    /**
     * اولین بخش لفظی همه‌ی مسیرهای ثبت‌شده (مثل cart، blog، account، shop)
     * + پوشه‌های واقعی public — نامکی که با این‌ها یکی باشد هرگز به محتوا
     * نمی‌رسد، پس رزرو است.
     *
     * @return array<int, string>
     */
    public static function reservedSlugs(): array
    {
        if (self::$reservedCache !== null) {
            return self::$reservedCache;
        }

        $reserved = self::STATIC_RESERVED;

        foreach (Route::getRoutes() as $route) {
            $first = explode('/', trim($route->uri(), '/'))[0] ?? '';
            if ($first !== '' && ! str_starts_with($first, '{')) {
                $reserved[] = mb_strtolower($first);
            }
        }

        foreach (@scandir(public_path()) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $reserved[] = mb_strtolower($entry);
            }
        }

        return self::$reservedCache = array_values(array_unique($reserved));
    }

    /**
     * آیا این نامک رزرو است یا توسط محتوای دیگری (برگه/نوشته/محصول) گرفته شده؟
     * $except رکورد در حال ذخیره است (خودش حساب نمی‌شود).
     */
    public static function isTaken(string $slug, ?Model $except = null): bool
    {
        if (in_array(mb_strtolower($slug), self::reservedSlugs(), true)) {
            return true;
        }

        foreach (self::contentModels() as $class) {
            $query = $class::query()->where('slug', $slug);

            if ($except && $except instanceof $class) {
                // هم‌نوع: رکوردهای حذف‌شده هم (به‌خاطر unique index دیتابیس) حساب می‌شوند
                if (method_exists($class, 'bootSoftDeletes')) {
                    $query->withTrashed();
                }
                if ($except->exists) {
                    $query->whereKeyNot($except->getKey());
                }
            }

            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * نامک آزاد برای این رکورد — اگر گرفته شده باشد -2، -3 ... اضافه می‌شود
     * (دقیقاً رفتار وردپرس).
     */
    public static function uniqueSlug(string $slug, ?Model $except = null): string
    {
        $candidate = $slug;
        $i         = 2;

        while (self::isTaken($candidate, $except)) {
            $candidate = "{$slug}-{$i}";
            $i++;
        }

        return $candidate;
    }

    /**
     * مدل‌هایی که آدرس بدون پیشوند /{slug} دارند.
     *
     * @return array<int, class-string<Model>>
     */
    public static function contentModels(): array
    {
        $models = [Page::class, Post::class];

        if (self::postCategoryBase() === '') {
            $models[] = \App\Models\Category::class;
        }

        if (class_exists(\Modules\Shop\Models\Product::class) && function_exists('module_active') && module_active('shop')) {
            $models[] = \Modules\Shop\Models\Product::class;
        }

        return $models;
    }

    /**
     * آدرس دسته‌بندی محصول — اگر ماژول فروشگاه (و در نتیجه مسیر shop.category)
     * فعال نیست، به همان فیلتر قدیمی /shop?category= برمی‌گردد.
     */
    public static function productCategoryUrl(string $slug): string
    {
        return Route::has('shop.category')
            ? route('shop.category', $slug)
            : route('shop.index', ['category' => $slug]);
    }
}
