<?php

use App\Models\Page;
use App\Models\Setting;

/**
 * «سربرگ ‹ سربرگ (الگوی دلخواه)» (بوت‌استرپ کاستومایزر) — audit ۲۰۲۶-۱۰-۱۶.
 */

test('Debugbar never injects its widget into the live-preview fragments (/_bsc/*)', function () {
    // 🐛 با APP_DEBUG=true ویجت Debugbar (~۳۲KB) به پاسخ /_bsc/page/{id} اضافه می‌شد ⇒ برگه‌ی پیش‌نویس/حذف‌شده
    // در پیش‌نمایش «غیرخالی» دیده می‌شد و سربرگ پیش‌فرض پنهان می‌شد (روی سایت واقعی نه).
    expect(config('debugbar.except'))->toContain('_bsc/*');
});

test('a draft page chosen as the header pattern renders nothing and keeps the default header (site + preview endpoint)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $draft = Page::create(['title' => 'D', 'slug' => 'd-pattern', 'content' => '<div>DRAFT-PATTERN</div>', 'status' => 'draft']);
    $pub = Page::create(['title' => 'P', 'slug' => 'p-pattern', 'content' => '<div>PUB-PATTERN</div>', 'status' => 'published']);

    Setting::set('bootstrap_theme_header_pattern_select', 'page:' . $draft->id);
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->not->toContain('DRAFT-PATTERN')->toContain('<div id="bsHdrDefault" class="bs-pat-default ">');
    expect($this->get('/_bsc/page/' . $draft->id)->assertOk()->getContent())->toBe('');

    Setting::set('bootstrap_theme_header_pattern_select', 'page:' . $pub->id);
    app(\App\Support\SettingsMemo::class)->flush();
    $html = $this->get('/')->assertOk()->getContent();
    expect($html)->toContain('PUB-PATTERN')->toContain('<div id="bsHdrDefault" class="bs-pat-default d-lg-none">');
});

test('the pattern dropdowns label draft pages «(پیش‌نویس)» (they never render on the site)', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = \App\Models\User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $draft = Page::create(['title' => 'الگوی‌پیش‌نویس', 'slug' => 'pat-draft', 'content' => 'x', 'status' => 'draft']);
    $pub = Page::create(['title' => 'الگوی‌منتشرشده', 'slug' => 'pat-pub', 'content' => 'x', 'status' => 'published']);

    $html = $this->actingAs($admin)->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();
    expect($html)->toContain('<option value="page:' . $draft->id . '">الگوی‌پیش‌نویس (پیش‌نویس)</option>')
        ->toContain('<option value="page:' . $pub->id . '">الگوی‌منتشرشده</option>');
    // داده‌ی همون دراپ‌داون‌ها برای نسخه‌ی JS (renderPatternOptionsJs) وضعیت رو هم داره
    expect($html)->toContain('"status":"draft"');
});
