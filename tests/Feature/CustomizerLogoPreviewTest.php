<?php

use App\Models\Setting;

/**
 * پیش‌نمایش زنده‌ی «سربرگ ‹ لوگو» (override): خالی‌شدن override نباید
 * location.reload() کنه (حلقه‌ی reload بی‌پایان با بلوک iframe load) —
 * fallback واقعی از BSC_LOGO_FALLBACK_URL سمت کلاینت ساخته می‌شه.
 */
test('the live preview gets the global logo fallback and never reloads on an empty override', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('header_logo', 'global.png');
    Setting::set('bootstrap_theme_header_logo_override', '/override.png');
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('var BSC_LOGO_URL = "\/override.png";')
        ->toContain('var BSC_LOGO_FALLBACK_URL = ' . json_encode(asset('uploads/branding/global.png')) . ';');

    // listener → bscHeaderLogoPreview() (frontend/partials/_header_logo_preview.blade.php)
    $start = strpos($html, "msg.field === 'header_logo_override'");
    expect(substr($html, $start, strpos($html, '} else if (msg.field', $start) - $start))->toContain('bscHeaderLogoPreview(msg.value);');
    $fn = strpos($html, 'function bscHeaderLogoPreview(value) {');
    $handler = substr($html, $fn, strpos($html, 'function bscHeaderLogoAltPreview', $fn) - $fn);
    expect($fn)->not->toBeFalse()->and($handler)->not->toContain('location.reload();')->toContain('BSC_LOGO_FALLBACK_URL');
});

test('without a global logo the fallback is null (site name text)', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    expect($this->get('/')->assertOk()->getContent())->toContain('var BSC_LOGO_FALLBACK_URL = null;');
});
