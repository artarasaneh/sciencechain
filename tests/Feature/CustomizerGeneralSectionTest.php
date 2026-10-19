<?php

use App\Models\Setting;
use App\Models\User;

/**
 * «عمومی» (بوت‌استرپ کاستومایزر) — باگ‌های واقعیِ audit ۲۰۲۶-۱۰-۱۵.
 */

/** ادمین واردشده + قالب بوت‌استرپ فعال. */
function genActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

/** فیلدهای اجباری هر انتشار. */
function genBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('clearing the text fields of «عمومی» really clears them (ConvertEmptyStringsToNull)', function () {
    genActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    $fields = [
        'custom_codes_css' => 'body{color:red}',
        'custom_codes_js' => 'console.log(1)',
        'custom_codes_before_head' => '<meta name="x-test" content="1">',
        'custom_codes_before_body' => '<div id="x-test"></div>',
        'page_404_description' => 'متن تست',
        'page_404_button_text' => 'دکمه تست',
        'page_loading_image' => '/loader.png',
        'share_title' => 'اشتراک‌گذاری',
    ];

    $this->postJson($url, genBase() + $fields)->assertOk();
    foreach ($fields as $key => $value) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe($value);
    }

    // رشته‌ی خالی — میدلور سراسری قبل از اعتبارسنجی null می‌کنه
    $this->postJson($url, genBase() + array_fill_keys(array_keys($fields), ''))->assertOk();
    foreach (array_keys($fields) as $key) {
        expect(Setting::get('bootstrap_theme_' . $key))->toBe('');
    }
});

test('a publish without those keys leaves them untouched', function () {
    genActingAdmin($this);
    Setting::set('bootstrap_theme_custom_codes_css', 'p{margin:0}');
    Setting::set('bootstrap_theme_page_loading_image', '/keep.png');
    $this->postJson('/admin/themes/bootstrap-classic/customizer', genBase())->assertOk();
    expect(Setting::get('bootstrap_theme_custom_codes_css'))->toBe('p{margin:0}')
        ->and(Setting::get('bootstrap_theme_page_loading_image'))->toBe('/keep.png');
});

/** یک پروژه‌ی منتشرشده برای صفحه‌ی تک پروژه. */
function genProject(): \App\Models\Project
{
    $user = User::first() ?? User::create(['name' => 'gen', 'email' => 'gen@example.test', 'password' => bcrypt('x')]);
    return \App\Models\Project::create([
        'user_id' => $user->id,
        'title' => 'پروژه اشتراک',
        'slug' => 'gen-project-' . uniqid(),
        'content' => '<p>x</p>',
        'status' => 'published',
        'published_at' => now()->subMinute(),
        'sort_order' => 1,
    ]);
}

test('«Portfolio» share type renders the share bar on single project pages, and only when checked', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $project = genProject();
    Setting::set('bootstrap_theme_share_icons_enabled', json_encode(['facebook']));

    Setting::set('bootstrap_theme_share_post_types', json_encode(['portfolio']));
    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();
    expect($html)->toContain('data-share-type="portfolio"')->toContain('data-share-key="facebook"');

    Setting::set('bootstrap_theme_share_post_types', json_encode(['post']));
    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();
    expect($html)->toContain('data-share-type="portfolio"')->not->toContain('data-share-key="facebook"');
});

test('«چاپ»/«کپی لینک» are script buttons, not new-tab links', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $project = genProject();
    Setting::set('bootstrap_theme_share_post_types', json_encode(['portfolio']));
    Setting::set('bootstrap_theme_share_icons_enabled', json_encode(['print', 'shortlink', 'telegram']));

    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();
    expect($html)->not->toContain('javascript:window.print()')
        ->toMatch('/<a href="#" role="button" class="bs-share-icon"[^>]*data-share-key="print"/')
        ->toMatch('/<a href="#" role="button" class="bs-share-icon"[^>]*data-share-key="shortlink"/')
        ->toMatch('/<a href="https:\/\/t\.me[^"]*" target="_blank"[^>]*data-share-key="telegram"/')
        ->and(substr_count($html, 'window.bsShareShowDevice = function'))->toBe(1);
});

test('«نوار کناری چسبان» targets every real sidebar, only from the lg breakpoint', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain("@media (min-width: 992px) {\n            body.bsc-sticky-sidebar :is(#bsSbMain, #bsSingleSidebar, .bs-sbl-col) { position: sticky;")
        ->not->toContain('body.bsc-sticky-sidebar [data-bs-sidebar] {');
});

test('non-sharing networks are gone, old saved choices do not break publishing, «اشتراک با گوشی» renders hidden until supported', function () {
    genActingAdmin($this);
    $project = genProject();
    Setting::set('bootstrap_theme_share_post_types', json_encode(['portfolio']));
    // انتخاب قدیمی یک سایت (قبل از ۲۰۲۶-۱۰-۱۵)
    Setting::set('bootstrap_theme_share_icons_enabled', json_encode(['instagram', 'delicious', 'telegram', 'device']));

    $panel = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($panel)->not->toContain('data-share-icon="instagram"')->not->toContain('data-share-icon="youtube"')
        ->toContain('data-share-icon="device"');
    // draft پنل از همان مقدار پاک‌شده ساخته می‌شود ⇒ انتشار رد نمی‌شود
    $this->postJson('/admin/themes/bootstrap-classic/customizer', genBase() + ['share_icons_enabled' => ['telegram', 'device']])->assertOk();
    $this->postJson('/admin/themes/bootstrap-classic/customizer', genBase() + ['share_icons_enabled' => ['instagram']])->assertStatus(422);

    Setting::set('bootstrap_theme_share_icons_enabled', json_encode(['instagram', 'telegram', 'device']));
    $html = $this->get('/projects/' . $project->slug)->assertOk()->getContent();
    expect($html)->not->toContain('data-share-key="instagram"')->toContain('data-share-key="telegram"')
        ->toMatch('/data-share-key="device" style="--bs-share-brand: #6c757d; display: none"/');
});

test('the customizer has the mobile panel/preview switch, only below 768px', function () {
    genActingAdmin($this);
    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($html)->toContain('id="pbcMobileViewToggle"')
        ->toContain('.pbc-mobile-view-toggle { display: none; }')
        ->toContain('@media (max-width: 767.98px) {');
});

/**
 * ۲۰۲۶-۱۰-۱۹ audit: «بارگذاری صفحه ‹ تصویر» قبلاً data-URI با سقف ~۳۰KB بود (کلاس باگ قبلاً برای
 * لوگو/هویت سایت رفع شده بود) — حالا فایل واقعی ذخیره می‌کند و روی سایت واقعی هم رندر می‌شود.
 */
test('page-loading image upload stores a real scaled file, requires auth, rejects non-images, and the real homepage reflects it', function () {
    $upload = '/admin/themes/bootstrap-classic/customizer/page-loading-image';
    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 10, 10)])->assertRedirect();
    genActingAdmin($this);

    $url = $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->image('i.png', 2000, 2000)], ['Accept' => 'application/json'])->assertOk()->json('url');
    expect($url)->toStartWith('/uploads/branding/page_loading_');
    [$w] = getimagesize(real_public_path($url));
    expect($w)->toBe(256);

    $this->post($upload, ['file' => \Illuminate\Http\UploadedFile::fake()->create('x.txt', 1)], ['Accept' => 'application/json'])->assertStatus(422);

    Setting::set('bootstrap_theme_page_loading_enabled', true);
    Setting::set('bootstrap_theme_page_loading_type', 'image');
    Setting::set('bootstrap_theme_page_loading_image', $url);
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('<img src="' . $url . '"');

    @unlink(real_public_path($url));
});
