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
        expect($js)->toMatch("#draft\\.title_breadcrumb_{$k} = cls;\\n[^}]*?sendPreview\\('title_bar', titleBarPayload\\(draft\\)\\);\\n\\s+\\}\\);#");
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

test('panel: both breadcrumb icons have a clear button that resets the site icon to its default', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toMatch('#id="pbcTitleHomeIconClear" title="[^"]*" style="[^"]*;display:none"#')
        ->toMatch('#id="pbcTitleSeparatorIconClear" title="[^"]*" style="[^"]*;display:none"#');

    Setting::set('bootstrap_theme_title_breadcrumb_home_icon', 'fa-solid fa-star');
    Setting::set('bootstrap_theme_title_breadcrumb_separator_icon', 'fa-solid fa-slash');
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->getContent();
    expect($panel)->toMatch('#id="pbcTitleHomeIconClear" title="[^"]*" style="[^"]*padding:0">✕#')
        ->toMatch('#id="pbcTitleSeparatorIconClear" title="[^"]*" style="[^"]*padding:0">✕#');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'title_breadcrumb_home_icon' => '', 'title_breadcrumb_separator_icon' => ''])->assertOk();
    expect(\App\Support\TitleBreadcrumb::homeIcon())->toBe('fa-solid fa-house')
        ->and(\App\Support\TitleBreadcrumb::separatorIcon())->toBe('fa-solid fa-angle-left');
});
