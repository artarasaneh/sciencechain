<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\User;

/**
 * کپی برگه از لیست «صفحات» (۲۰۲۶-۱۱-۱۹): عیناً همان برگه به‌صورت پیش‌نویس با نامک تازه.
 */

beforeEach(function () {
    // ستون config برگه از مهاجرت‌های آرت‌منتور می‌آید (همان الگوی CategoryArchiveTemplateTest)
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

function pdupAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function pdupPage(): Page
{
    return Page::create(['title' => 'خدمات سئو', 'slug' => 'seo-services', 'content' => '<p>متن برگه</p>', 'status' => 'published',
        'meta_title' => 'عنوان سئو', 'meta_description' => 'توضیح', 'is_commentable' => true,
        'config' => ['containers' => [['id' => 'c_1', 'type' => 'container', 'children' => [['id' => 'w_1', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'سلام']]]]]]]);
}

test('the pages list shows a duplicate button', function () {
    $page = pdupPage();

    $this->actingAs(pdupAdmin())->get(route('admin.pages.index'))->assertOk()
        ->assertSee(route('admin.pages.duplicate', $page), false)->assertSee('کپی برگه');
});

test('duplicating copies design, content and settings as a draft with a new unique slug', function () {
    $page = pdupPage();
    $admin = pdupAdmin();

    $this->actingAs($admin)->post(route('admin.pages.duplicate', $page))->assertRedirect();
    $copy = Page::where('id', '!=', $page->id)->latest('id')->firstOrFail();

    expect($copy->title)->toBe('خدمات سئو (کپی)')
        ->and($copy->slug)->toBe('seo-services-copy')
        ->and($copy->status)->toBe('draft')
        ->and($copy->config)->toBe($page->config)
        ->and($copy->content)->toBe('<p>متن برگه</p>')
        ->and($copy->meta_title)->toBe('عنوان سئو')
        ->and($copy->is_commentable)->toBeTrue()
        ->and($page->fresh()->status)->toBe('published');

    // کپی دوم ⇒ نامک باز هم یکتا
    $this->actingAs($admin)->post(route('admin.pages.duplicate', $page))->assertRedirect();
    expect(Page::where('slug', 'like', 'seo-services-copy%')->count())->toBe(2)
        ->and(Page::where('slug', 'like', 'seo-services-copy%')->distinct()->count('slug'))->toBe(2);

    // پیش‌نویس روی سایت دیده نمی‌شود
    auth()->logout();
    $this->get('/seo-services-copy')->assertNotFound();
});

test('with the SEO module the copy gets the same SEO meta but no canonical', function () {
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
    $page = pdupPage();
    \Modules\Seo\Models\SeoMeta::create(['seoable_type' => $page->getMorphClass(), 'seoable_id' => $page->id,
        'focus_keyword' => 'خدمات سئو', 'canonical' => 'https://example.com/seo-services', 'robots_noindex' => false, 'robots_nofollow' => false]);

    $this->actingAs(pdupAdmin())->post(route('admin.pages.duplicate', $page))->assertRedirect();
    $copy = Page::where('slug', 'seo-services-copy')->firstOrFail();
    $meta = \Modules\Seo\Models\SeoMeta::where('seoable_type', $copy->getMorphClass())->where('seoable_id', $copy->id)->first();

    expect($meta)->not->toBeNull()->and($meta->focus_keyword)->toBe('خدمات سئو')->and($meta->canonical)->toBeNull();
});
