<?php

use App\Models\Page;
use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (الگوی دلخواه)» ‹ سربرگ چسبان دلخواه + پیش‌نمایش زنده‌ی الگوها.
 */
test('the custom sticky header renders the chosen page only when enabled', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $p = Page::create(['title' => 'CS', 'slug' => 'cs-test', 'status' => 'published', 'content' => '<div class="cs-mark">چسبان</div>']);

    $off = $this->get('/')->assertOk()->getContent();
    expect($off)->toContain('<div id="bsCustomSticky" class="bsc-cs" data-smart="0" aria-hidden="true" hidden ></div>')
        ->toContain('<div id="bsCustomStickyMark" style="height:0"></div>');

    Setting::set('bootstrap_theme_header_sticky_enabled', '1');
    Setting::set('bootstrap_theme_header_sticky_smart', '1');
    Setting::set('bootstrap_theme_header_sticky_custom_select', 'page:' . $p->id);
    expect($this->get('/')->assertOk()->getContent())
        ->toContain('<div id="bsCustomSticky" class="bsc-cs" data-smart="1" aria-hidden="true"><div class="cs-mark">چسبان</div></div>');

    Setting::set('bootstrap_theme_header_sticky_enabled', '0');
    expect(\App\Support\HeaderCustomSticky::html())->toBe('');
});

test('the layout wires the custom sticky live preview', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    $start = strpos($html, "msg.field === 'header_sticky'");
    expect($html)->toContain('function bscHeaderStickyPreview(v) {')
        ->and($start)->not->toBeFalse()
        ->and(substr($html, $start, strpos($html, '} else if', $start) - $start))->toContain('bscHeaderStickyPreview(msg.value);');
});
