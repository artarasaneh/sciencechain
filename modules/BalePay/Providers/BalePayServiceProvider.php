<?php

namespace Modules\BalePay\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\BalePay\Console\BaleWebhookCommand;
use Modules\BalePay\Gateways\BaleGateway;
use Modules\BalePay\Services\BaleClient;
use Modules\BalePay\Support\BaleSettings;
use Modules\Shop\Services\PaymentService;

/**
 * ماژول «پرداخت با بله» — فقط وقتی فعال است بارگذاری می‌شود.
 */
class BalePayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(module_path('bale-pay', 'Config/config.php'), 'bale-pay');

        // closure تنبل است: وقتی صدا زده می‌شود که boot() مقدار پنل را روی config گذاشته
        $this->app->singleton(BaleClient::class, fn () => new BaleClient(
            token: (string) config('bale-pay.bot_token', ''),
            base:  (string) config('bale-pay.api_base', 'https://tapi.bale.ai'),
        ));
    }

    public function boot(): void
    {
        $this->loadViewsFrom(module_path('bale-pay', 'Resources/views'), 'bale-pay');
        Route::middleware([])->group(module_path('bale-pay', 'Routes/web.php'));

        // ثبت و بررسی وب‌هوک از خط فرمان، بی‌آنکه توکن بازو در نوار آدرس مرورگر برود
        if ($this->app->runningInConsole()) {
            $this->commands([BaleWebhookCommand::class]);
        }

        // درگاه از بیرون به ماژول فروشگاه معرفی می‌شود؛ هسته دست نمی‌خورد
        if (class_exists(PaymentService::class)) {
            PaymentService::extend('bale', BaleGateway::class);
        }

        // مقدارهای پنل (فروشگاه ‹ تنظیمات بله‌پی) روی config سوار می‌شوند و
        // درگاه همان‌جا در `payment.gateways.bale` معرفی می‌شود — جزئیات و
        // دلیل‌ها در Modules\BalePay\Support\BaleSettings.
        //
        // `bot_token` هم روی config است با اینکه BaleClient آن را از سازنده
        // می‌گیرد: هر کدی که همان config را ملاک «پیکربندی شده؟» بگیرد باید
        // همان چیزی را ببیند که کلاینت می‌بیند. یک منبع حقیقت، نه دو تا.
        BaleSettings::apply();
    }
}
