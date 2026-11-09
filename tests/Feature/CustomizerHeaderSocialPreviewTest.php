<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ شبکه‌های اجتماعی» — پیش‌نمایش زنده‌ی لیست (قانون ۴.۱): داده‌ی اولیه
 * + تابع بازسازی + شاخه‌ی listener پیام‌های کاستومایزر در لایوت قالب.
 */
test('the layout wires the social networks live preview', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_social_networks', json_encode([['id' => 's1', 'title' => 'tg', 'type' => 'icon', 'icon' => 'fa-brands fa-telegram', 'image' => '', 'link' => 'https://t.me/x']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('var BSC_SOCIALS = [{"id":"s1"')
        ->toContain('function bscHeaderSocialPreview(nets) {');
    $start = strpos($html, "msg.field === 'header_social_networks'");
    expect($start)->not->toBeFalse()
        ->and(substr($html, $start, strpos($html, '} else if', $start) - $start))->toContain('bscHeaderSocialPreview(msg.value);');
});

test('hover effect and color mode become body classes, defaults add none', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    expect(\App\Support\HeaderSocial::bodyClasses())->toBe('');
    Setting::set('bootstrap_theme_header_social_hover_effect', 'shake-infinite');
    Setting::set('bootstrap_theme_header_social_color_mode', 'primary-bg');
    expect(\App\Support\HeaderSocial::bodyClasses())->toBe(' bs-sh-shake-infinite bs-sc-primary-bg');
    expect($this->get('/')->assertOk()->getContent())->toMatch('/<body class="[^"]* bs-sh-shake-infinite bs-sc-primary-bg"/');
});

test('the mobile menu keeps its own color mode; only its «default» takes the social one', function () {
    $m = fn ($mobile) => \App\Support\HeaderSocial::mobileModeClass($mobile);
    expect($m('default'))->toBe('primary-bg')->and($m('primary'))->toBe('primary')->and($m('disabled'))->toBe('primary-bg');
    Setting::set('bootstrap_theme_header_social_color_mode', 'primary-hover');
    expect($m('default'))->toBe('primary-hover')->and($m('primary-bg'))->toBe('primary-bg')->and($m('disabled'))->toBe('primary-bg');
});

test('the two GSE tiles target the top-bar element and the mobile menu', function () {
    actingAsPreviewAdmin($this); // ۲۰۲۶-۱۱-۰۹: آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر رندر می‌شود
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_social_icons_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 22, 'unit' => 'px']]]]));
    Setting::set('bootstrap_theme_social_container_style', json_encode(['typography' => ['normal' => ['fontSize' => ['value' => 19, 'unit' => 'px']]]]));
    expect($this->get('/')->assertOk()->getContent())
        ->toContain('.bsc-el-social-link, .bs-mm-social .bs-share-icon{font-size:22px}')
        ->toContain('.bsc-el-social, .bs-mm-social{font-size:19px}')
        ->toContain('function bscHeaderSocialStylePreview(v) {');
});
