<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (تنظیمات بیشتر)» — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */
test('the banner live preview renders multi-line text like the site (escaped + <br>)', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_banner_content', "سطر یک\nسطر دو <x>");
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div class="bs-banner-body flex-grow-1 text-center">سطر یک<br />' . "\n" . 'سطر دو &lt;x&gt;</div>')
        ->toContain("var bnText = bscEscapeHtml((bv2.content || '').trim()).replace(/\\r?\\n/g, '<br>\\n');");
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
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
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

/**
 * audit دوم ۲۰۲۶-۱۰-۱۶.
 */
test('dropdown effect keyframes never animate transform (Popper positions bar dropdowns with an inline transform)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_menu_dropdown_effect', 'fade-bottom');
    $html = $this->get('/')->assertOk()->getContent();
    preg_match_all('~@keyframes bsdd\w+ \{.*\}\s*\}~U', $html, $m);
    expect(count($m[0]))->toBeGreaterThanOrEqual(15);
    foreach ($m[0] as $kf) {
        expect($kf)->not->toContain('transform:');
    }
    expect($html)->toContain('@keyframes bsddFadeBottom { from { opacity: 0; translate: 0 12px; } to { opacity: 1; translate: none; } }');
});

test('every «افکت منوهای داخلی» option animates the hover-opened third level', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $panel = file_get_contents(resource_path('views/admin/themes/bootstrap-customizer/header-extra.blade.php'));
    preg_match('~id="pbcMenuInnerEffect">(.*?)</select>~s', $panel, $sel);
    preg_match_all('~<option value="([a-z0-9-]+)"~', $sel[1], $opts);
    $values = array_values(array_diff($opts[1], ['default']));
    expect($values)->toHaveCount(8);

    $html = $this->get('/')->assertOk()->getContent();
    foreach ($values as $v) {
        expect($html)->toContain('body.bs-mi-' . $v . ' .bsc-el-sub:is(:hover, :focus-within) > .bsc-el-level3 { animation-name: bsdd');
    }
    // سطح سوم هرگز .show نمی‌گیره ⇒ سلکتور قدیمی بی‌اثر حذف
    expect($html)->not->toContain('.dropdown-menu .dropdown-menu.show');
});

test('the banner live preview falls back to the text when the chosen page renders nothing (draft), like the site', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $draft = \App\Models\Page::create(['title' => 'B', 'slug' => 'hx-draft-banner', 'status' => 'draft', 'content' => '<p>x</p>']);
    Setting::set('bootstrap_theme_header_banner_select', 'page:' . $draft->id);
    Setting::set('bootstrap_theme_header_banner_content', 'متن بنر');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div class="bs-banner-body flex-grow-1 text-center">متن بنر</div>')
        ->toContain('setBanner(t !== \'\' ? t : bnText, true);');
});
