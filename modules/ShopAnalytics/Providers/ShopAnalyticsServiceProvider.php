<?php

namespace Modules\ShopAnalytics\Providers;

use App\Support\UserMerge\UserReferences;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\ShopAnalytics\Console\Commands\SnapshotCommand;
use Modules\ShopAnalytics\Jobs\AbandonedCartJob;
use Modules\ShopAnalytics\Jobs\WeeklyReportJob;
use Modules\ShopAnalytics\Services\ReportService;

class ShopAnalyticsServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
        $configPath = module_path('shop-analytics', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'shop-analytics');
        }

        $this->app->singleton(ReportService::class);
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('shop-analytics', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('shop-analytics', 'Resources/views'), 'shop-analytics');
        $this->loadMigrationsFrom(module_path('shop-analytics', 'Database/Migrations'));

        // بازدید محصول و سبد رهاشده در ادغام حساب‌های یک نفر (`users:merge` هسته) به حساب ماندنی می‌روند
        if (class_exists(UserReferences::class)) {
            UserReferences::move('product_views', 'user_id', 'بازدید محصول');
            UserReferences::move('abandoned_carts', 'user_id', 'سبد رهاشده');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SnapshotCommand::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                // snapshot روزانه هر شب ساعت ۱
                $schedule->command('shop:snapshot --type=daily')
                    ->dailyAt('01:00')
                    ->withoutOverlapping();

                // snapshot هفتگی یکشنبه ساعت ۱:۳۰
                $schedule->command('shop:snapshot --type=weekly')
                    ->weeklyOn(0, '01:30')
                    ->withoutOverlapping();

                // snapshot ماهانه اول هر ماه ساعت ۲
                $schedule->command('shop:snapshot --type=monthly')
                    ->monthlyOn(1, '02:00')
                    ->withoutOverlapping();

                // بررسی سبدهای رها شده هر ۶ ساعت
                $schedule->job(AbandonedCartJob::class)
                    ->everySixHours()
                    ->withoutOverlapping();

                // گزارش هفتگی دوشنبه صبح ساعت ۸
                $schedule->job(WeeklyReportJob::class)
                    ->weeklyOn(1, '08:00')
                    ->withoutOverlapping();
            });
        }
    }
}
