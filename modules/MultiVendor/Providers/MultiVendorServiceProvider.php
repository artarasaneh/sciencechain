<?php

namespace Modules\MultiVendor\Providers;

use App\Support\CanonicalUrl;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\MultiVendor\Console\Commands\ClearCommissionsCommand;
use Modules\MultiVendor\Events\VendorApproved;
use Modules\MultiVendor\Events\VendorRejected;
use Modules\MultiVendor\Events\VendorSuspended;
use Modules\MultiVendor\Http\Middleware\VendorApprovedMiddleware;
use Modules\MultiVendor\Http\Middleware\VendorMiddleware;
use Modules\MultiVendor\Http\Middleware\VendorOwnerMiddleware;
use Modules\MultiVendor\Listeners\NotifyVendorApproved;
use Modules\MultiVendor\Listeners\NotifyVendorRejected;
use Modules\MultiVendor\Listeners\NotifyVendorSuspended;
use Modules\MultiVendor\Listeners\RecordVendorSale;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\OrderSplittingService;
use Modules\MultiVendor\Services\PayoutService;
use Modules\MultiVendor\Services\VendorSaleService;
use Modules\MultiVendor\Services\VendorService;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentRefunded;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\MultiVendor\Support\AccountMerge;

class MultiVendorServiceProvider extends ServiceProvider
{
    /**
     * @return void
     */
    public function register(): void
    {
        $configPath = module_path('multi-vendor', 'Config/config.php');
        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'multi-vendor');
        }

        $this->app->singleton(VendorService::class);
        $this->app->singleton(CommissionService::class);
        $this->app->singleton(PayoutService::class);
        $this->app->singleton(OrderSplittingService::class);
        $this->app->singleton(VendorSaleService::class);
    }

    /**
     * @return void
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(module_path('multi-vendor', 'Routes/web.php'));
        $this->loadViewsFrom(module_path('multi-vendor', 'Resources/views'), 'multi-vendor');
        $this->loadMigrationsFrom(module_path('multi-vendor', 'Database/Migrations'));

        $this->registerMiddleware();
        $this->registerEvents();
        $this->registerCanonicalUrls();
        $this->registerLivewire();

        // فروشگاه و نظرهای فروشنده در ادغام حساب‌های یک نفر (`users:merge` هسته)
        AccountMerge::register();

        if ($this->app->runningInConsole()) {
            $this->commands([ClearCommissionsCommand::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
                // آزادسازی روزانه کمیسیون‌های سررسید
                $schedule->command('vendor:clear-commissions')
                    ->dailyAt('03:00')
                    ->withoutOverlapping();
            });
        }
    }

    /** ثبت middleware های پنل فروشنده در router */
    private function registerMiddleware(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('vendor',          VendorMiddleware::class);
        $router->aliasMiddleware('vendor.owner',    VendorOwnerMiddleware::class);
        $router->aliasMiddleware('vendor.approved', VendorApprovedMiddleware::class);
    }

    /**
     * canonical فهرست فروشگاه‌ها و صفحه‌ی هر فروشگاه — App\Support\CanonicalUrl (۲۰۲۶-۱۲-۰۷).
     *
     * صفحه‌ی فروشگاه از نامک ذخیره‌شده (/stores/ABC با کولیشن MySQL همان فروشگاه را ۲۰۰ می‌دهد)؛ فقط شماره‌ی صفحه
     * می‌ماند. composer روی نام ویو است، پس نسخه‌ی بازنویسی‌شده‌ی قالب هم همین را می‌گیرد.
     */
    private function registerCanonicalUrls(): void
    {
        View::composer('multi-vendor::front.shop', function ($view) {
            $data = $view->getData();
            $vendor = $data['vendor'] ?? null;
            $products = $data['products'] ?? null;
            if ($vendor instanceof Vendor && (string) $vendor->slug !== '') {
                CanonicalUrl::set(CanonicalUrl::paged($vendor->shopUrl(), $products instanceof LengthAwarePaginator ? $products->currentPage() : 1));
            }
        });

        View::composer('multi-vendor::front.stores', function ($view) {
            $vendors = $view->getData()['vendors'] ?? null;
            CanonicalUrl::set(CanonicalUrl::paged(route('shops.index'), $vendors instanceof LengthAwarePaginator ? $vendors->currentPage() : 1));
        });
    }

    /** ثبت event listeners */
    private function registerEvents(): void
    {
        Event::listen(VendorApproved::class,  NotifyVendorApproved::class);
        Event::listen(VendorRejected::class,  NotifyVendorRejected::class);
        Event::listen(VendorSuspended::class, NotifyVendorSuspended::class);

        $this->registerSaleRecording();
    }

    /**
     * فروش ⇒ فروشنده و کمیسیون ({@see VendorSaleService}، ۲۰۲۶-۱۲-۰۸).
     *
     * `Order::updated` برای مسیرهایی که پرداخت‌شدن را روی مدل می‌نویسند (تأیید
     * فیش کارت‌به‌کارت) و رویداد پرداختشان ممکن است اصلاً زده نشود.
     */
    private function registerSaleRecording(): void
    {
        Event::listen(OrderPlaced::class,        [RecordVendorSale::class, 'handleOrderPlaced']);
        Event::listen(PaymentSucceeded::class,   [RecordVendorSale::class, 'handlePaymentSucceeded']);
        Event::listen(PaymentRefunded::class,    [RecordVendorSale::class, 'handlePaymentRefunded']);
        Event::listen(OrderStatusChanged::class, [RecordVendorSale::class, 'handleStatusChanged']);

        Order::updated(function (Order $order) {
            if (! $order->wasChanged('payment_status')) {
                return;
            }

            $sales = $this->app->make(VendorSaleService::class);

            if ($order->isPaid()) {
                $sales->recordPaid($order);
            } elseif ($order->payment_status === Order::PAYMENT_REFUNDED) {
                $sales->reverse($order);
            }
        });
    }

    /** ثبت Livewire components اگر نصب باشد */
    private function registerLivewire(): void
    {
        if (! class_exists(\Livewire\Livewire::class)) {
            return;
        }

        \Livewire\Livewire::component('vendor-dashboard',     \Modules\MultiVendor\Http\Livewire\VendorDashboard::class);
        \Livewire\Livewire::component('vendor-product-list',  \Modules\MultiVendor\Http\Livewire\VendorProductList::class);
        \Livewire\Livewire::component('vendor-order-list',    \Modules\MultiVendor\Http\Livewire\VendorOrderList::class);
    }
}
