<?php

use App\Models\Setting;
use App\Support\HeaderSocial;

/**
 * «تنظیمات ‹ شبکه‌های اجتماعی» تا ۲۰۲۶-۱۱-۲۶ یک فرم **بی‌اثر** بود: شش آدرس ذخیره می‌شد
 * (و روی نصب‌های واقعی مقدار هم داشت) ولی هیچ‌جای سایت خوانده نمی‌شد. حالا وقتی فهرست
 * اختصاصی کاستومایزر خالی است، همین آدرس‌ها در نوارهای سربرگ/پاورقی و `sameAs` دیده می‌شوند.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_social_networks', '[]');
});

test('with an empty customizer list, the site falls back to the social settings', function () {
    Setting::set('social_instagram', 'https://instagram.com/arta');
    Setting::set('social_telegram', 'https://t.me/arta');
    app(\App\Support\SettingsMemo::class)->flush();

    $nets = HeaderSocial::networks();

    expect($nets)->toHaveCount(2);
    expect($nets[0])->toMatchArray([
        'type' => 'icon', 'icon' => 'fa-brands fa-instagram',
        'link' => 'https://instagram.com/arta', 'title' => 'اینستاگرام',
    ]);
    expect($nets[1]['title'])->toBe('تلگرام');
});

test('a list built in the customizer always wins over the settings', function () {
    Setting::set('social_instagram', 'https://instagram.com/arta');
    Setting::set('bootstrap_theme_header_social_networks', json_encode([
        ['type' => 'icon', 'icon' => 'fa-brands fa-youtube', 'link' => 'https://youtube.com/@arta', 'title' => 'یوتیوب'],
    ]));
    app(\App\Support\SettingsMemo::class)->flush();

    $nets = HeaderSocial::networks();

    expect($nets)->toHaveCount(1);
    expect($nets[0]['icon'])->toBe('fa-brands fa-youtube');
});

test('the editor path never sees the fallback, so an empty list stays empty in the panel', function () {
    Setting::set('social_instagram', 'https://instagram.com/arta');
    app(\App\Support\SettingsMemo::class)->flush();

    expect(HeaderSocial::networks(false))->toBe([]);
});

test('empty social settings produce no fake rows', function () {
    foreach (array_keys(HeaderSocial::SETTING_ICONS) as $key) {
        Setting::set($key, '');
    }
    app(\App\Support\SettingsMemo::class)->flush();

    expect(HeaderSocial::fromSiteSettings())->toBe([]);
    expect(HeaderSocial::networks())->toBe([]);
});

test('the header/footer bar element really renders the links from the settings', function () {
    Setting::set('social_telegram', 'https://t.me/arta');
    app(\App\Support\SettingsMemo::class)->flush();

    $html = bs_render_topbar_element(['type' => 'social'], null, null, 'آرتا', 'footerTop');

    expect($html)->toContain('href="https://t.me/arta"')
        ->toContain('fa-brands fa-telegram')
        ->toContain('aria-label="تلگرام"');
});

test('structured data sameAs picks the settings up as well', function () {
    Setting::set('social_linkedin', 'https://linkedin.com/company/arta');
    app(\App\Support\SettingsMemo::class)->flush();

    $graph = json_encode(\App\Support\SeoSchema::siteNodes(), JSON_UNESCAPED_SLASHES);

    expect($graph)->toContain('https://linkedin.com/company/arta');
});
