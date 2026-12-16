<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Coupon;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Support\VirtualProducts;

/**
 * خرید سبد مجازی بدون آدرس و ارسال (۲۰۲۶-۱۲-۰۸).
 *
 * سبدی که فقط دوره یا فایل دارد از گام «آدرس تحویل» و «روش ارسال» رد می‌شود، و سفارشش نه آدرس
 * می‌گیرد نه هزینه‌ی ارسالِ مانده از تسویه‌ی ناتمامِ قبلی. سبدی که حتی یک کالای فیزیکی دارد همان
 * چهار گام قبلی را دارد.
 */
function vcShopOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

function vcAcademyOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

function vcProduct(bool $downloadable, int $price = 50000): Product
{
    return Product::create([
        'title' => $downloadable ? 'فایل آموزشی' : 'کتاب چاپی', 'slug' => 'vc-' . uniqid(), 'price' => $price,
        'status' => 'published', 'manage_stock' => false, 'is_downloadable' => $downloadable,
    ]);
}

/** قالب واقعی سایت؛ بی آن تست‌ها ویوهای خود ماژول را رندر می‌کنند. */
function vcTheme(): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
}

/** مشتری با این محصولات در سبد (از مسیر واقعی افزودن به سبد). */
function vcCustomerWith(Product ...$products): User
{
    $customer = User::factory()->create();
    foreach ($products as $product) {
        test()->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
    }

    return $customer;
}

/** آدرس و ارسالی که از تسویه‌ی ناتمامِ قبلی (با کالای فیزیکی) در session مانده است. */
function vcStaleShipping(User $customer): array
{
    $address = Address::create([
        'user_id' => $customer->id, 'title' => 'خانه', 'receiver_name' => 'تست', 'phone' => '09120000000',
        'province' => 'تهران', 'city' => 'تهران', 'address' => 'آدرس تست',
    ]);

    return ['checkout.address_id' => $address->id, 'checkout.shipping_method' => 'standard', 'checkout.shipping_cost' => 30000];
}

beforeEach(function () {
    $this->withoutVite();
    Cache::flush();
    VirtualProducts::flush();
    vcShopOn();
});

it('skips the address and shipping steps for a cart of downloadable products', function () {
    vcTheme();
    $customer = vcCustomerWith(vcProduct(true));

    $this->actingAs($customer)->get(route('shop.checkout.address'))->assertRedirect(route('shop.checkout.coupon'));
    $this->actingAs($customer)->get(route('shop.checkout.shipping'))->assertRedirect(route('shop.checkout.coupon'));

    $this->actingAs($customer)->get(route('shop.checkout.coupon'))->assertOk()
        ->assertSee('مرور و پرداخت')
        ->assertDontSee('آدرس تحویل')
        ->assertDontSee('هزینه ارسال');

    $this->actingAs($customer)->get(route('shop.checkout.review'))->assertOk()
        ->assertSee('ثبت نهایی و پرداخت')
        ->assertDontSee('آدرس تحویل')
        ->assertDontSee('روش ارسال')
        ->assertDontSee('هزینه ارسال');
});

it('numbers the two remaining steps 1 and 2', function () {
    vcTheme();
    $customer = vcCustomerWith(vcProduct(true));

    $html = $this->actingAs($customer)->get(route('shop.checkout.review'))->assertOk()->getContent();
    preg_match('/<div id="bsCheckoutSteps">.*?<div data-bs-steps="horizontal"/s', $html, $vertical);
    $steps = strip_tags($vertical[0] ?? '');

    expect($vertical)->not->toBe([])
        ->and(preg_replace('/\s+/u', ' ', trim($steps)))->toBe('1کد تخفیف 2مرور و پرداخت');
});

it('charges no leftover shipping cost and keeps no address for a digital cart', function () {
    config(['payment.gateways.offline.enabled' => true, 'payment.gateways.offline.bank_accounts.0.card' => '6104-1234-5678-9012']);
    $customer = vcCustomerWith(vcProduct(true, 50000));

    $this->actingAs($customer)->withSession(vcStaleShipping($customer))
        ->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])->assertStatus(307);
    $this->actingAs($customer)->post(route('shop.payment.initiate'), ['gateway' => 'offline'])->assertRedirect();

    $payment = Payment::where('user_id', $customer->id)->latest('id')->firstOrFail();

    expect((int) $payment->amount)->toBe(50000)
        ->and($payment->gateway_data['address_id'])->toBeNull()
        ->and($payment->gateway_data['shipping_method'])->toBeNull()
        ->and($payment->gateway_data['shipping_cost'])->toBe(0);
});

it('places a free order for a 100% coupon even with a leftover shipping cost in the session', function () {
    $customer = vcCustomerWith(vcProduct(true, 50000));
    Coupon::create(['code' => 'VC100', 'title' => 'تست', 'type' => 'percent', 'value' => 100, 'is_active' => true]);
    $this->actingAs($customer)->post(route('shop.cart.coupon.apply'), ['code' => 'VC100'])->assertSessionHas('success');

    $this->actingAs($customer)->withSession(vcStaleShipping($customer))
        ->post(route('shop.checkout.place-order'), ['accept_terms' => '1'])->assertStatus(307);
    $this->actingAs($customer)->post(route('shop.payment.initiate'), ['accept_terms' => '1'])
        ->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->isPaid())->toBeTrue()
        ->and((int) $order->total)->toBe(0)
        ->and((int) $order->shipping_cost)->toBe(0)
        ->and($order->shipping_address)->toBeNull();
});

it('keeps all four steps when the cart has a physical product', function () {
    $customer = vcCustomerWith(vcProduct(true), vcProduct(false));

    $this->actingAs($customer)->get(route('shop.checkout.address'))->assertOk()->assertSee('آدرس تحویل');
    $this->actingAs($customer)->get(route('shop.checkout.coupon'))->assertRedirect(route('shop.checkout.shipping'));
    $this->actingAs($customer)->get(route('shop.checkout.review'))->assertRedirect(route('shop.checkout.address'));
});

it('treats a course product as virtual without the downloadable flag', function () {
    vcAcademyOn();
    $courseProduct = vcProduct(false);
    Course::create(['title' => 'دوره', 'slug' => 'vc-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED, 'product_id' => $courseProduct->id]);

    $buyer = vcCustomerWith($courseProduct);
    $this->actingAs($buyer)->get(route('shop.checkout.address'))->assertRedirect(route('shop.checkout.coupon'));

    // محصولی که به دوره‌ای وصل نیست همچنان ارسال می‌خواهد
    $other = vcCustomerWith(vcProduct(false));
    $this->actingAs($other)->get(route('shop.checkout.address'))->assertOk();
});

it('asks for the address when a module cannot tell', function () {
    Exceptions::fake();
    VirtualProducts::register('broken', fn (array $ids) => throw new RuntimeException('resolver down'));
    $customer = vcCustomerWith(vcProduct(false));

    $this->actingAs($customer)->get(route('shop.checkout.address'))->assertOk()->assertSee('آدرس تحویل');
    Exceptions::assertReported(RuntimeException::class);

    // تابعی که محصول را ادعا کند مسیر را کوتاه می‌کند، حتی اگر تابع دیگری خطا بدهد
    VirtualProducts::register('claims', fn (array $ids) => $ids);
    $this->actingAs($customer)->get(route('shop.checkout.address'))->assertRedirect(route('shop.checkout.coupon'));
});

it('does not promise a shipping step on the cart page of a digital cart', function () {
    vcTheme();
    $digital = vcCustomerWith(vcProduct(true));
    $this->actingAs($digital)->get(route('shop.cart.index'))->assertOk()->assertDontSee('هزینه ارسال');

    $physical = vcCustomerWith(vcProduct(false));
    $this->actingAs($physical)->get(route('shop.cart.index'))->assertOk()->assertSee('هزینه ارسال');
});

it('renders the checkout views without an address', function () {
    $customer = vcCustomerWith(vcProduct(true));
    // از ۲۰۲۶-۱۲-۰۸ نسخه‌ی ماژولیِ این ویوها (مشتق RedParts) حذف شد: قالب پایه (bootstrap-classic)
    // پشتوانه‌ی هر قالبی است که تسویه‌حساب را بازنویسی نکرده — ThemeService::BASE_THEME.

    $this->actingAs($customer)->get(route('shop.checkout.coupon'))->assertOk()
        ->assertDontSee('هزینه ارسال')
        ->assertSee(route('shop.cart.index'), false);
    $this->actingAs($customer)->get(route('shop.checkout.review'))->assertOk()
        ->assertSee('مرور نهایی سفارش')
        ->assertDontSee('آدرس تحویل')
        ->assertDontSee('هزینه ارسال');
});

it('reports the cart as needing shipping when it is empty or a product is gone', function () {
    $customer = User::factory()->create();
    $cart = Cart::create(['user_id' => $customer->id]);
    expect($cart->needsShipping())->toBeTrue();

    $product = vcProduct(true);
    $cart->items()->create(['product_id' => $product->id, 'quantity' => 1, 'price' => 50000, 'original_price' => 50000]);
    expect($cart->fresh()->needsShipping())->toBeFalse();

    $product->delete();   // حذف نرم: قلم سبد می‌ماند و محصولش null است
    expect($cart->fresh()->needsShipping())->toBeTrue();
});
