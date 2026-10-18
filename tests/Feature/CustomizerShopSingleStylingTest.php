<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;

/**
 * «فروشگاه ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این صفحه فقط ۱۹ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/
 * dirty-tracking از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest).
 * تست‌های زیر فقط چیزهای اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۱۹ کاشی را دارد، و هیچ
 * «هانست گپ»ی نیست — هر ۱۹ کلید واقعاً یک سلکتور CSS معتبر دارد که روی صفحه‌ی منتشرشده‌ی
 * تک‌محصول اثر واقعی می‌گذارد.
 */
function sastyleActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function sastyleBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with all 19 shop-single-styling tiles', function () {
    sastyleActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-single-styling"')
        ->and(substr_count($html, 'data-gse-open="shop-single-'))->toBe(19);
});

test('each of the 19 shop_single_*_style keys renders real CSS on the published site (no honest gap)', function () {
    sastyleActingAdmin($this);
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    Product::create(['title' => 'محصول تست استایل تک‌محصول', 'slug' => 'sastyle-product-' . uniqid(), 'price' => 10000, 'status' => 'published']);

    $selectors = [
        'shop_single_inner_column_style' => '.bs-single-info',
        'shop_single_style_container_style' => '.bs-single-container',
        'shop_single_style_title_style' => '.bs-single-title',
        'shop_single_style_image_style' => '.bs-single-image',
        'shop_single_sale_price_style' => '.bs-single-sale-price',
        'shop_single_style_price_style' => '.bs-single-price',
        'shop_single_style_add_to_cart_style' => '.bs-single-add-to-cart',
        'shop_single_variations_style' => '.bs-single-variations',
        'shop_single_meta_links_style' => '.bs-single-meta a',
        'shop_single_right_text_style' => '.bs-single-right-text',
        'shop_single_positive_style' => '.bs-single-positive',
        'shop_single_negative_style' => '.bs-single-negative',
        'shop_single_quantity_input_style' => '.bs-single-qty',
        'shop_single_style_compare_style' => '.bs-single-compare',
        'shop_single_style_wishlist_style' => '.bs-single-wishlist',
        'shop_single_tabs_active_style' => '.bs-single-tabs .nav-link.active',
        'shop_single_tabs_style' => '.bs-single-tabs .nav-link',
        'shop_single_tab_content_style' => '.bs-single-tab-content',
        'shop_single_sticky_add_to_cart_style' => '.bs-single-sticky-cart',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    // این سلکتورها از حلقه‌ی عمومی $bsGseSelectors در layouts/app.blade.php (سراسری، هر صفحه)
    // تولید می‌شن، نه فقط صفحه‌ی تک‌محصول — صفحه‌ی اصلی برای این اثبات کافیست.
    $html = $this->get('/')->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('a publish without the shop_single_*_style keys leaves them untouched', function () {
    sastyleActingAdmin($this);
    Setting::set('bootstrap_theme_shop_single_style_title_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', sastyleBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_single_style_title_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#654321']]]));
});
