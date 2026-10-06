<?php

namespace Modules\AiBuilder\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AiBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../Config/config.php', 'ai-builder');
    }

    public function boot(): void
    {
        Route::middleware('web')->group(function () {
            $this->loadRoutesFrom(__DIR__ . '/../Routes/web.php');
        });

        $this->loadViewsFrom(__DIR__ . '/../Resources/views', 'aibuilder');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\AiBuilder\Console\Commands\TestAgent::class,
                \Modules\AiBuilder\Console\Commands\PromptReport::class,
            ]);
        }
    }
}
