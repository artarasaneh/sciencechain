<?php

use App\Models\Setting;

/**
 * «ناوبری ثابت موبایل» (App\Support\MobileStickyNav) — تأخیر رندر: موبایل
 * فوراً، دسکتاپ هرگز؛ منوی داخلی «گسترش» تا اولین تعامل.
 */

function mnHome(bool $delay): string
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_mobile_nav_enabled', '1');
    Setting::set('bootstrap_theme_mobile_nav_items', json_encode([['icon' => 'fa-solid fa-house', 'title' => 'خانه', 'link' => '/']]));
    Setting::set('bootstrap_theme_mobile_nav_expand_enabled', '1');
    Setting::set('bootstrap_theme_mobile_nav_inner_menus', json_encode([['title' => 'MNINNER', 'link' => '/x']]));
    if ($delay) {
        Setting::set('bootstrap_theme_speed_delay_mobile_sticky_nav', '1');
    }

    return test()->get('/')->assertOk()->getContent();
}

test('without delay the nav and its inner menu render live', function () {
    $html = mnHome(false);
    expect($html)->toMatch('#<nav id="bsMobNav"[^>]*>\s*<button[^>]*data-bs-mn-expand#')
        ->toContain('MNINNER')->not->toContain('bs-mn-tpl')->not->toContain('bs-mn-inner-tpl');
});

test('with delay the nav content and the inner menu are nested templates and the build script follows the nav', function () {
    $html = mnHome(true);
    expect($html)->toMatch('#<nav id="bsMobNav"[^>]*><template class="bs-mn-tpl">.*<div class="bs-mn-inner" id="bsMobNavInner" hidden><template class="bs-mn-inner-tpl">.*MNINNER.*</template></div>\s*</template></nav>#s')
        ->and(strpos($html, "matchMedia('(max-width: 991.98px)')"))->toBeGreaterThan(strpos($html, 'id="bsMobNav"'));
});

test('with delay but the nav disabled no build script is added', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_speed_delay_mobile_sticky_nav', '1');
    expect($this->get('/')->assertOk()->getContent())->not->toContain("matchMedia('(max-width: 991.98px)')");
});
