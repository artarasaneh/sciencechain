<?php

namespace App\Providers;

use App\Models\Post;
use App\Policies\PostPolicy;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use App\Repositories\EloquentCategoryRepository;
use App\Repositories\EloquentPostRepository;
use App\Services\MediaService;
use App\Services\PostService;
use App\Services\SettingService;
use App\Services\ThemeService;
use App\View\Composers\AdminComposer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * ثبت binding های Repository و Service در IoC Container
     */
    public function register(): void
    {
        // Repositories
        $this->app->bind(
            PostRepositoryInterface::class,
            EloquentPostRepository::class,
        );

        $this->app->bind(
            CategoryRepositoryInterface::class,
            EloquentCategoryRepository::class,
        );

        // Services — singleton چون state ندارند و سبک‌تر هستند
        $this->app->singleton(MediaService::class);
        $this->app->singleton(SettingService::class);

        $this->app->singleton(PostService::class, function ($app) {
            return new PostService(
                $app->make(PostRepositoryInterface::class),
                $app->make(MediaService::class),
            );
        });

        $this->app->singleton(ThemeService::class);
    }

    /**
     * ثبت Policy ها و View Composer های سراسری
     */
    public function boot(): void
    {
        Gate::policy(Post::class, PostPolicy::class);

        View::composer('admin.layouts.app', AdminComposer::class);
    }
}
