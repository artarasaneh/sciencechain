<?php

use App\Models\Menu;
use App\Models\Setting;

/**
 * منوی نوارها: «جداکننده منو»/«شاخص»/«شاخص داخلی» با متن/آیکون دلخواه پاپ‌آپ ID (bs_bar_menu_extras) و «شکل»
 * (لایه‌ی پشت آیتم هاور/صفحه‌ی فعلی، aria-current).
 */
beforeEach(function () {
    Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => [
        ['label' => 'الف', 'url' => '/a', 'children' => []],
        ['label' => 'ب', 'url' => '/b', 'children' => [
            ['label' => 'ب۱', 'url' => '/b1', 'children' => [['label' => 'ب۱۱', 'url' => '/b11', 'children' => []]]],
        ]],
    ]]);
    \Illuminate\Support\Facades\Cache::flush();
});

test('without custom text the bar menu has no separator or custom indicator', function () {
    $html = bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت', 'foottop');
    expect($html)->not->toContain('bsc-el-menu-sep')->not->toContain('bs-menu-ind')->toContain('class="bsc-el-menu navbar-nav flex-row flex-wrap gap-3 mb-0"');
});

test('custom divider and indicators from the ID popup render only in their own bar', function () {
    Setting::set('bootstrap_theme_foottop_menu_divider_style', json_encode(['customText' => '|']));
    Setting::set('bootstrap_theme_foottop_menu_indicator_style', json_encode(['customIcon' => 'fa-solid fa-angle-down']));
    Setting::set('bootstrap_theme_foottop_menu_inner_indicator_style', json_encode(['customText' => '<b>›</b>']));

    $html = bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت', 'foottop');
    expect($html)->toContain('mb-0 bsc-ind-custom bsc-inner-ind-custom"')
        ->toContain('<li class="bsc-el-menu-sep" aria-hidden="true">|</li>')
        ->toContain('<span class="bs-menu-ind"><i class="fa-solid fa-angle-down" aria-hidden="true"></i></span></a>')
        ->toContain('<span class="bs-menu-ind">&lt;b&gt;›&lt;/b&gt;</span>')
        ->and(substr_count($html, 'bsc-el-menu-sep'))->toBe(1)
        ->and(bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت', 'main'))->not->toContain('bsc-el-menu-sep');
});

test('the current page item is marked for the shape and tiles target the new elements', function () {
    $this->get('/a'); // درخواست جاری برای bs_menu_is_current
    expect(bs_menu_is_current('/a'))->toBeTrue()->and(bs_menu_is_current('/b'))->toBeFalse()->and(bs_menu_is_current('#'))->toBeFalse();

    $sel = bs_bar_gse_selectors();
    expect($sel['foottop_menu_divider_style'])->toBe('.bsc-bar-foottop .bsc-el-menu .bsc-el-menu-sep')
        ->and($sel['foottop_menu_shape_style'])->toBe('.bsc-bar-foottop .bsc-el-menu > .nav-item > .nav-link::before')
        ->and($sel['foottop_menu_indicator_style'])->toBe('.bsc-bar-foottop .bsc-el-menu .nav-link.dropdown-toggle::after, .bsc-bar-foottop .bsc-el-menu .nav-link.dropdown-toggle .bs-menu-ind');
});
