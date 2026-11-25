<?php

use App\Models\Module;
use App\Models\Page;
use Modules\Seo\Models\SeoRedirect;
use Modules\Seo\Support\RedirectService;

/**
 * گزارش سئوی ۴ آذر ۱۴۰۵، بند ۱ و ۲ — آدرس‌های بازمانده‌ی سایت وردپرسی/بوتبل:
 * migration ‏2026_11_25_100010 قانون‌های ۴۱۰ خانوادگی/دقیق و ۳۰۱ یک‌پرشی را در جدول ریدایرکت می‌نویسد.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    foreach (['2026_11_09_100001_create_seo_meta_table.php', '2026_11_09_100002_create_seo_redirects_and_404_tables.php'] as $m) {
        (require base_path('modules/Seo/Database/Migrations/' . $m))->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

/**
 * اجرای migration قوانین (بعد از هر آماده‌سازی دلخواه تست).
 * قانون‌ها فقط روی artarasaneh.com اجرا می‌شوند (نه هر نصب ArtaCMS) ⇒ میزبان را همان می‌گذاریم.
 */
function lgSeed(): void
{
    config(['app.url' => 'https://artarasaneh.com']);
    (require base_path('modules/Seo/Database/Migrations/2026_11_25_100010_seed_legacy_url_rules.php'))->up();
    RedirectService::flush();
}

test('WordPress families and date archives answer 410, not a soft 404 to the home page', function () {
    lgSeed();

    foreach (['/wp-content/uploads/2019', '/wp-includes/fonts', '/wp-admin/profile.php', '/academy/wp-content/x.jpg',
        '/2022/05/23', '/2019', '/portfolio-tag/logo', '/project-category/web', '/xmlrpc.php'] as $path) {
        expect($this->get($path)->status())->toBe(410, $path);
    }
});

test('old Persian and English slugs get one 301 hop to the matching page (Arabic yeh/kaf too)', function () {
    lgSeed();

    $this->get('/questions-about-click-ads')->assertStatus(301)->assertRedirect(url('/what-is-ppc-in-marketing'));
    $this->get('/site-design-company')->assertStatus(301)->assertRedirect(url('/buy-site'));

    $fa = '/آموزش-استفاده-از-فونت-اوسام';
    $ar = strtr($fa, ["\u{06CC}" => "\u{064A}", "\u{06A9}" => "\u{0643}"]);
    foreach ([$fa, $ar] as $path) {
        $this->get('/' . rawurlencode(ltrim($path, '/')))->assertStatus(301)
            ->assertRedirect(url('/teaching-using-the-ossam-font'));
    }
});

test('live pages are untouched and 301 targets do not chain', function () {
    Page::create(['title' => 'آموزش فونت اوسام', 'slug' => 'teaching-using-the-ossam-font', 'content' => 'x', 'status' => 'published']);
    Page::create(['title' => 'درباره ما', 'slug' => 'about', 'content' => 'x', 'status' => 'published']);
    lgSeed();

    $this->get('/teaching-using-the-ossam-font')->assertOk();   // مقصد ۳۰۱ خودش ۲۰۰ است (بدون زنجیره)
    $this->get('/about')->assertOk();
});

test('existing wrong rules in those families become 410 and permanent 302s become 301', function () {
    // ردیف‌های قدیمیِ ساخته‌شده در انتقال: ریدایرکت به صفحه‌ی اصلی/بی‌ربط = soft 404 از نگاه گوگل
    SeoRedirect::create(['source' => '/wp-includes/text/diff', 'match_type' => 'exact', 'target' => '/buy-company-site', 'status_code' => 301]);
    SeoRedirect::create(['source' => '/2023/05/30', 'match_type' => 'exact', 'target' => '/', 'status_code' => 301]);
    SeoRedirect::create(['source' => '/post-template', 'match_type' => 'exact', 'target' => '/', 'status_code' => 302]);
    SeoRedirect::create(['source' => '/wp-news-application', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);
    lgSeed();

    expect(SeoRedirect::where('source', '/wp-includes/text/diff')->first()->status_code)->toBe(410)
        ->and(SeoRedirect::where('source', '/2023/05/30')->first()->status_code)->toBe(410)
        ->and(SeoRedirect::where('source', '/post-template')->first()->status_code)->toBe(301)
        // نامکِ واقعی که فقط با wp- شروع می‌شود دست نمی‌خورد
        ->and(SeoRedirect::where('source', '/wp-news-application')->first()->status_code)->toBe(301);
});

test('running the migration twice changes nothing more (idempotent)', function () {
    lgSeed();
    $count = SeoRedirect::count();
    lgSeed();

    expect(SeoRedirect::count())->toBe($count);
});

test('other ArtaCMS installs get none of these rules (they are artarasaneh.com data)', function () {
    config(['app.url' => 'https://example.com']);
    (require base_path('modules/Seo/Database/Migrations/2026_11_25_100010_seed_legacy_url_rules.php'))->up();
    RedirectService::flush();

    expect(SeoRedirect::count())->toBe(0)
        ->and($this->get('/wp-content/uploads/2019')->status())->not->toBe(410);
});
