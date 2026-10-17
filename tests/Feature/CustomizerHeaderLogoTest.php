<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «سربرگ ‹ لوگو» (بوت‌استرپ کاستومایزر) — دو باگ واقعیِ audit ۲۰۲۶-۱۰-۰۶.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function hlActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('clearing the logo override and the alt logo really clears them (falls back to the global logo)', function () {
    hlActingAdmin($this);
    Setting::set('header_logo', 'global.png');
    $url = '/admin/themes/bootstrap-classic/customizer';
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];

    $this->postJson($url, $base + ['header_logo_override' => '/ovr.png', 'header_logo_alt_image' => '/alt.png'])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('/ovr.png')
        ->and(Setting::get('bootstrap_theme_header_logo_alt_image'))->toBe('/alt.png');

    // رشته‌ی خالی (✕ / خالی‌کردن کادر) — ConvertEmptyStringsToNull به null تبدیلش می‌کنه
    $this->postJson($url, $base + ['header_logo_override' => '', 'header_logo_alt_image' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('')
        ->and(Setting::get('bootstrap_theme_header_logo_alt_image'))->toBe('');

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<img src="' . asset('uploads/branding/global.png') . '"')->not->toContain('/ovr.png');
});

test('a publish without the logo keys leaves them untouched', function () {
    hlActingAdmin($this);
    Setting::set('bootstrap_theme_header_logo_override', '/keep.png');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false])->assertOk();
    expect(Setting::get('bootstrap_theme_header_logo_override'))->toBe('/keep.png');
});

test('the brand has no !important font utilities', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<a class="navbar-brand bsc-brand"')->not->toMatch('/class="navbar-brand[^"]*\bfs-4\b/')
        ->toContain('.bsc-brand { font-weight: 700;');
});

test('a large logo upload is stored as a real file and scaled down (no ~30KB data-URI limit)', function () {
    hlActingAdmin($this);
    $big = \Illuminate\Http\UploadedFile::fake()->image('logo.png', 3000, 1500);
    $res = $this->post('/admin/themes/bootstrap-classic/customizer/logo', ['file' => $big], ['Accept' => 'application/json'])->assertOk();

    $url = $res->json('url');
    expect($url)->toStartWith('/' . \App\Support\HeaderLogo::UPLOAD_DIR . '/header_logo_')->toEndWith('.png');
    $path = real_public_path($url);
    expect(is_file($path))->toBeTrue();
    [$w, $h] = getimagesize($path);
    expect($w)->toBe(\App\Support\HeaderLogo::MAX_SIDE)->and($h)->toBe(\App\Support\HeaderLogo::MAX_SIDE / 2);
    @unlink($path);
});

test('the logo upload rejects non-images and SVGs with scripts', function () {
    hlActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer/logo';
    $this->post($url, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);
    $svg = \Illuminate\Http\UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="1" height="1"/></svg>');
    $this->post($url, ['file' => $svg], ['Accept' => 'application/json'])->assertStatus(422);
    $ok = \Illuminate\Http\UploadedFile::fake()->createWithContent('ok.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>');
    $stored = $this->post($url, ['file' => $ok], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($stored)->toEndWith('.svg');
    @unlink(real_public_path($stored));
});

test('the «طرح» tiles style the logo images of every bar', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_logo_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 11, 'unit' => 'px']]]]));
    Setting::set('bootstrap_theme_logo_alt_text_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 31, 'unit' => 'px']]]]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('.navbar-brand img, .bsc-topbar-el-logo img{font-size:11px}')
        ->toContain('.bsc-topbar-el-logo-alt img{font-size:31px}');
});

test('an empty «لوگوی جایگزین» renders nothing (no site name, no slogan); an uploaded one renders the image', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_topbar_right', json_encode([['type' => 'logo-alt', 'slogan' => 'شعار-جایگزین']]));
    Setting::set('bootstrap_theme_header_main_right', json_encode([['type' => 'logo-alt']]));

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toContain('class="bsc-topbar-el bsc-topbar-el-logo-alt"')->not->toContain('شعار-جایگزین')
        ->not->toContain('لوگوی جایگزین را درج کنید');

    // مدیر سایت به‌جای جای خالی راهنما می‌بینه (هر دو نوار)، بازم بدون نام سایت/شعار
    hlActingAdmin($this);
    $html = $this->get('/')->assertOk()->getContent();
    expect(substr_count($html, '<div class="bsc-topbar-el bsc-topbar-el-logo-alt" style=""><span class="bsc-topbar-el-logo-alt-text">لوگوی جایگزین را درج کنید</span></div>'))->toBe(2)
        ->and($html)->not->toContain('شعار-جایگزین')
        ->and($html)->toContain('var BSC_LOGO_ALT_HINT = ' . json_encode(\App\Support\HeaderLogo::ALT_HINT));
    auth()->logout();

    Setting::set('bootstrap_theme_header_logo_alt_image', '/uploads/branding/alt.png');
    app(\App\Support\SettingsMemo::class)->flush();
    $html = $this->get('/')->assertOk()->getContent();
    expect(substr_count($html, '<div class="bsc-topbar-el bsc-topbar-el-logo-alt" style=""><img src="/uploads/branding/alt.png"'))->toBe(2)
        ->and($html)->toContain('شعار-جایگزین');
});

/**
 * 🐛 رفع شد (گزارش‌شده در audit «هویت سایت» ۲۰۲۶-۱۰-۱۷، به دستور صریح کاربر همون جلسه رفع شد):
 * دکمه‌ی فقط‌آیکون «✕» حذف لوگو فقط `title` داشت، بدون `aria-label`.
 */
test('the logo remove button has an aria-label (not just title)', function () {
    hlActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('id="pbcHeaderLogoRemove" title="حذف" aria-label="حذف"');
});
