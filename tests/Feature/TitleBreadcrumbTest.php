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

test('panel: an empty separator icon shows the same default icon the site renders', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('id="pbcTitleSeparatorIconPick" data-icon=""><i class="fa-solid fa-angle-left"></i></button>')
        ->and(\App\Support\TitleBreadcrumb::separatorIcon())->toBe('fa-solid fa-angle-left');
});
