<?php

namespace Modules\Translation\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Modules\Translation\Models\Language;
use Modules\Translation\Models\TranslationLink;
use Modules\Translation\Models\TranslationString;
use Modules\Translation\Support\LocaleScope;
use Modules\Translation\Support\Locales;
use Modules\Translation\Support\LocaleUrl;
use Modules\Translation\Support\Strings;
use Modules\Translation\Support\Translatable;

/**
 * ماژول چندزبانگی — فقط وقتی فعال است بارگذاری می‌شود
 * (`App\Modules\ModuleManager::loadActive`).
 *
 * اتصال‌ها به هسته، همه از نوع «قلاب»، بدون وابستگی هسته به ماژول:
 * - تشخیص زبان از آدرس: `DetectLocale` در ابتدای استک global (قبل از مسیریابی) ⇒ هر روتِ
 *   هسته و **هر ماژول دیگری** خودبه‌خود زیر `/{prefix}/…` کار می‌کند.
 * - تولید آدرس: `URL::formatPathUsing` (تنها نقطه‌ی مشترک `url()` و `route()`) ⇒ هیچ‌کدام
 *   از هزاران `route(...)` موجود لازم نیست عوض شود.
 * - محدودسازی محتوا به زبان جاری: scope سراسری روی مدل‌های ترجمه‌شدنی ⇒ کنترلرها، ویجت‌های
 *   آرت‌منتور، کوئری‌های فروشگاه، جستجو، فید و نقشه‌ی سایت بدون تغییر درست کار می‌کنند.
 * - ترجمه‌ی مقدار تنظیمات: `Setting::resolveValueUsing` ⇒ عنوان سایت/شعار/متن‌های
 *   کاستومایزر در هر زبان.
 * - سئو: `LocalizeHtml` در ابتدای گروه `web` (lang/dir، hreflang، og:locale).
 */
class TranslationServiceProvider extends ServiceProvider
{
    /**
     * ثبت binding ها.
     */
    public function register(): void
    {
        //
    }

    /**
     * قلاب‌ها، منابع و رویدادها.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('translation', 'Database/Migrations'));
        $this->loadViewsFrom(module_path('translation', 'Resources/views'), 'translation');
        $this->loadTranslationsFrom(module_path('translation', 'Resources/lang'), 'translation');

        $this->loadRoutesFrom(module_path('translation', 'Routes/admin.php'));
        // روت‌های عمومی — loadRoutesFrom گروه web را اضافه نمی‌کند (docs/ARCHITECTURE.md)
        Route::middleware('web')->group(module_path('translation', 'Routes/web.php'));

        $this->bootUrlPrefixing();
        $this->bootMiddleware();
        $this->bootLocaleScopes();
        $this->bootSettingTranslations();
        $this->bootSeo();
        $this->bootAdminLists();
        $this->bootCacheInvalidation();
        $this->bootBlade();
    }

    /**
     * پیشوند زبان روی هر آدرسی که با `url()`/`route()` ساخته می‌شود.
     *
     * @return void
     */
    private function bootUrlPrefixing(): void
    {
        URL::formatPathUsing(fn (string $path, $route = null) => LocaleUrl::apply($path, $route));
    }

    /**
     * ثبت میدل‌ورها.
     *
     * `DetectLocale` باید **قبل از مسیریابی** اجرا شود، پس به استک global اضافه می‌شود، نه
     * گروه `web` (که بعد از مسیریابی اجرا می‌شود). پایپ‌لاین global بعد از boot شدن
     * provider ها ساخته می‌شود، پس این prepend واقعاً اثر می‌گذارد.
     *
     * @return void
     */
    private function bootMiddleware(): void
    {
        $kernel = $this->app->make(Kernel::class);
        if (method_exists($kernel, 'prependMiddleware')) {
            $kernel->prependMiddleware(\Modules\Translation\Http\Middleware\DetectLocale::class);
        }

        // بیرونی‌ترین لایه‌ی گروه web: تگ‌های سئو حتی روی صفحه‌ی کش‌شده‌ی مهمان هم ساخته شوند
        $this->app['router']->prependMiddlewareToGroup('web', \Modules\Translation\Http\Middleware\LocalizeHtml::class);
        // منوی ادمین + migrationهای عقب‌مانده + زبان پنل
        $this->app['router']->pushMiddlewareToGroup('web', \Modules\Translation\Http\Middleware\TranslationAdminMenu::class);

        // پایان هر درخواست ⇒ زبان جاری صفر شود. در پردازه‌های ماندگار (Octane، worker صف،
        // اجرای تست‌ها) اگر زبان درخواست قبلی بماند، `url()`/`route()` بعدیِ **بیرون از
        // درخواست** پیشوند اشتباه می‌سازد. این رویداد بعد از عبور پاسخ از همه‌ی میدل‌ورها
        // (از جمله تزریق تگ‌های سئو) شلیک می‌شود.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Foundation\Http\Events\RequestHandled::class,
            fn () => Locales::resetRequestState()
        );
    }

    /**
     * محدودکردن کوئری محتوا به زبان جاری — فقط سمت سایت.
     *
     * پنل مدیریت عمداً بدون scope است: مدیر باید همه‌ی زبان‌ها را در فهرست‌ها ببیند (با
     * ستون/فیلتر زبان)، وگرنه محتوای ترجمه‌شده از پنل ناپدید می‌شود.
     *
     * @return void
     */
    private function bootLocaleScopes(): void
    {
        // دستورهای artisan/worker عمداً بدون scope می‌مانند (seeder، migration، دستورهای
        // نگهداری سئو که باید همه‌ی زبان‌ها را ببینند). اجرای تست‌ها هم «کنسول» است ولی
        // درخواست‌های HTTP تست باید دقیقاً مثل سایت واقعی رفتار کنند ⇒ آن یک استثناست.
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            return;
        }

        // پنل‌های مدیریتی باید **همه‌ی** زبان‌ها را ببینند، نه فقط زبان آدرس.
        // `vendor/*` (پنل فروشنده) از ۲۰۲۶-۱۲-۰۶ اضافه شد: بدون آن، فهرست
        // محصولات فروشنده نسخه‌ی انگلیسی را اصلاً نشان نمی‌داد و باز کردن
        // فرم ویرایشش ۴۰۴ می‌شد (route model binding هم از همین scope رد می‌شود).
        $request = $this->app['request'] ?? null;
        if ($request !== null && (
            $request->is('admin', 'admin/*')
            || $request->is('vendor', 'vendor/*')
            || $request->is('api/*')
        )) {
            return;
        }

        foreach (Translatable::available() as $meta) {
            if (! $meta['scope']) {
                continue;
            }
            /** @var class-string<Model> $class */
            $class = $meta['model'];
            $class::addGlobalScope(LocaleScope::class, new LocaleScope($meta['fallback']));
        }
    }

    /**
     * ترجمه‌ی مقدار تنظیمات در زبان‌های غیرپیش‌فرض.
     *
     * @return void
     */
    private function bootSettingTranslations(): void
    {
        if (method_exists(\App\Models\Setting::class, 'resolveValueUsing')) {
            \App\Models\Setting::resolveValueUsing(fn (string $key, mixed $value) => Strings::resolveSetting($key, $value));
        }
    }

    /**
     * اتصال به سئوی هسته: زبان داده‌ی ساختاریافته و فهرست زبان‌ها برای باطل‌سازی کش نقشه‌ی سایت.
     *
     * @return void
     */
    private function bootSeo(): void
    {
        if (method_exists(\App\Support\SeoSchema::class, 'resolveLanguageUsing')) {
            \App\Support\SeoSchema::resolveLanguageUsing(fn () => Locales::current()?->hreflangTag() ?? 'fa-IR');
        }

        if (property_exists(\App\Http\Controllers\Front\SitemapController::class, 'cacheLocales')) {
            \App\Http\Controllers\Front\SitemapController::$cacheLocales = Locales::all()->pluck('code')->all();
        }

        // آدرس‌های هم‌ارز هر ردیف نقشه (`xhtml:link hreflang`) — ۲۰۲۶-۱۱-۲۸
        if (method_exists(\App\Http\Controllers\Front\SitemapController::class, 'resolveAlternatesUsing')) {
            \App\Http\Controllers\Front\SitemapController::resolveAlternatesUsing(
                fn ($urls) => \Modules\Translation\Support\SitemapAlternates::resolve($urls)
            );
        }
    }

    /**
     * فهرست‌های ادمین: هر محتوا یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نه یک ردیف به ازای هر زبان.
     *
     * @return void
     */
    private function bootAdminLists(): void
    {
        if (class_exists(\App\Support\AdminListLanguage::class)) {
            \App\Support\AdminListLanguage::scopeUsing(
                fn (string $modelClass, \Closure $listing) => \Modules\Translation\Support\AdminListLocale::run($modelClass, $listing)
            );
        }
    }

    /**
     * باطل‌سازی کش‌ها با هر تغییر زبان/ترجمه، و پاک‌سازی پیوندها با حذف نهایی محتوا.
     *
     * @return void
     */
    private function bootCacheInvalidation(): void
    {
        Language::saved(function () {
            Locales::flush();
            \App\Http\Controllers\Front\SitemapController::flushCache();
        });
        Language::deleted(function () {
            Locales::flush();
            \App\Http\Controllers\Front\SitemapController::flushCache();
        });

        // جدا/وصل کردن دستی یک ترجمه هیچ محتوایی را ذخیره نمی‌کند، ولی آدرس‌های هم‌ارز
        // نقشه‌ی سایت را عوض می‌کند ⇒ کش نقشه باید باطل شود
        TranslationLink::saved(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
        TranslationLink::deleted(fn () => \App\Http\Controllers\Front\SitemapController::flushCache());

        TranslationString::saved(function () {
            Strings::flush();
            \Modules\Translation\Support\AdminUiTranslator::flush();
        });
        TranslationString::deleted(function () {
            Strings::flush();
            \Modules\Translation\Support\AdminUiTranslator::flush();
        });

        // حذف نهایی یک محتوا ⇒ پیوند زبانش هم برود (نه حذف نرم، که ممکن است بازگردانی شود)
        foreach (Translatable::scopedModels() as $class) {
            /** @var class-string<Model> $class */
            $class::deleted(function (Model $model) {
                if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                    TranslationLink::query()
                        ->where('translatable_type', $model->getMorphClass())
                        ->where('translatable_id', $model->getKey())
                        ->delete();
                }
            });
        }
    }

    /**
     * کامپوننت/دایرکتیو Blade برای سوییچر زبان و رشته‌های ترجمه‌شده.
     *
     * @return void
     */
    private function bootBlade(): void
    {
        Blade::component('translation::switcher', 'language-switcher');

        // @t_string('key', 'متن پیش‌فرض') — ترجمه‌ی یک متن ثابت قالب
        Blade::directive('t_string', fn (string $expression) => "<?php echo e(\\Modules\\Translation\\Support\\Strings::theme({$expression})); ?>");
    }
}
