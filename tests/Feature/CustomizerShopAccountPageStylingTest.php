<?php

use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Order;

/**
 * «فروشگاه ‹ صفحه حساب کاربری» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این صفحه فقط ۶ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/
 * dirty-tracking از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest).
 * تست‌های زیر فقط چیزهای اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۶ کاشی را دارد، و هیچ
 * «هانست گپ»ی نیست — هر ۶ کلید واقعاً یک سلکتور CSS معتبر دارد که روی صفحات واقعی حساب
 * کاربری (shared سایدبار + صفحه‌بندی سفارش‌ها) اثر واقعی می‌گذارد.
 */
function sapActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function sapBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

function sapEnsureShopModule(): void
{
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('orders')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
}

test('the customizer panel page loads with all 6 shop-account-page tiles', function () {
    sapActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-account-page"')
        ->and(substr_count($html, 'data-gse-open="shop-account-'))->toBe(6);
});

test('the 5 shared account selectors render real CSS on every account page (no honest gap)', function () {
    sapActingAdmin($this);
    sapEnsureShopModule();

    $customer = User::factory()->create();

    $selectors = [
        'shop_account_content_style'    => '.bs-account-content',
        'shop_account_container_style'  => '.bs-account-container',
        'shop_account_user_info_style'  => '.bs-account-userinfo',
        'shop_account_icons_style'      => '.bs-account-icon',
        'shop_account_menus_style'      => '.bs-account-menu .list-group-item',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    // این سلکتورها از حلقه‌ی عمومی $bsGseSelectors در layouts/app.blade.php (سراسری، هر صفحه)
    // تولید می‌شن؛ صفحه‌ی داشبورد حساب کاربری (که خودش sidebar مشترک را include می‌کند) کافیست.
    $html = $this->actingAs($customer)->get(route('shop.account.dashboard'))->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('the pagination selector renders real CSS on the orders list once a second page exists (no honest gap)', function () {
    sapActingAdmin($this);
    sapEnsureShopModule();

    $customer = User::factory()->create();
    for ($i = 1; $i <= 11; $i++) {
        Order::create([
            'order_number' => 'SAP-TEST-' . uniqid() . '-' . $i,
            'user_id'      => $customer->id,
            'status'       => 'completed',
            'total'        => 10000,
        ]);
    }

    Setting::set('bootstrap_theme_shop_account_pagination_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]], JSON_UNESCAPED_UNICODE));

    $html = $this->actingAs($customer)->get(route('shop.orders.index'))->assertOk()->getContent();

    expect($html)->toContain('page-link')
        ->and($html)->toContain('.bs-account-content .page-link{color:#654321}');
});

test('a publish without the shop_account_*_style keys leaves them untouched', function () {
    sapActingAdmin($this);
    Setting::set('bootstrap_theme_shop_account_menus_style', json_encode(['typography' => ['normal' => ['color' => '#999999']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', sapBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_account_menus_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#999999']]]));
});
