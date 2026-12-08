<?php

use App\Models\Setting;
use App\Support\FooterBars;

/**
 * «نوارهای بالا و پایین پاورقی» (App\Support\FooterBars) — تأخیر رندر محتوای
 * ناحیه‌های نوارهای foottop/footbtm تا نزدیک شدن به دید/اولین تعامل.
 */

function fbBtn(string $text): array
{
    return ['id' => 'fb' . $text, 'type' => 'button', 'buttonText' => $text,
        'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]];
}

test('without delay the footer bar renders live and adds no script', function () {
    Setting::set('bootstrap_theme_footer_top_left', json_encode([fbBtn('FTOP')]));
    $html = FooterBars::render('footer_top', 'foottop');

    // نوار بالای پاورقی همرنگ پاورقی (تصمیم کاربر ۲۰۲۶-۱۰-۱۷): فقط حالت رنگی Bootstrap اضافه می‌شه، بقیه همون bs_render_bar
    expect($html)->toBe(str_replace('data-bsc-bar="foottop"', 'data-bsc-bar="foottop" data-bs-theme="dark"', bs_render_bar('footer_top', 'foottop')))
        ->toContain('FTOP')->not->toContain('bs-fb-tpl')->not->toContain('bsOnNearViewport');
});

test('both footer bars follow the footer background lightness (user decision 2026-10-17)', function () {
    Setting::set('bootstrap_theme_footer_top_left', json_encode([fbBtn('FTOP')]));
    Setting::set('bootstrap_theme_footer_bottom_left', json_encode([fbBtn('FBTM')]));
    expect(FooterBars::render('footer_top', 'foottop'))->toContain('data-bsc-bar="foottop" data-bs-theme="dark"')
        ->and(FooterBars::render('footer_bottom', 'footbtm'))->toBe(str_replace('data-bsc-bar="footbtm"', 'data-bsc-bar="footbtm" data-bs-theme="dark"', bs_render_bar('footer_bottom', 'footbtm')));
    Setting::set('bootstrap_theme_footer_bg_color', '#f1f3f5');
    expect(FooterBars::render('footer_top', 'foottop'))->toContain('data-bsc-bar="foottop" data-bs-theme="light"')
        ->and(FooterBars::render('footer_bottom', 'footbtm'))->toContain('data-bsc-bar="footbtm" data-bs-theme="light"');
});

test('short pages keep the footer at the bottom of the window (sticky footer css)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    expect($this->get('/')->assertOk()->getContent())
        ->toContain('#bsc-layout-wrap { display: flex; flex-direction: column; min-height: calc(100vh - var(--bsc-admin-bar, 0px)); }')
        ->toContain('#bsc-layout-wrap > main { flex: 1 0 auto; }')
        ->toContain(':where(.bsc-bar-foottop, .bsc-bar-footbtm) { background-color: var(--bs-footer-bg);');
});

test('with delay only non-empty zone contents go into a template and the script follows the bar', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_speed_delay_footer_bars', '1');
    Setting::set('bootstrap_theme_footer_bottom_right', json_encode([fbBtn('FBTM')]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="bsc-topbar bsc-bar bsc-bar-footbtm" data-bsc-bar="footbtm" data-bs-theme="dark">')
        ->toContain('<div class="bsc-topbar-zone bsc-footbtm-left"></div>')
        ->toMatch('#<div class="bsc-topbar-zone bsc-footbtm-right"><template class="bs-fb-tpl">.*FBTM.*</template></div>#s')
        ->and(strpos($html, 'bsOnNearViewport(bar'))->toBeGreaterThan(strpos($html, 'data-bsc-bar="footbtm"'))
        ->and($html)->toContain('[data-bsc-bar="footbtm"]')->toContain('bsDelayRefresh();');
});

test('without the theme assets partial the delay is ignored so content is never lost', function () {
    Setting::set('bootstrap_theme_speed_delay_footer_bars', '1');
    Setting::set('bootstrap_theme_footer_top_left', json_encode([fbBtn('FTOP')]));
    // از ۲۰۲۶-۱۲-۰۸ قالب پایه همیشه ته زنجیره‌ی ویوهاست (ThemeService::registerBaseFallback)؛
    // «قالبی بدون این partial» با برداشتن مسیر قالب پایه از finder شبیه‌سازی می‌شود
    $finder = view()->getFinder();
    $finder->setPaths(array_values(array_filter($finder->getPaths(), fn ($p) => ! str_contains($p, 'themes/bootstrap-classic'))));
    $finder->flush();
    expect(view()->exists('frontend.partials._footer_bars_assets'))->toBeFalse()
        ->and(FooterBars::render('footer_top', 'foottop'))->toContain('FTOP')->not->toContain('bs-fb-tpl');
});

test('with delay an empty bar stays empty', function () {
    Setting::set('bootstrap_theme_speed_delay_footer_bars', '1');
    expect(FooterBars::render('footer_top', 'foottop'))->toBe('');
});

test('header bars are never deferred by this switch', function () {
    Setting::set('bootstrap_theme_speed_delay_footer_bars', '1');
    Setting::set('bootstrap_theme_header_main_left', json_encode([fbBtn('MAIN')]));
    expect(bs_render_bar('header_main', 'main'))->not->toContain('bs-fb-tpl');
});

test('on the live page both footer bars are deferred', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_speed_delay_footer_bars', '1');
    Setting::set('bootstrap_theme_footer_top_center', json_encode([fbBtn('FTOP')]));
    Setting::set('bootstrap_theme_footer_bottom_center', json_encode([fbBtn('FBTM')]));
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, '<template class="bs-fb-tpl">'))->toBe(2)
        ->and(substr_count($html, 'bsOnNearViewport(bar'))->toBe(2)
        ->and($html)->toContain('window.bsDelayRefresh = function');
});
