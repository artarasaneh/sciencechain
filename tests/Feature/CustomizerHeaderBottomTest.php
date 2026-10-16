<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (نوار پائین)» (بوت‌استرپ کاستومایزر) — audit ۲۰۲۶-۱۰-۱۶.
 */

test('the bottom bar renders inside the default header after #bsMobAfter and yields to a filled mobile header below lg', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_bottom_center', json_encode([['type' => 'divider']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toMatch('#<div id="bsMobAfter" class="d-lg-none">[^<]*</div>\s*<div class="bsc-topbar bsc-bar bsc-bar-bottombar"#')
        // تصمیم کاربر: زیر lg، سربرگ موبایلِ دارای المان جای نوار پائین رو هم می‌گیره (سایت + پیش‌نمایش)
        ->toContain('#bsHdrDefault:has(.bsc-bar-mobilehdr .bsc-topbar-zone > *) > .bsc-bar-bottombar { display: none !important; }');
});

test('an empty bottom bar is not rendered at all', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    expect($this->get('/')->assertOk()->getContent())->not->toContain('<div class="bsc-topbar bsc-bar bsc-bar-bottombar"');
});
