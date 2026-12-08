<?php

namespace App\Providers;

use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

/**
 * باطل‌سازی خودکار کش صفحه‌ی مهمان (App\Support\PageCache) — ۲۰۲۶-۱۱-۱۴.
 *
 * هر ذخیره/حذف در مدل‌هایی که خروجی فرانت‌اند را عوض می‌کنند، شمارنده‌ی نسخه را
 * یک واحد بالا می‌برد و در نتیجه کلیدِ همه‌ی صفحه‌های کش‌شده بی‌اعتبار می‌شود.
 *
 * عمداً «بیش از لازم» باطل می‌کند (یک تغییر کوچک ⇒ کل کش): جهت امنِ خطا. هزینه‌اش
 * چند رندر دوباره است، در حالی که هزینه‌ی باطل‌سازیِ ناقص، سرو‌شدن محتوای قدیمی به
 * بازدیدکننده است — چیزی که کاربر صریحاً نمی‌خواست («اطلاعات سایت مشکلی براش پیش نیاد»).
 *
 * مدل‌های کلاس ماژول‌ها با class_exists چک می‌شوند: ماژول غیرفعال/حذف‌شده نباید
 * بوت را بشکند.
 */
class PageCacheInvalidationProvider extends ServiceProvider
{
    /** مدل‌های هسته که محتوای فرانت‌اند را می‌سازند. */
    private const CORE = [
        \App\Models\Post::class,
        \App\Models\Page::class,
        \App\Models\PageElement::class,
        \App\Models\PageSection::class,
        \App\Models\Category::class,
        \App\Models\Tag::class,
        \App\Models\Menu::class,
        \App\Models\Widget::class,
        \App\Models\WidgetItem::class,
        \App\Models\WidgetZone::class,
        \App\Models\Setting::class,
        \App\Models\Comment::class,
        \App\Models\TeamMember::class,
        \App\Models\Project::class,
        \App\Models\ProjectCategory::class,
        \App\Models\ProjectTag::class,
        \App\Models\Theme::class,
        \App\Models\Module::class,
    ];

    /** مدل‌های ماژول‌ها — ممکن است نصب نباشند. */
    private const OPTIONAL = [
        \Modules\Shop\Models\Product::class,
        \Modules\Shop\Models\ProductCategory::class,
        \Modules\Shop\Models\ProductImage::class,
        \Modules\Shop\Models\ProductVariation::class,
        \Modules\Shop\Models\Brand::class,
        \Modules\Shop\Models\ProductReview::class,
        \Modules\Seo\Models\SeoMeta::class,
        \Modules\Seo\Models\SeoRedirect::class,
        \Modules\Slideshow\Models\Slide::class,
        \Modules\FlashSale\Models\FlashSale::class,
        \Modules\FlashSale\Models\FlashSaleItem::class,
        \Modules\Academy\Models\Course::class,
        \Modules\Academy\Models\CourseCategory::class,
        \Modules\Academy\Models\CourseSection::class,
        \Modules\Academy\Models\CourseLesson::class,
    ];

    public function boot(): void
    {
        foreach (self::CORE as $model) {
            $this->watch($model);
        }
        foreach (self::OPTIONAL as $model) {
            if (class_exists($model)) {
                $this->watch($model);
            }
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function watch(string $model): void
    {
        $bump = fn () => PageCache::bump();
        $model::saved($bump);
        $model::deleted($bump);
    }
}
