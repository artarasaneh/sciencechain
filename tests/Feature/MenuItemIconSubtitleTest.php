<?php

use App\Models\Menu;
use App\Models\User;

/**
 * «آیکون» و «زیرنویس» هر آیتم منو (ویرایشگرهای «فهرست‌ها») — ذخیره‌ی امن در UpdateMenuItemsRequest و رندر
 * مشترک bs_menu_label_html() (المان «منو» نوارها، منوی اصلی/موبایل سربرگ، دکمه‌ی مگامنو).
 */
function miAdmin(): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    return $admin;
}

test('menu items keep a sanitized icon and subtitle at any depth and drop empty ones', function () {
    $menu = Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => []]);
    $items = [[
        'label' => 'خانه', 'url' => '/', 'icon' => 'fa-solid fa-house"><script>', 'subtitle' => '<b>صفحه</b> اصلی',
        'children' => [['label' => 'زیر', 'url' => '/z', 'icon' => '', 'subtitle' => '   ', 'children' => [
            ['label' => 'نوه', 'url' => '/g', 'icon' => 'mdi mdi-star', 'children' => []],
        ]]],
    ]];

    $this->actingAs(miAdmin())->putJson(route('admin.menus.items.update', $menu), ['items' => $items])->assertOk();

    $saved = $menu->fresh()->items;
    expect($saved[0]['icon'])->toBe('fa-solid fa-housescript')
        ->and($saved[0]['subtitle'])->toBe('صفحه اصلی')
        ->and($saved[0]['children'][0])->not->toHaveKey('icon')->not->toHaveKey('subtitle')
        ->and($saved[0]['children'][0]['children'][0]['icon'])->toBe('mdi mdi-star');
});

test('a menu label without icon or subtitle renders exactly as before', function () {
    expect(bs_menu_label_html(['label' => 'A & B']))->toBe(e('A & B'))
        ->and(bs_menu_label_html(['label' => 'خانه', 'icon' => 'fa-solid fa-house', 'subtitle' => 'اصلی']))
        ->toBe('<i class="fa-solid fa-house bs-menu-icon" aria-hidden="true"></i><span class="bs-menu-label">خانه<small class="bs-menu-sub">اصلی</small></span>');
});

test('the bar menu renders item icons and subtitles and the tiles target them', function () {
    Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => [
        ['label' => 'خانه', 'url' => '/', 'icon' => 'fa-solid fa-house', 'subtitle' => 'اصلی', 'children' => []],
    ]]);
    \Illuminate\Support\Facades\Cache::flush();

    expect(bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت'))->toContain('fa-solid fa-house bs-menu-icon')->toContain('<small class="bs-menu-sub">اصلی</small>');
    expect(bs_bar_gse_selectors())->toHaveKey('foottop_menu_icons_style', '.bsc-bar-foottop .bsc-el-menu .bs-menu-icon')
        ->toHaveKey('foottop_menu_subtitle_style', '.bsc-bar-foottop .bsc-el-menu .bs-menu-sub');
});
