<?php

use App\Models\Module;
use App\Models\User;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Support\RedirectService;

/**
 * ماژول سئو ‹ خطاهای ۴۰۴ (۲۰۲۶-۱۱-۱۵): جداکردن «اسکن ربات/هکر» از «لینک شکسته‌ی واقعی».
 * نمونه‌ها از لاگ واقعی artarasaneh.com گرفته شده‌اند (۵۶۴ ردیف در یک روز).
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.3.0', 'status' => 'active', 'path' => 'modules/Seo']);
    foreach ([
        '2026_11_09_100001_create_seo_meta_table.php',
        '2026_11_09_100002_create_seo_redirects_and_404_tables.php',
        '2026_11_14_100005_add_is_active_to_seo_redirects_table.php',
        '2026_11_15_100007_add_is_probe_to_seo_404_logs_table.php',
    ] as $m) {
        (require base_path('modules/Seo/Database/Migrations/' . $m))->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

function pbAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('real scan URLs from the live log are detected as probes', function (string $path) {
    expect(RedirectService::isProbe(RedirectService::normalize($path)))->toBeTrue();
})->with([
    '/llw.php', '/this_is_a_new_hello_world.php', '/krs.php', '/bless241.php', '/300_n.php',
    '/gg.php', '/ws.php', '/fferr.php', '/buy.php', '/xwpg.php',
    '/wp-content/plugins/hellopress/wp_filemanager.php',
    '/wp-admin/install.php', '/wp-login.php', '/xmlrpc.php', '/.env', '/.git/config',
    '/phpmyadmin/index.php', '/vendor/phpunit/phpunit/src/Util/PHP/eval-stdin.php',
    '/administrator/index.php', '/shell.php', '/backup.sql',
]);

test('real broken links from the live log are NOT treated as probes', function (string $path) {
    expect(RedirectService::isProbe(RedirectService::normalize($path)))->toBeFalse();
})->with([
    '/gen-z',                          // ارجاع‌دهنده: artarasaneh.ir
    '/inbound-vs-outbound-marketing',  // ارجاع‌دهنده: artarasaneh.ir
    '/blockchain',
    '/public/seo-educational-articles',
    '/files', '/images', '/مقاله-قدیمی', '/blog/some-post',
]);

test('a logged 404 is flagged, and probes never crowd out real broken links', function () {
    RedirectService::log404('/llw.php', null);
    RedirectService::log404('/gen-z', 'https://artarasaneh.ir/');

    expect(Seo404Log::where('path', '/llw.php')->value('is_probe'))->toBeTrue()
        ->and(Seo404Log::where('path', '/gen-z')->value('is_probe'))->toBeFalse();

    // یک ۴۰۴ واقعیِ قدیمی که قبلاً قربانیِ سقف می‌شد
    Seo404Log::where('path', '/gen-z')->update(['last_seen_at' => now()->subYear()]);

    // بیش از سقفِ اسکن، همه با بازدید تازه‌تر از لینک واقعی
    for ($i = 0; $i < RedirectService::PROBE_LIMIT + 20; $i++) {
        RedirectService::log404('/scan-' . $i . '.php', null);
    }

    expect(Seo404Log::where('is_probe', true)->count())->toBeLessThanOrEqual(RedirectService::PROBE_LIMIT)
        ->and(Seo404Log::where('path', '/gen-z')->exists())->toBeTrue(); // لینک واقعی زنده ماند
});

test('the page separates the two tabs and hides the redirect link for probes', function () {
    RedirectService::log404('/llw.php', null);
    RedirectService::log404('/gen-z', 'https://artarasaneh.ir/');

    $real = $this->actingAs(pbAdmin())->get(route('admin.seo.404'))->assertOk()->getContent();
    expect($real)->toContain('/gen-z')->not->toContain('/llw.php');

    $probe = $this->get(route('admin.seo.404', ['tab' => 'probe']))->assertOk()->getContent();
    expect($probe)->toContain('/llw.php')
        ->toContain('اینها لینک شکسته نیستند')
        // برای اسکن ربات پیشنهاد ریدایرکت داده نمی‌شود
        ->not->toContain(route('admin.seo.redirects', ['source' => '/llw.php']));
});

test('only the bot scans can be cleared, leaving real broken links untouched', function () {
    RedirectService::log404('/llw.php', null);
    RedirectService::log404('/wp-login.php', null);
    RedirectService::log404('/gen-z', 'https://artarasaneh.ir/');

    $this->actingAs(pbAdmin())->delete(route('admin.seo.404.clear'), ['only' => 'probe'])->assertRedirect();

    expect(Seo404Log::where('is_probe', true)->count())->toBe(0)
        ->and(Seo404Log::where('path', '/gen-z')->exists())->toBeTrue();

    $this->delete(route('admin.seo.404.clear'))->assertRedirect();
    expect(Seo404Log::count())->toBe(0);
});

test('existing rows are classified when the migration runs on a log that is already full of scans', function () {
    // شبیه‌سازی هاست کاربر: لاگ از قبل پر است و ستون is_probe تازه اضافه می‌شود
    (require base_path('modules/Seo/Database/Migrations/2026_11_15_100007_add_is_probe_to_seo_404_logs_table.php'))->down();
    foreach (['/llw.php', '/wp-content/plugins/x/wp_filemanager.php', '/gen-z'] as $p) {
        Seo404Log::insert(['path' => $p, 'path_hash' => sha1($p), 'hits' => 3, 'first_seen_at' => now(), 'last_seen_at' => now()]);
    }

    (require base_path('modules/Seo/Database/Migrations/2026_11_15_100007_add_is_probe_to_seo_404_logs_table.php'))->up();

    expect(Seo404Log::where('path', '/llw.php')->value('is_probe'))->toBeTrue()
        ->and(Seo404Log::where('path', '/wp-content/plugins/x/wp_filemanager.php')->value('is_probe'))->toBeTrue()
        ->and(Seo404Log::where('path', '/gen-z')->value('is_probe'))->toBeFalse();
});

test('javascript fragments picked up by a bad crawler are classified as bot noise', function (string $path) {
    expect(RedirectService::isProbe(RedirectService::normalize($path)))->toBeTrue();
})->with([
    // عین ردیف‌های لاگ زنده‌ی artarasaneh.com — همه از ویجت «منوی ناوبری»
    '/projects/);});}}root.queryselectorall(',
    '/projects/):icon.getattribute(',
    '/projects/,on);drawer.setattribute(',
    '/projects/));});drawer.queryselectorall(',
    '/projects/))setd(false);});window.matchmedia(',
    '/tag/);});}}root.queryselectorall(',
    '/tag/,on);drawer.setattribute(',
    '/tag/))setd(false);});window.matchmedia(',
    // تلاش تزریق فرمان از همان لاگ
    '/x$(echo${ifs}rj0nl3zhci93d3cvbmv4dgnsb3vk',
    // نمونه‌های دیگر از همین خانواده
    '/foo"bar',
    '/a<script>',
    '/b|c',
    '/d`e`',
    '/x[data-nm-toggle]',
]);

test('real URLs of this site are never mistaken for code', function (string $path) {
    expect(RedirectService::isProbe(RedirectService::normalize($path)))->toBeFalse();
})->with([
    '/podcast',
    '/seo-educational-articles',
    '/teams/آقای-سجاد-رفیعی',
    '/what-is-ethereum-hard-fork',
    '/academy/product-category/برنامه-نویسی/page/2',
    '/رتبه-الکسا-چیست؟',                      // «؟» در نامک واقعی دیده شده
    '/motion-graphic-price-graphic-design',
    '/public/index.php/podcast',               // پیشوند اشتباه ولی آدرس واقعی
    '/tag/javascript',
    '/projects/touchvitrine',
]);

test('the migration moves already-logged code fragments out of the real tab', function () {
    foreach ([
        ['/tag/);});}}root.queryselectorall(', true],
        ['/projects/):icon.getattribute(', true],
        ['/gen-z', false],                       // لینک شکسته‌ی واقعی — باید بماند
        ['/how-to-do-email-marketing', false],
    ] as [$path, $_]) {
        Seo404Log::insert(['path' => $path, 'path_hash' => sha1($path), 'is_probe' => false,
            'hits' => 4, 'first_seen_at' => now(), 'last_seen_at' => now()]);
    }
    expect(Seo404Log::where('is_probe', false)->count())->toBe(4); // قبل از migration همه «واقعی»اند

    (require base_path('modules/Seo/Database/Migrations/2026_11_21_100009_reclassify_code_like_404_logs.php'))->up();

    expect(Seo404Log::where('is_probe', true)->count())->toBe(2)
        ->and(Seo404Log::where('path', '/gen-z')->value('is_probe'))->toBeFalse()
        ->and(Seo404Log::where('path', '/how-to-do-email-marketing')->value('is_probe'))->toBeFalse();
});
