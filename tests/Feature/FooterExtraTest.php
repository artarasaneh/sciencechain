<?php

use App\Models\Setting;
use App\Support\FooterExtra;

/**
 * «پاورقی ‹ پاورقی (تنظیمات بیشتر)» — دکمه‌ی تماس پاورقی ثابت.
 * 🐛 نام دسترس‌پذیر نداشت (فقط آیکون)؛ 🐛 همیشه target="_blank" ⇒ tel:/mailto: تب خالی اضافه باز می‌کرد.
 */
function fxContactTag(string $link): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_footer_extra_enabled', '1');
    Setting::set('bootstrap_theme_footer_extra_direct_link', $link);
    preg_match('#<a [^>]*id="bsFxContact"[^>]*>#', test()->get('/')->assertOk()->getContent(), $m);

    return $m[0] ?? '';
}

test('the contact button has an accessible name', function () {
    expect(fxContactTag('tel:021123'))->toContain('aria-label="تماس"');
});
