<?php

/**
 * «سربرگ ‹ ثابت (سمت چسبان)» به دستور کاربر کلاً حذف شد (هیچ اثری روی سایت نداشت) — ۲۰۲۶-۱۰-۱۶.
 */
test('the customizer has no «ثابت (سمت چسبان)» row, page, script or saved key any more', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->not->toContain('data-goto="header-sticky-side"')
        ->not->toContain('data-page="header-sticky-side"')
        ->not->toContain('pbcInitialHeaderStickySide')
        ->toContain('data-goto="header-fixed-mobile-nav"');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false, 'header_sticky_side' => 'left'])->assertOk();
    expect(\App\Models\Setting::get('bootstrap_theme_header_sticky_side'))->toBeNull();
    expect(file_exists(resource_path('js/bootstrap-customizer/sections/header-sticky-side.js')))->toBeFalse();
});
