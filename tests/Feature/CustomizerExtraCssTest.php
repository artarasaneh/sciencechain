<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «CSS اضافی» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit، ۲۰۲۶-۱۰-۱۹.
 * این بخش audit کامل + تست end-to-end واقعی (مرورگر) اولین‌بار ۲۰۲۶-۱۰-۰۴ داشت (سطح ۴.۸: Blade
 * partial + ۳ متد خصوصی PHP، بدون جداسازی JS چون ۴.۱۰ آن‌موقع هنوز تعریف نشده بود). سمت JS
 * (CodeMirror init + debounce پیش‌نمایش) هنوز داخل مونولیت بود؛ این audit آن را به
 * sections/extra-css.js منتقل کرد. هیچ تست Pest اختصاصی تا این audit برای این بخش نبود
 * (فقط یکی از مقادیر نمونه در CustomizerPublishChangesOnlyTest.php).
 */
function cecActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function cecBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with the extra-css textarea and the real current value', function () {
    cecActingAdmin($this);
    Setting::set('bootstrap_theme_custom_css', 'body{color:red}');

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="extra-css"')
        ->and($html)->toContain('id="pbcCustomCssTextarea"')
        ->and($html)->toContain('body{color:red}');
});

test('publishing valid CSS up to 100000 chars succeeds, beyond it is rejected (422)', function () {
    cecActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase() + [
        'custom_css' => str_repeat('a', 100000),
    ])->assertOk();

    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase() + [
        'custom_css' => str_repeat('a', 100001),
    ])->assertStatus(422)->assertJsonValidationErrors('custom_css');
});

test('publishing an empty value clears the setting and the real site stops printing the style tag', function () {
    cecActingAdmin($this);
    Setting::set('bootstrap_theme_custom_css', 'body{color:red}');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase() + ['custom_css' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_custom_css'))->toBe('');

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toContain('id="bsc-custom-css"');
});

test('a publish without the custom_css key leaves it untouched', function () {
    cecActingAdmin($this);
    Setting::set('bootstrap_theme_custom_css', 'body{color:blue}');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase())->assertOk();

    expect(Setting::get('bootstrap_theme_custom_css'))->toBe('body{color:blue}');
});

test('regression: a literal </style breakout is stripped, so the rest never escapes the real <style> tag on the live site', function () {
    cecActingAdmin($this);

    $payload = 'body{color:red}</style><script>window.__pwned=1</script><style>';
    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase() + ['custom_css' => $payload])->assertOk();

    // دقیقاً یک رخداد literal «</style» (قبل از <script> اول) حذف شده — «</script» زیررشته‌ی
    // «</style» نیست، دست‌نخورده می‌ماند (2026-10-04)
    expect(Setting::get('bootstrap_theme_custom_css'))->toBe('body{color:red}><script>window.__pwned=1</script><style>');

    $html = $this->get('/')->assertOk()->getContent();
    preg_match('/<style id="bsc-custom-css">.*?\z/s', $html, $m);
    // بعد از رفع، هیچ </style> واقعی جدیدی قبل از پایان Blade باز نمی‌شه — یعنی کل محتوای
    // تزریق‌شده (شامل <script>) همچنان متن بی‌اثر داخل همون <style> اصلی می‌ماند.
    expect($html)->toContain('window.__pwned=1</script>')
        ->and(substr_count($html, '<style id="bsc-custom-css">'))->toBe(1);
});

test('real site render matches exactly what the publish stored, with a real color visible on the page', function () {
    cecActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', cecBase() + [
        'custom_css' => 'body{background:rgb(11,22,33) !important}',
    ])->assertOk();

    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<style id="bsc-custom-css">body{background:rgb(11,22,33) !important}</style>');
});
