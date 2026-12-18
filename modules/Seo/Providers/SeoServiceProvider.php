<?php

namespace Modules\Seo\Providers;

use App\Contracts\SeoOverrides;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\ServiceProvider;
use Modules\Academy\Models\Course;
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
        // کپی برگه ⇒ متای سئوی برگه‌ی اصلی هم کپی شود؛ canonical نه (به آدرس برگه‌ی اصلی اشاره می‌کرد)
        \Illuminate\Support\Facades\Event::listen(\App\Events\PageDuplicated::class, function (\App\Events\PageDuplicated $e) {
            $meta = SeoMeta::for($e->source);
            if ($meta) {
                $copy = $meta->replicate(['created_at', 'updated_at']);
                $copy->seoable_id = $e->copy->getKey();
                $copy->canonical = null;
                $copy->save();
            }
        });

        $this->loadMigrationsFrom(module_path('seo', 'Database/Migrations'));
        $this->loadViewsFrom(module_path('seo', 'Resources/views'), 'seo');
        $this->loadRoutesFrom(module_path('seo', 'Routes/admin.php'));
        // روت‌های عمومی (/llms.txt) — loadRoutesFrom گروه web را اضافه نمی‌کند (docs/ARCHITECTURE.md)
        \Illuminate\Support\Facades\Route::middleware('web')->group(module_path('seo', 'Routes/web.php'));

        // دستور cron برای اسکن وضعیت ایندکس (سئو ‹ وضعیت ایندکس)
        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\Seo\Console\ScanIndexStatusCommand::class, \Modules\Seo\Console\OffNicheCommand::class]);
        }

        $seoModels = [Post::class, Page::class];
        if (module_active('academy') && class_exists(Course::class)) {
            $seoModels[] = Course::class;
        }
        foreach ($seoModels as $model) {
            $model::saved(function ($m) {
                $req = request();
                // فقط فرم ادمین (جعبه‌ی سئو) — نه ذخیره‌های دیگر (افزایش بازدید، ویرایشگر آرت‌منتور، seeder)
                if ($m instanceof Course && ! $req->routeIs('admin.academy.courses.store', 'admin.academy.courses.update')) {
                    return;
                }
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

        // ── فاز ۴c: ریدایرکت‌ها + مانیتور ۴۰۴ (انتهای گروه web، بعد از LoadActiveTheme) ──
        $this->app['router']->pushMiddlewareToGroup('web', \Modules\Seo\Http\Middleware\SeoRedirects::class);

        // منوی ادمین + اجرای خودکار migrationهای ماژول (تا به‌روزرسانی فقط با جایگزینی پوشه‌ی ماژول کافی باشد)
        $this->app['router']->pushMiddlewareToGroup('web', \Modules\Seo\Http\Middleware\SeoAdminMenu::class);

        // ریدایرکت 301 خودکار با تغییر نامک محتوای منتشرشده (تصمیم کاربر: نوشته، برگه، پروژه، محصول)
        $slugModels = [Post::class, Page::class, \App\Models\Project::class, \App\Models\TeamMember::class];
        if (class_exists(\Modules\Shop\Models\Product::class) && module_active('shop')) {
            $slugModels[] = \Modules\Shop\Models\Product::class;
        }
        // نامک قبلی در updating گرفته می‌شود (getPrevious در این نسخه‌ی لاراول نیست) و ریدایرکت فقط بعد از ذخیره‌ی موفق ساخته می‌شود
        $oldUrls = new \WeakMap;
        foreach ($slugModels as $model) {
            $model::updating(function ($m) use ($oldUrls) {
                if ($m->isDirty('slug') && $m->getOriginal('status') === 'published' && (string) $m->getOriginal('slug') !== '') {
                    $oldUrls[$m] = \Modules\Seo\Support\RedirectService::modelUrl($m, (string) $m->getOriginal('slug'));
                }
            });
            $model::updated(function ($m) use ($oldUrls) {
                $old = $oldUrls[$m] ?? null;
                unset($oldUrls[$m]);
                $new = $old ? \Modules\Seo\Support\RedirectService::modelUrl($m, (string) $m->slug) : null;
                if ($old && $new) {
                    \Modules\Seo\Support\RedirectService::slugChanged($old, $new);
                }
            });
        }

        // noindex تازه ⇒ نقشه‌ی سایت هسته (کش‌شده) باید عوض شود
        SeoMeta::saved(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
        SeoMeta::deleted(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());

        // کش /llms.txt با هر تغییر برگه، دسته، منو یا تنظیمات سایت پاک شود
        foreach ([Page::class, \App\Models\Category::class, \App\Models\Menu::class, \App\Models\Setting::class] as $llmsModel) {
            if (! class_exists($llmsModel)) {
                continue;
            }
            $llmsModel::saved(fn () => \Modules\Seo\Support\LlmsTxt::flushCache());
            $llmsModel::deleted(fn () => \Modules\Seo\Support\LlmsTxt::flushCache());
        }
    }
}
