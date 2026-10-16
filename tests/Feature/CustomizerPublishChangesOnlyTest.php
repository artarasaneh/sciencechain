<?php

use App\Models\Setting;

/**
 * «فقط تغییرات را بفرست و ذخیره کن» (dirty tracking، الگوی کاستومایزر وردپرس — تصمیم کاربر ۲۰۲۶-۱۰-۱۶).
 * پنل فقط کلیدهای تغییرکرده رو می‌فرسته؛ سرور هر کلیدِ نیومده رو دست‌نخورده نگه می‌داره.
 */
function pcoAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('a publish with only one changed key leaves every other setting untouched (styles, custom CSS, colors)', function () {
    pcoAdmin($this);
    Setting::set('bootstrap_theme_title_breadcrumb_title_style', json_encode(['typography' => ['fontWeight' => '700']]));
    Setting::set('bootstrap_theme_custom_css', '.keep{color:red}');
    Setting::set('bootstrap_theme_primary_color', '#123456');

    $touched = [];
    Setting::saving(function ($m) use (&$touched) { $touched[] = $m->key; });
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['title_breadcrumb_location' => 'title-only'])->assertOk();

    expect($touched)->toBe(['bootstrap_theme_title_breadcrumb_location'])
        ->and(Setting::get('bootstrap_theme_title_breadcrumb_title_style'))->toBe(json_encode(['typography' => ['fontWeight' => '700']]))
        ->and(Setting::get('bootstrap_theme_custom_css'))->toBe('.keep{color:red}')
        ->and(Setting::get('bootstrap_theme_primary_color'))->toBe('#123456');
});

test('an empty publish writes nothing; sent keys keep their previous validation and clearing behaviour', function () {
    pcoAdmin($this);
    $touched = [];
    Setting::saving(function ($m) use (&$touched) { $touched[] = $m->key; });
    $this->postJson('/admin/themes/bootstrap-classic/customizer', [])->assertOk();
    expect($touched)->toBe([]);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => 'red'])->assertStatus(422);
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['custom_css' => ''])->assertOk();
    expect(Setting::get('bootstrap_theme_custom_css'))->toBe('');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['title_breadcrumb_title_style' => ['a' => 1]])->assertOk();
    expect(Setting::get('bootstrap_theme_title_breadcrumb_title_style'))->toBe('{"a":1}');
});

test('the panel sends only the keys that differ from the snapshot taken at load, and warns on leaving with unpublished changes', function () {
    $js = file_get_contents(resource_path('js/bootstrap-customizer.js'));
    expect($js)->toContain('body: JSON.stringify(changes),')
        ->not->toContain('body: JSON.stringify(draft),')
        ->toContain('pbcPublished = pbcDraftSnapshot();')
        ->toContain("window.addEventListener('beforeunload'");
});
