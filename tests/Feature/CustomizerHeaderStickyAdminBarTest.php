<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (چسبان)» — audit ۲۰۲۶-۱۰-۱۶: عناصر چسبان برای مدیر واردشده ۳۲px زیر نوار ادمین سراسری می‌رفتن.
 */

test('the admin toolbar exposes its height as --bsc-admin-bar (0 inside the customizer iframe)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $html = $this->actingAs($admin)->get('/')->assertOk()->getContent();
    expect($html)->toContain('html { --bsc-admin-bar: 32px; }')
        ->toContain("document.documentElement.style.setProperty('--bsc-admin-bar', '0px');");
});

test('every sticky header element is offset by --bsc-admin-bar (visitors: undefined ⇒ 0, unchanged)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_sticky_enabled', '1');
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('html { --bsc-admin-bar: 32px; }')
        ->toContain('body.bsc-st-main .bsc-main-header { position: sticky; top: calc(var(--bsc-admin-bar, 0px) + var(--bsc-st-off-main, 0px)); z-index: 1020; }')
        ->toContain('body.bsc-st-top .bsc-topbar:not(.bsc-bar) { position: sticky; top: var(--bsc-admin-bar, 0px); z-index: 1021; }')
        ->toContain('body.bsc-stm-on .bsc-main-header { position: sticky; top: var(--bsc-admin-bar, 0px); z-index: 1020; }')
        ->toContain('.bsc-cs { position: fixed; top: var(--bsc-admin-bar, 0px);');
});
