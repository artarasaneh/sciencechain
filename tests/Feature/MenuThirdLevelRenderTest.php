<?php

use App\Models\Menu;
use App\Models\Setting;
use App\Models\User;

/**
 * «فهرست‌ها» — audit دوم، ۲۰۲۶-۱۰-۱۷. باگ باز شناخته‌شده (CLAUDE.md، تصمیم کاربر ۲۰۲۶-۱۰-۱۶: در مرحله‌ی
 * «فهرست‌ها» رفع شود) با دو بخش:
 * ۱) navbar پیش‌فرض سربرگ (components/theme/header.blade.php، هم دسکتاپ هم آفکانواس موبایل) فقط ۲ سطح
 *    منو رندر می‌کرد — سطح سوم کلاً گم می‌شد.
 * ۲) سطح سوم المان «منو» (نوارهای سربرگ/پاورقی) در ناحیه‌ی چپ نوار با همون جهت پیش‌فرض
 *    (inset-inline-start:100%) تا ۱۴۳px از لبه‌ی چپ صفحه بیرون می‌زد (اندازه‌گیری واقعی Playwright).
 */
function mtlAdmin(): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    return $admin;
}

function mtlThreeLevelItems(): array
{
    return [[
        'label' => 'سطح۱', 'url' => '#', 'children' => [
            ['label' => 'سطح۲', 'url' => '#', 'children' => [
                ['label' => 'سطح۳', 'url' => '/level3-target', 'children' => []],
            ]],
        ],
    ]];
}

test('the default navbar (desktop) now renders a real third-level menu item', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => mtlThreeLevelItems()]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('سطح۱')->toContain('سطح۲')
        ->and($html)->toContain('>سطح۳<')
        ->and($html)->toContain('bsc-el-level3');
});

test('the mobile offcanvas menu now renders a real third-level menu item', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Menu::create(['name' => 'اصلی', 'location' => 'main_menu', 'items' => mtlThreeLevelItems()]);

    $html = $this->get('/')->assertOk()->getContent();

    $mmStart = strpos($html, 'bs-mm-list');
    expect($mmStart)->not->toBeFalse();
    $mmSection = substr($html, $mmStart, 3000);
    expect($mmSection)->toContain('سطح۱')->toContain('سطح۲')->toContain('سطح۳');
});

test('the third-level flyout of a left-zone bar menu element is flipped away from the page edge', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_header_bottom_left', json_encode([['type' => 'menu', 'menu' => 'main']], JSON_UNESCAPED_UNICODE));

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('.bsc-bottombar-left .bsc-el-level3')
        ->and($html)->toContain('inset-inline-end: 100%');
});

/**
 * 🐛 رفع شد: «برچسب» بدون maxlength سمت کلاینت (سرور حداکثر ۲۵۵ کاراکتر، با ۴۲۲ واقعی رد می‌شود) ⇒
 * تایپ بیش از حد و ذخیره باعث ۴۲۲ و پیام خطا می‌شد (بدون از دست رفتن داده‌ی DB، چون منو مستقیم با
 * هر ویرایش ذخیره می‌شود، نه یک انتشار سراسری).
 */
test('publishing a menu item with a label longer than 255 chars 422s with the real server message', function () {
    $menu = Menu::create(['name' => 'm', 'location' => 'main_menu', 'items' => [
        ['label' => 'اصلی', 'url' => '/', 'children' => []],
    ]]);

    $resp = $this->actingAs(mtlAdmin())->putJson(route('admin.menus.items.update', $menu), [
        'items' => [['label' => str_repeat('ط', 256), 'url' => '/', 'children' => []]],
    ]);

    $resp->assertStatus(422)->assertJsonValidationErrors(['items.0.label']);
    expect($menu->fresh()->items[0]['label'])->toBe('اصلی');
});
