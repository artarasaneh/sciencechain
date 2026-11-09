<?php

namespace Modules\Seo\Providers;

use App\Contracts\SeoOverrides;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\ServiceProvider;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Support\SeoMetaService;
use Modules\Seo\Support\SeoOverridesImpl;

/**
 * ماژول سئو (فاز ۴a، ۲۰۲۶-۱۱-۰۹) — فقط وقتی فعال است بارگذاری می‌شود (App\Modules\ModuleManager::loadActive).
 *
 * اتصال به هسته بدون وابستگی هسته به ماژول:
 * - App\Contracts\SeoOverrides ⇒ SeoOverridesImpl (متای سایت، og:image اختصاصی، حذف noindexها از نقشه‌ی سایت)
 * - جعبه‌ی سئو در فرم نوشته/برگه: view «seo::metabox» (فرم‌های هسته با module_active('seo') آن را به‌جای کارت قدیمی می‌گذارند)
 * - ذخیره: رویداد saved نوشته/برگه، فقط وقتی درخواست فرم ادمین فیلد «seo» دارد
 */
class SeoServiceProvider extends ServiceProvider
{
    /**
     * ثبت binding ها.
     */
    public function register(): void
    {
        $this->app->singleton(SeoOverrides::class, SeoOverridesImpl::class);
    }

    /**
     * views، migrations، routes و رویدادها.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('seo', 'Database/Migrations'));
        $this->loadViewsFrom(module_path('seo', 'Resources/views'), 'seo');
        $this->loadRoutesFrom(module_path('seo', 'Routes/admin.php'));

        foreach ([Post::class, Page::class] as $model) {
            $model::saved(function ($m) {
                $req = request();
                // فقط فرم ادمین (جعبه‌ی سئو) — نه ذخیره‌های دیگر (افزایش بازدید، ویرایشگر آرت‌منتور، seeder)
                if ($req->has('seo') && is_array($req->input('seo')) && $req->user()?->hasAnyRole(['admin', 'super-admin'])) {
                    SeoMetaService::save($m, $req->input('seo'));
                }
            });
            $model::deleted(function ($m) {
                if (! method_exists($m, 'isForceDeleting') || $m->isForceDeleting()) {
                    SeoMeta::where('seoable_type', $m->getMorphClass())->where('seoable_id', $m->getKey())->delete();
                }
            });
        }

        // noindex تازه ⇒ نقشه‌ی سایت هسته (کش‌شده) باید عوض شود
        SeoMeta::saved(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
        SeoMeta::deleted(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
    }
}
