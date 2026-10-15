<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * «Cache Widgets» — «سرعت و عملکرد ‹ تنظیمات بیشتر ‹ Cache Widgets».
 * HTML رندرشده‌ی هر واحد ابزارک (یک ناحیه / یک ستون پاورقی / نوار کناری) در
 * کش (CACHE_STORE پروژه) نگه داشته می‌شه تا کوئری‌ها و رندر Blade ابزارک‌ها در
 * هر درخواست تکرار نشن.
 *
 * مصرف‌کننده‌ها: WidgetManager::render() (directive @widgetZone + ابزارک‌های بوم
 * خاموش)، ستون‌های پاورقی و نوار کناری تم bootstrap-classic (_footer / _sidebar_col).
 *
 * درستی (تصمیم‌های طراحی، ۲۰۲۶-۱۰-۰۶):
 * - کلید کش اثرانگشت خودِ ابزارک‌هاست (شناسه، نوع، ترتیب، updated_at خودشون و
 *   آیتم‌هاشون) ⇒ هر ویرایش/افزودن/حذف/جابه‌جایی ابزارک خودکار کش رو باطل می‌کنه
 *   (بدون نیاز به رویداد pivot).
 * - محتوای بیرونی که ابزارک‌ها نشون می‌دن (نوشته/برگه/منو/دسته + مدل‌های فروشگاه) با رویداد
 *   saved/deleted همون مدل‌ها نسخه‌ی کل کش رو عوض می‌کنه؛ + سقف TTL برای چیزهایی
 *   مثل رسیدن زمان انتشار یک نوشته‌ی زمان‌بندی‌شده.
 * - ابزارک‌هایی که برای هر درخواست فرق دارن هرگز کش نمی‌شن (کل اون واحد زنده
 *   رندر می‌شه): «ورود - ثبت‌نام» (توکن CSRF، وضعیت ورود، خطاها)، «لیست نوشته‌ها»
 *   با ترتیب تصادفی، و نوع‌های REQUEST_DEPENDENT_TYPES (سبد خرید، اخیراً
 *   مشاهده‌شده، تقویم، دسته‌های محصولات، فیلترهای فروشگاه).
 * - @once: هر واحد هنگام ساخت کش با حالت @once خالی رندر می‌شه تا اسکریپت‌های
 *   مشترک (گالری/چرخ‌وفلک) حتماً داخل HTML کش‌شده باشن؛ تکرارشون بی‌خطره چون همه
 *   با پرچم window محافظت شدن.
 */
class WidgetCache
{
    /** سقف عمر هر ورودی کش (ثانیه) */
    public const TTL = 3600;

    private const VERSION_KEY = 'widget_cache_version';

    /** نوع‌هایی که خروجیشون همیشه به درخواست/سشن جاری بستگی داره */
    private const REQUEST_DEPENDENT_TYPES = [
        'login-register', 'cart', 'recently-viewed', 'calendar', 'product_categories',
        'product-rating-filter', 'product-price-filter', 'product-active-filters',
        'product-attribute-filter',
    ];

    /**
     * سوییچ «Cache Widgets».
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_cache_widgets_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * HTML یک واحد ابزارک — از کش (وقتی مجازه) یا با $render.
     *
     * @param  string  $unit  شناسه‌ی واحد (مثلاً zone:offcanvas، footer-col:footer-col-1، zone:sidebar)
     * @param  Collection  $widgets  ابزارک‌های همین واحد (برای اثرانگشت و تشخیص ابزارک پویا)
     * @param  Closure(): string  $render
     */
    public static function render(string $unit, Collection $widgets, Closure $render): string
    {
        if (! self::enabled() || $widgets->contains(fn ($w) => self::isDynamic($w))) {
            return $render();
        }

        return Cache::remember(self::key($unit, $widgets), self::TTL, fn () => self::renderIsolated($render));
    }

    /**
     * ابزارکی که خروجیش برای هر درخواست فرق داره؟
     */
    public static function isDynamic(object $widget): bool
    {
        $type = (string) ($widget->type ?? '');
        // خروجی این نوع‌ها به سشن/سبد/پارامترهای همین درخواست بستگی داره؛ کش
        // کردنشون خروجی یک بازدیدکننده (سبد خرید، اخیراً مشاهده‌شده) یا یک
        // صفحه (فیلتر فعال، ماه تقویم، دسته‌ی جاری) رو به همه نشون می‌داد.
        if (in_array($type, self::REQUEST_DEPENDENT_TYPES, true)) {
            return true;
        }
        if ($type === 'posts-list') {
            $cfg = json_decode((string) ($widget->content ?? '{}'), true) ?: [];

            return ($cfg['orderBy'] ?? 'date') === 'rand';
        }

        return false;
    }

    /**
     * نسخه‌ی کل کش ابزارک‌ها رو عوض می‌کنه (همه‌ی ورودی‌های قبلی بی‌استفاده می‌شن).
     */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, Str::random(12));
    }

    /**
     * رویدادهای مدل‌های محتوای بیرونیِ ابزارک‌ها ⇒ flush (از AppServiceProvider::boot).
     */
    public static function registerInvalidation(): void
    {
        // مدل‌های ماژول Shop هم: ابزارک‌های فهرست محصولات/دسته‌های محصولات/فیلتر
        // امتیاز و صفت/پرامتیازترین‌ها محتوای همین جدول‌ها رو نشون می‌دن؛ بدونشون
        // تغییر قیمت/نظر/ویژگی تا سقف TTL روی سایت دیده نمی‌شد.
        $shopModels = array_filter([
            'Modules\\Shop\\Models\\Product', 'Modules\\Shop\\Models\\ProductReview', 'Modules\\Shop\\Models\\ProductCategory',
            'Modules\\Shop\\Models\\ProductAttribute', 'Modules\\Shop\\Models\\ProductAttributeValue', 'Modules\\Shop\\Models\\ProductAttributeProduct',
        ], 'class_exists');
        foreach ([Post::class, Page::class, Menu::class, Category::class, ...$shopModels] as $model) {
            $model::saved(fn () => self::flush());
            $model::deleted(fn () => self::flush());
        }
    }

    /**
     * @param  Collection  $widgets
     */
    private static function key(string $unit, Collection $widgets): string
    {
        $fingerprint = $widgets->map(fn ($w) => [
            $w->id, $w->type, (string) $w->updated_at,
            $w->relationLoaded('items') ? $w->items->map(fn ($i) => [$i->id, (string) $i->updated_at])->all() : null,
        ])->values()->all();

        return 'widgets:' . Cache::get(self::VERSION_KEY, '0') . ':' . $unit . ':' . md5(json_encode($fingerprint));
    }

    /**
     * رندر با حالت @once خالی، بعد بازگرداندن حالت قبلی (به‌علاوه‌ی چیزهایی که
     * همین رندر علامت زد) — تا اسکریپت‌های @once داخل HTML کش‌شده بمونن.
     *
     * @param  Closure(): string  $render
     */
    private static function renderIsolated(Closure $render): string
    {
        $factory = app('view');
        $prop = new \ReflectionProperty($factory, 'renderedOnce');
        $saved = $prop->getValue($factory);
        $prop->setValue($factory, []);
        try {
            return $render();
        } finally {
            $prop->setValue($factory, $saved + $prop->getValue($factory));
        }
    }
}
