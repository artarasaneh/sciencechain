<?php

namespace Modules\Academy\Providers;

use App\Support\AccountMenu;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Modules\Academy\Console\ImportRocketCommand;
use Modules\Academy\Console\ImportWooCommerceCommand;
use Modules\Academy\Console\LegacyRestoreCommand;
use Modules\Academy\Listeners\ShopEnrollmentSync;
use Modules\Academy\Models\Course;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Services\ProgressService;
use Modules\Academy\Support\AcademySettings;

/**
 * ماژول آموزش — فقط وقتی فعال است بارگذاری می‌شود (`App\Modules\ModuleManager::loadActive`).
 *
 * داده، ثبت‌نام، پیشرفت، امضای لینک فایل جلسه، پل فروشگاه، و صفحه‌های سایت (فهرست، دسته، صفحه‌ی
 * دوره، پخش جلسه، «دوره‌های من»). پنل مدیریت هنوز ساخته نشده است (README همین ماژول).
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
        $this->loadViewsFrom(module_path('academy', 'Resources/views'), 'academy');
        $this->bootShopBridge();

        // loadRoutesFrom گروه web را خودکار اضافه نمی‌کند (docs/ARCHITECTURE.md) ⇒ نشست، CSRF و ورود
        Route::middleware('web')->group(function (): void {
            $this->loadRoutesFrom(module_path('academy', 'Routes/web.php'));
        });

        // «دوره‌های من» بعد از پیشخوانِ منوی حساب
        AccountMenu::add('academy.account.courses', 'دوره‌های من', 'fa-graduation-cap', 'shop.account.dashboard');

        if ($this->app->runningInConsole()) {
            $this->commands([ImportRocketCommand::class, ImportWooCommerceCommand::class, LegacyRestoreCommand::class]);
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
        if (! class_exists(\Modules\Shop\Events\OrderPlaced::class)) {
            return;
        }

        Event::listen(\Modules\Shop\Events\OrderPlaced::class, [ShopEnrollmentSync::class, 'handleOrderPlaced']);
        Event::listen(\Modules\Shop\Events\PaymentSucceeded::class, [ShopEnrollmentSync::class, 'handlePaymentSucceeded']);
        Event::listen(\Modules\Shop\Events\OrderStatusChanged::class, [ShopEnrollmentSync::class, 'handleStatusChanged']);
        Event::listen(\Modules\Shop\Events\PaymentRefunded::class, [ShopEnrollmentSync::class, 'handleRefunded']);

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
