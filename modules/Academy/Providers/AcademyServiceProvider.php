<?php

namespace Modules\Academy\Providers;

use App\Http\Controllers\Front\SitemapController;
use App\Support\AccountMenu;
use App\Support\SitemapTypes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Academy\Console\ImportRocketCommand;
use Modules\Academy\Console\ImportWooCommerceCommand;
use Modules\Academy\Console\LegacyRestoreCommand;
use Modules\Academy\Http\Middleware\RestrictInstructorImpersonation;
use Modules\Academy\Listeners\ShopEnrollmentSync;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Services\ProgressService;
use Modules\Academy\Support\AcademySettings;
use Modules\Academy\Support\AccountMerge;
use Modules\Academy\Support\CourseSeo;

/**
 * ماژول آموزش — فقط وقتی فعال است بارگذاری می‌شود (`App\Modules\ModuleManager::loadActive`).
 *
 * داده، ثبت‌نام، پیشرفت، امضای لینک فایل جلسه، پل فروشگاه، و صفحه‌های سایت (فهرست، دسته، صفحه‌ی
 * دوره، پخش جلسه، «دوره‌های من») و ویرایش دوره و جلسه در پنل مدیریت.
 */
class AcademyServiceProvider extends ServiceProvider
{
    /**
     * ثبت سرویس‌ها.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(module_path('academy', 'Config/commerce.php'), 'academy-commerce');
        $this->app->singleton(AcademySettings::class);
        $this->app->singleton(EnrollmentService::class);
        $this->app->singleton(ProgressService::class);
    }

    /**
     * منابع و رویدادها.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('academy', 'Database/Migrations'));
        $this->loadTranslationsFrom(module_path('academy', 'Resources/lang'), 'academy');
        $this->loadViewsFrom(module_path('academy', 'Resources/views'), 'academy');
        $this->bootShopBridge();
        $this->bootSitemap();

        // loadRoutesFrom گروه web را خودکار اضافه نمی‌کند (docs/ARCHITECTURE.md) ⇒ نشست، CSRF و ورود
        Route::pushMiddlewareToGroup('web', RestrictInstructorImpersonation::class);
        Route::middleware('web')->group(function (): void {
            $this->loadRoutesFrom(module_path('academy', 'Routes/web.php'));
            $this->loadRoutesFrom(module_path('academy', 'Routes/admin.php'));
        });

        // «دوره‌های من» بعد از پیشخوانِ منوی حساب
        AccountMenu::add('academy.account.courses', 'دوره‌های من', 'fa-graduation-cap', 'shop.account.dashboard');

        // ثبت‌نام، پیشرفت، گواهی و نگاشت سامانه‌ی قبلی در ادغام حساب‌های یک نفر (`users:merge` هسته)
        AccountMerge::register();

        if ($this->app->runningInConsole()) {
            $this->commands([ImportRocketCommand::class, ImportWooCommerceCommand::class, LegacyRestoreCommand::class]);
        }
    }

    /**
     * دوره‌ها و دسته‌های دوره در نقشه‌ی سایت (`/sitemap-courses.xml`، `/sitemap-course-categories.xml`).
     *
     * فقط دوره‌ی منتشرشده؛ فهرست دوره‌ها اول نقشه‌ی دوره‌ها می‌آید، مثل آرشیو نوشته‌ها اول نقشه‌ی برگه‌ها.
     * دسته‌ای می‌آید که صفحه‌اش دوره‌ای نشان می‌دهد: دوره‌ی منتشرشده در خودش یا یکی از زیردسته‌های
     * مستقیمش (`CourseCatalog::paginate()`)؛ دسته‌ی خالی بن‌بست است. ذخیره و حذف دوره یا دسته کش نقشه را پاک می‌کند.
     *
     * @return void
     */
    private function bootSitemap(): void
    {
        if (! class_exists(SitemapTypes::class)) {
            return;
        }

        SitemapTypes::register('courses', 'دوره‌ها', static function (int $limit): Collection {
            if (! Schema::hasTable('courses')) {
                return collect();
            }
            $excluded = \App\Support\SeoExtension::get()?->sitemapExcludedIds((new Course())->getMorphClass()) ?? [];
            $courses = Course::query()->published()->whereNotIn('id', $excluded)->latest('published_at')->limit(max(0, $limit - 1))
                ->get(['id', 'slug', 'cover', 'featured_image', 'published_at', 'updated_at']);

            return collect([['loc' => route('academy.catalog'), 'lastmod' => $courses->max('updated_at'), 'image' => null]])
                ->concat($courses->map(fn (Course $course): array => [
                    'loc'     => route('academy.course', $course->slug),
                    'lastmod' => $course->updated_at ?? $course->published_at,
                    'image'   => CourseSeo::imageUrl($course->cardImage()),
                ]));
        });

        SitemapTypes::register('course-categories', 'دسته‌های دوره', static function (int $limit): Collection {
            if (! Schema::hasTable('course_categories')) {
                return collect();
            }
            $withCourses = Course::query()->published()->whereNotNull('category_id')->distinct()->pluck('category_id');
            $parents = CourseCategory::query()->whereIn('id', $withCourses)->whereNotNull('parent_id')->pluck('parent_id');

            return CourseCategory::query()->active()->whereIn('id', $withCourses->merge($parents)->unique()->values())
                ->orderBy('order_column')->limit($limit)->get(['id', 'slug', 'updated_at'])
                ->map(fn (CourseCategory $category): array => [
                    'loc'     => route('academy.category', $category->slug),
                    'lastmod' => $category->updated_at,
                    'image'   => null,
                ]);
        });

        foreach ([Course::class, CourseCategory::class] as $model) {
            $model::saved(static fn () => SitemapController::flushCache());
            $model::deleted(static fn () => SitemapController::flushCache());
        }
    }

    /**
     * اتصال به رویدادهای فروشگاه، فقط اگر فایل‌های ماژول فروشگاه هست.
     *
     * فعال بودن فروشگاه عمداً چک نمی‌شود (یک کوئری در هر درخواست): اگر فروشگاه غیرفعال باشد
     * رویدادش هیچ‌وقت شلیک نمی‌شود و این شنونده‌ها بی‌اثر می‌مانند. دوره‌ی رایگان بدون فروشگاه
     * کار می‌کند.
     *
     * @return void
     */
    private function bootShopBridge(): void
    {
        if (! module_active('shop') || ! class_exists(\Modules\Shop\Events\OrderPlaced::class)) {
            return;
        }

        Event::listen(\Modules\Shop\Events\OrderPlaced::class, [ShopEnrollmentSync::class, 'handleOrderPlaced']);
        Event::listen(\Modules\Shop\Events\PaymentSucceeded::class, [ShopEnrollmentSync::class, 'handlePaymentSucceeded']);
        Event::listen(\Modules\Shop\Events\OrderStatusChanged::class, [ShopEnrollmentSync::class, 'handleStatusChanged']);
        Event::listen(\Modules\Shop\Events\PaymentRefunded::class, [ShopEnrollmentSync::class, 'handleRefunded']);
        Event::listen(\Modules\Shop\Events\ReturnRefunded::class, [ShopEnrollmentSync::class, 'handleReturnRefunded']);

        // محصول دوره ارسال ندارد: تسویه‌حساب آدرس و روش ارسال نمی‌پرسد (۲۰۲۶-۱۲-۰۸). ملاک اتصال به دوره
        // است، نه علامت «دانلودی» محصول: واردکننده آن را نمی‌زند و فرم پنل فروشگاه فیلدش را ندارد.
        if (class_exists(\Modules\Shop\Support\VirtualProducts::class)) {
            \Modules\Shop\Support\VirtualProducts::register('academy', static fn (array $productIds): array => Schema::hasTable('courses')
                ? Course::query()->whereIn('product_id', $productIds)->pluck('product_id')->all()
                : []);
        }

        // ویترین دوره صفحه‌ی خودش است: فهرست، جستجو، ابزارک‌ها و نقشه‌ی سایت فروشگاه محصولش را نشان نمی‌دهند و
        // صفحه‌ی محصولش به صفحه‌ی دوره ۳۰۱ می‌دهد (دوره‌ی منتشرنشده ⇐ ۴۰۴). یک بار در هر درخواست جدول سنجیده می‌شود.
        if (class_exists(\Modules\Shop\Support\CatalogExclusions::class)) {
            \Modules\Shop\Support\CatalogExclusions::register(
                'academy',
                static function ($query): void {
                    if (once(static fn (): bool => Schema::hasTable('courses'))) {
                        $query->whereNotIn('products.id', Course::query()->whereNotNull('product_id')->select('product_id'));
                    }
                },
                static function ($product): ?string {
                    $slug = Course::query()->published()->where('product_id', $product->getKey())->value('slug');

                    return $slug !== null ? route('academy.course', $slug) : null;
                },
            );
        }

        // محصول دوره بی‌تصویر است؛ سبد، صفحه‌ی مرور، سبد کوچک سربرگ و سفارش جلد دوره را نشان می‌دهند
        if (class_exists(\Modules\Shop\Support\ProductImages::class)) {
            \Modules\Shop\Support\ProductImages::register('academy', static fn ($product): ?string => Schema::hasTable('courses')
                ? Course::query()->where('product_id', $product->getKey())->whereNotNull('cover')->value('cover')
                : null);
        }
    }
}
