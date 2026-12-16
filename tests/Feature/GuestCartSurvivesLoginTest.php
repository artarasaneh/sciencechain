<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Product;

/**
 * سبد مهمان بعد از ورود خالی نمی‌شود — ۲۰۲۶-۱۲-۰۹.
 *
 * گزارش واقعی (بای‌سل زنده، روز اول بعد از انتقال): مهمان محصول را به سبد اضافه
 * می‌کند، «تسویه‌حساب» او را به ورود با موبایل می‌فرستد و بعد از ورود سبد خالی
 * است. دو علت با هم: `CartService::mergeGuestCart()` هیچ‌جا صدا زده نمی‌شد، و
 * کلید سبد مهمان شناسه‌ی سشن بود که `Auth::login()` همان لحظه عوضش می‌کند.
 */
function gcsOn(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], [
        'name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now(),
    ]);
    if (! Schema::hasTable('addresses')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app(ModuleManager::class)->loadActive();
    app()->register(\Modules\Shop\Providers\ShopServiceProvider::class, true);
    app('router')->getRoutes()->refreshNameLookups();
}

function gcsProduct(string $title): Product
{
    return Product::create([
        'title'           => $title,
        'slug'            => 'gcs-' . uniqid(),
        'price'           => 50000,
        'status'          => 'published',
        'manage_stock'    => false,
        'is_downloadable' => true,
    ]);
}

/** مهمان: افزودن به سبد ⇒ تسویه‌حساب ⇒ ورود (مثل سایت زنده) */
function gcsGuestCheckoutRedirectsToLogin(Product ...$products): void
{
    foreach ($products as $product) {
        test()->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();
    }
    test()->get(route('shop.checkout.address'))->assertRedirect(route('login'));
}

beforeEach(function () {
    Cache::flush();
    $this->withoutVite();   // public/build در محیط تست ساخته نمی‌شود
});

it('keeps the guest cart after logging in with email and password', function () {
    gcsOn();
    $customer = User::factory()->create(['email' => 'gcs@example.test', 'password' => Hash::make('secret-123')]);
    gcsGuestCheckoutRedirectsToLogin(gcsProduct('فایل ایمیلی'));

    $this->post(route('login'), ['email' => 'gcs@example.test', 'password' => 'secret-123'])->assertRedirect();
    $this->assertAuthenticatedAs($customer);
    expect(Cart::whereNull('user_id')->count())->toBe(0);

    $this->get(route('shop.checkout.address'))->assertRedirect(route('shop.checkout.coupon'));
    $this->get(route('shop.checkout.review'))->assertOk()->assertSee('فایل ایمیلی');
});

it('merges into an older cart of the same user without doubling a downloadable item', function () {
    gcsOn();
    $customer = User::factory()->create();
    $old      = gcsProduct('از قبل در سبد');
    $new      = gcsProduct('تازه');

    // سبد قبلی همین کاربر (جلسه‌ی دیگر)
    $userCart = Cart::create(['user_id' => $customer->id, 'session_id' => 'older-session']);
    $userCart->items()->create(['product_id' => $old->id, 'quantity' => 1, 'price' => 50000, 'original_price' => 50000]);

    gcsGuestCheckoutRedirectsToLogin($old, $new);
    $this->actingAs($customer);
    event(new \Illuminate\Auth\Events\Login('web', $customer, false));

    $items = Cart::where('user_id', $customer->id)->firstOrFail()->items()->get()->keyBy('product_id');
    expect($items)->toHaveCount(2)
        ->and($items[$old->id]->quantity)->toBe(1)
        ->and($items[$new->id]->quantity)->toBe(1)
        ->and(Cart::whereNull('user_id')->count())->toBe(0);
});
