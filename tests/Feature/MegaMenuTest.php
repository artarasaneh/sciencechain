<?php

use App\Models\Menu;
use App\Models\Setting;
use App\Models\User;
use App\Support\MegaMenu;

/**
 * «مگامنو»: لایه‌ی داده (UpdateMenuItemsRequest)، رندر PHP (App\Support\MegaMenu)
 * و «تأخیر رندر» (سرعت و عملکرد ‹ مگامنو).
 */

/** ادمین برای route های پنل منو. */
function megaAdmin(): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    return $admin;
}

/** یک آیتم مگامنو با ۲ ستون (یکی با URL، یکی بدون) و لینک‌های سطح ۳. */
function megaItem(array $extra = []): array
{
    return array_merge([
        'label' => 'محصولات', 'url' => '/shop', 'mega' => true, 'mega_columns' => 3,
        'children' => [
            ['label' => 'موبایل', 'url' => '/c/mobile', 'children' => [['label' => 'سامسونگ', 'url' => '/c/samsung', 'children' => []]]],
            ['label' => 'لپ‌تاپ', 'url' => null, 'children' => [['label' => 'ایسوس', 'url' => '/c/asus', 'children' => []]]],
        ],
    ], $extra);
}

test('mega flag is kept only on level-1 items and columns are stored', function () {
    $menu = Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => []]);
    $item = megaItem();
    $item['children'][0]['mega'] = true; // سطح ۲ — باید حذف شود
    $item['children'][0]['mega_columns'] = 4;

    $this->actingAs(megaAdmin())
        ->putJson(route('admin.menus.items.update', $menu), ['items' => [$item]])
        ->assertOk();

    $saved = $menu->fresh()->items[0];
    expect($saved['mega'])->toBeTrue()
        ->and($saved['mega_columns'])->toBe(3)
        ->and($saved['children'][0])->not->toHaveKey('mega')
        ->and($saved['children'][0])->not->toHaveKey('mega_columns');
});

test('turning mega off removes both keys', function () {
    $menu = Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => [megaItem()]]);
    $off = megaItem(['mega' => false]);
    unset($off['mega_columns']);

    $this->actingAs(megaAdmin())
        ->putJson(route('admin.menus.items.update', $menu), ['items' => [$off]])
        ->assertOk();

    expect($menu->fresh()->items[0])->not->toHaveKey('mega')->not->toHaveKey('mega_columns');
});

test('invalid mega values are rejected', function (array $bad) {
    $menu = Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => []]);

    $this->actingAs(megaAdmin())
        ->putJson(route('admin.menus.items.update', $menu), ['items' => [megaItem($bad)]])
        ->assertStatus(422);
})->with([
    'columns too high' => [['mega_columns' => 7]],
    'columns too low' => [['mega_columns' => 1]],
    'columns not int' => [['mega_columns' => '3']],
    'mega not bool' => [['mega' => 'yes']],
]);

test('isMega requires the flag and at least one child', function () {
    expect(MegaMenu::isMega(megaItem()))->toBeTrue()
        ->and(MegaMenu::isMega(megaItem(['mega' => false])))->toBeFalse()
        ->and(MegaMenu::isMega(megaItem(['children' => []])))->toBeFalse()
        ->and(MegaMenu::isMega(['label' => 'x', 'children' => [['label' => 'y']]]))->toBeFalse();
});

test('panel renders columns, linked and plain titles and level-3 links', function () {
    $html = MegaMenu::renderNavItem(megaItem());

    expect($html)
        ->toContain('class="nav-item dropdown bs-mega"')
        ->toContain('data-bs-display="static"')
        ->toContain('<div class="dropdown-menu bs-mega-menu">')
        ->toContain('--bs-mega-cols:3')
        ->toContain('<a href="/c/mobile" class="bs-mega-title">موبایل</a>')
        ->toContain('<span class="bs-mega-title">لپ‌تاپ</span>')
        ->toContain('href="/c/asus" class="dropdown-item bs-mega-link">ایسوس</a>')
        ->not->toContain('bs-mega-tpl'); // تأخیر خاموش (پیش‌فرض)
});

test('column count is clamped to 2..6', function () {
    expect(MegaMenu::columns(['mega_columns' => 99]))->toBe(6)
        ->and(MegaMenu::columns(['mega_columns' => 0]))->toBe(2)
        ->and(MegaMenu::columns([]))->toBe(2);
});

test('delay-render wraps the panel content in a template', function () {
    Setting::set('bootstrap_theme_speed_delay_mega_menu', '1');
    $html = MegaMenu::renderNavItem(megaItem());

    // دکمه‌ی باز کردن و قاب پنل در DOM زنده؛ ستون‌ها فقط داخل <template>
    expect($html)->toContain('bs-mega-menu"><template class="bs-mega-tpl"><div class="bs-mega-grid"');
});

test('mobile list shows column titles and level-3 links', function () {
    $html = MegaMenu::renderMobileChildren(megaItem());

    expect($html)->toContain('href="/c/mobile"')->toContain('<span class="d-block py-1 fw-semibold bs-mm-sub">لپ‌تاپ</span>')
        ->toContain('href="/c/samsung"');
});

test('header-builder menu element renders mega items through the same renderer', function () {
    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => [megaItem(), ['label' => 'وبلاگ', 'url' => '/blog', 'children' => []]]]);
    $html = bs_render_topbar_element(['id' => 'x', 'type' => 'menu', 'menu' => 'main', 'gap' => ['top' => '', 'right' => '', 'bottom' => '', 'left' => '', 'unit' => 'px', 'linked' => true]], null, null, 'سایت');

    expect($html)->toContain(MegaMenu::renderNavItem(megaItem()))->toContain('>وبلاگ</a>');
});

test('the live homepage renders the mega menu in the default navbar', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => [megaItem()]]);

    $this->get('/')->assertOk()
        ->assertSee('<div class="dropdown-menu bs-mega-menu">', false)
        ->assertSee('var BSC_MEGA_DELAY = false', false);
});
