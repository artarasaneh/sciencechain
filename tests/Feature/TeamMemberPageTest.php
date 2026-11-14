<?php

use App\Models\TeamMember;
use App\Models\User;

/**
 * «تیم» — صفحه‌ی هر عضو در /teams/{slug} با ایندکس/نوایندکس انتخابی (۲۰۲۶-۱۱-۱۴).
 */

beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

/** نقشه‌ی «اعضای تیم» مثل پروژه‌ها فقط با ماژول سئو (تیک نوع، پیش‌فرض همه) */
function teamSeoModuleOn(): void
{
    \App\Models\Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
}

test('team member page renders with seo meta and is indexable by default', function () {
    TeamMember::create(['name' => 'مریم گوهرزاد', 'slug' => 'goharzad', 'position' => 'مدیر عامل',
        'description' => 'مدیر عامل و هم بنیانگذار', 'phone' => '09120000000', 'status' => 'published']);

    $html = $this->get('/teams/goharzad')->assertOk()->getContent();

    expect($html)->toContain('مریم گوهرزاد')->toContain('مدیر عامل')->toContain('tel:09120000000')
        ->toContain('<meta name="description" content="مدیر عامل و هم بنیانگذار"')
        ->toContain('<link rel="canonical" href="' . url('/teams/goharzad') . '"')
        ->not->toContain('noindex');
    $this->get('/sitemap-teams.xml')->assertNotFound(); // بدون ماژول سئو: مثل پروژه‌ها در نقشه نیست
    teamSeoModuleOn();
    $this->get('/sitemap-teams.xml')->assertOk()->assertSee(url('/teams/goharzad'), false);
});

test('noindex member gets robots noindex and leaves the sitemap; draft is 404', function () {
    TeamMember::create(['name' => 'الف', 'slug' => 'a', 'status' => 'published', 'noindex' => true]);
    TeamMember::create(['name' => 'ب', 'slug' => 'b', 'status' => 'published']);
    TeamMember::create(['name' => 'ج', 'slug' => 'c', 'status' => 'draft']);

    expect($this->get('/teams/a')->assertOk()->getContent())->toContain('noindex');
    $this->get('/teams/c')->assertNotFound();
    teamSeoModuleOn();
    $this->get('/sitemap-teams.xml')->assertOk()->assertSee(url('/teams/b'), false)->assertDontSee(url('/teams/a'), false);
});

test('admin can create a member and switch it to noindex', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $this->actingAs($admin)->post('/admin/teams', ['name' => 'عضو تازه', 'slug' => 'new-one', 'status' => 'published', 'robots' => 'index',
        'socials' => ['instagram' => 'https://instagram.com/x']])->assertRedirect();
    $m = TeamMember::where('slug', 'new-one')->firstOrFail();
    expect($m->noindex)->toBeFalse()->and($m->filledSocials())->toBe(['instagram' => 'https://instagram.com/x']);

    $this->actingAs($admin)->put('/admin/teams/' . $m->id, ['name' => 'عضو تازه', 'slug' => 'new-one', 'status' => 'published', 'robots' => 'noindex'])
        ->assertRedirect();
    expect($m->fresh()->noindex)->toBeTrue();
    $this->actingAs($admin)->get('/admin/teams/' . $m->id . '/edit')->assertOk()->assertSee('نوایندکس');
});

test('profile description accepts long text and renders each line as a paragraph', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $long = str_repeat('متخصص سئو و تولید محتوا. ', 60) . "\nبند دوم معرفی";

    $this->actingAs($admin)->post('/admin/teams', ['name' => 'سعیده', 'slug' => 'saeedeh', 'status' => 'published', 'robots' => 'index',
        'description' => $long])->assertSessionHasNoErrors();

    expect(mb_strlen(TeamMember::where('slug', 'saeedeh')->value('description')))->toBeGreaterThan(1000);
    $this->get('/teams/saeedeh')->assertOk()->assertSee('<p>بند دوم معرفی</p>', false);
});
