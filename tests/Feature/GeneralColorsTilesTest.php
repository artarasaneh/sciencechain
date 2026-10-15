<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «عمومی ‹ رنگ‌ها و طرح‌ها» — کاشی «ابزارک‌ها» واقعاً وصل شد (فقط ابزارک‌های نوار کناری)؛
 * «شکل عنوان ۱/۲» (همه‌ی ۴ بخش) و «طرح کیت دلخواه» حذف شدند (۲۰۲۶-۱۰-۱۵).
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function gctActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('«ابزارک‌ها» style is printed for sidebar widgets only, with zero-specificity parent', function () {
    gctActingAdmin($this);
    Setting::set('bootstrap_theme_widgets_style', json_encode(['typography' => ['normal' => ['color' => '#0a0b0c']]]));
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toMatch('/:where\(\.bs-sbl-col\) \[data-widget-id\]\s*\{[^}]*#0a0b0c/')
        // آینه‌ی JS پیش‌نمایش زنده همان سلکتور را دارد
        ->toContain("widgets_style: ':where(.bs-sbl-col) [data-widget-id]'")
        // ابزارک‌های پاورقی (.bs-fw-col) هدف این کاشی نیستند
        ->not->toMatch('/\.bs-fw-col[^{]*\{[^}]*#0a0b0c/');
});

test('dead heading-shape tiles and the custom-kit placeholder are gone from the panel', function () {
    gctActingAdmin($this);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('id="pbcOpenWidgetsStyle"')
        ->not->toContain('heading-shape')
        ->not->toContain('HeadingShape')
        ->not->toContain('طرح کیت دلخواه')
        ->not->toContain('window.pbcInitialHeadingShape');
    expect(\App\Http\Controllers\Admin\BootstrapCustomizerController::GSE_STYLE_KEYS)
        ->not->toContain('heading_shape_1_style')
        ->toContain('widgets_style');
});
