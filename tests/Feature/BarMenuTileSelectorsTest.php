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
            ->toHaveKey($p . '_menu_indicator_style', '.bsc-bar-' . $p . ' .bsc-el-menu .nav-link.dropdown-toggle::after, .bsc-bar-' . $p . ' .bsc-el-menu .nav-link.dropdown-toggle .bs-menu-ind')
            ->toHaveKey($p . '_menu_level3_style', '.bsc-bar-' . $p . ' .bsc-el-menu .bsc-el-level3')
            ->toHaveKey($p . '_menu_inner_indicator_style', '.bsc-bar-' . $p . ' .bsc-el-menu .bsc-el-sub-toggle::after, .bsc-bar-' . $p . ' .bsc-el-menu .bsc-el-sub-toggle .bs-menu-ind');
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
        ->assertSee('.bsc-bar-foottop .bsc-el-menu .nav-link.dropdown-toggle::after, .bsc-bar-foottop .bsc-el-menu .nav-link.dropdown-toggle .bs-menu-ind{color:#12c456}', false)
        ->assertSee('.bsc-bar-foottop .bsc-el-menu .bs-mega-title{color:#c41234}', false);
});

test('a bar menu renders third level items as a side menu with an inner indicator', function () {
    \App\Models\Menu::updateOrCreate(['location' => 'main_menu'], ['name' => 'main', 'items' => [
        ['label' => 'خدمات', 'url' => '/s', 'children' => [
            ['label' => 'ساده', 'url' => '/a', 'children' => []],
            ['label' => 'والد', 'url' => '/p', 'children' => [['label' => 'نوه', 'url' => '/g', 'children' => []]]],
        ]],
    ]]);
    \Illuminate\Support\Facades\Cache::flush();
    $html = bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت');

    expect($html)->toContain('<li><a href="/a" class="dropdown-item">ساده</a></li>')
        ->toContain('<li class="bsc-el-sub"><a href="/p" class="dropdown-item dropdown-toggle bsc-el-sub-toggle">والد</a><ul class="dropdown-menu bsc-el-level3"><li><a href="/g" class="dropdown-item">نوه</a></li></ul></li>');
});
