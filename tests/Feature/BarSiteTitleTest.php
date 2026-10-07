<?php

use App\Models\Setting;

/**
 * موتور مشترک نوارها (bs_render_bar): لوگوی متنی همون نام نوار بالا و پیش‌نمایش
 * زنده رو نشون بده — bs_site_title() (عنوان «هویت سایت»، وگرنه site_name()).
 */
test('bar logo text uses the site identity title like the top bar and the live preview', function () {
    Setting::set('site_name', 'نام قدیمی');
    Setting::set('bootstrap_theme_site_identity_title', 'عنوان هویت');
    Setting::set('bootstrap_theme_header_main_left', json_encode([['id' => 'm1', 'type' => 'logo']]));

    $html = bs_render_bar('header_main', 'main');
    expect($html)->toContain('عنوان هویت')->not->toContain('نام قدیمی');
});
