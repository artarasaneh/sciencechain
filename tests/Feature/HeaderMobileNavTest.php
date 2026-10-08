<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ ثابت (ناوبری موبایل)» — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */
test('the mobile nav live preview is resent on every iframe load', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer.js'));
    $load = substr($js, strpos($js, "iframe.addEventListener('load'"), 4000);
    expect($load)->toContain('resendHeaderMobileNavPreview(draft, sendPreview);')
        ->and(file_get_contents(resource_path('js/bootstrap-customizer/sections/header-mobile-nav.js')))
        ->toContain("export function resendHeaderMobileNavPreview(draft, sendPreview) {\n    sendPreview('mobile_nav', mobileNavPreviewPayload(draft));");
});
