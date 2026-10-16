<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (اصلی)» (بوت‌استرپ کاستومایزر) — audit ۲۰۲۶-۱۰-۱۶: سربرگ دوتایی وقتی نوار اصلی و نوار موبایل هر دو المان دارن.
 */

test('with both the main and the mobile bar filled, the markup carries the hooks for exactly one header per breakpoint', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_main_left', json_encode([['type' => 'logo']]));
    Setting::set('bootstrap_theme_mobile_header_left', json_encode([['type' => 'logo']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="d-lg-none d-flex align-items-center bsc-mob-wrap"><div class="flex-grow-1 bsc-topbar bsc-bar bsc-bar-mobilehdr')
        ->toContain('class="navbar-toggler d-lg-none m-2 bsc-main-toggler"')
        // نوار اصلی ⇒ navbar پیش‌فرض همه‌جا پنهان (d-lg-block با !important قبلاً بر style="display:none" غلبه می‌کرد)
        ->toContain('.bsc-main-header:has(> .bsc-bar-main .bsc-topbar-zone > *) > nav.navbar { display: none !important; }')
        // زیر lg، نوار موبایل ⇒ نوار اصلی و دکمه‌ش پنهان
        ->toContain('.bsc-main-header:has(.bsc-bar-mobilehdr .bsc-topbar-zone > *) > :is(.bsc-bar-main, .bsc-main-toggler) { display: none !important; }');
});

test('without any bar elements the default navbar renders as before (no bar markup, no extra toggler)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toContain('<div class="d-lg-none d-flex align-items-center bsc-mob-wrap">')
        ->not->toContain('class="navbar-toggler d-lg-none m-2 bsc-main-toggler"')
        ->toContain('<nav class="navbar navbar-expand-lg bg-body py-3 " >');
});
