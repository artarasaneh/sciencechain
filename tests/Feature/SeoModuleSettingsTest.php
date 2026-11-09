<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Modules\Seo\Support\SeoSettings;

/**
 * ماژول سئو — فاز ۴b (۲۰۲۶-۱۱-۰۹): صفحه‌ی «سئو» (قالب عنوان/توضیحات، نقشه سایت، ابزار وبمستر).
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

function seoSettingsModuleOn(): void
{
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    app('router')->getRoutes()->refreshNameLookups();
}

function seoSettingsAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function seoSettingsPost(array $extra = []): Post
{
    return Post::create(array_merge(['user_id' => User::factory()->create()->id, 'title' => 'نوشته‌ی قالب', 'slug' => 'seo-tpl-post',
        'content' => '<p>متن کوتاه برای خلاصه</p>', 'status' => 'published', 'published_at' => now()->subDay()], $extra));
}

test('default templates leave every title exactly as the core builds it', function () {
    $post = seoSettingsPost(['meta_title' => 'عنوان سئو']);
    $before = $this->get('/seo-tpl-post')->getContent();
    preg_match('#<title>(.*?)</title>#', $before, $b);

    seoSettingsModuleOn();
    preg_match('#<title>(.*?)</title>#', $this->get('/seo-tpl-post')->getContent(), $a);
    expect($a[1])->toBe($b[1])->toBe('عنوان سئو | ' . e(bs_site_title()));

    // ذخیره‌ی فرم بدون تغییر هم پیش‌فرض می‌ماند
    $this->actingAs(seoSettingsAdmin())->post(route('admin.seo.settings.update'), [
        'separator' => '|', 'tpl' => ['post' => ['title' => SeoSettings::TYPES['post'][1], 'desc' => '']],
    ])->assertRedirect();
    expect(Setting::get('seo_tpl_post_title'))->toBe('')->and(SeoSettings::titleCustomized('post'))->toBeFalse();
});

test('custom title/description templates and the separator change the site output', function () {
    seoSettingsModuleOn();
    seoSettingsPost(['excerpt' => 'خلاصه‌ی آزمایشی']);
    $cat = Category::create(['name' => 'دسته‌ی تست', 'slug' => 'seo-tpl-cat', 'is_active' => true]);
    Setting::set('seo_separator', '-');
    Setting::set('seo_tpl_post_title', '%title% %sep% %category% %sep% %sitename%'); // %category% خالی ⇒ جداکننده‌ی سرگردان حذف
    Setting::set('seo_tpl_post_desc', 'خلاصه: %excerpt%');

    $html = $this->get('/seo-tpl-post')->getContent();
    expect($html)->toContain('<title>نوشته‌ی قالب - ' . e(bs_site_title()) . '</title>')
        ->toContain('<meta name="description" content="خلاصه: خلاصه‌ی آزمایشی">')
        ->and(substr_count($html, 'name="description"'))->toBe(1);

    // نوع دیگر با قالب پیش‌فرض ولی جداکننده‌ی جدید
    expect($this->get('/category/seo-tpl-cat')->getContent())->toContain('<title>دسته‌ی تست - ' . e(bs_site_title()) . '</title>');

    // نوشته با توضیحات اختصاصی ⇒ قالب توضیحات به کار نمی‌رود
    seoSettingsPost(['slug' => 'seo-tpl-own', 'meta_description' => 'توضیح خودم']);
    expect($this->get('/seo-tpl-own')->getContent())->toContain('<meta name="description" content="توضیح خودم">')->not->toContain('خلاصه: ');
});

test('archive pages get the page number from the template', function () {
    seoSettingsModuleOn();
    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '1');
    seoSettingsPost();
    seoSettingsPost(['slug' => 'seo-tpl-2']);
    Setting::set('seo_tpl_blog_title', 'مقالات %sep% %sitename%');

    expect($this->get('/blog?page=2')->getContent())->toContain('<title>مقالات | صفحه ۲ | ' . e(bs_site_title()) . '</title>');
});

test('sitemap types follow the settings; without the module only the original four exist', function () {
    seoSettingsPost();
    expect(\App\Http\Controllers\Front\SitemapController::enabledTypes())->toBe(['pages', 'posts', 'categories', 'tags']);
    $this->get('/sitemap-products.xml')->assertNotFound();

    seoSettingsModuleOn();
    \App\Models\Project::create(['title' => 'پروژه', 'slug' => 'seo-proj', 'content' => 'x', 'status' => 'published', 'published_at' => now()->subDay()]);
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('sitemap.type', 'projects'));
    expect($this->get('/sitemap-projects.xml')->assertOk()->getContent())->toContain(route('projects.show', 'seo-proj'));

    $this->actingAs(seoSettingsAdmin())->post(route('admin.seo.settings.update'), ['separator' => '|', 'sitemap' => ['pages', 'posts']])->assertRedirect();
    $this->get('/sitemap-projects.xml')->assertNotFound();
    expect($this->get('/sitemap.xml')->getContent())->not->toContain('sitemap-projects')->not->toContain('sitemap-tags');
});

test('webmaster tab saves robots.txt and Google/Bing/Yandex codes; /admin/settings links there', function () {
    seoSettingsModuleOn();
    $admin = seoSettingsAdmin();

    $this->actingAs($admin)->get(route('admin.seo.settings'))->assertOk()
        ->assertSee('قالب عنوان')->assertSee('name="sitemap[]"', false)->assertSee('Bing Webmaster');

    $this->post(route('admin.seo.settings.update'), ['separator' => '|', 'robots_txt' => "User-agent: *\nDisallow: /private/",
        'google_verification' => 'g-123', 'bing_verification' => '<meta name="msvalidate.01" content="BING456" />', 'yandex_verification' => 'y789'])->assertRedirect();

    expect(Setting::where('key', 'robots_txt')->value('group'))->toBe('seo');
    $this->get('/robots.txt')->assertSee('Disallow: /private/', false);
    seoSettingsPost();
    expect($this->get('/seo-tpl-post')->getContent())
        ->toContain('<meta name="google-site-verification" content="g-123">')
        ->toContain('<meta name="msvalidate.01" content="BING456">')
        ->toContain('<meta name="yandex-verification" content="y789">');

    $this->get(route('admin.settings.index', ['group' => 'seo']))->assertOk()
        ->assertSee('سئو ‹ ابزار وبمستر')->assertDontSee('name="settings[robots_txt]"', false);
});
