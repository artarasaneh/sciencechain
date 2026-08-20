<?php

namespace Modules\Slideshow\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SlideshowServiceProvider extends ServiceProvider
{
    /**
     * ثبت binding ها
     */
    public function register(): void
    {
        $configPath = module_path('slideshow', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'slideshow');
        }
    }

    /**
     * بارگذاری routes، views و migrations
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('slideshow', 'Database/Migrations'));
        $this->loadViewsFrom(module_path('slideshow', 'Resources/views'), 'slideshow');

        // Routes/web.php برخلاف admin.php گروه middleware را خودش تعیین نمی‌کند؛
        // loadRoutesFrom() فقط require خام است، پس بدون این wrap گروه «web»
        // (session/cookie/CSRF) روی این route اعمال نمی‌شد
        Route::middleware('web')->group(function () {
            $this->loadRoutesFrom(module_path('slideshow', 'Routes/web.php'));
        });

        $this->loadRoutesFrom(module_path('slideshow', 'Routes/admin.php'));
    }
}
