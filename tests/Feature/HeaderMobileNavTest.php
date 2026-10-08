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

test('panel: the expand icon has a clear button that resets the site icon to the default', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toMatch('#id="pbcMobileNavExpandIconClear" title="[^"]*" style="[^"]*;display:none"#');

    Setting::set('bootstrap_theme_mobile_nav_expand_icon', 'fa-solid fa-plus');
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->getContent();
    expect($panel)->toMatch('#id="pbcMobileNavExpandIconClear" title="[^"]*" style="[^"]*padding:0">✕#');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'mobile_nav_expand_icon' => ''])->assertOk();
    expect(\App\Support\HeaderMobileNav::expandIcon())->toBe('fa-solid fa-bars');

    Setting::set('bootstrap_theme_mobile_nav_enabled', '1');
    Setting::set('bootstrap_theme_mobile_nav_expand_enabled', '1');
    expect($this->get('/')->assertOk()->getContent())->toContain('<span class="bs-mn-icon bs-mn-expand-icon"><i class="fa-solid fa-bars" style="font-size:28px"></i></span>');
});

test('picking an expand icon refreshes the live preview right away', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer/sections/header-mobile-nav.js'));
    expect($js)->toMatch("#draft\\.mobile_nav_expand_icon = cls;\\n\\s+expandIconClear\\.style\\.display = '';\\n(\\s+//[^\\n]*\\n)*\\s+sendMobileNavPreview\\(\\);#");
});

test('picking an item icon refreshes the live preview right away', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer/sections/header-mobile-nav.js'));
    expect($js)->toContain('openIconPicker(cls => { mobileNavItems[i].icon = cls; syncMobileNavItemsDraft(); renderMobileNavItemsList(); sendMobileNavPreview(); });');
});
