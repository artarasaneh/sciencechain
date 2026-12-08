<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Models\Course;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductImage;
use Modules\Shop\Support\ProductImages;

/**
 * تصویر محصول بی‌تصویر — ۲۰۲۶-۱۲-۰۸.
 *
 * محصول هر دوره بی‌تصویر است و `main_image_url` به `via.placeholder.com` با عنوان محصول در آدرس می‌رسید
 * (درخواست بیرونی و تصویر شکسته در سبد و صفحه‌ی مرور). حالا جلد دوره از رجیستری `ProductImages` می‌آید و
 * هر محصول بی‌تصویرِ دیگر تصویر جایگزین محلی می‌گیرد.
 */
function cpiModulesOn(bool $academy = true): void
{
    Cache::forget('active_modules');
    ProductImages::flush();   // ماژول آموزش موقع boot دوباره ثبت می‌کند
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('payments')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    if ($academy) {
        Module::updateOrCreate(['slug' => 'academy'], ['name' => 'آموزش', 'status' => 'active', 'path' => 'modules/Academy', 'activated_at' => now()]);
        foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
            (require $file)->up();
        }
    }
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
}

/** دوره با محصول بی‌تصویر؛ جلد اختیاری روی دیسک public. */
function cpiCourse(?string $cover = 'academy/covers/python.webp'): Course
{
    $product = Product::create([
        'title' => 'دوره‌ی پایتون', 'slug' => 'cpi-' . uniqid(), 'price' => 150000,
        'status' => 'published', 'manage_stock' => false,
    ]);

    return Course::create([
        'title' => 'دوره‌ی پایتون', 'slug' => 'cpi-course-' . uniqid(), 'status' => Course::STATUS_PUBLISHED,
        'product_id' => $product->id, 'cover' => $cover,
    ]);
}

function cpiCustomerWith(int $productId): User
{
    $customer = User::factory()->create();
    test()->actingAs($customer)->post(route('shop.cart.add'), ['product_id' => $productId, 'quantity' => 1])->assertRedirect();

    return $customer;
}

it('uses the course cover for a course product without its own image', function () {
    cpiModulesOn();
    $course = cpiCourse();

    expect(Product::findOrFail($course->product_id)->main_image_url)->toBe(asset('storage/academy/covers/python.webp'));
});

it('keeps the product own image ahead of the course cover', function () {
    cpiModulesOn();
    $course = cpiCourse();
    ProductImage::create(['product_id' => $course->product_id, 'image_path' => 'products/own.webp', 'is_main' => true]);

    expect(Product::findOrFail($course->product_id)->main_image_url)->toBe(asset('storage/products/own.webp'));
});

it('gives a local placeholder, never an outside address, to a product without any image', function () {
    cpiModulesOn();
    $courseWithoutCover = cpiCourse(null);
    $plain = Product::create(['title' => 'کتاب', 'slug' => 'cpi-book-' . uniqid(), 'price' => 1000, 'status' => 'published']);

    foreach ([Product::findOrFail($courseWithoutCover->product_id), $plain] as $product) {
        expect($product->main_image_url)->toBe(Product::PLACEHOLDER_IMAGE)
            ->and($product->main_image_url)->toStartWith('data:image/svg+xml,')
            ->and($product->main_image_url)->not->toContain('placeholder.com');
    }
});

it('shows the course cover in the cart, the review step and the header mini cart of the theme', function () {
    cpiModulesOn();
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $course = cpiCourse();
    $customer = cpiCustomerWith((int) $course->product_id);
    $cover = asset('storage/academy/covers/python.webp');

    $cart = $this->actingAs($customer)->get(route('shop.cart.index'))->assertOk()->getContent();
    $review = $this->actingAs($customer)->get(route('shop.checkout.review'))->assertOk()->getContent();

    expect(substr_count($cart, $cover))->toBeGreaterThanOrEqual(2)   // ردیف سبد + سبد کوچک سربرگ
        ->and($review)->toContain($cover)
        ->and($cart . $review)->not->toContain('via.placeholder.com');
});

it('keeps the course cover on the order item for the order page', function () {
    cpiModulesOn();
    $course = cpiCourse();
    $customer = cpiCustomerWith((int) $course->product_id);
    $cart = Cart::where('user_id', $customer->id)->latest('id')->firstOrFail();
    $payment = Payment::create([
        'user_id' => $customer->id, 'gateway' => 'zarinpal', 'amount' => $cart->subtotal(), 'currency' => 'IRT',
        'status' => Payment::STATUS_COMPLETED, 'payment_ref' => 'PAY-' . strtoupper(uniqid()),
        'gateway_data' => ['cart_id' => $cart->id], 'paid_at' => now(),
    ]);

    event(new PaymentSucceeded($payment));

    $item = Order::findOrFail($payment->fresh()->order_id)->items()->firstOrFail();
    expect($item->product_snapshot['image'])->toBe('academy/covers/python.webp');
});

it('falls back to the placeholder when a module image resolver fails', function () {
    cpiModulesOn(false);
    Exceptions::fake();
    ProductImages::register('broken', fn () => throw new RuntimeException('resolver down'));
    $product = Product::create(['title' => 'کتاب', 'slug' => 'cpi-x-' . uniqid(), 'price' => 1000, 'status' => 'published']);

    expect($product->main_image_url)->toBe(Product::PLACEHOLDER_IMAGE);
    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'resolver down');
});
