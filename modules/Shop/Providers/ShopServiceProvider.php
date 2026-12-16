<?php

namespace Modules\Shop\Providers;

use App\Support\CanonicalUrl;
use App\Support\Permalinks;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Shop\Console\Commands\CancelUnpaidOrdersCommand;
use Modules\Shop\Console\Commands\CheckLowStockCommand;
use Modules\Shop\Console\Commands\SecureOfflineReceiptsCommand;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderShipped;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentFailed;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Listeners\SendOrderNotification;
use Modules\Shop\Listeners\SendPaymentNotification;
use Modules\Shop\Listeners\StockReservation;
use Modules\Shop\Listeners\UpdateOrderStatus;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Repositories\Contracts\ProductRepositoryInterface;
use Modules\Shop\Repositories\EloquentProductRepository;
use Modules\Shop\Models\Warehouse;
use Modules\Shop\Services\BarcodeService;
use Modules\Shop\Services\OrderService;
use Modules\Shop\Services\OrderStateMachine;
use Modules\Shop\Services\ShippingService;
use Modules\Shop\Services\StockService;
use Modules\Shop\Services\TaxService;
use Modules\Shop\Support\AccountMerge;
use Modules\Shop\Support\ProductSeo;

class ShopServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFromModule('Config/config.php', 'shop');
        $this->mergeConfigFromModule('Config/payment.php', 'payment');

        $this->app->bind(ProductRepositoryInterface::class, EloquentProductRepository::class);

        $this->app->singleton(OrderStateMachine::class);
        $this->app->singleton(OrderService::class);

        // فاز ۶ — سرویس‌های ارسال، انبارداری، مالیات، بارکد
        $this->app->singleton(ShippingService::class);
        $this->app->singleton(TaxService::class);
        $this->app->singleton(BarcodeService::class);
        $this->app->singleton(\Modules\Shop\Services\WalletService::class);
        $this->app->singleton(\Modules\Shop\Services\LoyaltyService::class);
        $this->app->singleton(\Modules\Shop\Services\ReviewService::class);
        $this->app->singleton(\Modules\Shop\Services\ReturnService::class);

        $this->app->singleton(StockService::class, function ($app) {
            // Warehouse به‌عنوان placeholder inject می‌شود؛ StockService خودش default را resolve می‌کند
            return new StockService(new Warehouse());
        });
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('shop', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('shop', 'Resources/views'), 'shop');
        $this->loadMigrationsFrom(module_path('shop', 'Database/Migrations'));

        $langPath = module_path('shop', 'Resources/lang');
        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, 'shop');
        }

        // تنظیمات درگاه از پنل (جدول settings) روی config؛ .env پشتیبان است
        \Modules\Shop\Support\PaymentSettings::apply();

        $this->registerPaymentEvents();
        $this->registerOrderEvents();

        // سبد مهمان بعد از ورود (پیامکی/ایمیلی/ثبت‌نام) به سبد کاربر می‌پیوندد — ۲۰۲۶-۱۲-۰۹
        Event::listen(\Illuminate\Auth\Events\Login::class, \Modules\Shop\Listeners\MergeGuestCartOnLogin::class);
        $this->registerCommands();
        $this->registerCanonicalUrls();
        $this->registerSitemapFlush();

        // جدول‌های فروشگاه در ادغام حساب‌های یک نفر (`users:merge` هسته)
        AccountMerge::register();
    }

    /**
     * کش نقشه‌ی سایت با ذخیره یا حذف محصول و دسته‌ی محصول پاک می‌شود (۲۰۲۶-۱۲-۰۸)، مثل نوشته و برگه
     * (`AppServiceProvider`). پیش از این `/sitemap-products.xml` و `/sitemap-product-categories.xml` تا عمر کش
     * `SitemapController` (یک ساعت) محصول تازه را نشان نمی‌دادند و محصول حذف‌شده یا پیش‌نویس‌شده را نگه می‌داشتند.
     * بازدید و موجودی با `increment()` و پرس‌وجوی مستقیم ذخیره می‌شوند و `saved` نمی‌زنند، پس کش را پاک نمی‌کنند.
     *
     * @return void
     */
    private function registerSitemapFlush(): void
    {
        foreach ([Product::class, ProductCategory::class] as $model) {
            $model::saved(static fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
            $model::deleted(static fn () => \App\Http\Controllers\Front\SitemapController::flushCache());
        }
    }

    /**
     * canonical صفحه‌ی محصول و فهرست محصولات از نامک ذخیره‌شده، نه آدرس درخواست — App\Support\CanonicalUrl (۲۰۲۶-۱۲-۰۷).
     *
     * composer روی نام ویو بسته می‌شود، پس نسخه‌ی بازنویسی‌شده‌ی هر قالب (resources/themes/{قالب}/views/vendor/shop/...)
     * هم همین را می‌گیرد. فهرست: دسته ⇒ آدرس دسته، وگرنه /shop؛ فقط شماره‌ی صفحه می‌ماند (فیلتر/مرتب‌سازی حذف).
     */
    private function registerCanonicalUrls(): void
    {
        // «قالب تک‌محصول (آرت‌منتور)» (۲۰۲۶-۱۲-۰۸) همان سئو را می‌گیرد — App\Support\ShopTemplateSettings
        View::composer(['shop::front.shop.show', 'artmentor::single-product'], function ($view) {
            $product = $view->getData()['product'] ?? null;
            if ($product instanceof Product && (string) $product->slug !== '') {
                CanonicalUrl::set($url = route('shop.show', $product->slug));
                // اسکیمای Product + meta description + og:image (۲۰۲۶-۱۲-۰۷) — Modules\Shop\Support\ProductSeo
                ProductSeo::applyToProductView($view, $url);
            }
        });

        View::composer('shop::front.shop.index', function ($view) {
            $data = $view->getData();
            $category = $data['category'] ?? null;
            $products = $data['products'] ?? null;
            $base = $category instanceof ProductCategory ? Permalinks::productCategoryUrl($category->slug) : route('shop.index');
            CanonicalUrl::set(CanonicalUrl::paged($base, $products instanceof LengthAwarePaginator ? $products->currentPage() : 1));
            // توضیح سئوی دسته (دستی یا خلاصه‌ی توضیح دسته) — Modules\Shop\Support\ProductSeo
            ProductSeo::applyToListingView($view);
        });
    }

    /**
     * ثبت Event → Listener های پرداخت
     */
    private function registerPaymentEvents(): void
    {
        Event::listen(PaymentSucceeded::class, [UpdateOrderStatus::class, 'handleSucceeded']);
        Event::listen(PaymentSucceeded::class, [SendPaymentNotification::class, 'handleSucceeded']);
        Event::listen(PaymentSucceeded::class, [StockReservation::class, 'handleSucceeded']);

        Event::listen(PaymentFailed::class, [UpdateOrderStatus::class, 'handleFailed']);
        Event::listen(PaymentFailed::class, [SendPaymentNotification::class, 'handleFailed']);
        Event::listen(PaymentFailed::class, [StockReservation::class, 'handleFailed']);

        Event::listen(PaymentRefunded::class, [UpdateOrderStatus::class, 'handleRefunded']);
    }
    /**
     * ثبت Event → Listener های سفارش
     */
    private function registerOrderEvents(): void
    {
        Event::listen(OrderPlaced::class,        [SendOrderNotification::class, 'handlePlaced']);
        Event::listen(OrderStatusChanged::class, [SendOrderNotification::class, 'handleStatusChanged']);
        Event::listen(OrderShipped::class,       [SendOrderNotification::class, 'handleShipped']);
    }

    /**
     * ثبت Artisan Commands ماژول
     */
    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CancelUnpaidOrdersCommand::class,
                CheckLowStockCommand::class,
                SecureOfflineReceiptsCommand::class,
            ]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                // هر شب ساعت ۲ سفارشات منقضی لغو می‌شوند
                $schedule->command('shop:cancel-unpaid --hours=24')
                    ->dailyAt('02:00')
                    ->withoutOverlapping();

                // هر ۴ ساعت هشدارهای کم‌موجودی بررسی می‌شود
                $schedule->command('shop:check-low-stock')
                    ->everySixHours()
                    ->withoutOverlapping();
            });
        }
    }

    // نکته: برای معافیت وبهوک‌ها از CSRF در Laravel 11، به bootstrap/app.php این خط را اضافه کنید:
    // $middleware->validateCsrfTokens(except: ['webhooks/payment/*']);

    private function mergeConfigFromModule(string $relativePath, string $key): void
    {
        $path = module_path('shop', $relativePath);
        if (file_exists($path)) {
            $this->mergeConfigFrom($path, $key);
        }
    }
}
