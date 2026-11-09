<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «سربرگ ‹ سربرگ (چسبان)» (بوت‌استرپ کاستومایزر) — یافته‌های audit ۲۰۲۶-۱۰-۰۷.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function hsActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** کلاس‌های bsc-st-* تگ <body>. */
function hsBodyClasses(string $html): array
{
    preg_match('/<body class="([^"]*)"/', $html, $m);
    return array_values(array_filter(explode(' ', $m[1] ?? ''), fn ($c) => str_starts_with($c, 'bsc-st-')));
}

test('unsaved: the panel shows «سربرگ اصلی چسبان», exactly what the site renders', function () {
    hsActingAdmin($this);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('<option value="main-sticky" selected>سربرگ اصلی چسبان</option>');
    expect(hsBodyClasses($this->get('/')->assertOk()->getContent()))->toBe(['bsc-st-main']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'sticky_page_type' => 'main-sticky'])->assertOk();
    expect(Setting::get('bootstrap_theme_sticky_page_type'))->toBe('main-sticky')
        ->and(hsBodyClasses($this->get('/')->getContent()))->toBe(['bsc-st-main']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'sticky_page_type' => 'disabled'])->assertOk();
    expect(hsBodyClasses($this->get('/')->getContent()))->toBe([]);
});

test('«نوار بالا چسبان» targets only the real top bar, not the shared-engine bars', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_sticky_page_type', 'topbar-sticky');
    Setting::set('bootstrap_theme_footer_top_center', json_encode([['id' => 'f1', 'type' => 'divider']]));
    $html = $this->get('/')->assertOk()->getContent();
    expect(hsBodyClasses($html))->toBe(['bsc-st-top'])
        ->and($html)->toContain('body.bsc-st-top .bsc-topbar:not(.bsc-bar) { position: sticky;')
        ->not->toMatch('/body\.bsc-st-[a-z]+ \.bsc-topbar[ ,{]/')
        ->toContain('<div class="bsc-topbar bsc-bar bsc-bar-foottop"');
});

test('every «نوع» makes exactly its bars sticky (bottom bar included)', function (string $type, array $classes) {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_sticky_page_type', $type);
    Setting::set('bootstrap_theme_sticky_page_smart_enabled', '1');
    expect(hsBodyClasses($this->get('/')->assertOk()->getContent()))->toBe($classes);
})->with([
    ['disabled', []],
    ['main-sticky', ['bsc-st-main', 'bsc-st-smart']],
    ['topbar-sticky', ['bsc-st-top', 'bsc-st-smart']],
    ['bottombar-sticky', ['bsc-st-bot', 'bsc-st-smart']],
    ['all-headers', ['bsc-st-main', 'bsc-st-top', 'bsc-st-bot', 'bsc-st-smart']],
    ['topbar-plus-main', ['bsc-st-main', 'bsc-st-top', 'bsc-st-smart']],
    ['bottombar-plus-main', ['bsc-st-main', 'bsc-st-bot', 'bsc-st-smart']],
    ['topbar-plus-bottombar', ['bsc-st-top', 'bsc-st-bot', 'bsc-st-smart']],
]);

test('sticky bars stack: offsets script + bottom bar rule', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('body.bsc-st-bot .bsc-bar-bottombar { position: sticky; top: calc(var(--bsc-admin-bar, 0px) + var(--bsc-st-off-bot, 0px));')
        ->toContain('body.bsc-st-main .bsc-main-header { position: sticky; top: calc(var(--bsc-admin-bar, 0px) + var(--bsc-st-off-main, 0px));')
        ->toContain('window.bscStickyOffsets = function () { offsets(); stuck(); };')
        ->toContain("sb.classList.toggle('bsc-st-bot', ['bottombar-sticky', 'all-headers', 'bottombar-plus-main', 'topbar-plus-bottombar']");
});

test('«ساخت سربرگ چسبان دلخواه» turns on the «الگوی دلخواه» custom sticky header with its page', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $p = \App\Models\Page::create(['title' => 'CS', 'slug' => 'cs-page', 'status' => 'published', 'content' => '<div class="cs-mark">چسبان</div>']);
    Setting::set('bootstrap_theme_header_sticky_custom_select', 'page:' . $p->id); // سوییچ «سربرگ چسبان» خاموش
    Setting::set('bootstrap_theme_sticky_page_type', 'custom');
    Setting::set('bootstrap_theme_sticky_page_smart_enabled', '1');

    $html = $this->get('/')->assertOk()->getContent();
    expect(hsBodyClasses($html))->toBe([]) // خودِ سربرگ اصلی چسبان نمی‌شه — جاش رو سربرگ دلخواه می‌گیره
        ->and($html)->toContain('<div id="bsCustomSticky" class="bsc-cs" data-smart="1" aria-hidden="true"><div class="cs-mark">چسبان</div></div>')
        ->toContain('body.bsc-cs-on .bsc-main-header, body.bsc-cs-on .bsc-topbar:not(.bsc-bar), body.bsc-cs-on .bsc-bar-bottombar { visibility: hidden; }')
        ->toContain('var BSC_CS_PAGE = {"custom":true,"smart":true};');

    Setting::set('bootstrap_theme_sticky_page_type', 'main-sticky');
    expect($this->get('/')->getContent())->toContain('<div id="bsCustomSticky" class="bsc-cs" data-smart="0" aria-hidden="true" hidden ></div>');
});

test('«موبایل چسبان» overrides below 992px: empty follows desktop, sticky / smart-sticky header only', function (string $mobile, array $classes) {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_sticky_page_type', 'all-headers');
    Setting::set('bootstrap_theme_sticky_page_mobile_type', $mobile);
    $html = $this->get('/')->assertOk()->getContent();
    expect(array_values(array_filter(explode(' ', preg_match('/<body class="([^"]*)"/', $html, $m) ? $m[1] : ''), fn ($c) => str_starts_with($c, 'bsc-stm-'))))->toBe($classes)
        ->and($html)->toContain('@media (max-width: 991.98px) {')
        ->toContain('body.bsc-stm-on .bsc-main-header { position: sticky; top: var(--bsc-admin-bar, 0px); z-index: 1020; }')
        ->toContain("sb.classList.toggle('bsc-stm-on', stv.mobile === 'sticky' || stv.mobile === 'smart-sticky');");
})->with([
    ['', []],
    ['sticky', ['bsc-stm-on']],
    ['smart-sticky', ['bsc-stm-on', 'bsc-stm-smart']],
]);

test('the 5 «طرح» tiles style the header only in the stuck state', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $f = fn (int $n) => json_encode(['typography' => ['normal' => ['fontSize' => ['value' => $n, 'unit' => 'px']]]]);
    Setting::set('bootstrap_theme_sticky_container_style', $f(21));
    Setting::set('bootstrap_theme_sticky_mobile_inner_row_style', $f(15));
    Setting::set('bootstrap_theme_sticky_menus_style', $f(23));
    $html = $this->get('/')->assertOk()->getContent();

    expect(\App\Support\HeaderSticky::gseSelectors())->toHaveKeys(['sticky_container_style', 'sticky_inner_row_style', 'sticky_mobile_container_style', 'sticky_mobile_inner_row_style', 'sticky_menus_style'])
        ->and($html)->toContain('body.bsc-st-stuck-d .bsc-main-header{font-size:21px}')
        ->toContain('body.bsc-st-stuck-m .bsc-main-header > .d-lg-none.d-flex, body.bsc-st-stuck-m .bsc-main-header > nav.navbar > .container, body.bsc-st-stuck-m .bsc-main-header > .bsc-bar-main{font-size:15px}')
        ->toContain('body.bsc-st-stuck .bsc-main-header .navbar-nav .nav-link{font-size:23px}')
        ->toContain('"sticky_menus_style":"body.bsc-st-stuck .bsc-main-header .navbar-nav .nav-link"')
        ->toContain("b.classList.toggle('bsc-st-stuck', on);");
});
