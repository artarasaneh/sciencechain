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
