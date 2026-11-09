<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (نوار پائین)»: سایت واقعی نوار پائین رو بعد از #bsMobAfter رندر می‌کنه؛
 * پیش‌نمایش زنده (bscEnsureBarZone، وقتی نوار موقع لود خالی بوده) هم باید همون‌جا بسازه.
 */
test('the bottom bar renders after #bsMobAfter and the live preview builds it in the same place', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_bottom_center', json_encode([['id' => 'b1', 'type' => 'divider']]));

    $html = $this->get('/')->assertOk()->getContent();
    $mobAfter = strpos($html, '<div id="bsMobAfter"');
    $bar = strpos($html, 'data-bsc-bar="bottombar"', $mobAfter ?: 0);
    expect($mobAfter)->not->toBeFalse()->and($bar)->not->toBeFalse();

    $start = strpos($html, 'function bscEnsureBarZone(prefix, zone) {');
    $fn = substr($html, $start, strpos($html, "\n}\n", $start) - $start);
    expect($fn)->toContain("prefix === 'bottombar' && hdr) { var mobAfter = document.getElementById('bsMobAfter'), anchor = mobAfter || hdr; anchor.parentNode.insertBefore(bar, anchor.nextSibling); }")
        ->not->toContain("prefix === 'bottombar' && hdr) { hdr.parentNode.insertBefore(bar, hdr.nextSibling); }");
});
