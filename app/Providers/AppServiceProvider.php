<?php

namespace App\Providers;

use App\Auth\LegacyAwareUserProvider;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Observers\PageObserver;
use App\Policies\PostPolicy;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use App\Repositories\EloquentCategoryRepository;
use App\Repositories\EloquentPostRepository;
use App\Services\MediaService;
use App\Services\PostService;
use App\Services\SettingService;
use App\Services\ThemeService;
use App\Services\WidgetManager;
use App\View\Composers\AdminComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
        $this->app->singleton(WidgetManager::class);
        // حافظه‌ی تنظیمات برای Setting::get() — scoped: بین درخواست‌های Octane/jobهای صف خالی می‌شه
        $this->app->scoped(\App\Support\SettingsMemo::class);
    }

    /**
     * ثبت Policy ها و View Composer های سراسری
     */
    public function boot(): void
    {
        Gate::policy(Post::class, PostPolicy::class);

        // ورود کاربران منتقل‌شده از وردپرس با هش قبلی‌شان (۲۰۲۶-۱۲-۰۷) — App\Auth\LegacyAwareUserProvider.
        // جای درایور داخلی `eloquent` می‌نشیند تا config/auth.php هیچ سایتی دست نخورد.
        Auth::provider('eloquent', fn ($app, array $config) => new LegacyAwareUserProvider($app['hash'], $config['model']));

        self::forceHttpsUrls();

        // قالب پایه (bootstrap-classic) پشتوانه‌ی همه‌ی ویوهاست، حتی بیرون از درخواست وب — ThemeService
        $this->app->make(ThemeService::class)->registerBaseFallback();

        // سئو فاز ۲ (۲۰۲۶-۱۱-۰۹): کش نقشه‌ی سایت با هر تغییر محتوا/تنظیمات پاک می‌شود — Front\SitemapController.
        // پروژه، دسته و برچسب پروژه از ۲۰۲۶-۱۲-۰۸ (نقشه‌شان را دارند ولی کش را پاک نمی‌کردند)؛ محصول در ShopServiceProvider.
        foreach ([\App\Models\Post::class, \App\Models\Page::class, \App\Models\Category::class, \App\Models\Tag::class, \App\Models\TeamMember::class, \App\Models\Setting::class, \App\Models\Project::class, \App\Models\ProjectCategory::class, \App\Models\ProjectTag::class] as $sitemapModel) {
            $sitemapModel::saved(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
            $sitemapModel::deleted(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
        }

        // 🐛 آدرس اشتباه چندتکه (مثل /a/b) با هیچ مسیری جور نمی‌شد ⇒ گروه web (قالب فعال، سشن، ادمین)
        // اجرا نمی‌شد و ۴۰۴ قدیمیِ core (resources/views/errors) به‌جای ۴۰۴ قالب/«برگه ۴۰۴» می‌آمد.
        // یک fallback سراسری **بعد از** ثبت مسیرهای همه‌ی ماژول‌ها (booted)، تا fallbackهای خودشان
        // (مثل /{پیشوند محصول}/{productSlug}) را نپوشاند. با route:cache هم همین مسیر در کش هست.
        $this->app->booted(function () {
            if (! $this->app->routesAreCached()) {
                \Illuminate\Support\Facades\Route::fallback(fn () => abort(404))->middleware('web')->name('fallback.404');
            }
        });

        // «Cache Widgets»: تغییر محتوای بیرونیِ ابزارک‌ها (نوشته/برگه/منو/دسته) ⇒ باطل شدن کش
        \App\Support\WidgetCache::registerInvalidation();

        // canonical خودارجاع برای صفحه‌ای که خودش نداده (۲۰۲۶-۱۲-۰۷) — App\Support\CanonicalUrl. ته گروه web، یعنی
        // درونی‌تر از CacheGuestPages (HTML کش‌شده canonical را دارد) و از HandleSearchRequests (که canonical صفحه‌ی
        // جستجو را برمی‌دارد).
        self::registerCanonicalMiddleware($this->app);

        View::composer('admin.layouts.app', AdminComposer::class);

        // «افزودن خودکار برگه‌های رده‌بالا به این فهرست» — پنل فهرست‌های
        // سفارشی‌سازی بوت‌استرپ
        Page::observe(PageObserver::class);

        // نرخ‌گذار پیش‌فرض گروه میدل‌ور api (routes/api.php)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Blade directive برای رندر ویجت‌های یک zone
        Blade::directive('widget', function (string $expression) {
            return "<?php echo app(\App\Services\WidgetManager::class)->render({$expression}); ?>";
        });

        // Blade directive برای رندر پویای ستون‌های فوتر (footer-col-*)
        Blade::directive('footerColumns', function () {
            return '<?php echo app(\App\Services\WidgetManager::class)->renderFooterColumns(); ?>';
        });

        // اشتراک‌گذاری متغیرهای فوتر در تمام view ها
        // از Schema::hasTable برای جلوگیری از خطا در اولین migrate استفاده می‌شود
        if (Schema::hasTable('settings')) {
            View::share('footerSettings', [
                'logo'          => Setting::get('footer_logo'),
                'description'   => Setting::get('footer_description'),
                'email'         => Setting::get('footer_email'),
                'phone'         => Setting::get('footer_phone'),
                'address'       => Setting::get('footer_address'),
                'working_hours' => Setting::get('footer_working_hours'),
                // شبکه‌های اجتماعی — اضافه‌شده برای فوتر جدید
                'telegram'      => Setting::get('footer_telegram'),
                'instagram'     => Setting::get('footer_instagram'),
                'linkedin'      => Setting::get('footer_linkedin'),
                'aparat'        => Setting::get('footer_aparat'),
                'youtube'       => Setting::get('footer_youtube'),
            ]);
        } else {
            View::share('footerSettings', [
                'logo'          => null,
                'description'   => null,
                'email'         => null,
                'phone'         => null,
                'address'       => null,
                'working_hours' => null,
                'telegram'      => null,
                'instagram'     => null,
                'linkedin'      => null,
                'aparat'        => null,
                'youtube'       => null,
            ]);
        }
    }

    /**
     * InjectCanonicalTag ته گروه web.
     *
     * از کرنل HTTP، نه مستقیم از router: کرنل هر بار که resolve یا تغییر می‌کند گروه‌هایش را روی router می‌نویسد
     * (syncMiddlewareToRouter). در وب کرنل قبل از boot ساخته شده؛ در تست بعد از آن ⇒ هر دو حالت.
     *
     * @param  \Illuminate\Contracts\Foundation\Application  $app
     * @return void
     */
    private static function registerCanonicalMiddleware($app): void
    {
        $add = fn ($kernel) => method_exists($kernel, 'appendMiddlewareToGroup')
            ? $kernel->appendMiddlewareToGroup('web', \App\Http\Middleware\InjectCanonicalTag::class)
            : null;
        if ($app->resolved(\Illuminate\Contracts\Http\Kernel::class)) {
            $add($app->make(\Illuminate\Contracts\Http\Kernel::class));
        } else {
            $app->afterResolving(\Illuminate\Contracts\Http\Kernel::class, $add);
        }
    }

    /**
     * تولید آدرس‌ها روی https، وقتی سایت واقعاً https است.
     *
     * 🐛🔴 باگ واقعی سئو (پیدا‌شده ۲۰۲۶-۱۱-۱۵ با بررسی هر ۱۰۰۶ آدرس سایت زنده):
     * نقشه‌ی سایت artarasaneh.com هر ۱۰۰۷ آدرس را با `http://` می‌داد (صفر `https://`)،
     * و روی درخواست http خودِ تگ canonical هم `http://` می‌شد. یعنی هر صفحه روی دو
     * پروتکل زندگی می‌کرد و هرکدام **خودش** را canonical معرفی می‌کرد — محتوای تکراری
     * کلاسیک، و نقشه‌ی سایت فعالانه گوگل را به نسخه‌ی اشتباه هدایت می‌کرد.
     *
     * ریشه: `route()`/`url()` طرح را از درخواست (یا APP_URL) می‌گیرند و روی آن میزبان
     * `APP_URL` با http ثبت شده بود.
     *
     * عمداً فقط وقتی فعال می‌شود که مطمئن باشیم سایت https است — درخواست امن باشد یا
     * `APP_URL` با https شروع شود. این‌طور محیط توسعه‌ی محلی روی http دست‌نخورده می‌ماند
     * و هیچ حلقه‌ی ریدایرکتی هم ساخته نمی‌شود (این‌جا فقط تولید آدرس عوض می‌شود، نه مسیریابی).
     *
     * ⚠️ این متد ریدایرکت http→https نمی‌سازد؛ آن کار وب‌سرور است
     * (`public/.htaccess` که در `config/updater.php` محافظت‌شده است و آپدیت دست نمی‌زند).
     */
    private static function forceHttpsUrls(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')
            || (\Illuminate\Support\Facades\App::runningInConsole() === false && request()->isSecure())) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
