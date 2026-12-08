<?php

namespace Modules\BalePay\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\BalePay\Console\BaleWebhookCommand;
use Modules\BalePay\Gateways\BaleGateway;
use Modules\BalePay\Services\BaleClient;
use Modules\Shop\Services\PaymentService;
use Throwable;

/**
 * ماژول «پرداخت با بله» — فقط وقتی فعال است بارگذاری می‌شود.
 */
class BalePayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(module_path('bale-pay', 'Config/config.php'), 'bale-pay');

        $this->app->singleton(BaleClient::class, fn () => new BaleClient(
            token: (string) $this->setting('bale_bot_token', config('bale-pay.bot_token', '')),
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

        // مقدارهای قابل‌ویرایش از پنل روی config سوار می‌شوند.
        //
        // `bot_token` هم اینجاست با اینکه BaleClient آن را از سازنده می‌گیرد:
        // بدون این خط، `config('bale-pay.bot_token')` روی سایتی که توکن را از
        // پنل گرفته **خالی** می‌خواند درحالی‌که کلاینت کار می‌کند — یعنی هر کد
        // بعدی که همان config را ملاک «پیکربندی شده؟» بگیرد اشتباه تصمیم
        // می‌گیرد. یک منبع حقیقت، نه دو تا.
        foreach ([
            'bale_bot_token'      => 'bale-pay.bot_token',
            'bale_bot_username'   => 'bale-pay.bot_username',
            'bale_provider_token' => 'bale-pay.provider_token',
            'bale_webhook_secret' => 'bale-pay.webhook_secret',
        ] as $settingKey => $configKey) {
            $value = $this->setting($settingKey, null);
            if ($value !== null && $value !== '') {
                config([$configKey => $value]);
            }
        }

        // ⚠️ `PaymentService::extend()` درگاه را فقط **قابل‌ساخت** می‌کند؛
        // `getActiveGateways()` از `config('payment.gateways')` می‌خواند و
        // بدون ردیف زیر، بله هیچ‌وقت در فهرست روش‌های پرداخت تسویه‌حساب
        // دیده نمی‌شد. ماژول خودش را معرفی می‌کند، نه اینکه ماژول فروشگاه
        // از وجودش خبر داشته باشد.
        //
        // فقط وقتی «فعال» اعلام می‌شود که واقعاً پیکربندی شده باشد: گزینه‌ی
        // پرداختی که با «پیکربندی نشده» رد شود، از نبودش بدتر است.
        if ((string) config('bale-pay.bot_token', '') !== ''
            && (string) config('bale-pay.bot_username', '') !== '') {
            config(['payment.gateways.bale' => [
                'enabled' => true,
                'label'   => 'پرداخت با بله',
            ]]);
        }
    }

    /**
     * یک تنظیم با برگشت امن.
     *
     * جدول `settings` ممکن است هنوز نباشد (نصب تازه/migrate) و نبودنش نباید
     * بوت برنامه را بشکند.
     */
    private function setting(string $key, mixed $default): mixed
    {
        try {
            $value = Setting::get($key, null);
        } catch (Throwable) {
            return $default;
        }

        return ($value === null || $value === '') ? $default : $value;
    }
}
