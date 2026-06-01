<?php

namespace Modules\MultiVendor\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Modules\MultiVendor\Console\Commands\ClearCommissionsCommand;
use Modules\MultiVendor\Events\VendorApproved;
use Modules\MultiVendor\Events\VendorRejected;
use Modules\MultiVendor\Events\VendorSuspended;
use Modules\MultiVendor\Http\Middleware\VendorApprovedMiddleware;
use Modules\MultiVendor\Http\Middleware\VendorMiddleware;
use Modules\MultiVendor\Http\Middleware\VendorOwnerMiddleware;
use Modules\MultiVendor\Listeners\NotifyVendorApproved;
use Modules\MultiVendor\Listeners\NotifyVendorRejected;
use Modules\MultiVendor\Listeners\NotifyVendorSuspended;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\OrderSplittingService;
use Modules\MultiVendor\Services\PayoutService;
use Modules\MultiVendor\Services\VendorService;

class MultiVendorServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
        $configPath = module_path('multi-vendor', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'multi-vendor');
        }

        $this->app->singleton(VendorService::class);
        $this->app->singleton(CommissionService::class);
        $this->app->singleton(PayoutService::class);
        $this->app->singleton(OrderSplittingService::class);
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('multi-vendor', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('multi-vendor', 'Resources/views'), 'multi-vendor');
        $this->loadMigrationsFrom(module_path('multi-vendor', 'Database/Migrations'));

        $this->registerMiddleware();
        $this->registerEvents();
        $this->registerLivewire();

        if ($this->app->runningInConsole()) {
            $this->commands([ClearCommissionsCommand::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                // آزادسازی روزانه کمیسیون‌های سررسید
                $schedule->command('vendor:clear-commissions')
                    ->dailyAt('03:00')
                    ->withoutOverlapping();
            });
        }
    }

    /** ثبت middleware های پنل فروشنده در router */
    private function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('vendor',          VendorMiddleware::class);
        $router->aliasMiddleware('vendor.owner',    VendorOwnerMiddleware::class);
        $router->aliasMiddleware('vendor.approved', VendorApprovedMiddleware::class);
    }

    /** ثبت event listeners */
    private function registerEvents(): void
    {
        Event::listen(VendorApproved::class,  NotifyVendorApproved::class);
        Event::listen(VendorRejected::class,  NotifyVendorRejected::class);
        Event::listen(VendorSuspended::class, NotifyVendorSuspended::class);
    }

    /** ثبت Livewire components اگر نصب باشد */
    private function registerLivewire(): void
    {
        if (! class_exists(\Livewire\Livewire::class)) {
            return;
        }

        \Livewire\Livewire::component('vendor-dashboard',     \Modules\MultiVendor\Http\Livewire\VendorDashboard::class);
        \Livewire\Livewire::component('vendor-product-list',  \Modules\MultiVendor\Http\Livewire\VendorProductList::class);
        \Livewire\Livewire::component('vendor-order-list',    \Modules\MultiVendor\Http\Livewire\VendorOrderList::class);
    }
}
