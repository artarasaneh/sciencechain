<?php

namespace Modules\Aggregator\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Aggregator\Http\Middleware\VerifyAggregatorSignature;

class AggregatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = module_path('aggregator', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'aggregator');
        }
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('aggregator', 'Routes/api.php'));
        $this->loadRoutesFrom(module_path('aggregator', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('aggregator', 'Resources/views'), 'aggregator');
        $this->loadMigrationsFrom(module_path('aggregator', 'Database/Migrations'));

        $this->registerMiddleware();
        $this->registerRateLimiters();
    }

    /** ثبت middleware تایید امضای HMAC در router */
    private function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('agg.signature', VerifyAggregatorSignature::class);
    }

    /** محدودیت نرخ درخواست sync به ازای هر site_id */
    private function registerRateLimiters(): void
    {
        RateLimiter::for('aggregator-sync', function (Request $request) {
            $limit = (int) config('aggregator.sync_rate_limit_per_minute', 60);

            return Limit::perMinute($limit)->by($request->header('X-Site-Id') ?: $request->ip());
        });
    }
}
