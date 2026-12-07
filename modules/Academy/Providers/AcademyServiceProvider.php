<?php

namespace Modules\Academy\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\Academy\Console\ImportRocketCommand;
use Modules\Academy\Console\ImportWooCommerceCommand;
use Modules\Academy\Console\LegacyRestoreCommand;
use Modules\Academy\Listeners\ShopEnrollmentSync;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Services\ProgressService;
use Modules\Academy\Support\AcademySettings;

/**
 * ماژول آموزش — فقط وقتی فعال است بارگذاری می‌شود (`App\Modules\ModuleManager::loadActive`).
 *
 * این نسخه فقط پایه است: داده، ثبت‌نام، پیشرفت، امضای لینک فایل جلسه و پل فروشگاه. صفحه‌های
 * سایت و پنل مدیریت هنوز ساخته نشده‌اند (به تصمیم‌های طراحی و رجیستری‌های هسته وابسته‌اند —
 * README همین ماژول).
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
        $this->bootShopBridge();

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
    }
}
