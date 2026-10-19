<?php

use App\Models\Setting;
use App\Models\Theme;
use App\Models\User;

/**
 * «عمومی ‹ برچسب سفید» (بوت‌استرپ کاستومایزر) — هر فیلد باقی‌مانده یک اثر واقعی دارد (App\Support\WhiteLabel).
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function wlActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    \Spatie\Permission\Models\Role::findOrCreate('super-admin', 'web');
    $admin->assignRole('admin', 'super-admin'); // «به‌روزرسانی سیستم» فقط super-admin
    $test->actingAs($admin);
}

/** فیلدهای اجباری هر انتشار. */
function wlBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('footer credit: default Arta Rasaneh link, custom name with/without link', function () {
    wlActingAdmin($this);
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div id="bsWlCredit">طراحی و توسعه توسط <a href="https://artarasaneh.ir" target="_blank" rel="noopener">آرتا رسانه</a></div>');

    Setting::set('bootstrap_theme_wl_author_name', 'آژانس تست');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<div id="bsWlCredit">طراحی و توسعه توسط <span>آژانس تست</span></div>')
        ->not->toContain('rel="noopener">آرتا رسانه</a>');

    Setting::set('bootstrap_theme_wl_author_link', 'https://agency.test');
    expect($this->get('/')->getContent())->toContain('<a href="https://agency.test" target="_blank" rel="noopener">آژانس تست</a>');
});

test('author link must be http(s) and the fields round-trip (clearing works)', function () {
    wlActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    $this->postJson($url, wlBase() + ['wl_author_link' => 'javascript:alert(1)'])->assertStatus(422);

    $fields = [
        'wl_menu_icon' => '/icon.png', 'wl_theme_name' => 'قالب آژانس', 'wl_theme_description' => 'توضیح',
        'wl_theme_image' => '/shot.png', 'wl_plugin_name' => 'AgencyCMS', 'wl_author_name' => 'آژانس',
        'wl_author_link' => 'https://agency.test',
    ];
    $this->postJson($url, wlBase() + $fields)->assertOk();
    foreach ($fields as $key => $value) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe($value);
    }
    $this->postJson($url, wlBase() + array_fill_keys(array_keys($fields), ''))->assertOk();
    foreach (array_keys($fields) as $key) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe('');
    }
});

test('admin: menu icon, theme card and core name follow the white label', function () {
    wlActingAdmin($this);
    Theme::where('slug', 'bootstrap-classic')->update(['author' => 'آرتا رسانه']);

    $dash = $this->get('/admin/dashboard')->assertOk()->getContent();
    expect($dash)->toContain('🖥');
    $themes = $this->get('/admin/themes')->assertOk()->getContent();
    expect($themes)->toContain('· آرتا رسانه');
    expect($this->get('/admin/system-update')->assertOk()->getContent())->toContain('ArtaCMS v');

    Setting::set('bootstrap_theme_wl_menu_icon', '/agency-icon.png');
    Setting::set('bootstrap_theme_wl_theme_name', 'قالب "آژانس" \'من\'');
    Setting::set('bootstrap_theme_wl_theme_description', 'توضیح آژانس');
    Setting::set('bootstrap_theme_wl_theme_image', '/agency-shot.png');
    Setting::set('bootstrap_theme_wl_author_name', 'آژانس');
    Setting::set('bootstrap_theme_wl_plugin_name', 'AgencyCMS');

    $dash = $this->get('/admin/dashboard')->assertOk()->getContent();
    expect($dash)->toContain('<img src="/agency-icon.png"')->not->toContain('🖥');
    $themes = $this->get('/admin/themes')->assertOk()->getContent();
    expect($themes)->toContain(e('قالب "آژانس" \'من\''))
        ->toContain('توضیح آژانس')
        ->toContain('src="/agency-shot.png"')
        ->toContain('· آژانس')
        ->not->toContain('· آرتا رسانه');
    $update = $this->get('/admin/system-update')->assertOk()->getContent();
    expect($update)->toContain('AgencyCMS v')->not->toContain('ArtaCMS v');
});

test('panel has no dead white-label controls left', function () {
    wlActingAdmin($this);
    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->toContain('id="pbcWlAuthorName"')
        ->not->toContain('data-wl-toggle')
        ->not->toContain('pbcWlAdminConfirmation')
        ->not->toContain('pbcWlWelcomeLogo')
        ->not->toContain('pbcWlPluginDescription')
        ->not->toContain('چایلدتم');
});

test('abandoned-cart email (to the customer) shows the shop name, not ArtaCMS', function () {
    Setting::set('site_name', 'فروشگاه نمونه');
    $html = view()->file(base_path('modules/ShopAnalytics/Resources/views/admin/mail/abandoned-cart.blade.php'), ['cart' => (object) ['total_value' => 1000, 'items_count' => 2]])->render();
    expect($html)->toContain('© ' . date('Y') . ' فروشگاه نمونه — تمامی حقوق محفوظ است')->not->toContain('ArtaCMS');
});

test('footer copyright uses the site name set in the admin (not APP_NAME)', function () {
    wlActingAdmin($this);
    Setting::set('site_name', 'فروشگاه نمونه');
    expect($this->get('/')->assertOk()->getContent())->toContain('کلیه حقوق این وب‌سایت برای فروشگاه نمونه محفوظ است.');
});

/**
 * ۲۰۲۶-۱۰-۱۹ audit: «آیکون منو»/«تصویر قالب» قبلاً data-URI با سقف ~۳۰KB بودن (کلاس باگ قبلاً برای
 * لوگو/هویت سایت رفع شده بود) — حالا فایل واقعی ذخیره می‌کنن، عیناً الگوی هویت سایت/لوگو.
 */
test('white-label menu-icon/theme-image uploads store real scaled files, require auth, and reject non-images', function () {
    $menuIconUpload = '/admin/themes/bootstrap-classic/customizer/white-label-menu-icon';
    $themeImageUpload = '/admin/themes/bootstrap-classic/customizer/white-label-theme-image';

    $this->post($menuIconUpload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 10, 10)])->assertRedirect();
    wlActingAdmin($this);

    $menuIconUrl = $this->post($menuIconUpload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 2000, 2000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($menuIconUrl)->toStartWith('/uploads/branding/wl_menu_icon_');
    [$menuIconW] = getimagesize(real_public_path($menuIconUrl));
    expect($menuIconW)->toBe(256);
    @unlink(real_public_path($menuIconUrl));

    $themeImageUrl = $this->post($themeImageUpload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 2000, 2000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($themeImageUrl)->toStartWith('/uploads/branding/wl_theme_image_');
    [$themeImageW] = getimagesize(real_public_path($themeImageUrl));
    expect($themeImageW)->toBe(1200);
    @unlink(real_public_path($themeImageUrl));

    $this->post($menuIconUpload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);
    $this->post($themeImageUpload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);
});
