<?php

namespace Modules\Aggregator\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Modules\Aggregator\Console\Commands\BackfillLegacyProductCategoriesCommand;
use Modules\Aggregator\Console\Commands\ExportLegacyBotbleSqlCommand;
use Modules\Aggregator\Console\Commands\ExportCategoryTreeSqlCommand;
use Modules\Aggregator\Console\Commands\ExportLegacyCategoryBackfillSqlCommand;
use Modules\Aggregator\Console\Commands\ImportCategoryTreeCommand;
use Modules\Aggregator\Console\Commands\ImportLegacyBotbleCatalogCommand;
use Modules\Aggregator\Console\Commands\MatchLegacyBotbleProductsCommand;
use Modules\Aggregator\Console\Commands\SetupPrimaryStoreCommand;
use Modules\Aggregator\Contracts\ProductMatchingStrategy;
use Modules\Aggregator\Http\Middleware\VerifyAggregatorSignature;

class AggregatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $configPath = module_path('aggregator', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'aggregator');
        }

        $this->registerMatchingStrategy();
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('aggregator', 'Routes/api.php'));
        $this->loadRoutesFrom(module_path('aggregator', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('aggregator', 'Resources/views'), 'aggregator');
        $this->loadMigrationsFrom(module_path('aggregator', 'Database/Migrations'));

        $this->registerMiddleware();
        $this->registerRateLimiters();
        $this->registerCommands();
    }

    /** ثبت Artisan Commands ماژول (فاز ۳) */
    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                SetupPrimaryStoreCommand::class,
                ImportLegacyBotbleCatalogCommand::class,
                ExportLegacyBotbleSqlCommand::class,
                MatchLegacyBotbleProductsCommand::class,
                ImportCategoryTreeCommand::class,
                BackfillLegacyProductCategoriesCommand::class,
                ExportCategoryTreeSqlCommand::class,
                ExportLegacyCategoryBackfillSqlCommand::class,
            ]);
        }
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

    /** بایند پیاده‌سازی فعلی استراتژی تطبیق — قابل جایگزینی با تنظیم config */
    private function registerMatchingStrategy(): void
    {
        $this->app->bind(ProductMatchingStrategy::class, function ($app) {
            $strategyClass = config('aggregator.matching_strategy');

            return $app->make($strategyClass);
        });
    }
}
