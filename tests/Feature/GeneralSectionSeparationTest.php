<?php

/**
 * جداسازی کامل «عمومی» (RULES.md ۴.۱۰) — ۲۰۲۶-۱۰-۱۵: ساختار فایل‌ها پایدار بماند (اثبات «بدون تغییر» با
 * ضبط before/after انجام شد؛ این تست فقط جلوی برگشتن کد به فایل‌های مونولیت را می‌گیرد).
 */

test('every «عمومی» subsection has its own JS module and the old gse-targets files are gone', function () {
    $main = file_get_contents(resource_path('js/bootstrap-customizer.js'));
    foreach (['general-colors', 'general-layout', 'page-loading', 'page-404', 'share-icons', 'white-label', 'magic-mouse', 'cookie-notice', 'custom-codes', 'seo-labels', 'general-speed'] as $slug) {
        expect(resource_path("js/bootstrap-customizer/sections/{$slug}.js"))->toBeFile()
            ->and($main)->toContain("./bootstrap-customizer/sections/{$slug}.js");
    }
    foreach (['general-colors', 'page-loading', 'share-icons'] as $old) {
        expect(resource_path("js/bootstrap-customizer/gse-targets-{$old}.js"))->not->toBeFile();
    }
    expect($main)->not->toContain('function sendSharePreview')->not->toContain('function wireColorField');
});

test('every «عمومی» panel partial carries the full file map; custom codes has its own partial', function () {
    foreach (['general-layout', 'general-colors', 'page-loading', 'page-404', 'share-icons', 'white-label', 'magic-mouse', 'custom-codes', 'seo-labels', 'general-speed'] as $slug) {
        expect(file_get_contents(resource_path("views/admin/themes/bootstrap-customizer/{$slug}.blade.php")))->toContain('نقشه‌ی کامل فایل‌های این بخش');
    }
    expect(file_get_contents(resource_path('views/admin/themes/bootstrap-customizer.blade.php')))
        ->not->toContain('data-page="general-custom-codes"')
        ->toContain("@include('admin.themes.bootstrap-customizer.custom-codes')");
});

test('site live-preview branches of «عمومی» are one-line calls into their own partials', function () {
    $layout = file_get_contents(resource_path('themes/bootstrap-classic/views/layouts/app.blade.php'));
    foreach (['_general_colors_preview' => 'bscGeneralColorsPreview', '_general_layout_preview' => 'bscGeneralLayoutPreview', '_page_loading_preview' => 'bscPageLoadingPreview', '_page_404_preview' => 'bscPage404Preview', '_share_icons_preview' => 'bscShareIconsPreview', '_custom_codes_preview' => 'bscCustomCodesPreview'] as $partial => $fn) {
        expect($layout)->toContain("@include('frontend.partials.{$partial}')")->toContain("{$fn}(msg.field, msg.value);")
            ->and(file_get_contents(resource_path("themes/bootstrap-classic/views/frontend/partials/{$partial}.blade.php")))->toContain("function {$fn}(field, value)");
    }
    expect($layout)->not->toContain("Setting::get('bootstrap_theme_custom_codes")->not->toContain("Setting::get('bootstrap_theme_page_loading")
        ->not->toContain("Setting::get('bootstrap_theme_layout_mode'");
});
