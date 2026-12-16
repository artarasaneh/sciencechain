<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

/**
 * دستور `bale-pay:webhook`: ثبت، بررسی و حذف وب‌هوک بازوی بله — ۲۰۲۶-۱۲-۰۷.
 *
 * عمداً بدون migrate: اجرای هر دستور artisan پیش از ثبت provider، برنامه‌ی کنسول را می‌سازد و
 * دستورهای ماژول دیگر به آن اضافه نمی‌شوند؛ این دستور هم به جدول پرداخت نیازی ندارد.
 */
function bwcModuleOn(): void
{
    Cache::forget('active_modules');
    foreach (['shop' => 'modules/Shop', 'bale-pay' => 'modules/BalePay'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app()->register(\Modules\BalePay\Providers\BalePayServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    config(['bale-pay.bot_username' => 'sciencebot', 'bale-pay.bot_token' => '987654:TOKEN-abc', 'bale-pay.webhook_secret' => 'sec-123']);
    bwcRoot('https://shop.example.test');
}

/**
 * ریشه‌ی آدرس‌ها، همان کاری که APP_URL در خط فرمان می‌کند. `forceRootUrl` به‌تنهایی scheme را از
 * درخواست آزمون (http) می‌گیرد، پس scheme جدا هم تحمیل می‌شود.
 */
function bwcRoot(string $root): void
{
    URL::forceRootUrl($root);
    URL::forceScheme((string) parse_url($root, PHP_URL_SCHEME));
}

/** پاسخ ساختگی بله برای هر متد؛ آدرس ثبت‌شده‌ی فعلی قابل تعیین است. */
function bwcFakeBale(string $registered = ''): void
{
    Http::fake([
        'tapi.bale.ai/*/getWebhookInfo' => Http::response(['ok' => true, 'result' => ['url' => $registered, 'pending_update_count' => 0]]),
        'tapi.bale.ai/*/setWebhook' => Http::response(['ok' => true, 'result' => true]),
    ]);
}

beforeEach(function () {
    bwcModuleOn();
});

it('reports a webhook that points at this site without printing the secret or the token', function () {
    bwcFakeBale('https://shop.example.test/webhooks/bale/sec-123');

    $this->artisan('bale-pay:webhook')
        ->expectsOutputToContain('وب‌هوک روی همین سایت است')
        ->doesntExpectOutputToContain('sec-123')
        ->doesntExpectOutputToContain('TOKEN-abc')
        ->assertSuccessful();
});

it('warns when no webhook is registered', function () {
    bwcFakeBale();

    $this->artisan('bale-pay:webhook')->expectsOutputToContain('وب‌هوکی ثبت نشده')->assertSuccessful();
});

it('warns about a webhook of another address without printing its secret', function () {
    // Http::fake ردیف‌های قبلی را نگه می‌دارد و اولی برنده است، پس هر حالت تست جدای خودش را دارد
    bwcFakeBale('https://old.example.test/webhooks/bale/other-secret');

    $this->artisan('bale-pay:webhook')
        ->expectsOutputToContain('آدرس دیگری')
        ->doesntExpectOutputToContain('other-secret')
        ->assertSuccessful();
});

it('registers the webhook on the route of this site', function () {
    bwcFakeBale('https://shop.example.test/webhooks/bale/sec-123');

    $this->artisan('bale-pay:webhook --set')
        ->expectsOutputToContain('وب‌هوک ثبت شد')
        ->doesntExpectOutputToContain('sec-123')
        ->assertSuccessful();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/setWebhook')
        && $request['url'] === 'https://shop.example.test/webhooks/bale/sec-123');
});

it('refuses to register without a webhook secret', function () {
    config(['bale-pay.webhook_secret' => '']);
    Http::fake();

    $this->artisan('bale-pay:webhook --set')->assertFailed();

    Http::assertNothingSent();
});

it('refuses an address Bale cannot call', function (string $root) {
    bwcRoot($root);
    Http::fake();

    $this->artisan('bale-pay:webhook --set')->assertFailed();

    Http::assertNothingSent();
})->with([
    'plain http' => ['http://shop.example.test'],
    'odd port' => ['https://shop.example.test:8443'],
    'localhost' => ['https://localhost'],
]);

it('accepts port 88, the other port Bale calls', function () {
    bwcRoot('https://shop.example.test:88');
    bwcFakeBale('https://shop.example.test:88/webhooks/bale/sec-123');

    $this->artisan('bale-pay:webhook --set')->assertSuccessful();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/setWebhook')
        && $request['url'] === 'https://shop.example.test:88/webhooks/bale/sec-123');
});

it('removes the webhook only after confirmation', function () {
    bwcFakeBale();

    $this->artisan('bale-pay:webhook --remove')
        ->expectsConfirmation('وب‌هوک حذف شود؟ تا ثبت دوباره هیچ پرداخت بله‌ای تأیید نمی‌شود.', 'no')
        ->assertSuccessful();
    Http::assertNothingSent();

    $this->artisan('bale-pay:webhook --remove --force')->assertSuccessful();
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/setWebhook') && $request['url'] === '');
});

it('never prints the bot token when Bale cannot be reached', function () {
    Http::fake(fn () => throw new ConnectionException(
        'cURL error 6: Could not resolve host for https://tapi.bale.ai/bot987654:TOKEN-abc/getWebhookInfo'
    ));

    $this->artisan('bale-pay:webhook')
        // یک انتظار برای یک خط: Mockery هر write را فقط به اولین انتظارِ منطبق می‌دهد
        ->expectsOutputToContain('Could not resolve host for https://tapi.bale.ai/bot***/getWebhookInfo')
        ->doesntExpectOutputToContain('TOKEN-abc')
        ->assertFailed();
});
