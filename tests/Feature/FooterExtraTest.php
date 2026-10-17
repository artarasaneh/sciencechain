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

test('only web links open in a new tab', function () {
    expect(fxContactTag('tel:021123'))->not->toContain('target=')
        ->and(fxContactTag('mailto:a@b.c'))->not->toContain('target=')
        ->and(fxContactTag('https://wa.me/98912'))->toContain('target="_blank" rel="noopener"')
        ->and(FooterExtra::opensNewTab('//example.com'))->toBeTrue()
        ->and(FooterExtra::opensNewTab('/contact'))->toBeFalse()
        ->and(FooterExtra::opensNewTab(''))->toBeFalse();
});

test('back to top waits for 300px of scrolling', function () {
    fxContactTag(''); // پاورقی ثابت روشن
    expect(test()->get('/')->getContent())->toContain('.bs-fx:not(.bs-fx-scrolled) .bs-fx-backtotop { opacity: 0; visibility: hidden; pointer-events: none; }')
        ->toContain("fx.classList.toggle('bs-fx-scrolled', window.scrollY > 300)");
});
