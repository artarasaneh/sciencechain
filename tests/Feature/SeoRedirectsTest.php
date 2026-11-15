<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Models\SeoRedirect;
use Modules\Seo\Support\RedirectService;

/**
 * ماژول سئو — فاز ۴c (۲۰۲۶-۱۱-۰۹): ریدایرکت‌ها (دقیقاً/شروع با، 301/302/307/410)، مانیتور ۴۰۴، ریدایرکت خودکار با تغییر نامک.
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

function rdAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('exact, prefix (with Persian paths) and 410 redirects; query string kept; hits counted', function () {
    SeoRedirect::create(['source' => '/old-page', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);
    SeoRedirect::create(['source' => RedirectService::normalize('/آرشیو'), 'match_type' => 'prefix', 'target' => '/blog', 'status_code' => 302]);
    SeoRedirect::create(['source' => '/gone', 'match_type' => 'exact', 'target' => null, 'status_code' => 410]);

    $this->get('/Old-Page/?utm_source=x')->assertStatus(301)->assertRedirect(url('/blog') . '?utm_source=x');
    $this->get('/' . rawurlencode('آرشیو') . '/a/b')->assertStatus(302)->assertRedirect(url('/blog/a/b'));
    $this->get('/gone')->assertStatus(410);
    SeoRedirect::create(['source' => '/admin/old-page', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);
    $this->get('/admin/old-page')->assertNotFound(); // مسیر ادمین هرگز ریدایرکت نمی‌شود و ۴۰۴اش لاگ نمی‌شود
    expect(Seo404Log::where('path', '/admin/old-page')->exists())->toBeFalse();
    expect(SeoRedirect::where('source', '/old-page')->value('hits'))->toBe(1);
});

test('404s are logged per path with hits and referrer, without static files or admin URLs, capped', function () {
    $this->get('/missing-x', ['Referer' => 'https://ref.test/a'])->assertNotFound();
    $this->get('/missing-x')->assertNotFound();
    $this->get('/build/nope.js')->assertNotFound();

    $log = Seo404Log::where('path', '/missing-x')->first();
    expect($log->hits)->toBe(2)->and($log->last_referrer)->toBe('https://ref.test/a')
        ->and(Seo404Log::count())->toBe(1)
        ->and(\Illuminate\Support\Facades\Schema::hasColumn('seo_404_logs', 'ip'))->toBeFalse();

    for ($i = 0; $i < 3; $i++) {
        RedirectService::log404('/fill-' . $i, null);
    }
    expect(Seo404Log::count())->toBe(4);
});

test('changing the slug of a published post or page creates an automatic 301 and avoids loops', function () {
    $post = Post::create(['user_id' => User::factory()->create()->id, 'title' => 'ت', 'slug' => 'first-slug', 'content' => 'x',
        'status' => 'published', 'published_at' => now()->subDay()]);
    $post->update(['slug' => 'second-slug']);
    $this->get('/first-slug')->assertStatus(301)->assertRedirect(url('/second-slug'));
    expect(SeoRedirect::where('source', '/first-slug')->value('is_auto'))->toBeTrue();

    // دوباره تغییر ⇒ زنجیره صاف: first → third مستقیم
    $post->update(['slug' => 'third-slug']);
    $this->get('/first-slug')->assertRedirect(url('/third-slug'));
    // برگشت به نامک قبلی ⇒ ریدایرکتی که از آن می‌آمد حذف می‌شود (بدون حلقه)
    $post->update(['slug' => 'second-slug']);
    $this->get('/second-slug')->assertOk();
    $this->get('/third-slug')->assertRedirect(url('/second-slug'));

    $draft = Page::create(['title' => 'پ', 'slug' => 'draft-a', 'status' => 'draft', 'content' => 'x']);
    $draft->update(['slug' => 'draft-b']);
    expect(SeoRedirect::where('source', '/draft-a')->exists())->toBeFalse(); // پیش‌نویس ⇒ ریدایرکت نه
});

test('admin can add and delete redirects with validation; 404 page links to a prefilled form', function () {
    $admin = rdAdmin();
    $this->actingAs($admin)->post(route('admin.seo.redirects.store'), ['source' => '/a', 'target' => '//evil.test', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('target');
    $this->post(route('admin.seo.redirects.store'), ['source' => '/a', 'target' => '/A/', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('target'); // حلقه
    $this->post(route('admin.seo.redirects.store'), ['source' => '/admin/x', 'target' => '/b', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('source');

    Seo404Log::create(['path' => '/a', 'path_hash' => sha1('/a'), 'hits' => 3, 'first_seen_at' => now(), 'last_seen_at' => now()]);
    $this->get(route('admin.seo.404'))->assertOk()->assertSee(route('admin.seo.redirects', ['source' => '/a']), false);
    $this->get(route('admin.seo.redirects', ['source' => '/a']))->assertOk()->assertSee('value="/a"', false);

    $this->post(route('admin.seo.redirects.store'), ['source' => 'https://site.test/a?x=1', 'target' => 'https://example.com/b', 'match_type' => 'exact', 'status_code' => 302])
        ->assertSessionHasNoErrors();
    $rd = SeoRedirect::where('source', '/a')->first();
    expect($rd->target)->toBe('https://example.com/b')->and(Seo404Log::where('path', '/a')->exists())->toBeFalse();
    $this->get(route('admin.seo.redirects'))->assertOk()->assertSee('https://example.com/b');

    $this->delete(route('admin.seo.redirects.destroy', $rd))->assertRedirect();
    expect(SeoRedirect::count())->toBe(0);

    // مبدأ فارسی خام (تایپ‌شده در فرم) سالم ذخیره و تطبیق داده می‌شود (🐛 parse_url آن را خراب می‌کرد)
    $this->post(route('admin.seo.redirects.store'), ['source' => '/مقاله-قدیمی', 'target' => '/blog', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasNoErrors();
    expect(SeoRedirect::value('source'))->toBe('/مقاله-قدیمی');
    $this->get('/' . rawurlencode('مقاله-قدیمی'))->assertStatus(301)->assertRedirect(url('/blog'));
});

test('a prefix redirect keeps the original capitalisation of the rest of the path', function () {
    // 🐛 پیدا شد روی داده‌ی واقعی: ‎/public/word/Sample-contract-site.docx به ‎/word/sample-...docx
    // می‌رفت (normalize حروف را کوچک می‌کند) و روی لینوکس ۴۰۴ می‌شد.
    SeoRedirect::create(['source' => '/public', 'match_type' => 'prefix', 'target' => '/', 'status_code' => 301]);

    $this->get('/public/word/Sample-Contract-Site.docx')
        ->assertStatus(301)->assertRedirect(url('/word/Sample-Contract-Site.docx'));

    // نامک‌های معمولی (همه کوچک) مثل قبل کار می‌کنند
    $this->get('/public/seo-educational-articles')->assertStatus(301)->assertRedirect(url('/seo-educational-articles'));
    $this->get('/PUBLIC/Some-Page')->assertStatus(301)->assertRedirect(url('/Some-Page'));
});
