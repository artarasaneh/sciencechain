<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «فروشگاه ‹ اطلاعیه فروشگاه» (بوت‌استرپ کاستومایزر) — جداسازی کامل RULES.md ۴.۱۰ + audit،
 * ۲۰۲۶-۱۰-۱۸. این بخش قبلاً فقط audit اول (۲۰۲۶-۱۰-۰۳، سطح ۴.۸: PHP سه‌متدی + partial Blade)
 * داشت ولی هیچ تست Pest (فقط Playwright دستی) و هیچ جداسازی JS (کل سیم‌کشی هنوز داخل مونولیت
 * bootstrap-customizer.js بود). تست‌های زیر هم آن audit قدیمی را با regression واقعی ثابت
 * می‌کنند هم باگ تازه‌کشف‌شده‌ی این جلسه (maxlength گم‌شده) را پین می‌کنند.
 */
function snoticeActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function snoticeBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with both shop-notice fields', function () {
    snoticeActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="shop-notice"')
        ->and($html)->toContain('id="pbcShopNoticeText"')
        ->and($html)->toContain('id="pbcShopNoticeEnabled"');
});

/**
 * 🐛 رفع شد (audit RULES.md ۴.۱۰، ۲۰۲۶-۱۰-۱۸): textarea «متن اعلان» سمت پنل هیچ `maxlength`
 * نداشت (سرور `max:2000` دارد) ⇒ تایپ بیش از ۲۰۰۰ کاراکتر کل درخواست «انتشار» را ۴۲۲ می‌کرد و
 * همه‌ی تغییرات دیگرِ همان انتشار را هم از دست می‌داد.
 */
test('the notice textarea has a client-side maxlength matching the server rule (2000)', function () {
    snoticeActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('id="pbcShopNoticeText" maxlength="2000"');
});

test('a publish accepts text up to the server limit but rejects (422) text beyond it, without the maxlength class of bug', function () {
    snoticeActingAdmin($this);

    $this->postJson('/admin/themes/bootstrap-classic/customizer', snoticeBase() + [
        'shop_notice_enabled' => true,
        'shop_notice_text'    => str_repeat('a', 2000),
    ])->assertOk();

    $this->postJson('/admin/themes/bootstrap-classic/customizer', snoticeBase() + [
        'shop_notice_enabled' => true,
        'shop_notice_text'    => str_repeat('a', 2001),
    ])->assertStatus(422)->assertJsonValidationErrors('shop_notice_text');
});

test('enabling the notice with real text renders it site-wide (no honest gap), disabling hides it', function () {
    snoticeActingAdmin($this);

    Setting::set('bootstrap_theme_shop_notice_enabled', '1');
    Setting::set('bootstrap_theme_shop_notice_text', 'پیام تست اطلاعیه‌ی فروشگاه با یک خط دوم' . "\n" . 'خط دوم');

    $html = $this->get('/')->assertOk()->getContent();
    preg_match('/<div id="bsShopNotice"[^>]*>/', $html, $enabledTag);

    expect($enabledTag[0] ?? null)->not->toBeNull()
        ->and($enabledTag[0])->not->toContain('style="display:none"')
        ->and($html)->toContain('پیام تست اطلاعیه‌ی فروشگاه با یک خط دوم<br')
        ->and($html)->toContain('خط دوم');

    Setting::set('bootstrap_theme_shop_notice_enabled', '0');

    $html = $this->get('/')->assertOk()->getContent();
    preg_match('/<div id="bsShopNotice"[^>]*>/', $html, $disabledTag);

    expect($disabledTag[0] ?? null)->toContain('style="display:none"');
});

test('notice text is escaped, never executed as HTML (XSS safe)', function () {
    snoticeActingAdmin($this);

    Setting::set('bootstrap_theme_shop_notice_enabled', '1');
    Setting::set('bootstrap_theme_shop_notice_text', '<script>alert(1)</script>');

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;');
});

test('a publish without the shop_notice_* keys leaves them untouched', function () {
    snoticeActingAdmin($this);
    Setting::set('bootstrap_theme_shop_notice_enabled', '1');
    Setting::set('bootstrap_theme_shop_notice_text', 'متن قبلی دست‌نخورده');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', snoticeBase())->assertOk();

    expect(Setting::get('bootstrap_theme_shop_notice_enabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_shop_notice_text'))->toBe('متن قبلی دست‌نخورده');
});
