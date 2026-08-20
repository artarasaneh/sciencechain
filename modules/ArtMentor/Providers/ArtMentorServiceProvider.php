<?php

namespace Modules\ArtMentor\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\ArtMentor\Console\Commands\SeedHeaderBuilder;

class ArtMentorServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        // loadRoutesFrom() فقط require خام است — بدون گروه middleware «web»،
        // SubstituteBindings/StartSession/CSRF اجرا نمی‌شوند و implicit route
        // model binding (مثل Page $page) به مدل خالی bind می‌شود
        Route::middleware('web')->group(function () {
            $this->loadRoutesFrom(module_path('art-mentor', 'Routes/web.php'));
        });

        $this->loadViewsFrom(module_path('art-mentor', 'Resources/views'), 'artmentor');
        $this->loadMigrationsFrom(module_path('art-mentor', 'Database/Migrations'));

        $this->registerCommands();
    }

    /**
     * ثبت Artisan Commands ماژول
     */
    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SeedHeaderBuilder::class,
            ]);
        }
    }
}
