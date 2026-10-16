<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «تایپوگرافی» (بوت‌استرپ کاستومایزر) — باگ‌های audit ۲۰۲۶-۱۰-۱۶.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function typoActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('selector lists split only on top-level commas', function () {
    expect(bs_split_selector_list('input, textarea, select'))->toBe(['input', 'textarea', 'select'])
        ->and(bs_split_selector_list(':is(h1, .h1:not(h1, h2)), p'))->toBe([':is(h1, .h1:not(h1, h2))', 'p']);
    // هاور روی هر تکه‌ی سطح بالا، نه وسط پرانتز
    $css = bs_global_style_css(['typography' => ['hover' => ['color' => '#123456']]], ':is(a, b), c');
    expect($css)->toContain(':is(a, b):hover, c:hover{');
});

test('H1..H6 / headings beat Bootstrap .hN utility classes (page title is <h1 class="h3">)', function () {
    typoActingAdmin($this);
    Setting::set('bootstrap_theme_h1_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 41, 'unit' => 'px']]]]));
    Setting::set('bootstrap_theme_headings_style', json_encode(['typography' => ['normal' => ['color' => '#0a0b0c']]]));
    $page = \App\Models\Page::create(['title' => 'برگه', 'slug' => 'typo-h1', 'content' => '<p>x</p>', 'status' => 'published']);
    $html = $this->get('/typo-h1')->assertOk()->getContent();
    expect($html)->toContain('<h1 class="h3 mb-4 bs-tb-inline">برگه</h1>')
        ->toContain(':is(h1, .h1:not(h1, h2, h3, h4, h5, h6)){font-size:41px}')
        ->toContain(':is(h1, h2, h3, h4, h5, h6, :is(.h1, .h2, .h3, .h4, .h5, .h6):not(h1, h2, h3, h4, h5, h6)){color:#0a0b0c}')
        // آینه‌ی پیش‌نمایش زنده همان سلکتورها را دارد
        ->toContain('"h1_style":":is(h1, .h1:not(h1, h2, h3, h4, h5, h6))"');
});

test('clearing the custom-font fields really clears them (ConvertEmptyStringsToNull)', function () {
    typoActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
    $fields = ['typo_custom_font_name' => 'MyFont', 'typo_custom_font_woff2' => '/f.woff2', 'typo_wp_editor_font_family' => 'Vazirmatn'];
    $this->postJson($url, $base + $fields)->assertOk();
    $this->postJson($url, $base + array_fill_keys(array_keys($fields), ''))->assertOk();
    foreach (array_keys($fields) as $key) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe('');
    }
});

test('no font is loaded from a CDN (absolute rule)', function () {
    typoActingAdmin($this);
    foreach (['/admin/dashboard', '/admin/themes/bootstrap-classic/customizer'] as $u) {
        expect($this->get($u)->assertOk()->getContent())->not->toContain('fonts.googleapis.com')->not->toContain('fonts.bunny.net');
    }
    foreach (['admin/layouts/app', 'layouts/app', 'layouts/guest', 'welcome'] as $v) {
        expect(file_get_contents(resource_path('views/' . $v . '.blade.php')))->not->toMatch('/<link[^>]+fonts\.(googleapis|bunny)/');
    }
});
