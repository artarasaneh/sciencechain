<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */
test('the banner live preview renders multi-line text like the site (escaped + <br>)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_banner_content', "سطر یک\nسطر دو <x>");
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div class="bs-banner-body flex-grow-1 text-center">سطر یک<br />' . "\n" . 'سطر دو &lt;x&gt;</div>')
        ->toContain("else setBanner(bscEscapeHtml((bv2.content || '').trim()).replace(/\\r?\\n/g, '<br>\\n'), true);");
});

test('the menu overlay keeps only header bars above it; other bars rise only while their dropdown is open', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_menu_hover_bg_overlay_enabled', '1');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('body.bs-mbo .bsc-main-header, body.bs-mbo .bsc-topbar:not(.bsc-bar), body.bs-mbo .bsc-bar-bottombar, body.bs-mbo .bs-mbo-raise { position: relative; z-index: 1030; }')
        ->not->toContain('body.bs-mbo .bsc-topbar {')
        ->toContain("if (bar) bar.classList.add('bs-mbo-raise');");
});
