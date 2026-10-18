<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;

/**
 * «فروشگاه ‹ طرح دهی بیشتر» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این صفحه فقط ۵ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/
 * dirty-tracking از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest).
 * تست‌های زیر فقط چیزهای اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۵ کاشی را دارد، و هیچ
 * «هانست گپ»ی نیست — هر ۵ کلید واقعاً یک سلکتور CSS معتبر دارد که روی صفحه‌ی سبد خرید واقعی
 * (بعد از یک افزودن واقعی به سبد) اثر واقعی می‌گذارد.
 */
function smsActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function smsBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

function smsEnsureShopModule($test): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('carts')) {
        $test->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
}

test('the customizer panel page loads with all 5 shop-more-styling tiles', function () {
    smsActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-more-styling"')
        ->and(substr_count($html, 'data-gse-open="shop-more-'))->toBe(5);
});

test('each of the 5 shop_more_*_style keys renders real CSS on the cart page after a real add-to-cart (no honest gap)', function () {
    smsActingAdmin($this);
    smsEnsureShopModule($this);

    $product = Product::create([
        'title'  => 'محصول تست طرح‌دهی بیشتر',
        'slug'   => 'sms-product-' . uniqid(),
        'price'  => 15000,
        'status' => 'published',
    ]);

    $selectors = [
        'shop_more_messages_icon_style'  => '.bs-msg-icon',
        'shop_more_message_style'        => '.bs-msg',
        'shop_more_cart_remove_style'    => '.bs-cart-remove',
        'shop_more_payment_coupon_style' => '.bs-pay-coupon',
        'shop_more_cart_images_style'    => '.bs-cart-img',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    // افزودن واقعی به سبد (نه ساخت مستقیم Cart/CartItem) هم آیتم سبد (برای bs-cart-img/
    // bs-cart-remove/bs-pay-coupon، که فقط وقتی سبد خالی نیست رندر می‌شن) هم پیام flash
    // واقعی («محصول به سبد خرید اضافه شد» → bs-msg/bs-msg-icon) را با یک اقدام واقعی می‌سازد.
    $this->post(route('shop.cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertRedirect();

    $html = $this->get(route('shop.cart.index'))->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('a publish without the shop_more_*_style keys leaves them untouched', function () {
    smsActingAdmin($this);
    Setting::set('bootstrap_theme_shop_more_message_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', smsBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_more_message_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#654321']]]));
});
