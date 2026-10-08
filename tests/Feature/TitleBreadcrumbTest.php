<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ عنوان و راهنمای مسیر» — یافته‌های audit ۲۰۲۶-۱۰-۰۸.
 */
test('the title bar and particles live preview are resent on every iframe load', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer.js'));
    $load = substr($js, strpos($js, "iframe.addEventListener('load'"), 4500);
    expect($load)->toContain('resendHeaderTitleBreadcrumbPreview(draft, sendPreview);')
        ->and(file_get_contents(resource_path('js/bootstrap-customizer/sections/header-title-breadcrumb.js')))
        ->toContain("export function resendHeaderTitleBreadcrumbPreview(draft, sendPreview) {\n    sendPreview('title_bar', titleBarPayload(draft));\n    sendPreview('title_particles', titleParticlesPayload(draft));");
});

test('picking the home or separator icon refreshes the title bar preview right away', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer/sections/header-title-breadcrumb.js'));
    foreach (['home_icon', 'separator_icon'] as $k) {
        expect($js)->toMatch("#draft\\.title_breadcrumb_{$k} = cls;\\n(\\s+//[^\\n]*\\n)*\\s+sendPreview\\('title_bar', titleBarPayload\\(draft\\)\\);#");
    }
});
