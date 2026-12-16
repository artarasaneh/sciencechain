<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\BalePay\Support\BaleSettings;
use Modules\Shop\Services\PaymentService;
use Modules\Shop\Support\PaymentSettings;

/**
 * تنظیمات درگاه‌ها از پنل ادمین — ۲۰۲۶-۱۲-۰۷.
 *
 * فروشگاه ‹ تنظیمات پرداخت (پیش‌فرض، کارت‌به‌کارت، زرین‌پال) و
 * فروشگاه ‹ تنظیمات بله‌پی. قاعده‌ها:
 *  - مقدار پنل بر .env مقدم است؛ خالی ⇒ برگشت به .env
 *  - توکن/مرچنت هرگز در HTML برنمی‌گردد؛ فیلد خالی مقدار قبلی را نگه می‌دارد
 *  - کارت‌به‌کارت بدون کارت/شبا در تسویه‌حساب دیده نمی‌شود
 *  - وب‌هوک بله از نصب لوکال ثبت نمی‌شود (همان توکن بازوی سایت زنده)
 */
function pspModulesOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'bale-pay' => 'modules/BalePay'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\BalePay\Providers\BalePayServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

function pspAdmin(): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    return $admin;
}

beforeEach(function () {
    pspModulesOn();
});

it('lets only admins open the payment settings pages', function () {
    $this->get(route('admin.shop.payment-settings.edit'))->assertRedirect(route('login'));
    $this->get(route('admin.bale-pay.settings'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.bale-pay.settings'))->assertRedirect(route('login'));

    $this->actingAs(pspAdmin())->get(route('admin.shop.payment-settings.edit'))
        ->assertOk()->assertSee('تنظیمات پرداخت')->assertSee('تنظیمات بله‌پی');
});

it('stores the card-to-card account and shows it at checkout', function () {
    // phpunit.xml کارت تستی دارد؛ پایه را خالی می‌کنیم تا اثر پنل دیده شود
    app()->instance('shop.payment-settings.baseline', array_merge(
        app('shop.payment-settings.baseline'),
        ['payment.gateways.offline.bank_accounts.0.card' => '', 'payment.gateways.offline.bank_accounts.0.sheba' => '']
    ));
    PaymentSettings::apply();
    expect(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('offline');

    $this->actingAs(pspAdmin())->post(route('admin.shop.payment-settings.update'), [
        'payment_offline_enabled' => '1',
        'payment_offline_card'    => '۶۱۰۴۱۲۳۴۵۶۷۸۹۰۱۲',
        'payment_offline_bank'    => 'بانک آزمایشی',
    ])->assertRedirect(route('admin.shop.payment-settings.edit'));

    expect(Setting::where('key', 'payment_offline_card')->value('value'))->toBe('6104-1234-5678-9012')
        ->and(config('payment.gateways.offline.bank_accounts.0.card'))->toBe('6104-1234-5678-9012')
        ->and(app(PaymentService::class)->getActiveGateways())->toHaveKey('offline');

    // خالی‌کردن ⇒ برگشت به .env (این‌جا خالی) ⇒ دوباره پنهان
    $this->post(route('admin.shop.payment-settings.update'), [
        'payment_offline_enabled' => '1',
        'payment_offline_card'    => '',
    ]);
    expect(Setting::where('key', 'payment_offline_card')->exists())->toBeFalse()
        ->and(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('offline');
});

it('turns card-to-card off from the panel even with an account', function () {
    $this->actingAs(pspAdmin())->post(route('admin.shop.payment-settings.update'), [
        'payment_offline_card' => '6104-1234-5678-9012',
        // تیک «فعال» نخورده
    ]);

    expect(Setting::where('key', 'payment_offline_enabled')->value('value'))->toBe('0')
        ->and(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('offline');
});

it('rejects a default gateway that does not exist and a malformed card', function () {
    $this->actingAs(pspAdmin())->post(route('admin.shop.payment-settings.update'), [
        'payment_default_gateway' => 'nope',
        'payment_offline_card'    => '6104-abcd',
    ])->assertSessionHasErrors(['payment_default_gateway', 'payment_offline_card']);

    expect(Setting::where('key', 'payment_default_gateway')->exists())->toBeFalse();
});

it('never prints the Zarinpal merchant id and keeps it when the field is left blank', function () {
    $admin = pspAdmin();
    $this->actingAs($admin)->post(route('admin.shop.payment-settings.update'), [
        'payment_zarinpal_merchant_id' => 'zp-merchant-secret-abcd',
    ]);

    $this->get(route('admin.shop.payment-settings.edit'))
        ->assertOk()->assertDontSee('zp-merchant-secret-abcd')->assertSee('••••abcd');

    $this->post(route('admin.shop.payment-settings.update'), ['payment_zarinpal_merchant_id' => '']);
    expect(config('payment.gateways.zarinpal.merchant_id'))->toBe('zp-merchant-secret-abcd');

    $this->post(route('admin.shop.payment-settings.update'), ['clear_zarinpal_merchant_id' => '1']);
    expect(Setting::where('key', 'payment_zarinpal_merchant_id')->exists())->toBeFalse();
});

it('saves the Bale bot from the panel and offers it at checkout', function () {
    $this->actingAs(pspAdmin())->post(route('admin.bale-pay.settings.update'), [
        'bale_enabled'        => '1',
        'bale_bot_username'   => '@buysell_bot',
        'bale_bot_token'      => '123456:bot-token-wxyz',
        'bale_provider_token' => 'provider-token-qrst',
    ])->assertRedirect(route('admin.bale-pay.settings'));

    expect(config('bale-pay.bot_username'))->toBe('buysell_bot')
        ->and(config('bale-pay.bot_token'))->toBe('123456:bot-token-wxyz')
        ->and(app(PaymentService::class)->getActiveGateways())->toHaveKey('bale');

    $this->get(route('admin.bale-pay.settings'))
        ->assertOk()
        ->assertDontSee('123456:bot-token-wxyz')->assertDontSee('provider-token-qrst')
        ->assertSee('••••wxyz');

    // فیلد خالی ⇒ توکن قبلی می‌ماند
    $this->post(route('admin.bale-pay.settings.update'), ['bale_enabled' => '1', 'bale_bot_username' => 'buysell_bot']);
    expect(config('bale-pay.bot_token'))->toBe('123456:bot-token-wxyz');
});

it('switches Bale off without losing its tokens', function () {
    BaleSettings::save(['bale_bot_username' => 'buysell_bot', 'bale_bot_token' => '1:T', 'bale_enabled' => true]);
    expect(app(PaymentService::class)->getActiveGateways())->toHaveKey('bale');

    $this->actingAs(pspAdmin())->post(route('admin.bale-pay.settings.update'), ['bale_bot_username' => 'buysell_bot']);

    expect(app(PaymentService::class)->getActiveGateways())->not->toHaveKey('bale')
        ->and(config('bale-pay.bot_token'))->toBe('1:T')
        // در فهرست انتخاب «درگاه پیش‌فرض» می‌ماند
        ->and(config('payment.gateways.bale.enabled'))->toBeFalse();
});

it('refuses to register the Bale webhook from a local install', function () {
    Http::fake();
    BaleSettings::save(['bale_bot_username' => 'buysell_bot', 'bale_bot_token' => '1:T', 'bale_webhook_secret' => str_repeat('s', 32)]);

    $this->actingAs(pspAdmin())
        ->post('http://127.0.0.1:8003/admin/bale-pay/settings/webhook')
        ->assertRedirect()->assertSessionHas('error');

    Http::assertNothingSent();
});

/**
 * بله‌ی واقعی: `url` را فقط از فرم می‌خواند؛ JSON را نادیده می‌گیرد و باز هم
 * `ok: true` می‌دهد (وب‌هوک خالی می‌شود) — ۲۰۲۶-۱۲-۰۹، روی سایت زنده.
 */
function fakeBaleWebhookApi(): void
{
    $registered = '';
    Http::fake(function ($request) use (&$registered) {
        if (str_ends_with($request->url(), '/setWebhook')) {
            $registered = $request->isForm() ? (string) ($request['url'] ?? '') : '';

            return Http::response(['ok' => true, 'result' => true]);
        }

        return Http::response(['ok' => true, 'result' => ['url' => $registered, 'pending_update_count' => 0]]);
    });
}

it('registers the Bale webhook from the public https site', function () {
    fakeBaleWebhookApi();
    $secret = str_repeat('k', 40);
    BaleSettings::save(['bale_bot_username' => 'buysell_bot', 'bale_bot_token' => '1:T', 'bale_webhook_secret' => $secret]);
    app()->forgetInstance(\Modules\BalePay\Services\BaleClient::class);

    $this->actingAs(pspAdmin())
        ->post('https://buy-sell.shop/admin/bale-pay/settings/webhook')
        ->assertSessionHas('success');

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/bot1:T/setWebhook')
        && $request->isForm()
        && $request['url'] === 'https://buy-sell.shop/webhooks/bale/' . $secret);
});

it('does not report success when Bale accepts setWebhook but registers no url', function () {
    Http::fake(['tapi.bale.ai/*' => Http::response(['ok' => true, 'result' => ['url' => '']])]);
    BaleSettings::save(['bale_bot_username' => 'buysell_bot', 'bale_bot_token' => '1:T', 'bale_webhook_secret' => str_repeat('k', 40)]);
    app()->forgetInstance(\Modules\BalePay\Services\BaleClient::class);

    $this->actingAs(pspAdmin())
        ->post('https://buy-sell.shop/admin/bale-pay/settings/webhook')
        ->assertSessionHas('error', fn ($m) => str_contains($m, 'ثبت نکرد'))
        ->assertSessionMissing('success');
});

it('generates a new webhook secret and warns that the webhook must be registered again', function () {
    BaleSettings::save(['bale_bot_username' => 'buysell_bot', 'bale_bot_token' => '1:T', 'bale_webhook_secret' => str_repeat('a', 32)]);

    $this->actingAs(pspAdmin())->post(route('admin.bale-pay.settings.update'), [
        'bale_enabled' => '1', 'bale_bot_username' => 'buysell_bot', 'generate_webhook_secret' => '1',
    ])->assertSessionHas('success', fn ($m) => str_contains($m, 'دوباره'));

    expect(config('bale-pay.webhook_secret'))->not->toBe(str_repeat('a', 32))
        ->and(strlen((string) config('bale-pay.webhook_secret')))->toBe(48);
});
