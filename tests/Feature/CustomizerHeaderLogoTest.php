<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «سربرگ ‹ لوگو» (بوت‌استرپ کاستومایزر) — دو باگ واقعیِ audit ۲۰۲۶-۱۰-۰۶.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function hlActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('clearing the logo override and the alt logo really clears them (falls back to the global logo)', function () {
    hlActingAdmin($this);
    Setting::set('header_logo', 'global.png');
    $url = '/admin/themes/bootstrap-classic/customizer';
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];

    $this->postJson($url, $base + ['header_logo_override' => '/ovr.png', 'header_logo_alt_image' => '/alt.png'])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('/ovr.png')
        ->and(Setting::get('bootstrap_theme_header_logo_alt_image'))->toBe('/alt.png');

    // رشته‌ی خالی (✕ / خالی‌کردن کادر) — ConvertEmptyStringsToNull به null تبدیلش می‌کنه
    $this->postJson($url, $base + ['header_logo_override' => '', 'header_logo_alt_image' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('')
        ->and(Setting::get('bootstrap_theme_header_logo_alt_image'))->toBe('');

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<img src="' . asset('uploads/branding/global.png') . '"')->not->toContain('/ovr.png');
});

test('a publish without the logo keys leaves them untouched', function () {
    hlActingAdmin($this);
    Setting::set('bootstrap_theme_header_logo_override', '/keep.png');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('/keep.png');
});

test('the brand has no !important font utilities so the GSE «لوگوی جایگزین» font size wins', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_logo_alt_text_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 31, 'unit' => 'px']]]]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<a class="navbar-brand bsc-brand"')->not->toMatch('/class="navbar-brand[^"]*\bfs-4\b/');
    // پیش‌فرض (همون مقادیر fw-bold/fs-4) قبل از CSS کاشی GSE چاپ می‌شه
    $default = strpos($html, '.bsc-brand { font-weight: 700;');
    $gse = strpos($html, '.navbar-brand{font-size:31px}');
    expect($default)->not->toBeFalse()->and($gse)->not->toBeFalse()->and($default)->toBeLessThan($gse);
});
