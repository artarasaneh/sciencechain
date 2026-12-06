<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Modules\Seo\Models\SeoRedirect;

/**
 * قانون پیشنهادی برای هر نصب cPanel که `public_html` میان‌بُر به `public` است:
 * کل خانواده‌ی `/public/...` با دو ریدایرکت «شروع با».
 * داده از لاگ ۴۰۴ یک سایت زنده (۸۴۸ ردیف در دو روز) گرفته شده.
 *
 * ⚠️ فایل CSV عمداً fixture تست است (`tests/Fixtures/seo/`)، نه مستند سایت: از
 * ۲۰۲۶-۱۲-۰۷ فایل‌های ریشه‌ی یک سایت مشخص در ریپوی خودش است، نه در هسته.
 * BOM ابتدای فایل بخشی از تست است — واردکننده باید با آن هم کار کند.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.4.4', 'status' => 'active', 'path' => 'modules/Seo']);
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

test('the sample CSV imports cleanly through the admin importer', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $csv = file_get_contents(base_path('tests/Fixtures/seo/redirects-public.csv'));

    $this->actingAs($admin)->post(route('admin.seo.redirects.import'), [
        'file' => UploadedFile::fake()->createWithContent('redirects-public.csv', $csv),
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.seo.redirects'));

    expect(SeoRedirect::count())->toBe(2)
        ->and(SeoRedirect::where('source', '/public')->value('match_type'))->toBe('prefix')
        ->and(SeoRedirect::where('source', '/public')->value('status_code'))->toBe(301)
        ->and(SeoRedirect::where('source', '/public/index.php')->value('match_type'))->toBe('prefix');
});

test('real 404 paths from the live log land on the right page', function (string $from, string $to) {
    SeoRedirect::create(['source' => '/public/index.php', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);
    SeoRedirect::create(['source' => '/public', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);

    $this->get($from)->assertStatus(301)->assertRedirect(url($to));
})->with([
    ['/public/index.php/podcast', '/podcast'],
    ['/public/index.php/buy-company-site', '/buy-company-site'],
    ['/public/index.php/solana-token-programming', '/solana-token-programming'],
    ['/public/index.php/website-design-educational-articles', '/website-design-educational-articles'],
    ['/public/what-is-ethereum-hard-fork', '/what-is-ethereum-hard-fork'],
    ['/public/motion-graphic-price-graphic-design', '/motion-graphic-price-graphic-design'],
    ['/public/ai-powered-ui-design', '/ai-powered-ui-design'],
    ['/public/hyperledger-fabric-training-part-1', '/hyperledger-fabric-training-part-1'],
    ['/public/seo-educational-articles', '/seo-educational-articles'],
    // مسیر چندبخشی و فارسی (اعضای تیم)
    ['/public/teams/%D8%A2%D9%82%D8%A7%DB%8C-%D8%B3%D8%AC%D8%A7%D8%AF-%D8%B1%D9%81%DB%8C%D8%B9%DB%8C', '/teams/آقای-سجاد-رفیعی'],
    // فایل دانلودی با حروف بزرگ (رفع ۱.۴.۴)
    ['/public/word/Sample-contract-site.docx', '/word/Sample-contract-site.docx'],
]);

test('the longer rule wins, so /public/index.php never leaves index.php behind', function () {
    SeoRedirect::create(['source' => '/public', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);
    SeoRedirect::create(['source' => '/public/index.php', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);

    // ترتیب ساخت عمداً برعکس است: نقشه باید بلندترین پیشوند را اول بسنجد
    $this->get('/public/index.php/podcast')->assertStatus(301)->assertRedirect(url('/podcast'));
});

test('a real page whose slug merely starts with "public" is NOT caught', function () {
    // خطر واقعی یک قانون پیشوندی: /public-relations نباید قربانی شود
    Page::create(['title' => 'روابط عمومی', 'slug' => 'public-relations', 'content' => 'x', 'status' => 'published']);
    SeoRedirect::create(['source' => '/public', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);

    $this->get('/public-relations')->assertOk();          // دست‌نخورده
    $this->get('/public')->assertStatus(301);             // خودِ /public ریدایرکت می‌شود
    $this->get('/publications')->assertNotFound();        // بی‌ربط، ریدایرکت نمی‌شود
});

test('the query string survives the redirect', function () {
    SeoRedirect::create(['source' => '/public', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);

    // ⚠️ Symfony پارامترها را مرتب می‌کند، پس ترتیب تضمینی نیست — مهم این است که هیچ‌کدام گم نشوند
    $location = $this->get('/public/podcast?utm_source=google&utm_medium=cpc')->assertStatus(301)
        ->headers->get('Location');

    expect($location)->toStartWith(url('/podcast') . '?')
        ->toContain('utm_source=google')
        ->toContain('utm_medium=cpc');
});
