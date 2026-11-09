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
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_title_breadcrumb_type', 'title-breadcrumb');
    Setting::set('bootstrap_theme_title_breadcrumb_location', 'breadcrumb-plus-title-above');
    $html = $this->get('/blog')->assertOk()->getContent();
    expect($html)->toMatch('#<body class="[^"]* bs-tb-on[^"]* bs-tb-keep-title#')
        // ۲۰۲۶-۱۱-۰۹ سئو: نوار عنوان را نشان نمی‌دهد ⇒ h1 مال عنوانِ خودِ صفحه است، عنوان نوار div (یک h1 در صفحه)
        ->toContain('<div class="bs-tb-row"  hidden ><div class="bs-tb-title">')
        ->toContain('<h1 class="h4 mb-4 bs-tb-inline" id="bsBlogTitle"')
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

/**
 * audit دوم ۲۰۲۶-۱۰-۱۶.
 */
test('header overlay pulls the title bar under the real header height instead of stacking absolute bars (sticky keeps working)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    \App\Models\Setting::set('bootstrap_theme_title_breadcrumb_type', 'title-breadcrumb');
    \App\Models\Setting::set('bootstrap_theme_title_breadcrumb_header_position', 'overlay-all');
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('bs-hp-overlay-all')
        ->toContain('body.bs-hp-overlay-all #bsTitleBar { margin-top: calc(-1 * var(--bs-hp-h, 0px)); padding-top: calc(2.5rem + var(--bs-hp-h, 0px)); }')
        ->toContain('body.bs-hp-overlay-all:not(.bsc-st-stuck) :is(.bsc-main-header, .bsc-main-header .navbar, .bsc-topbar:not(.bsc-bar), .bsc-bar-bottombar) { background: transparent !important; }')
        ->toContain("document.documentElement.style.setProperty('--bs-hp-h', h + 'px');")
        ->not->toContain('position: absolute !important; left: 0; right: 0; z-index: 1030; background: transparent !important;')
        ->not->toContain('padding-top: 7rem');
});

function tbPage(array $settings): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    foreach ($settings as $k => $v) {
        Setting::set('bootstrap_theme_' . $k, $v);
    }
    $page = \App\Models\Page::firstOrCreate(['slug' => 'tb-test-page'], ['title' => 'برگه‌ی آزمون', 'status' => 'published', 'content' => '<p>متن</p>']);

    return test()->get('/tb-test-page')->assertOk()->getContent();
}

test('«سربرگ بعد از عنوان» renders the title bar above the header (right after the header banner)', function () {
    $html = tbPage(['title_breadcrumb_type' => 'title-breadcrumb', 'title_breadcrumb_header_position' => 'after-title']);
    $bar = strpos($html, '<div id="bsTitleBar"');
    expect($bar)->not->toBeFalse()
        ->and($bar)->toBeGreaterThan(strpos($html, '<div id="bsHdrBanner"'))
        ->and($bar)->toBeLessThan(strpos($html, '<header class="bsc-main-header'))
        ->and($html)->toContain('<span id="bsTitleBarHome" hidden></span>');

    // پیش‌فرض/«قبل از عنوان»: سر جای خودش، بعد از سربرگ
    $def = tbPage(['title_breadcrumb_type' => 'title-breadcrumb', 'title_breadcrumb_header_position' => 'before-title']);
    expect(strpos($def, '<div id="bsTitleBar"'))->toBeGreaterThan(strpos($def, '<header class="bsc-main-header'));
});

test('custom title types replace the bar with their content; empty/draft content behaves like «پیش‌فرض»', function () {
    $sc = tbPage(['title_breadcrumb_type' => 'custom-shortcode', 'title_breadcrumb_custom_shortcode' => '<div class="tb-sc-mark">x</div>']);
    expect($sc)->toContain('<div class="bs-tb-custom-body"><div class="tb-sc-mark">x</div></div>')
        ->toMatch('~<div id="bsTitleBar" class="bs-tb bs-tb-l-stack is-custom"[^>]*>~')
        ->toMatch('~<body[^>]*class="[^"]*bs-tb-on bs-tb-custom~');

    $img = tbPage(['title_breadcrumb_type' => 'custom-image', 'title_breadcrumb_custom_image' => '/uploads/branding/x.webp']);
    expect($img)->toContain('<div class="bs-tb-custom-body"><img src="/uploads/branding/x.webp" alt="" class="d-block w-100"></div>');

    $draft = \App\Models\Page::create(['title' => 'D', 'slug' => 'tb-draft', 'status' => 'draft', 'content' => '<p>DRAFTMARK</p>']);
    $pg = tbPage(['title_breadcrumb_type' => 'custom-page-content', 'title_breadcrumb_custom_page' => 'page:' . $draft->id]);
    expect($pg)->not->toContain('DRAFTMARK')->toMatch('~<div id="bsTitleBar" class="bs-tb bs-tb-l-stack"[^>]*hidden~');
});

test('panel: custom title fields exist, are saved, and the image upload is a real scaled file (admin-only)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $this->post('/admin/themes/bootstrap-classic/customizer/title-image', ['file' => \Illuminate\Http\UploadedFile::fake()->image('t.png', 10, 10)])->assertRedirect();
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('id="pbcTitleCustomImageField"')->toContain('id="pbcTitleCustomShortcode"')->toContain('id="pbcTitleCustomPage"');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false,
        'title_breadcrumb_custom_shortcode' => 'SC', 'title_breadcrumb_custom_page' => 'page:5', 'title_breadcrumb_custom_image' => '/a.png'])->assertOk();
    expect(Setting::get('bootstrap_theme_title_breadcrumb_custom_shortcode'))->toBe('SC')
        ->and(Setting::get('bootstrap_theme_title_breadcrumb_custom_page'))->toBe('page:5')
        ->and(Setting::get('bootstrap_theme_title_breadcrumb_custom_image'))->toBe('/a.png');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'title_breadcrumb_custom_page' => 'javascript:x'])->assertStatus(422);

    $url = $this->post('/admin/themes/bootstrap-classic/customizer/title-image', ['file' => \Illuminate\Http\UploadedFile::fake()->image('t.png', 3000, 1000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($url)->toStartWith('/uploads/branding/title_bar_');
    [$w] = getimagesize(real_public_path($url));
    expect($w)->toBe(\App\Support\TitleBreadcrumb::IMAGE_MAX_SIDE);
    @unlink(real_public_path($url));
});

test('particle number fields reject out-of-range/invalid values and keep the valid clamp on the real site', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
    foreach ([
        'title_breadcrumb_particles_size_min' => ['0', '51', '1.5', 'abc'],
        'title_breadcrumb_particles_size_max' => ['0', '51', '1.5', 'abc'],
        'title_breadcrumb_particles_density' => ['19', '201', '1.5', 'abc'],
        'title_breadcrumb_particles_speed' => ['0.4', '5.1', 'abc'],
        'title_breadcrumb_particles_opacity' => ['0.09', '1.1', 'abc'],
    ] as $field => $badValues) {
        foreach ($badValues as $bad) {
            $this->postJson('/admin/themes/bootstrap-classic/customizer', $base + [$field => $bad])
                ->assertStatus(422)->assertJsonValidationErrors([$field]);
        }
    }

    $this->postJson('/admin/themes/bootstrap-classic/customizer', $base + [
        'title_breadcrumb_particles_enabled' => true, 'title_breadcrumb_type' => 'title-breadcrumb',
        'title_breadcrumb_particles_size_min' => 3, 'title_breadcrumb_particles_size_max' => 7,
        'title_breadcrumb_particles_density' => 100, 'title_breadcrumb_particles_speed' => 2, 'title_breadcrumb_particles_opacity' => 0.5,
    ])->assertOk();
    $html = tbPage(['title_breadcrumb_type' => 'title-breadcrumb', 'title_breadcrumb_particles_enabled' => true]);
    expect($html)->toContain('"sizeMin":3')->toContain('"sizeMax":7')
        ->toContain('"density":100')->toContain('"speed":2')->toContain('"opacity":0.5');
});

test('the title bar divider takes its own space at the bottom of the bar instead of covering the title/breadcrumb', function () {
    $html = tbPage(['title_breadcrumb_type' => 'title-breadcrumb', 'title_breadcrumb_divider' => 'sharp-bump', 'title_breadcrumb_divider_height' => '100']);
    expect($html)->toContain('<div id="bsTitleDivider" class="bs-fdiv"')
        ->toContain('.bs-tb .bs-fdiv { position: relative; z-index: 1; margin: 2.5rem 0 -1px; }')
        ->toContain('.bs-tb:has(> .bs-tb-divider .bs-fdiv) { padding-bottom: 0; }')
        ->toContain('.bs-tb.is-custom .bs-fdiv { position: absolute;')
        ->not->toContain('.bs-tb .bs-fdiv { position: absolute;');
});
