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

/**
 * audit واقعی (۲۰۲۶-۱۰-۱۸، بعد از جداسازی ۴.۱۰) — هر ۳۹ کلید shop_archive_*
 * با یک مقدار متفاوت از پیش‌فرض‌شان، تا هر «ذخیره نمی‌شود»ی (Honest Gap در
 * ذخیره‌سازی، نه فقط در رندر) فوراً fail شود.
 */
test('all 39 shop_archive_* keys persist their own distinct value on publish', function () {
    sasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $values = [
        'title_type' => 'disabled',
        'title_image' => '/storage/test-shop-archive.jpg',
        'title_shortcode' => '[test_shortcode]',
        'title_page' => '1',
        'sidebar' => 'left',
        'columns' => '4',
        'products_per_page' => 24,
        'title_tag' => 'h3',
        'category_bar' => 'type-3',
        'image_hover_effect' => 'zoom-in',
        'widget_toggle_behavior' => 'hide-all',
        'mobile_two_col' => true,
        'description_below' => true,
        'accordion_dropdown' => true,
        'grid_display_change' => true,
        'new_badge_enabled' => false,
        'new_badge_days' => 30,
        'short_title_enabled' => true,
        'short_description_enabled' => true,
        'cart_notice_enabled' => false,
        'product_subtitle' => 'brand',
        'add_to_cart_title' => 'بخر حالا',
        'wishlist_icon_enabled' => false,
        'compare_icon_enabled' => false,
        'quickview_icon_enabled' => false,
        'hover_icons_centered' => true,
        'sale_animation_enabled' => false,
        'sale_animation_text' => 'فروش ویژه',
        'sale_badge' => 'percent',
        'sold_out_badge_enabled' => false,
        'hide_sold_out_purchase' => true,
        'cart_order_number_enabled' => false,
        'cart_related_products_enabled' => false,
        'free_shipping_bar_enabled' => true,
        'checkout_steps' => 'vertical',
        'translate_sold_out' => 'ناموجود',
        'translate_quickview' => 'نگاه سریع',
        'translate_free_shipping' => 'پست رایگان',
        'translate_checkout' => 'پرداخت',
    ];

    $payload = sasBase();
    foreach ($values as $key => $value) {
        $payload['shop_archive_' . $key] = $value;
    }

    $this->postJson($url, $payload)->assertOk();

    foreach ($values as $key => $value) {
        $stored = Setting::get('bootstrap_theme_shop_archive_' . $key);
        if (is_bool($value)) {
            expect(filter_var($stored, FILTER_VALIDATE_BOOLEAN))->toBe($value, "shop_archive_$key");
        } elseif (is_int($value)) {
            expect((int) $stored)->toBe($value, "shop_archive_$key");
        } else {
            expect($stored)->toBe($value, "shop_archive_$key");
        }
    }
});

/**
 * 🐛 رفع — `ShopArchive::newBadgeDays()` فقط کف (min 1) را clamp می‌کرد، نه
 * سقف (max 365 طبق `shopArchiveRules()`). مقدار بیرون از بازه (مثلاً از یک
 * نسخه‌ی قدیمی‌تر کد که این محدودیت را نداشت) بدون clamp سمت رندر می‌ماند.
 * تست روی کد قبل از رفع فیل می‌شد (۹۹۹ بازگردانده می‌شد، نه ۳۶۵).
 */
test('ShopArchive::newBadgeDays clamps an out-of-range stored value to 365', function () {
    Setting::set('bootstrap_theme_shop_archive_new_badge_days', '999');

    expect(\App\Support\ShopArchive::newBadgeDays())->toBe(365);
});

/**
 * (تصمیم کاربر، ۲۰۲۶-۱۰-۱۸) گزینه‌ی تکراری «پیشفرض» از دراپ‌داون «افکت هاور
 * تصویر» حذف شد (هیچ CSS‌ای برای آن یا «غیرفعال» وجود نداشت — دو گزینه،
 * یک رفتار). مقدار قدیمی ذخیره‌شده‌ی 'default' باید همچنان به «بدون افکت»
 * برسد (نه کرش/باگ)، از طریق fallback رندرر به 'disabled'.
 */
test('image_hover_effect value of "default" no longer accepted by the save rules', function () {
    sasActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $this->postJson($url, sasBase() + ['shop_archive_image_hover_effect' => 'default'])
        ->assertStatus(422);
});

test('a legacy stored image_hover_effect of "default" still renders as disabled (no visual change)', function () {
    Setting::set('bootstrap_theme_shop_archive_image_hover_effect', 'default');

    expect(\App\Support\ShopArchive::imageHoverEffect())->toBe('disabled');
});
