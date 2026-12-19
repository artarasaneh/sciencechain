<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;

beforeEach(function () {
    $this->withoutVite();
    Cache::forget('active_modules');
    foreach (['academy' => 'Academy', 'bale-pay' => 'BalePay'] as $slug => $path) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => 'modules/'.$path]);
        foreach (glob(base_path('modules/'.$path.'/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    config([
        'bale-pay.enabled' => true, 'bale-pay.bot_token' => 'mock-token', 'bale-pay.bot_username' => '@sandboxbot',
        'bale-pay.provider_token' => 'sandbox-wallet', 'bale-pay.webhook_secret' => 'test-only-webhook',
        'academy-commerce.bank_card' => '0000-0000-0000-0000', 'academy-commerce.currency' => 'IRT',
    ]);
    Storage::fake('local');
    $this->buyer = User::factory()->create();
    $this->course = Course::create(['title' => 'دورهٔ نمونه', 'slug' => 'bale-course', 'status' => 'published', 'price' => 25000]);
    $this->webhook = route('bale-pay.webhook', ['secret' => 'test-only-webhook']);
});

it('offers both methods and settles a Bale course payment exactly once with the shop disabled', function () {
    Http::fake(['*' => Http::response(['ok' => true, 'result' => true])]);
    expect(module_active('shop'))->toBeFalse();
    $this->actingAs($this->buyer)->post(route('academy.buy', $this->course->slug))->assertRedirect();
    $order = AcademyOrder::query()->sole();
    $details = route('academy.orders.show', $order);
    $this->get($details)->assertOk()->assertSee('کارت‌به‌کارت')->assertSee('پرداخت با کیف پول بله');
    $this->actingAs(User::factory()->create())->post(route('academy.orders.bale', $order))->assertNotFound();
    $this->actingAs($this->buyer)->post(route('academy.orders.bale', $order))->assertRedirect($details);
    $order->refresh();
    $payload = $order->bale_payload;
    $code = $order->bale_attempt['code'];
    $this->get($details)->assertOk()->assertSee('https://ble.ir/sandboxbot?start='.$payload)->assertSee($code);

    $this->postJson($this->webhook, ['message' => ['chat' => ['id' => 41, 'type' => 'private'], 'text' => $code]])->assertOk();
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/sendInvoice') && $request['payload'] === $payload
        && $request['prices'][0]['amount'] === 250000);
    $query = ['id' => 'charge-0001', 'invoice_payload' => $payload, 'from' => ['id' => 41], 'currency' => 'IRR', 'total_amount' => 250000];
    $this->postJson($this->webhook, ['pre_checkout_query' => array_replace($query, ['total_amount' => 1])])->assertOk();
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/answerPreCheckoutQuery') && $request['ok'] === false);
    $this->postJson($this->webhook, ['pre_checkout_query' => $query])->assertOk();
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/answerPreCheckoutQuery') && $request['ok'] === true);
    expect($order->fresh()->awaitingBale())->toBeTrue();
    $this->post(route('academy.orders.submit', $order), ['receipt' => UploadedFile::fake()->image('receipt.png')])->assertConflict();

    $successful = ['invoice_payload' => $payload, 'currency' => 'IRR', 'total_amount' => 250000,
        'telegram_payment_charge_id' => 'charge-0001', 'provider_payment_charge_id' => 'tracking-0001'];
    $this->postJson($this->webhook, ['message' => [
        'chat' => ['id' => 41], 'successful_payment' => array_replace($successful, ['telegram_payment_charge_id' => 'wrong-id']),
    ]])->assertOk();
    expect($order->fresh()->status)->toBe('pending');
    $this->postJson('/webhooks/bale/wrong-secret', ['message' => ['chat' => ['id' => 41], 'successful_payment' => $successful]])->assertNotFound();
    for ($i = 0; $i < 2; $i++) {
        $this->postJson($this->webhook, ['message' => ['chat' => ['id' => 41], 'successful_payment' => $successful]])->assertOk();
    }
    expect($order->fresh()->status)->toBe('paid')->and($order->fresh()->bale_tracking)->toBe('tracking-0001')
        ->and($this->course->enrollments()->sole()->amount_paid)->toBe(25000);
    $this->get($details)->assertOk()->assertSee('شروع یادگیری')->assertSee('tracking-0001');
});

it('restores the choice of payment after an authoritative failed Bale transaction and hides unavailable methods', function () {
    Http::fake(['*/inquireTransaction' => Http::response(['ok' => true, 'result' => [
        'id' => 'charge-failed', 'status' => 'failed', 'userID' => 42, 'amount' => 25000,
    ]]), '*' => Http::response(['ok' => true, 'result' => true])]);
    config(['academy-commerce.bank_card' => null, 'academy-commerce.bank_sheba' => null, 'academy-commerce.currency' => 'IRR']);
    $this->actingAs($this->buyer)->post(route('academy.buy', $this->course->slug))->assertRedirect();
    $order = AcademyOrder::query()->sole();
    $details = route('academy.orders.show', $order);
    $this->get($details)->assertOk()->assertSee('دریافت لینک پرداخت بله')->assertDontSee('کارت‌به‌کارت');
    $this->post(route('academy.orders.bale', $order))->assertRedirect();
    $order->refresh();
    $payload = $order->bale_payload;
    $this->postJson($this->webhook, ['message' => ['chat' => ['id' => 42], 'text' => '/start '.$payload]])->assertOk();
    $this->postJson($this->webhook, ['pre_checkout_query' => [
        'id' => 'charge-failed', 'invoice_payload' => $payload, 'from' => ['id' => 42], 'currency' => 'IRR', 'total_amount' => 25000,
    ]])->assertOk();
    expect($order->fresh()->awaitingBale())->toBeTrue();
    $this->post(route('academy.orders.bale.status', $order))->assertRedirect($details);
    expect($order->fresh()->awaitingBale())->toBeFalse()->and($order->fresh()->bale_payload)->toBeNull();
    $this->post(route('academy.orders.bale', $order))->assertRedirect($details);
    expect($order->fresh()->bale_payload)->not->toBe($payload);
});
