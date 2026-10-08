<?php

use App\Models\Setting;

/**
 * موتور مشترک نوارها ‹ «طرح منو»: کاشی‌های «مگامنو»/«عنوان»/«شاخص» قبلاً selector نداشتن ⇒ ذخیره می‌شدن ولی
 * نه روی سایت اثر داشتن نه پیش‌نمایش زنده (BSC_GSE_SELECTORS از همین bs_bar_gse_selectors() پر می‌شه).
 */
test('the megamenu, title and indicator menu tiles target real elements in every bar', function () {
    $sel = bs_bar_gse_selectors();

    foreach (['main', 'bottombar', 'foottop', 'footbtm'] as $p) {
        expect($sel)->toHaveKey($p . '_menu_megamenu_style', '.bsc-bar-' . $p . ' .bsc-el-menu .bs-mega-menu')
            ->toHaveKey($p . '_menu_title_style', '.bsc-bar-' . $p . ' .bsc-el-menu .bs-mega-title')
            ->toHaveKey($p . '_menu_indicator_style', '.bsc-bar-' . $p . ' .bsc-el-menu .dropdown-toggle::after');
    }
    expect($sel)->toHaveKey('topbar_menu_megamenu_style', '.bsc-topbar:not(.bsc-bar) .bsc-el-menu .bs-mega-menu')
        // «سربرگ ‹ موبایل»: «طرح منو» = منوی کشویی Offcanvas
        ->toHaveKey('mobilehdr_menu_megamenu_style', '#bsMobileMenu .bs-mm-mega')
        ->toHaveKey('mobilehdr_menu_title_style', '#bsMobileMenu .offcanvas-title');
});

test('a footer top bar menu tile style reaches the site scoped to that bar', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_footer_top_center', json_encode([['id' => 'm1', 'type' => 'menu']]));
    Setting::set('bootstrap_theme_foottop_menu_indicator_style', json_encode(['typography' => ['normal' => ['color' => '#12c456']]]));
    Setting::set('bootstrap_theme_foottop_menu_title_style', json_encode(['typography' => ['normal' => ['color' => '#c41234']]]));

    $this->get('/')->assertOk()
        ->assertSee('.bsc-bar-foottop .bsc-el-menu .dropdown-toggle::after{color:#12c456}', false)
        ->assertSee('.bsc-bar-foottop .bsc-el-menu .bs-mega-title{color:#c41234}', false);
});
