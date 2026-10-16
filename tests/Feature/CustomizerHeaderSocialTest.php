<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * «سربرگ ‹ شبکه‌های اجتماعی» (بوت‌استرپ کاستومایزر) — audit ۲۰۲۶-۱۰-۱۶.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function hsocActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('a social item image is uploaded as a real, scaled-down file (no ~30KB data-URI limit)', function () {
    hsocActingAdmin($this);
    $res = $this->post('/admin/themes/bootstrap-classic/customizer/social-image', ['file' => UploadedFile::fake()->image('ig.png', 1200, 600)], ['Accept' => 'application/json'])->assertOk();

    $url = $res->json('url');
    expect($url)->toStartWith('/uploads/branding/header_social_')->toEndWith('.png');
    $path = real_public_path($url);
    [$w, $h] = getimagesize($path);
    expect($w)->toBe(\App\Support\HeaderSocial::IMAGE_MAX_SIDE)->and($h)->toBe(\App\Support\HeaderSocial::IMAGE_MAX_SIDE / 2);
    @unlink($path);

    $this->post('/admin/themes/bootstrap-classic/customizer/social-image', ['file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);
});

test('the social image upload is admin-only', function () {
    $this->post('/admin/themes/bootstrap-classic/customizer/social-image', ['file' => UploadedFile::fake()->image('ig.png', 10, 10)])->assertRedirect();
});

test('an item without a link is shown but its click does nothing (no href); every item has an aria-label (top bar + mobile menu)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_social_networks', json_encode([
        ['title' => 'با لینک', 'type' => 'icon', 'icon' => 'fa-brands fa-instagram', 'link' => 'https://instagram.com/x'],
        ['title' => 'بی‌لینک', 'type' => 'icon', 'icon' => 'fa-brands fa-telegram', 'link' => null],
    ], JSON_UNESCAPED_UNICODE));
    Setting::set('bootstrap_theme_header_topbar_left', json_encode([['type' => 'social']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<a href="https://instagram.com/x" target="_blank" rel="noopener" class="bsc-el-social-link" title="با لینک" aria-label="با لینک">')
        ->toContain('<a class="bsc-el-social-link" title="بی‌لینک" aria-label="بی‌لینک">')
        ->toMatch('/class="bs-share-icon" title="با لینک"\s+aria-label="با لینک"/')
        ->toMatch('/<a\s+class="bs-share-icon" title="بی‌لینک"/')
        ->not->toMatch('/<a href="#"[^>]*title="بی‌لینک"/');
});

test('legacy «پاپ‌آپ» social elements still render exactly like «آبشاری» (option removed from the panel)', function () {
    $mk = fn (string $t) => bs_render_topbar_element(['type' => 'social', 'socialType' => $t], null, null, 'سایت');
    expect($mk('popup'))->toBe($mk('dropdown'))->toContain('data-bs-toggle="dropdown"');
});
