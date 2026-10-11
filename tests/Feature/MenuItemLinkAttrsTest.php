<?php

use App\Models\Menu;
use App\Models\User;
use App\Support\MegaMenu;

/**
 * «فهرست‌ها» ‹ خصوصیات پیشرفته‌ی هر آیتم منو — «هدف پیوند» (باگ: ذخیره می‌شد ولی
 * هیچ‌جا رندر نمی‌شد)، «صفت عنوان» و «کلاس CSS» (فیچر جدید، قبلاً دکوراتیو بودن).
 * «XFN»/«توضیح» به دستور صریح کاربر حذف شدن (بدون معادل داده‌ای واقعی، بدون
 * مصرف دیگه در پروژه). منبع واحد رندر: bs_menu_link_attrs() در app/helpers.php،
 * آینه‌ی JS: bscMenuLinkAttrs() در layouts/app.blade.php قالب.
 */
function mlaAdmin(): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    return $admin;
}

test('title_attr and css_class are sanitized and kept only when non-empty', function () {
    $menu = Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => []]);
    $items = [[
        'label' => 'خانه', 'url' => '/', 'target' => '_blank',
        'title_attr' => '<b>برو</b> خانه"><script>', 'css_class' => 'my-item!!! --fancy__2',
        'children' => [['label' => 'زیر', 'url' => '/z', 'title_attr' => '   ', 'css_class' => '', 'children' => []]],
    ]];

    $this->actingAs(mlaAdmin())->putJson(route('admin.menus.items.update', $menu), ['items' => $items])->assertOk();

    $saved = $menu->fresh()->items;
    expect($saved[0]['target'])->toBe('_blank')
        ->and($saved[0]['title_attr'])->toBe('برو خانه">')
        ->and($saved[0]['css_class'])->toBe('my-item --fancy__2')
        ->and($saved[0]['children'][0])->not->toHaveKey('title_attr')->not->toHaveKey('css_class');
});

test('bs_menu_link_attrs merges the base class with the custom one and adds target/title only when set', function () {
    expect(bs_menu_link_attrs(['label' => 'x'], 'nav-link'))->toBe(' class="nav-link"')
        ->and(bs_menu_link_attrs([], ''))->toBe('')
        ->and(bs_menu_link_attrs(['css_class' => 'extra'], 'nav-link'))->toBe(' class="nav-link extra"')
        ->and(bs_menu_link_attrs(['target' => '_blank'], 'nav-link'))->toBe(' class="nav-link" target="_blank" rel="noopener noreferrer"')
        ->and(bs_menu_link_attrs(['title_attr' => 'سلام']))->toBe(' title="سلام"')
        ->and(bs_menu_link_attrs(['target' => '_self']))->toBe('');
});

test('the bar menu element renders target, title and the custom class on every item shape', function () {
    Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => [
        ['label' => 'ساده', 'url' => '/a', 'target' => '_blank', 'title_attr' => 'راهنما', 'css_class' => 'vip', 'children' => []],
        ['label' => 'والد', 'url' => '/p', 'css_class' => 'top', 'children' => [
            ['label' => 'فرزند', 'url' => '/c', 'target' => '_blank', 'children' => []],
        ]],
    ]]);
    \Illuminate\Support\Facades\Cache::flush();

    $html = bs_render_topbar_element(['type' => 'menu'], null, null, 'سایت');

    expect($html)->toContain('<a href="/a" class="nav-link vip" target="_blank" rel="noopener noreferrer" title="راهنما">')
        ->toContain('<a href="/p" class="nav-link dropdown-toggle top" role="button"')
        ->toContain('<a href="/c" class="dropdown-item" target="_blank" rel="noopener noreferrer">');
});

test('mega menu nav item, column titles and links all go through bs_menu_link_attrs', function () {
    $item = [
        'label' => 'محصولات', 'url' => '/shop', 'mega' => true, 'mega_columns' => 2, 'css_class' => 'mega-top',
        'children' => [
            ['label' => 'موبایل', 'url' => '/c/mobile', 'target' => '_blank', 'children' => [
                ['label' => 'سامسونگ', 'url' => '/c/samsung', 'title_attr' => 'برند', 'children' => []],
            ]],
        ],
    ];

    expect(MegaMenu::renderNavItem($item))->toContain('<a href="/shop" class="nav-link dropdown-toggle mega-top" role="button"')
        ->and(MegaMenu::panelInner($item))->toContain('<a href="/c/mobile" class="bs-mega-title" target="_blank" rel="noopener noreferrer">موبایل</a>')
        ->toContain('<a href="/c/samsung" class="dropdown-item bs-mega-link" title="برند">سامسونگ</a>')
        ->and(MegaMenu::renderMobileChildren($item))->toContain('<a href="/c/mobile" class="d-block py-1 text-decoration-none fw-semibold bs-mm-sub" target="_blank" rel="noopener noreferrer">موبایل</a>');
});

test('the standalone admin/menus edit page exposes title_attr and css_class inputs and saves them through the same route', function () {
    $menu = Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => []]);

    $this->actingAs(mlaAdmin())->get(route('admin.menus.edit', $menu))->assertOk()
        ->assertSee('data-testid="menu-item-title-attr"', false)
        ->assertSee('data-testid="menu-item-css-class"', false);

    // همون AJAX که menuItemsManager()ی Alpine این صفحه صدا می‌زنه — طبق تست‌های
    // بالا، UpdateMenuItemsRequest یکسانه، پس این صفحه هم واقعی ذخیره می‌کنه.
    $this->actingAs(mlaAdmin())->putJson(route('admin.menus.items.update', $menu), ['items' => [
        ['label' => 'آیتم', 'url' => '/x', 'title_attr' => 'راهنما', 'css_class' => 'vip', 'children' => []],
    ]])->assertOk();

    expect($menu->fresh()->items[0])->toMatchArray(['title_attr' => 'راهنما', 'css_class' => 'vip']);
});

test('the live homepage opens a target=_blank menu item in a new tab', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => [
        ['label' => 'بیرونی', 'url' => 'https://example.com', 'target' => '_blank', 'css_class' => 'external-link', 'children' => []],
    ]]);

    $this->get('/')->assertOk()
        ->assertSee('<a href="https://example.com" class="nav-link external-link" target="_blank" rel="noopener noreferrer">', false);
});
