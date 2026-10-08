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

test('location «breadcrumb + post title above» shows only the breadcrumb in the bar and keeps the page title', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_title_breadcrumb_type', 'title-breadcrumb');
    Setting::set('bootstrap_theme_title_breadcrumb_location', 'breadcrumb-plus-title-above');
    $html = $this->get('/blog')->assertOk()->getContent();
    expect($html)->toMatch('#<body class="[^"]* bs-tb-on[^"]* bs-tb-keep-title#')
        ->toContain('<div class="bs-tb-row"  hidden ><h1 class="bs-tb-title">')
        ->toContain('body.bs-tb-on:not(.bs-tb-keep-title) .bs-tb-inline, body.bs-tb-on.bs-tb-keep-title nav.bs-tb-inline, body.bs-tb-off .bs-tb-inline { display: none !important; }')
        ->toContain("'breadcrumb-plus-title-above': [0, 1, 'stack']");

    Setting::set('bootstrap_theme_title_breadcrumb_location', 'breadcrumb-title-above-content');
    expect($this->get('/blog')->getContent())->not->toContain('bs-tb-keep-title"');
});

test('text-grid dropdown options never wrap: single-line ellipsis span + full text in title (RULES.md 2.2)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    preg_match_all('#<button type="button" class="pbc-sidebar-opt[^>]*>#', $panel, $all);
    preg_match_all('#<button type="button" class="pbc-sidebar-opt[^>]*data-label="([^"]*)" title="\1"><span class="pbc-sidebar-opt-text">\1</span></button>#', $panel, $ok);
    expect(count($all[0]))->toBeGreaterThan(100)->toBe(count($ok[0]))
        ->and($panel)->toContain('.pbc-sidebar-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }')
        ->toContain('.pbc-sidebar-opt-text { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }')
        ->toContain('<span id="pbcTitleHeaderPosBtnLabel" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0">');
});
