<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\Gateways\ZarinpalGateway;

/**
 * زرین‌پال مبلغ را به ریال می‌گیرد — ۲۰۲۶-۱۲-۰۷.
 *
 * مبلغ فروشگاه تومان است (`shop.currency` پیش‌فرض IRT). زرین‌پال عدد تومانی را با
 * `currency: IRR` می‌فرستاد و یک‌دهم قیمت را از خریدار می‌گرفت. حالا از
 * `Currency::toRials()` می‌سازد، مثل بله.
 */
function grtShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();

    config([
        'payment.gateways.zarinpal.merchant_id' => '00000000-0000-0000-0000-000000000000',
        'payment.gateways.zarinpal.sandbox' => true,
    ]);
}

/** یک پرداخت در انتظار برای درگاه داده‌شده، با مبلغ به واحد فروشگاه. */
function grtPayment(string $gateway, int $amount, ?string $transactionId = null): Payment
{
    return Payment::create([
        'user_id' => User::factory()->create()->id, 'gateway' => $gateway,
        'amount' => $amount, 'currency' => 'IRT', 'status' => Payment::STATUS_PENDING,
        'payment_ref' => 'PR-' . uniqid(), 'transaction_id' => $transactionId,
    ]);
}

beforeEach(function () {
    grtShopOn();
    config(['shop.currency' => 'IRT']);
});

it('asks Zarinpal for the rials of a toman price', function () {
    Http::fake(['*/request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'A0001']])]);

    $response = app(ZarinpalGateway::class)->initiate(grtPayment('zarinpal', 50000));

    expect($response->success)->toBeTrue();
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/request.json')
        && $request['amount'] === 500000 && $request['currency'] === 'IRR');
});

it('verifies Zarinpal with the same rial amount it requested', function () {
    Http::fake(['*/verify.json' => Http::response(['data' => ['code' => 100, 'ref_id' => 777, 'card_pan' => '6037****1234']])]);

    $payment = grtPayment('zarinpal', 50000, 'A0001');
    $result = app(ZarinpalGateway::class)->verify(Request::create('/', 'GET', ['Status' => 'OK', 'Authority' => 'A0001']), $payment);

    expect($result->success)->toBeTrue()->and($result->refId)->toBe('777');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/verify.json')
        && $request['amount'] === 500000 && $request['authority'] === 'A0001');
});

it('sends a rial shop price to Zarinpal unchanged', function () {
    config(['shop.currency' => 'IRR']);
    Http::fake(['*/request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'A0002']])]);

    app(ZarinpalGateway::class)->initiate(grtPayment('zarinpal', 500000));

    Http::assertSent(fn ($request) => $request['amount'] === 500000 && $request['currency'] === 'IRR');
});

it('refuses to start the gateway in a unit it cannot charge, without calling the API', function (string $gateway, string $class) {
    config(['shop.currency' => 'USD']);
    Http::fake();

    $payment = grtPayment($gateway, 50000);
    $response = app($class)->initiate($payment);

    expect($response->success)->toBeFalse()
        ->and($response->errorMessage)->toContain('USD')
        ->and($payment->fresh()->status)->toBe(Payment::STATUS_PENDING);
    Http::assertNothingSent();
})->with([
    'zarinpal' => ['zarinpal', ZarinpalGateway::class],
]);
