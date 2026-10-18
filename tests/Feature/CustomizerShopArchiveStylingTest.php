<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;

/**
 * «فروشگاه ‹ استایل دهی آرشیوی» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این صفحه فقط ۲۴ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/
 * dirty-tracking از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest).
 * تست‌های زیر فقط چیزهای اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۲۴ کاشی را دارد، و هیچ
 * «هانست گپ»ی نیست — هر ۲۴ کلید واقعاً یک سلکتور CSS معتبر دارد که روی صفحه‌ی منتشرشده‌ی
 * فروشگاه اثر واقعی می‌گذارد (شامل سلکتورهایی که فقط داخل پاپ‌آپ «نمایش سریع»/«سبد خرید کوچک»
 * یا نوار دسته‌بندی هستند).
 */
function sastyActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function sastyBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with all 24 shop-archive-styling tiles', function () {
    sastyActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-archive-styling"')
        ->and(substr_count($html, 'data-gse-open="shop-archive-'))->toBe(24);
});

test('each of the 24 shop_archive_*_style keys renders real CSS on the published /shop page (no honest gap)', function () {
    sastyActingAdmin($this);
    // محیط تست (SQLite) هیچ ماژولی را از قبل «فعال» نمی‌داند؛ بدون فعال‌سازی
    // ماژول Shop، مسیر ریشه‌ی /shop (کنترلر مرده‌ی قدیمی، خارج از scope همین
    // رفع — ر.ک. «✅ رفع شد» در CLAUDE.md) به‌جای کنترلر واقعی ماژول پاسخ می‌دهد.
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
    Product::create(['title' => 'محصول تست استایل آرشیو', 'slug' => 'sasty-product-' . uniqid(), 'price' => 10000, 'status' => 'published']);

    $selectors = [
        'shop_archive_products_style' => '.bs-arch-product',
        'shop_archive_container_style' => '.bs-arch-container',
        'shop_archive_title_style' => '.bs-arch-title',
        'shop_archive_image_style' => '.bs-arch-image',
        'shop_archive_sale_badge_style' => '.bs-arch-sale-badge',
        'shop_archive_category_style' => '.bs-arch-category',
        'shop_archive_short_description_style' => '.bs-arch-short-desc',
        'shop_archive_new_badge_style' => '.bs-arch-new-badge',
        'shop_archive_price_style' => '.bs-arch-price',
        'shop_archive_rating_style' => '.bs-arch-rating',
        'shop_archive_add_to_cart_style' => '.bs-arch-add',
        'shop_archive_sale_price_style' => '.bs-arch-sale-price',
        'shop_archive_view_toggle_style' => '.bs-arch-view-toggle',
        'shop_archive_result_count_style' => '.bs-arch-result-count',
        'shop_archive_wishlist_style' => '.bs-arch-wishlist',
        'shop_archive_icons_style' => '.bs-arch-icon',
        'shop_archive_quickview_style' => '.bs-arch-quickview',
        'shop_archive_compare_style' => '.bs-arch-compare',
        'shop_archive_category_bar_icon_style' => '.bs-arch-catbar-icon',
        'shop_archive_category_bar_items_style' => '.bs-arch-catbar-item',
        'shop_archive_sale_animation_style' => '.bs-arch-sale-anim',
        'shop_archive_popup_style' => '.bs-arch-popup',
        'shop_archive_cart_mini_popup_style' => '.bs-arch-cart-mini',
        'shop_archive_cart_notice_style' => '.bs-arch-cart-notice',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    $html = $this->get('/shop')->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('a publish without the shop_archive_*_style keys leaves them untouched', function () {
    sastyActingAdmin($this);
    Setting::set('bootstrap_theme_shop_archive_title_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', sastyBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_archive_title_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#654321']]]));
});
