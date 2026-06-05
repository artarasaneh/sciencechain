<?php

namespace Modules\FlashSale\Providers;

use Illuminate\Support\ServiceProvider;

class FlashSaleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = module_path('flash-sale', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'flash-sale');
        }
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('flash-sale', 'Database/Migrations'));
        $this->loadViewsFrom(module_path('flash-sale', 'Resources/views'), 'flashsale');
        $this->loadRoutesFrom(module_path('flash-sale', 'Routes/admin.php'));
    }
}
