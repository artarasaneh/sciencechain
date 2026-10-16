<?php

use App\Models\Setting;
use App\Support\LogoSlogan;

/**
 * «شعار لوگو» (App\Support\LogoSlogan) و جزء «متن راهنمای لوگو» در
 * «سرعت و عملکرد ‹ اجزای تأخیر رندر».
 */

/** یک المان لوگو/لوگوی جایگزین با شعار. */
function sloganEl(string $type, ?string $slogan): array
{
    return ['id' => 'x', 'type' => $type, 'slogan' => $slogan, 'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]];
}

test('slogan renders as plain text by default', function () {
    expect(LogoSlogan::render('  شعار من  ', 'bsc-topbar-logo-slogan'))
        ->toBe('<span class="bsc-topbar-logo-slogan">شعار من</span>');
});

test('empty or whitespace slogan renders nothing', function () {
    expect(LogoSlogan::render('', 'c'))->toBe('')->and(LogoSlogan::render("  \n ", 'c'))->toBe('');
});

test('delay-render keeps the text out of the DOM text but in a reserved-space attribute', function () {
    Setting::set('bootstrap_theme_speed_delay_logo_guide_text', '1');

    expect(LogoSlogan::render('شعار <b>"x"</b>', 'bsc-topbar-logo-slogan'))
        ->toBe('<span class="bsc-topbar-logo-slogan" data-bs-defer-text="شعار &lt;b&gt;&quot;x&quot;&lt;/b&gt;"></span>');
});

test('logo and logo-alt elements render their slogan through LogoSlogan', function (string $type, string $class) {
    // «لوگوی جایگزین» بدون تصویر هیچی رندر نمی‌کنه (۲۰۲۶-۱۰-۱۶) ⇒ آدرس جایگزین داده می‌شه
    $html = bs_render_topbar_element(sloganEl($type, 'شعار تست'), null, '/alt.png', 'سایت');
    expect($html)->toContain(LogoSlogan::render('شعار تست', $class));

    Setting::set('bootstrap_theme_speed_delay_logo_guide_text', '1');
    $html = bs_render_topbar_element(sloganEl($type, 'شعار تست'), null, '/alt.png', 'سایت');
    expect($html)->toContain('<span class="' . $class . '" data-bs-defer-text="شعار تست"></span>')
        ->not->toContain('>شعار تست</span>');
})->with([
    'logo' => ['logo', 'bsc-topbar-logo-slogan'],
    'logo-alt' => ['logo-alt', 'bsc-topbar-logo-alt-slogan'],
]);

test('a logo element without slogan renders no slogan span', function () {
    expect(bs_render_topbar_element(sloganEl('logo', null), null, null, 'سایت'))->not->toContain('slogan');
});

test('the theme layout loads the shared delay core before both deferred parts', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();

    $core = strpos($html, 'window.bsOnFirstInteraction = function');
    expect($core)->toBeInt()
        ->and(strpos($html, 'bsOnFirstInteraction(bsMegaHydrate)'))->toBeGreaterThan($core)
        ->and(strpos($html, 'var BSC_SLOGAN_DELAY = false'))->toBeGreaterThan($core);
});
