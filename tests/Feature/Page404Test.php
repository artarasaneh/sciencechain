<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\Page404;

/**
 * «عمومی ‹ صفحه خطا ۴۰۴» ‹ «برگه ۴۰۴» (App\Support\Page404) — ۲۰۲۶-۱۰-۱۵.
 */

function p404Theme(): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
}

function p404Admin($test): void
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('the migration creates a draft «۴۰۴» page and selects it, with the old default look', function () {
    p404Theme();
    $page = Page::where('slug', 'page-404')->first();
    expect($page)->not->toBeNull()
        ->and($page->status)->toBe('draft')
        ->and(Setting::get(Page404::SETTING))->toBe('page:' . $page->id);

    $html = $this->get('/no-such-address-xyz')->assertNotFound()->getContent();
    expect($html)->toContain('صفحه‌ی موردنظر پیدا نشد')->not->toContain('id="bs404Description"');
});

test('a chosen page (even a draft) is shown for every broken link with a real 404 status', function () {
    p404Theme();
    $page = Page::create(['title' => 'گم شدی', 'slug' => 'lost-' . uniqid(), 'content' => '<p>محتوای ۴۰۴ دلخواه</p>', 'status' => 'draft']);
    Setting::set(Page404::SETTING, 'page:' . $page->id);

    $html = $this->get('/no-such/deep-path-xyz')->assertNotFound()->getContent();
    expect($html)->toContain('محتوای ۴۰۴ دلخواه')->not->toContain('id="bs404Description"');
});

test('«پیش‌فرض قالب» (empty) and a deleted page fall back to the theme 404', function () {
    p404Theme();
    Setting::set(Page404::SETTING, '');
    expect($this->get('/no-such-xyz')->assertNotFound()->getContent())->toContain('id="bs404Description"');

    $page = Page::create(['title' => 'x', 'slug' => 'gone-' . uniqid(), 'content' => '<p>P404-DELETED-MARKER</p>', 'status' => 'published']);
    Setting::set(Page404::SETTING, 'page:' . $page->id);
    $page->delete();
    expect($this->get('/no-such-xyz')->assertNotFound()->getContent())->toContain('id="bs404Description"')->not->toContain('P404-DELETED-MARKER');
});

test('the chosen page\'s own address is a 404 too and it is left out of the sitemap', function () {
    p404Theme();
    $page = Page::create(['title' => 'گم شدی', 'slug' => 'lost-direct', 'content' => '<p>محتوای ۴۰۴ دلخواه</p>', 'status' => 'published']);
    Setting::set(Page404::SETTING, 'page:' . $page->id);

    expect($this->get('/lost-direct')->assertNotFound()->getContent())->toContain('محتوای ۴۰۴ دلخواه');
    expect($this->get('/sitemap-pages.xml')->assertOk()->getContent())->not->toContain('lost-direct');

    Setting::set(Page404::SETTING, '');
    $this->get('/lost-direct')->assertOk();
});

test('the unpublished preview choice (bsc_404_page) works only for admins', function () {
    p404Theme();
    Setting::set(Page404::SETTING, '');
    $page = Page::create(['title' => 'p', 'slug' => 'prev-' . uniqid(), 'content' => '<p>پیش‌نمایش ۴۰۴</p>', 'status' => 'draft']);
    $url = '/__bsc-404-preview__?bsc_404_page=page:' . $page->id;

    expect($this->get($url)->assertNotFound()->getContent())->not->toContain('پیش‌نمایش ۴۰۴');
    p404Admin($this);
    expect($this->get($url)->assertNotFound()->getContent())->toContain('پیش‌نمایش ۴۰۴');
});

test('publishing «برگه ۴۰۴» from the customizer stores it and «پیش‌فرض قالب» clears it', function () {
    p404Theme();
    p404Admin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];

    $this->postJson($url, $base + ['page_404_page' => 'page:7'])->assertOk();
    expect(Setting::get(Page404::SETTING))->toBe('page:7');
    $this->postJson($url, $base + ['page_404_page' => ''])->assertOk();
    expect(Setting::get(Page404::SETTING))->toBe('');
    $this->postJson($url, $base + ['page_404_page' => 'evil'])->assertStatus(422);
});



test('a broken multi-segment address gets the theme 404 too (not the old core one)', function () {
    p404Theme();
    Setting::set(Page404::SETTING, '');
    $html = $this->get('/no/such/deep-xyz')->assertNotFound()->getContent();
    expect($html)->toContain('id="bs404Description"')->not->toContain('not-found__404');
});


