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
    Setting::set('bootstrap_theme_mobile_nav_inner_menus', json_encode([['title' => 'x', 'link' => '/x']])); // دکمه فقط با «منوی داخلی» (۲۰۲۶-۱۰-۱۶)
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

/**
 * audit دوم ۲۰۲۶-۱۰-۱۶.
 */
function hmnSite(array $settings): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    foreach (['mobile_nav_enabled' => '1', 'mobile_nav_expand_enabled' => '1', 'mobile_nav_items_title_mode' => 'disabled'] + $settings as $k => $v) {
        \App\Models\Setting::set('bootstrap_theme_' . $k, is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v);
    }

    return test()->get('/')->assertOk()->getContent();
}

test('the expand button is only rendered when there are inner menus, and has an accessible name + state', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    $items = [['title' => 'خانه', 'type' => 'icon', 'icon' => 'fa-solid fa-house', 'link' => '/']];
    $none = hmnSite(['mobile_nav_items' => $items, 'mobile_nav_inner_menus' => []]);
    expect($none)->not->toContain('bs-mn-expand-icon"><i class="fa-solid fa-bars" style="font-size:28px">');

    $with = hmnSite(['mobile_nav_items' => $items, 'mobile_nav_inner_menus' => [['title' => 'درباره', 'link' => '/about']]]);
    expect($with)->toContain('<button type="button" class="bs-mn-link bs-mn-expand" data-bs-mn-expand aria-label="منو" aria-expanded="false" aria-controls="bsMobNavInner">')
        ->toContain('<div class="bs-mn-inner" id="bsMobNavInner" hidden>')
        ->toContain("var expOn = !!nv.expand && (nv.inner || []).length > 0;");
});

test('icon-only links get the item title as aria-label; linkless items and inner menus have no href', function () {
    $html = hmnSite([
        'mobile_nav_items' => [
            ['title' => 'خانه', 'type' => 'icon', 'icon' => 'fa-solid fa-house', 'link' => '/x'],
            ['title' => 'بی‌لینک', 'type' => 'icon', 'icon' => 'fa-solid fa-star', 'link' => null, 'newTab' => true],
        ],
        'mobile_nav_inner_menus' => [['title' => 'بدون لینک', 'link' => '']],
    ]);
    expect($html)->toMatch('~<a\s+href="/x"\s+aria-label="خانه"\s+class="bs-mn-link ~')
        ->toMatch('~<a\s+aria-label="بی‌لینک"\s+class="bs-mn-link ~')
        ->toMatch('~<a\s*>بدون لینک</a>~')
        ->not->toContain('href="#" class="bs-mn-link');
});

test('page padding and the fixed footer buttons follow the real nav height (--bs-mn-h)', function () {
    $html = hmnSite(['mobile_nav_items' => []]);
    expect($html)->toContain('body:has(.bs-mn:not([hidden])) { padding-bottom: var(--bs-mn-h, 64px); }')
        ->toContain('body:has(.bs-mn:not([hidden])) :is(.bs-fx, .bsc-cc-fab) { bottom: calc(var(--bs-mn-h, 64px) + 1rem); }')
        ->toContain("document.documentElement.style.setProperty('--bs-mn-h', nav.offsetHeight + 'px');")
        ->not->toContain('padding-bottom: 64px; }');
});

test('a mobile nav item image is uploaded as a real, scaled-down file (no ~30KB data-URI limit), admin-only', function () {
    $this->post('/admin/themes/bootstrap-classic/customizer/mobile-nav-image', ['file' => \Illuminate\Http\UploadedFile::fake()->image('a.png', 10, 10)])->assertRedirect();

    $admin = \App\Models\User::factory()->create();
    $admin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $this->actingAs($admin);
    $res = $this->post('/admin/themes/bootstrap-classic/customizer/mobile-nav-image', ['file' => \Illuminate\Http\UploadedFile::fake()->image('a.png', 1200, 600)], ['Accept' => 'application/json'])->assertOk();
    $url = $res->json('url');
    expect($url)->toStartWith('/uploads/branding/mobile_nav_')->toEndWith('.png');
    $path = real_public_path($url);
    [$w, $h] = getimagesize($path);
    expect($w)->toBe(\App\Support\HeaderMobileNav::IMAGE_MAX_SIDE)->and($h)->toBe(\App\Support\HeaderMobileNav::IMAGE_MAX_SIDE / 2);
    @unlink($path);
});
