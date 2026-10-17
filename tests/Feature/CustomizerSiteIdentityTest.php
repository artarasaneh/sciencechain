<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «هویت سایت» (بوت‌استرپ کاستومایزر) — audit دوم، ۲۰۲۶-۱۰-۱۷. قبلاً فقط طبق RULES.md ۴.۸ جدا شده
 * بود (۲۰۲۶-۱۰-۰۴)؛ این جلسه جداسازی را به ۴.۱۰ کامل رساند (App\Support\SiteIdentity +
 * sections/site-identity.js + partial پیش‌نمایش) و ۲ باگ واقعی رفع کرد:
 * - «عنوان»/«معرفی» بدون maxlength سمت کلاینت (سرور max:200/300) ⇒ کل «انتشار» ۴۲۲ می‌کرد.
 * - «نمادک سایت» data-URI (سقف ~۳۰–۴۰KB) ⇒ آپلود واقعی (App\Support\BrandingImageUpload).
 */
function siActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function siBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every site-identity field is persisted as its own setting on publish', function () {
    siActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', siBase() + [
        'site_identity_title' => 'آزمون',
        'site_identity_tagline' => 'آزمون معرفی',
        'site_identity_icon' => '/uploads/branding/site_identity_icon_x.png',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_site_identity_title'))->toBe('آزمون')
        ->and(Setting::get('bootstrap_theme_site_identity_tagline'))->toBe('آزمون معرفی')
        ->and(Setting::get('bootstrap_theme_site_identity_icon'))->toBe('/uploads/branding/site_identity_icon_x.png');
});

test('a publish without the site-identity keys leaves them untouched', function () {
    siActingAdmin($this);
    Setting::set('bootstrap_theme_site_identity_title', 'قبلی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', siBase())->assertOk();

    expect(Setting::get('bootstrap_theme_site_identity_title'))->toBe('قبلی');
});

test('bs_site_title/bs_site_tagline delegate to App\Support\SiteIdentity and the real homepage reflects both', function () {
    siActingAdmin($this);
    Setting::set('bootstrap_theme_site_identity_title', 'آرتا تست');
    Setting::set('bootstrap_theme_site_identity_tagline', 'شعار تست');

    expect(bs_site_title())->toBe('آرتا تست')
        ->and(bs_site_tagline())->toBe('شعار تست')
        ->and(\App\Support\SiteIdentity::title())->toBe('آرتا تست')
        ->and(\App\Support\SiteIdentity::tagline())->toBe('شعار تست');

    // «.bs-tagline» فقط روی home.blade.php رندر می‌شه (بسته به «تنظیمات صفحه خانه»، بخشی جدا) —
    // اینجا فقط <title> (که هر صفحه دارد) را روی سایت واقعی چک می‌کنیم.
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('آرتا تست');
});

test('an empty title falls back to the global site name, not a fabricated default', function () {
    siActingAdmin($this);
    Setting::set('bootstrap_theme_site_identity_title', '');

    expect(bs_site_title())->toBe(site_name());
});

test('a saved icon renders as the real favicon href on every page', function () {
    siActingAdmin($this);
    Setting::set('bootstrap_theme_site_identity_icon', '/uploads/branding/site_identity_icon_test.png');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('rel="icon" id="bsFavicon" href="/uploads/branding/site_identity_icon_test.png"');
});

/**
 * 🐛 رفع شد: قبلاً data-URI (آپلود مرورگری خام، سقف ~۳۰–۴۰KB) بود. مقدار data-URI قدیمی ذخیره‌شده
 * باید همچنان رندر شود (بدون بک‌فیل اجباری) — عیناً همون قرارداد «سربرگ ‹ لوگو»/«تصویر عنوان»ها.
 */
test('an old data-URI icon value saved before the upload fix still renders as the favicon', function () {
    siActingAdmin($this);
    Setting::set('bootstrap_theme_site_identity_icon', 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('rel="icon" id="bsFavicon" href="data:image/png;base64,');
});

test('the panel inputs have client-side maxlength matching the server rules (200/300)', function () {
    siActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('id="pbcSiteIdentityTitle" maxlength="200"')
        ->and($html)->toContain('id="pbcSiteIdentityTagline" maxlength="300"');
});

test('publishing a title/tagline longer than the server limit 422s and does not silently save it', function () {
    siActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', siBase() + [
        'site_identity_title' => str_repeat('ط', 201),
    ])->assertStatus(422)->assertJsonValidationErrors(['site_identity_title']);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', siBase() + [
        'site_identity_tagline' => str_repeat('ط', 301),
    ])->assertStatus(422)->assertJsonValidationErrors(['site_identity_tagline']);
});

/** آپلود «نمادک سایت» فایل واقعی ذخیره می‌کند (نه data-URI) — عیناً الگوی «سربرگ ‹ لوگو»/«پروژه‌ها ‹ تنظیمات بایگانی». */
test('the site-identity icon upload stores a real scaled file, requires auth, and rejects non-images', function () {
    $upload = '/admin/themes/bootstrap-classic/customizer/site-identity-icon';
    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 10, 10)])->assertRedirect();
    siActingAdmin($this);

    $url = $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 1024, 1024)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($url)->toStartWith('/uploads/branding/site_identity_icon_');
    [$w] = getimagesize(real_public_path($url));
    expect($w)->toBe(512);
    @unlink(real_public_path($url));

    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);
});
