<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «عمومی» (بوت‌استرپ کاستومایزر) — باگ‌های واقعیِ audit ۲۰۲۶-۱۰-۱۵.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function genActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** فیلدهای اجباری هر انتشار. */
function genBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('clearing the text fields of «عمومی» really clears them (ConvertEmptyStringsToNull)', function () {
    genActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    $fields = [
        'custom_codes_css' => 'body{color:red}',
        'custom_codes_js' => 'console.log(1)',
        'custom_codes_before_head' => '<meta name="x-test" content="1">',
        'custom_codes_before_body' => '<div id="x-test"></div>',
        'page_404_description' => 'متن تست',
        'page_404_button_text' => 'دکمه تست',
        'page_loading_image' => '/loader.png',
        'share_title' => 'اشتراک‌گذاری',
    ];

    $this->postJson($url, genBase() + $fields)->assertOk();
    foreach ($fields as $key => $value) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe($value);
    }

    // رشته‌ی خالی — میدلور سراسری قبل از اعتبارسنجی null می‌کنه
    $this->postJson($url, genBase() + array_fill_keys(array_keys($fields), ''))->assertOk();
    foreach (array_keys($fields) as $key) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe('');
    }
});

test('a publish without those keys leaves them untouched', function () {
    genActingAdmin($this);
    Setting::set('bootstrap_theme_custom_codes_css', 'p{margin:0}');
    Setting::set('bootstrap_theme_page_loading_image', '/keep.png');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', genBase())->assertOk();
    expect(Setting::get('bootstrap_theme_custom_codes_css'))->toBe('p{margin:0}')
        ->and(Setting::get('bootstrap_theme_page_loading_image'))->toBe('/keep.png');
});
