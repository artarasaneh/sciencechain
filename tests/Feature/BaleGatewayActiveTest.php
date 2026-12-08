<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Services\PaymentService;

/**
 * درگاه بله در فهرست روش‌های پرداخت — ۲۰۲۶-۱۲-۰۵.
 *
 * ⚠️ `PaymentService::extend()` درگاه را فقط **قابل‌ساخت** می‌کند؛
 * `getActiveGateways()` از `config('payment.gateways')` می‌خواند. بله در آن
 * فهرست نبود، پس با اینکه ماژولش فعال و توکنش ست بود، هیچ‌وقت در
 * تسویه‌حساب دیده نمی‌شد — نصب‌شده ولی غیرقابل‌انتخاب.
 *
 * شرط «پیکربندی‌شده» هم عمدی است: گزینه‌ی پرداختی که بعد از کلیک با
 * «پیکربندی نشده» رد شود، از نبودش بدتر است (`RULES.md` ۴.۵).
 */
function bgaShopOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'bale-pay' => 'modules/BalePay'] as $slug => $path) {
        Module::updateOrCreate(
            ['slug' => $slug],
            ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]
        );
    }
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

it('offers Bale once the bot is configured', function () {
    bgaShopOn();
    config([
        'bale-pay.bot_token'    => '123:ABC',
        'bale-pay.bot_username' => 'buysell_bot',
        'payment.gateways.bale' => ['enabled' => true, 'label' => 'پرداخت با بله'],
    ]);
    PaymentService::extend('bale', \Modules\BalePay\Gateways\BaleGateway::class);

    expect(app(PaymentService::class)->getActiveGateways())->toHaveKey('bale');
});

it('hides Bale while the bot token is missing', function () {
    bgaShopOn();
    // همان شرطی که provider دارد: بدون توکن، ردیف config ساخته نمی‌شود
    config(['payment.gateways' => collect(config('payment.gateways'))->forget('bale')->all()]);

    expect(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('bale');
});

it('keeps an unconfigured gateway out of the list even when registered', function () {
    bgaShopOn();
    PaymentService::extend('bale', \Modules\BalePay\Gateways\BaleGateway::class);
    config(['payment.gateways' => collect(config('payment.gateways'))->forget('bale')->all()]);

    // ثبت‌شدن کافی نیست — همان باگی که این تست قفلش می‌کند
    expect(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('bale');
});
