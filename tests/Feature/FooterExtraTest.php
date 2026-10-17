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

test('the direct link only accepts safe addresses; an old unsafe value is never rendered', function () {
    expect(fxContactTag('javascript:alert(1)'))->toContain('href="#"')->not->toContain('javascript:')
        ->and(FooterExtra::isSafeLink('JavaScript:x'))->toBeFalse()
        ->and(FooterExtra::isSafeLink('data:text/html,x'))->toBeFalse()
        ->and(FooterExtra::isSafeLink('wa.me/98'))->toBeFalse()
        ->and(FooterExtra::isSafeLink('whatsapp://send?phone=98'))->toBeTrue()
        ->and(FooterExtra::isSafeLink('/contact'))->toBeTrue()
        ->and(FooterExtra::isSafeLink(''))->toBeTrue();

    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin)->postJson('/admin/themes/bootstrap-classic/customizer', ['footer_extra_direct_link' => 'javascript:alert(1)'])
        ->assertStatus(422)->assertJsonValidationErrors('footer_extra_direct_link');
    $this->actingAs($admin)->postJson('/admin/themes/bootstrap-classic/customizer', ['footer_extra_direct_link' => 'mailto:a@b.c'])->assertOk();
});

test('back to top waits for 300px of scrolling', function () {
    fxContactTag(''); // پاورقی ثابت روشن
    expect(test()->get('/')->getContent())->toContain('.bs-fx:not(.bs-fx-scrolled) .bs-fx-backtotop { opacity: 0; visibility: hidden; pointer-events: none; }')
        ->toContain("fx.classList.toggle('bs-fx-scrolled', window.scrollY > 300)");
});
