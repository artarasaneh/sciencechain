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

test('the menu overlay keeps only header bars above it; other bars rise only while their dropdown is open', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_menu_hover_bg_overlay_enabled', '1');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('body.bs-mbo .bsc-main-header, body.bs-mbo .bsc-topbar:not(.bsc-bar), body.bs-mbo .bsc-bar-bottombar, body.bs-mbo .bs-mbo-raise { position: relative; z-index: 1030; }')
        ->not->toContain('body.bs-mbo .bsc-topbar {')
        ->toContain("if (bar) bar.classList.add('bs-mbo-raise');");
});

test('«پیشخوان اضافی سربرگ» renders a closed full-width panel with a toggle tab for the chosen page', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $off = $this->get('/')->assertOk()->getContent();
    expect($off)->toContain('<div id="bsHdrDash" class="bs-hdash" hidden >');

    $p = \App\Models\Page::create(['title' => 'D', 'slug' => 'hdash-test', 'status' => 'published', 'content' => '<p class="hd-mark">پیشخوان</p>']);
    Setting::set('bootstrap_theme_header_extra_dashboard_select', 'page:' . $p->id);
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div id="bsHdrDash" class="bs-hdash">')
        ->toContain('<div class="bs-hdash-panel" id="bsHdrDashPanel" hidden><div class="container py-3 bs-hdash-body"><p class="hd-mark">پیشخوان</p></div></div>')
        ->toContain('aria-controls="bsHdrDashPanel"')
        ->toContain("} else if (msg.field === 'header_dashboard') {");
});

test('panel: the banner pencil opens the chosen page in ArtMentor and the icon has a clear button', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toMatch('#id="pbcHeaderBannerEditBtn" data-edit-url="[^"]*/(builder|admin/pages)/__ID__[^"]*" style="text-decoration:none;opacity:.4;cursor:not-allowed" title="ویرایش بنر در آرت‌منتور" aria-disabled="true"#')
        ->toMatch('#id="pbcHeaderBannerIconClear" title="حذف آیکون" style="[^"]*;display:none"#');

    Setting::set('bootstrap_theme_header_banner_select', 'page:5');
    Setting::set('bootstrap_theme_header_banner_icon', 'fa-solid fa-bell');
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->getContent();
    expect($panel)->toContain('style="text-decoration:none" title="ویرایش بنر در آرت‌منتور" aria-disabled="false"')
        ->toMatch('#id="pbcHeaderBannerIconClear" title="حذف آیکون" style="[^"]*padding:0">✕#');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'header_banner_icon' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_header_banner_icon'))->toBe('');
});
