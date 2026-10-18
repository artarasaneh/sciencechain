<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «فروشگاه ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — تست ساختاری حداقلی
 * بعد از جداسازی RULES.md ۴.۱۰ (sections/shop-archive-settings.js +
 * app/Support/ShopArchive.php + partialهای رندر/پیش‌نمایش). تست کامل هر ۳۹
 * فیلد + باگ‌یابی واقعی، کار جلسه‌ی audit بعدی است (طبق docs/CUSTOMIZER-AUDIT-PROMPT.md).
 */
function sasActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function sasBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('a shop-archive-settings field is persisted as its own setting on publish', function () {
    sasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $payload = sasBase() + [
        'shop_archive_columns' => '4',
        'shop_archive_sidebar' => 'left',
        'shop_archive_add_to_cart_title' => 'بخر الان',
    ];

    $this->postJson($url, $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_shop_archive_columns'))->toBe('4')
        ->and(Setting::get('bootstrap_theme_shop_archive_sidebar'))->toBe('left')
        ->and(Setting::get('bootstrap_theme_shop_archive_add_to_cart_title'))->toBe('بخر الان');
});

test('publishing without a shop-archive-settings key leaves its previous value untouched', function () {
    sasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $this->postJson($url, sasBase() + ['shop_archive_columns' => '5'])->assertOk();
    expect(Setting::get('bootstrap_theme_shop_archive_columns'))->toBe('5');

    // انتشار بعدی بدون کلید shop_archive_columns — مقدار قبلی باید دست‌نخورده بماند
    $this->postJson($url, sasBase() + ['shop_archive_sidebar' => 'right'])->assertOk();

    expect(Setting::get('bootstrap_theme_shop_archive_columns'))->toBe('5')
        ->and(Setting::get('bootstrap_theme_shop_archive_sidebar'))->toBe('right');
});

test('shop_archive_add_to_cart_title can be cleared back to empty via publish', function () {
    sasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $this->postJson($url, sasBase() + ['shop_archive_add_to_cart_title' => 'یک متن'])->assertOk();
    expect(Setting::get('bootstrap_theme_shop_archive_add_to_cart_title'))->toBe('یک متن');

    $this->postJson($url, sasBase() + ['shop_archive_add_to_cart_title' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_shop_archive_add_to_cart_title'))->toBe('');
});
