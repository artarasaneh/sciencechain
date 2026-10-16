<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (نوار بالا)» (بوت‌استرپ کاستومایزر) — audit + جداسازی ۲۰۲۶-۱۰-۱۶.
 */

test('the top bar always renders its three zones (live-preview containers) and hides itself while empty', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();

    foreach (['left', 'center', 'right'] as $z) {
        expect($html)->toContain('<div class="bsc-topbar-zone bsc-topbar-' . $z . '">');
    }
    // 🐛 قبلاً نوار بالای خالی با padding خودش یک نوار خالی ۱۲px بالای همه‌ی صفحه‌ها می‌ساخت
    expect($html)->toContain('.bsc-topbar:not(.bsc-bar):not(:has(> .bsc-topbar-zone > *)) { display: none; }');
});

test('top bar elements render in their zone (App\Support\HeaderTopbar + _header_topbar partial)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_topbar_right', json_encode([['type' => 'divider', 'dividerType' => 'slash']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toMatch('#<div class="bsc-topbar-zone bsc-topbar-right">\s*<div class="bsc-topbar-el bsc-el-divider-wrap" style=""><span class="bsc-el-divider bsc-div-slash">/</span></div>#');
});

test('HeaderTopbar::zones() falls back to empty zones for invalid stored data', function () {
    Setting::set('bootstrap_theme_header_topbar_left', '{not json');
    Setting::set('bootstrap_theme_header_topbar_center', '');
    expect(\App\Support\HeaderTopbar::zones())->toBe(['left' => [], 'center' => [], 'right' => []]);
});

test('the panel page is a separate partial with its three zone containers', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $html = $this->actingAs($admin)->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($html)->toContain('<div class="pbc-page" data-page="header-topbar">')
        ->toContain('<div id="pbcTopbarLeftList"></div>')->toContain('<div id="pbcTopbarCenterList"></div>')->toContain('<div id="pbcTopbarRightList"></div>');
});
