<?php

use App\Models\Module;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Modules\Seo\Models\Seo404Log;
use Modules\Seo\Models\SeoRedirect;

/**
 * ماژول سئو ‹ ریدایرکت‌ها، نسخه‌ی ۱.۱.۰ (۲۰۲۶-۱۱-۱۴): ویرایش هر ردیف، کلید فعال/غیرفعال، درون‌ریزی گروهی CSV،
 * و دکمه‌ی «به‌روزرسانی ماژول» (migrate بدون rollback ⇒ داده از بین نمی‌رود).
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => 'modules/Seo']);
    foreach ([
        '2026_11_09_100001_create_seo_meta_table.php',
        '2026_11_09_100002_create_seo_redirects_and_404_tables.php',
        '2026_11_14_100005_add_is_active_to_seo_redirects_table.php',
    ] as $m) {
        (require base_path('modules/Seo/Database/Migrations/' . $m))->up();
    }
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
});

function rdmAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('an admin can edit a redirect: target, match type and 301 to 302', function () {
    $admin = rdmAdmin();
    $rd = SeoRedirect::create(['source' => '/old', 'match_type' => 'exact', 'target' => '/a', 'status_code' => 301, 'is_auto' => true]);

    $this->actingAs($admin)->put(route('admin.seo.redirects.update', $rd), [
        'source' => '/OLD/', 'target' => '/b', 'match_type' => 'prefix', 'status_code' => 302,
    ])->assertRedirect(route('admin.seo.redirects'))->assertSessionHasNoErrors();

    $rd->refresh();
    expect($rd->source)->toBe('/old')->and($rd->target)->toBe('/b')
        ->and($rd->match_type)->toBe('prefix')->and($rd->status_code)->toBe(302)
        ->and($rd->is_auto)->toBeFalse(); // ویرایش دستی ⇒ دیگر خودکار نیست

    $this->get('/old/x')->assertStatus(302)->assertRedirect(url('/b/x'));

    // اعتبارسنجی ویرایش: حلقه و مبدأ تکراری
    $this->put(route('admin.seo.redirects.update', $rd), ['source' => '/old', 'target' => '/old', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('target');
    SeoRedirect::create(['source' => '/other', 'match_type' => 'exact', 'target' => '/c', 'status_code' => 301]);
    $this->put(route('admin.seo.redirects.update', $rd), ['source' => '/other', 'target' => '/c', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('source');
    // مبدأ خودش تکراری حساب نمی‌شود
    $this->put(route('admin.seo.redirects.update', $rd), ['source' => '/old', 'target' => '/d', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasNoErrors();
    expect($rd->refresh()->target)->toBe('/d');
});

test('a deactivated redirect is not applied but keeps its row and hits', function () {
    $admin = rdmAdmin();
    $rd = SeoRedirect::create(['source' => '/off-me', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);
    $this->get('/off-me')->assertStatus(301);
    expect($rd->refresh()->hits)->toBe(1)->and($rd->is_active)->toBeTrue();

    $this->actingAs($admin)->post(route('admin.seo.redirects.toggle', $rd))->assertRedirect();
    expect($rd->refresh()->is_active)->toBeFalse()->and($rd->hits)->toBe(1);

    $this->get('/off-me')->assertNotFound(); // غیرفعال ⇒ اصلاً ریدایرکت نمی‌شود
    expect($rd->refresh()->hits)->toBe(1);

    $this->actingAs($admin)->post(route('admin.seo.redirects.toggle', $rd));
    expect($rd->refresh()->is_active)->toBeTrue();
    $this->get('/off-me')->assertStatus(301)->assertRedirect(url('/blog'));
});

test('bulk CSV import adds redirects, skips the header row, duplicates and invalid lines', function () {
    $admin = rdmAdmin();
    SeoRedirect::create(['source' => '/dup', 'match_type' => 'exact', 'target' => '/x', 'status_code' => 301]);
    Seo404Log::create(['path' => '/from-csv', 'path_hash' => sha1('/from-csv'), 'hits' => 5, 'first_seen_at' => now(), 'last_seen_at' => now()]);

    $csv = "\xEF\xBB\xBFsource,target,code,type\n"
        . "/from-csv,/to-page,302,exact\n"
        . "https://site.test/full-url?x=1,/other\n"            // کد و نوع خالی ⇒ 301 و «دقیقاً»
        . "/آرشیو,/blog,301,prefix\n"                           // مبدأ فارسی
        . "/dup,/y,301,exact\n"                                 // تکراری ⇒ رد
        . "/bad,//evil.test,301,exact\n"                        // مقصد نامعتبر ⇒ رد
        . "/no-target,,301,exact\n"                             // بدون مقصد ⇒ رد
        . "/admin/x,/z,301,exact\n"                             // مسیر ادمین ⇒ رد
        . "/gone,,410,exact\n"                                  // 410 بدون مقصد ⇒ معتبر
        . "\n";

    $this->actingAs($admin)->post(route('admin.seo.redirects.import'), [
        'file' => UploadedFile::fake()->createWithContent('redirects.csv', $csv),
    ])->assertRedirect(route('admin.seo.redirects'))->assertSessionHasNoErrors();

    expect(SeoRedirect::count())->toBe(5) // ۱ قبلی + ۴ تازه
        ->and(SeoRedirect::where('source', '/from-csv')->value('status_code'))->toBe(302)
        ->and(SeoRedirect::where('source', '/full-url')->value('status_code'))->toBe(301)
        ->and(SeoRedirect::where('source', '/' . 'آرشیو')->value('match_type'))->toBe('prefix')
        ->and(SeoRedirect::where('source', '/gone')->value('target'))->toBeNull()
        ->and(SeoRedirect::where('source', '/dup')->value('target'))->toBe('/x') // بازنویسی نشد
        ->and(Seo404Log::where('path', '/from-csv')->exists())->toBeFalse();

    $this->get('/from-csv')->assertStatus(302)->assertRedirect(url('/to-page'));
    $this->post(route('admin.seo.redirects.import'), [])->assertSessionHasErrors('file');
});

test('refreshing an installed module runs migrations without dropping its data', function () {
    $admin = rdmAdmin();
    SeoRedirect::create(['source' => '/keep-me', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);

    $this->actingAs($admin)->post(route('admin.modules.refresh', 'seo'))->assertRedirect()->assertSessionHas('success');

    $module = Module::where('slug', 'seo')->first();
    // نسخه از module.json تازه می‌شود ⇒ مقدار را از خود فایل بخوان تا با هر bump نشکند
    $manifestVersion = json_decode(file_get_contents(base_path('modules/Seo/module.json')), true)['version'];
    expect($module->version)->toBe($manifestVersion)
        ->and($manifestVersion)->not->toBe('1.0.0')   // یعنی refresh واقعاً مقدار را عوض کرد
        ->and($module->status)->toBe('active')        // فعال‌بودن دست‌نخورده (برخلاف install)
        ->and(SeoRedirect::where('source', '/keep-me')->exists())->toBeTrue();
});

test('the redirects page renders the edit form, the toggle and the CSV importer', function () {
    $admin = rdmAdmin();
    $rd = SeoRedirect::create(['source' => '/row', 'match_type' => 'exact', 'target' => '/blog', 'status_code' => 301]);

    $html = $this->actingAs($admin)->get(route('admin.seo.redirects'))->assertOk()->getContent();

    expect($html)->toContain(route('admin.seo.redirects.update', $rd))
        ->toContain(route('admin.seo.redirects.toggle', $rd))
        ->toContain(route('admin.seo.redirects.import'))
        ->toContain('درون‌ریزی گروهی از CSV');

    // بعد از خطای اعتبارسنجی ویرایش، همان ردیف باز می‌ماند (editId در session)
    $this->put(route('admin.seo.redirects.update', $rd), ['source' => '/row', 'target' => '/row', 'match_type' => 'exact', 'status_code' => 301])
        ->assertSessionHasErrors('target')->assertSessionHas('editId', $rd->id);
    $this->followingRedirects()->get(route('admin.seo.redirects'));
});
