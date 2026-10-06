<?php

use App\Models\Setting;

/**
 * «سربرگ ‹ شبکه‌های اجتماعی» — پیش‌نمایش زنده‌ی لیست (قانون ۴.۱): داده‌ی اولیه
 * + تابع بازسازی + شاخه‌ی listener پیام‌های کاستومایزر در لایوت قالب.
 */
test('the layout wires the social networks live preview', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_social_networks', json_encode([['id' => 's1', 'title' => 'tg', 'type' => 'icon', 'icon' => 'fa-brands fa-telegram', 'image' => '', 'link' => 'https://t.me/x']]));
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('var BSC_SOCIALS = [{"id":"s1"')
        ->toContain('function bscHeaderSocialPreview(nets) {');
    $start = strpos($html, "msg.field === 'header_social_networks'");
    expect($start)->not->toBeFalse()
        ->and(substr($html, $start, strpos($html, '} else if', $start) - $start))->toContain('bscHeaderSocialPreview(msg.value);');
});
