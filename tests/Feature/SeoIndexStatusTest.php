<?php

use App\Models\Module;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Modules\Seo\Models\SeoIndexStatus;
use Modules\Seo\Support\GscClient;
use Modules\Seo\Support\IndexStatusService;

/**
 * ماژول سئو ‹ «وضعیت ایندکس» (۲۰۲۶-۱۱-۱۵): جمع‌آوری آدرس‌ها، دسته‌بندی پاسخ URL Inspection API،
 * اسکن تدریجی، سهمیه‌ی روزانه و پیوند ابزار بازرسی. همه‌ی تماس‌های شبکه fake هستند.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.2.0', 'status' => 'active', 'path' => 'modules/Seo']);
    foreach ([
        '2026_11_09_100001_create_seo_meta_table.php',
        '2026_11_09_100002_create_seo_redirects_and_404_tables.php',
        '2026_11_14_100005_add_is_active_to_seo_redirects_table.php',
        '2026_11_15_100006_create_seo_index_statuses_table.php',
    ] as $m) {
        (require base_path('modules/Seo/Database/Migrations/' . $m))->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

function isAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

/** اتصال جعلی: کلید خصوصی واقعی تولید می‌شود تا امضای JWT واقعاً اجرا شود. */
function isConnect(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);
    GscClient::saveCredentials(json_encode([
        'client_email' => 'bot@proj.iam.gserviceaccount.com',
        'private_key'  => $pem,
        'token_uri'    => 'https://oauth2.googleapis.com/token',
    ]), 'sc-domain:example.com');
}

test('the response from Google is mapped to the right bucket', function (string $verdict, string $coverage, string $indexing, string $expected) {
    expect(GscClient::bucket($verdict, $coverage, $indexing))->toBe($expected);
})->with([
    ['PASS', 'Submitted and indexed', 'INDEXING_ALLOWED', 'indexed'],
    ['PASS', 'Indexed, not submitted in sitemap', 'INDEXING_ALLOWED', 'indexed'],
    ['NEUTRAL', 'Crawled - currently not indexed', 'INDEXING_ALLOWED', 'crawled_not_indexed'],
    ['NEUTRAL', 'Discovered - currently not indexed', 'INDEXING_ALLOWED', 'discovered_not_indexed'],
    ['PASS', 'Duplicate without user-selected canonical', 'INDEXING_ALLOWED', 'duplicate'],
    ['FAIL', 'Excluded by ‘noindex’ tag', 'BLOCKED_BY_META_TAG', 'excluded'],
    ['PASS', '', 'INDEXING_ALLOWED', 'indexed'],   // verdict معتبر است حتی وقتی گوگل متن وضعیت نداده
    ['', '', '', 'unknown'],                        // هنوز بررسی نشده
]);

test('only published, indexable content is collected and synced', function () {
    $author = User::factory()->create();
    $live   = Post::create(['user_id' => $author->id, 'title' => 'زنده', 'slug' => 'live-post', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
    Post::create(['user_id' => $author->id, 'title' => 'پیش‌نویس', 'slug' => 'draft-post', 'content' => 'x', 'status' => 'draft']);
    $hidden = Post::create(['user_id' => $author->id, 'title' => 'نوایندکس', 'slug' => 'noindex-post', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
    \Modules\Seo\Models\SeoMeta::create(['seoable_type' => $hidden->getMorphClass(), 'seoable_id' => $hidden->id, 'robots_noindex' => true]);

    // 🐛 پیدا شد در بررسی زنده: برگه‌های داخلی Header/Footer Builder («__header__») در گزارش می‌آمدند
    \App\Models\Page::create(['title' => 'هدر', 'slug' => '__header__', 'content' => 'x', 'status' => 'published']);

    $urls = IndexStatusService::collectUrls();
    expect($urls)->toHaveKey(route('blog.show', 'live-post'))
        ->and($urls)->not->toHaveKey(route('blog.show', 'draft-post'))   // پیش‌نویس
        ->and($urls)->not->toHaveKey(route('blog.show', 'noindex-post'))  // عمداً نوایندکس
        ->and($urls)->not->toHaveKey(route('page.show', '__header__'));   // برگه‌ی داخلی آرت‌منتور

    $r = IndexStatusService::sync();
    expect($r['added'])->toBe($r['total'])->and(SeoIndexStatus::count())->toBe($r['total']);

    // نامک عوض شود ⇒ ردیف قدیمی پاک و ردیف تازه ساخته می‌شود
    $live->update(['slug' => 'renamed-post']);
    IndexStatusService::sync();
    expect(SeoIndexStatus::where('url', 'like', '%live-post')->exists())->toBeFalse()
        ->and(SeoIndexStatus::where('url', 'like', '%renamed-post')->exists())->toBeTrue();
});

test('a content model whose table is missing is skipped instead of throwing', function () {
    // 🐛 پیدا شد در بررسی زنده: روی نصبی که جدول team_members نداشت، صفحه ۵۰۰ می‌داد
    \Illuminate\Support\Facades\Schema::drop('team_members');
    expect(fn () => IndexStatusService::collectUrls())->not->toThrow(\Throwable::class);
});

test('a scan stores each verdict and a failed call becomes an error row', function () {
    isConnect();
    $author = User::factory()->create();
    foreach (['a', 'b'] as $slug) {
        Post::create(['user_id' => $author->id, 'title' => $slug, 'slug' => 'post-' . $slug, 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
    }
    IndexStatusService::sync();

    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
        'searchconsole.googleapis.com/*' => Http::sequence()
            ->push(['inspectionResult' => ['indexStatusResult' => [
                'verdict' => 'PASS', 'coverageState' => 'Submitted and indexed', 'indexingState' => 'INDEXING_ALLOWED',
                'lastCrawlTime' => '2026-11-01T10:00:00Z', 'googleCanonical' => 'https://example.com/post-a',
            ]]])
            ->push(['error' => ['message' => 'User does not have sufficient permission']], 403),
    ]);

    $result = IndexStatusService::scanBatch(10);
    expect($result['checked'])->toBe(2)->and($result['errors'])->toBe(1);

    $ok = SeoIndexStatus::where('bucket', 'indexed')->first();
    expect($ok)->not->toBeNull()
        ->and($ok->coverage_state)->toBe('Submitted and indexed')
        ->and($ok->last_crawl_at->format('Y-m-d'))->toBe('2026-11-01');

    $bad = SeoIndexStatus::where('bucket', 'error')->first();
    expect($bad->error)->toContain('۴۰۳')          // پیام راهنمای فارسی برای خطای دسترسی
        ->and($bad->checked_at)->not->toBeNull();   // دوباره بی‌نهایت تلاش نمی‌شود

    expect(GscClient::usedToday())->toBe(2); // هر دو تماس از سهمیه کم شد
});

test('the report page lists buckets and links each row to the Search Console inspector', function () {
    isConnect();
    SeoIndexStatus::create(['url' => 'https://example.com/x', 'bucket' => 'crawled_not_indexed', 'coverage_state' => 'Crawled - currently not indexed', 'checked_at' => now()]);
    SeoIndexStatus::create(['url' => 'https://example.com/y', 'bucket' => 'indexed', 'coverage_state' => 'Submitted and indexed', 'checked_at' => now()]);

    $html = $this->actingAs(isAdmin())->get(route('admin.seo.index-status'))->assertOk()->getContent();
    expect($html)->toContain('کراول شده، ایندکس نشده')
        ->toContain('search.google.com/search-console/inspect')
        ->toContain(route('admin.seo.index-status.scan'))
        ->not->toContain('ایندکس فوری'); // عمداً چنین دکمه‌ای وجود ندارد

    $this->get(route('admin.seo.index-status', ['bucket' => 'crawled_not_indexed']))->assertOk()->assertSee('https://example.com/x');
    $this->get(route('admin.seo.index-status', ['bucket' => 'indexed']))->assertOk()->assertDontSee('https://example.com/x');
});

test('connecting validates the service account file and the property id', function () {
    $admin = isAdmin();

    $this->actingAs($admin)->post(route('admin.seo.index-status.connect'), ['site_url' => 'example.com', 'credentials' => '{}'])
        ->assertSessionHasErrors('credentials'); // بدون client_email/private_key

    $this->post(route('admin.seo.index-status.connect'), [
        'site_url' => 'example.com',
        'credentials' => json_encode(['client_email' => 'a@b.iam.gserviceaccount.com', 'private_key' => 'k']),
    ])->assertSessionHasErrors('site_url'); // نه sc-domain: و نه https://

    $this->post(route('admin.seo.index-status.connect'), [
        'site_url' => 'sc-domain:example.com',
        'file' => UploadedFile::fake()->createWithContent('sa.json', json_encode(['client_email' => 'a@b.iam.gserviceaccount.com', 'private_key' => 'k'])),
    ])->assertSessionHasNoErrors();

    expect(GscClient::configured())->toBeTrue()
        ->and(GscClient::serviceAccountEmail())->toBe('a@b.iam.gserviceaccount.com')
        ->and(GscClient::siteUrl())->toBe('sc-domain:example.com')
        // JSON باید رمزگذاری‌شده در settings بنشیند، نه خام
        ->and((string) \App\Models\Setting::get('seo_gsc_credentials'))->not->toContain('private_key');
});

test('scanning without a connection is refused and the daily quota stops the scan', function () {
    $admin = isAdmin();
    $this->actingAs($admin)->post(route('admin.seo.index-status.scan'))->assertStatus(422);

    isConnect();
    \Illuminate\Support\Facades\Cache::put('seo_gsc_quota_' . now()->toDateString(), GscClient::DAILY_QUOTA, now()->endOfDay());
    expect(GscClient::remainingToday())->toBe(0)
        ->and(GscClient::inspect('https://example.com/x'))->toHaveKey('error');
});

test('the CSV export returns only the filtered bucket, with a BOM for Excel', function () {
    SeoIndexStatus::create(['url' => 'https://example.com/a', 'bucket' => 'crawled_not_indexed', 'coverage_state' => 'Crawled - currently not indexed', 'checked_at' => now()]);
    SeoIndexStatus::create(['url' => 'https://example.com/b', 'bucket' => 'indexed', 'coverage_state' => 'Submitted and indexed', 'checked_at' => now()]);

    $res = $this->actingAs(isAdmin())->get(route('admin.seo.index-status.export', ['bucket' => 'crawled_not_indexed']))->assertOk();
    $csv = $res->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('https://example.com/a')
        ->not->toContain('https://example.com/b');

    $this->get(route('admin.seo.index-status.export', ['bucket' => 'nope']))->assertSessionHasErrors('bucket');
});

test('a pending module migration is applied automatically when an admin opens a SEO page', function () {
    // شبیه‌سازی هاست کاربر: فایل‌ها تازه‌اند ولی migration اجرا نشده (نه SSH، نه cron)
    \Illuminate\Support\Facades\Schema::drop('seo_index_statuses');
    \Illuminate\Support\Facades\DB::table('migrations')->where('migration', 'like', '%seo_index_statuses%')->delete();
    expect(\Illuminate\Support\Facades\Schema::hasTable('seo_index_statuses'))->toBeFalse()
        ->and(\Modules\Seo\Support\SeoSelfMigrate::pending())->toContain('2026_11_15_100006_create_seo_index_statuses_table');

    $this->actingAs(isAdmin())->get(route('admin.seo.index-status'))->assertOk();

    expect(\Illuminate\Support\Facades\Schema::hasTable('seo_index_statuses'))->toBeTrue()
        ->and(\Modules\Seo\Support\SeoSelfMigrate::pending())->toBeEmpty()           // در جدول migrations ثبت شد
        ->and(\Illuminate\Support\Facades\DB::table('migrations')->where('migration', '2026_11_15_100006_create_seo_index_statuses_table')->exists())->toBeTrue();
});

test('the sidebar link is injected on old cores and never duplicated', function () {
    $admin = isAdmin();

    // هسته‌ی قدیمی: آیتم «وضعیت ایندکس» در سایدبار نیست ⇒ میدل‌ور باید تزریقش کند
    $html = $this->actingAs($admin)->get(route('admin.seo.redirects'))->assertOk()->getContent();
    expect(substr_count($html, 'href="' . route('admin.seo.index-status') . '"'))->toBe(1)
        ->and($html)->toContain('وضعیت ایندکس');

    // روی صفحه‌ی خودِ وضعیت ایندکس هم فقط یک‌بار (و با حالت active)
    $own = $this->get(route('admin.seo.index-status'))->assertOk()->getContent();
    expect(substr_count($own, 'href="' . route('admin.seo.index-status') . '"'))->toBe(1);
});

test('injection adds the link to an OLD core sidebar that has no such entry', function () {
    // HTML نمونه‌ی هسته‌ی قدیمی روی هاست کاربر: گروه «سئو» هست ولی «وضعیت ایندکس» ندارد
    $old = '<div class="mr-8 mt-1 space-y-0.5">'
        . '<a href="' . route('admin.seo.settings') . '" class="sidebar-link">تنظیمات</a>'
        . '<a href="' . route('admin.seo.redirects') . '" class="sidebar-link">ریدایرکت‌ها</a>'
        . '<a href="' . route('admin.seo.404') . '" class="sidebar-link">خطاهای ۴۰۴</a>'
        . '</div>';

    $out = \Modules\Seo\Http\Middleware\SeoAdminMenu::inject($old, route('admin.seo.index-status'), 'وضعیت ایندکس', false);

    expect($out)->toContain('href="' . route('admin.seo.index-status') . '"')
        ->and(substr_count($out, 'href="' . route('admin.seo.index-status') . '"'))->toBe(1)
        // دقیقاً قبل از «ریدایرکت‌ها» و بعد از «تنظیمات» بنشیند
        ->and(strpos($out, route('admin.seo.index-status')))->toBeGreaterThan(strpos($out, route('admin.seo.settings')))
        ->and(strpos($out, route('admin.seo.index-status')))->toBeLessThan(strpos($out, route('admin.seo.redirects')));

    // اگر گروه «سئو» اصلاً رندر نشده باشد، محتوا دست‌نخورده برمی‌گردد
    expect(\Modules\Seo\Http\Middleware\SeoAdminMenu::inject('<p>بدون منو</p>', route('admin.seo.index-status'), 'وضعیت ایندکس', false))
        ->toBe('<p>بدون منو</p>');
});

test('injection matches by path, so an https page with an http APP_URL still gets the link', function () {
    // 🐛 ریسک واقعی هاست پشت پراکسی: صفحه با https رندر می‌شود ولی route() آدرس http می‌سازد
    $httpsSidebar = '<div><a href="https://artarasaneh.com/admin/seo/settings" class="sidebar-link">تنظیمات</a>'
        . '<a href="https://artarasaneh.com/admin/seo/redirects" class="sidebar-link">ریدایرکت‌ها</a></div>';

    $out = \Modules\Seo\Http\Middleware\SeoAdminMenu::inject(
        $httpsSidebar, 'http://localhost/admin/seo/index-status', 'وضعیت ایندکس', false
    );

    expect($out)->toContain('وضعیت ایندکس')
        ->and(strpos($out, 'index-status'))->toBeLessThan(strpos($out, '/admin/seo/redirects'));
});
