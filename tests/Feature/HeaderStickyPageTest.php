<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «سربرگ ‹ سربرگ (چسبان)» (بوت‌استرپ کاستومایزر) — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function hsActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** کلاس‌های bsc-st-* تگ <body>. */
function hsBodyClasses(string $html): array
{
    preg_match('/<body class="([^"]*)"/', $html, $m);
    return array_values(array_filter(explode(' ', $m[1] ?? ''), fn ($c) => str_starts_with($c, 'bsc-st-')));
}

test('unsaved: the panel shows «سربرگ اصلی چسبان», exactly what the site renders', function () {
    hsActingAdmin($this);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('<option value="main-sticky" selected>سربرگ اصلی چسبان</option>');
    expect(hsBodyClasses($this->get('/')->assertOk()->getContent()))->toBe(['bsc-st-main']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'sticky_page_type' => 'main-sticky'])->assertOk();
    expect(Setting::get('bootstrap_theme_sticky_page_type'))->toBe('main-sticky')
        ->and(hsBodyClasses($this->get('/')->getContent()))->toBe(['bsc-st-main']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'sticky_page_type' => 'disabled'])->assertOk();
    expect(hsBodyClasses($this->get('/')->getContent()))->toBe([]);
});

test('«نوار بالا چسبان» targets only the real top bar, not the shared-engine bars', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_sticky_page_type', 'topbar-sticky');
    Setting::set('bootstrap_theme_footer_top_center', json_encode([['id' => 'f1', 'type' => 'divider']]));
    $html = $this->get('/')->assertOk()->getContent();
    expect(hsBodyClasses($html))->toBe(['bsc-st-top'])
        ->and($html)->toContain('body.bsc-st-top .bsc-topbar:not(.bsc-bar) { position: sticky;')
        ->not->toMatch('/body\.bsc-st-[a-z]+ \.bsc-topbar[ ,{]/')
        ->toContain('<div class="bsc-topbar bsc-bar bsc-bar-foottop"');
});
