<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «فروشگاه ‹ تصاویر محصول» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این بخش قبلاً فقط audit اول (۲۰۲۶-۱۰-۰۳، سطح ۴.۸: PHP سه‌متدی + Blade partial)
 * داشت؛ سمت JS هنوز داخل مونولیت بود (هیچ GSE_TARGETS ندارد، اما خودش یک sendPreview
 * مستقل داشت). تست‌های زیر هم آن audit قدیمی را با regression واقعی ثابت می‌کنند هم
 * جداسازی JS تازه را.
 */
function simgActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function simgBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with all 3 crop radios and both ratio boxes', function () {
    simgActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-images"')
        ->and($html)->toContain('id="pbcShopImagesCropSquare"')
        ->and($html)->toContain('id="pbcShopImagesCropCustom"')
        ->and($html)->toContain('id="pbcShopImagesCropNone"')
        ->and($html)->toContain('id="pbcShopImagesCropWidth"')
        ->and($html)->toContain('id="pbcShopImagesCropHeight"');
});

test('each crop mode renders the real --bs-thumb-ratio/--bs-thumb-fit CSS variables site-wide (no honest gap)', function () {
    simgActingAdmin($this);

    Setting::set('bootstrap_theme_shop_images_crop_mode', 'square');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('--bs-thumb-ratio: 1 / 1;')
        ->and($html)->toContain('--bs-thumb-fit: cover;');

    Setting::set('bootstrap_theme_shop_images_crop_mode', 'custom');
    Setting::set('bootstrap_theme_shop_images_crop_ratio_width', '16');
    Setting::set('bootstrap_theme_shop_images_crop_ratio_height', '9');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('--bs-thumb-ratio: 16 / 9;')
        ->and($html)->toContain('--bs-thumb-fit: cover;');

    Setting::set('bootstrap_theme_shop_images_crop_mode', 'none');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('--bs-thumb-ratio: auto;')
        ->and($html)->toContain('--bs-thumb-fit: contain;');

    // toggle-off واقعی (رادیو دوبار کلیک‌شده) ⇒ رشته‌ی خالی ذخیره می‌شود، نه مقدار قبلی
    Setting::set('bootstrap_theme_shop_images_crop_mode', '');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('--bs-thumb-ratio: auto;')
        ->and($html)->toContain('--bs-thumb-fit: contain;');
});

test('the ratio width/height are clamped server-side to 1-20 regardless of client input', function () {
    simgActingAdmin($this);

    Setting::set('bootstrap_theme_shop_images_crop_mode', 'custom');
    Setting::set('bootstrap_theme_shop_images_crop_ratio_width', '999');
    Setting::set('bootstrap_theme_shop_images_crop_ratio_height', '0');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('--bs-thumb-ratio: 20 / 1;');
});

test('publishing an invalid enum value is rejected (422), the empty toggle-off state is accepted', function () {
    simgActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', simgBase() + [
        'shop_images_crop_mode' => 'not-a-real-option',
    ])->assertStatus(422)->assertJsonValidationErrors('shop_images_crop_mode');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', simgBase() + [
        'shop_images_crop_mode' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_shop_images_crop_mode'))->toBe('');
});

test('a publish without the shop_images_* keys leaves them untouched', function () {
    simgActingAdmin($this);
    Setting::set('bootstrap_theme_shop_images_crop_mode', 'square');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', simgBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_images_crop_mode'))->toBe('square');
});
