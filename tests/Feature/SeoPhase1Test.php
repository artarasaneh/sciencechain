<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * سئو — فاز ۱ (۲۰۲۶-۱۱-۰۹): رفع باگ‌های خروجی head نوشته‌ها/برگه‌ها.
 * دو <title>، متن نمونه‌ی پکیج SEOTools («Over 9000»)، برگه‌ی آرت‌منتوری بی‌متا، برگه‌های داخلی در sitemap،
 * og:image نسبی، og:article:* نامعتبر، دو h1، robots.txt بدون Sitemap و فیلدهای بی‌اثر robots_txt/Search Console.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic'); // لایوت واقعی سایت (تم فعال)
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        \Illuminate\Support\Facades\Schema::table('pages', fn ($t) => $t->json('config')->nullable());
    }
});

function seo1Post(array $extra = []): Post
{
    return Post::create(array_merge(['user_id' => User::factory()->create()->id, 'title' => 'نوشته‌ی سئو', 'slug' => 'seo1-post',
        'content' => '<p>متن</p>', 'excerpt' => 'خلاصه‌ی نوشته', 'status' => 'published', 'published_at' => now()->subDay(),
        'featured_image' => 'posts/seo1.jpg'], $extra));
}

function seo1BuilderPage(string $slug = 'seo1-builder', string $status = 'published'): Page
{
    Module::firstOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/ArtMentor')]);

    return Page::create(['title' => 'برگه‌ی سازنده', 'slug' => $slug, 'status' => $status, 'content' => '',
        'meta_title' => 'عنوان سئوی برگه', 'meta_description' => 'توضیح سئوی برگه',
        'config' => ['version' => '1.0', 'containers' => [['id' => 'c_s1', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [],
            'children' => [['id' => 'w_s1', 'type' => 'widget', 'widget' => 'html', 'content' => ['html' => '<p>S1</p>'], 'style' => [], 'advanced' => []]]]]]]);
}

test('a post has exactly one title, no SEOTools placeholder, absolute og:image and valid article tags', function () {
    seo1Post();
    $html = $this->get('/seo1-post')->assertOk()->getContent();

    expect(substr_count($html, '<title>'))->toBe(1)
        ->and($html)->not->toContain('Over 9000')->not->toContain('Genki Dama')
        ->toContain('<meta property="og:image" content="' . asset('storage/posts/seo1.jpg') . '"')
        ->toContain('<meta property="article:published_time"')
        ->not->toContain('og:article:')
        ->toContain('<meta property="og:locale" content="fa_IR">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');
});

test('an ArtMentor page gets its SEO title, description, canonical and Open Graph', function () {
    seo1BuilderPage();
    $html = $this->get('/seo1-builder')->assertOk()->getContent();

    expect($html)->toContain('<title>عنوان سئوی برگه | ')
        ->toContain('<meta name="description" content="توضیح سئوی برگه">')
        ->toContain('<link rel="canonical" href="' . url('/seo1-builder') . '">')
        ->toContain('<meta property="og:title" content="عنوان سئوی برگه">')
        ->and(substr_count($html, '<title>'))->toBe(1);
});

test('a draft ArtMentor page opened for preview is noindex', function () {
    seo1BuilderPage('seo1-draft', 'draft');

    expect($this->get('/seo1-draft')->assertOk()->getContent())->toContain('<meta name="robots" content="noindex, follow">');
});

test('the front page canonicalises to / and internal/front pages stay out of the sitemap', function () {
    $front = seo1BuilderPage('seo1-front');
    seo1BuilderPage('__loop-item-seo1__');
    seo1BuilderPage('seo1-normal');
    Setting::set('bootstrap_theme_home_display', 'static-page');
    Setting::set('bootstrap_theme_home_front_page', 'page:' . $front->id);

    expect($this->get('/seo1-front')->getContent())->toContain('<link rel="canonical" href="' . url('/') . '">');

    $xml = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
    expect($xml)->toContain(url('/seo1-normal'))
        ->not->toContain('/seo1-front<')
        ->not->toContain('__loop-item');
});

test('robots.txt is dynamic: default with sitemap line, admin content honoured', function () {
    $this->get('/robots.txt')->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->assertSee('Disallow: /admin/', false)
        ->assertSee('Sitemap: ' . route('sitemap'), false);

    Setting::set('robots_txt', "User-agent: *\nDisallow: /private/");
    $body = $this->get('/robots.txt')->getContent();
    expect($body)->toContain('Disallow: /private/')->toContain('Sitemap: ' . route('sitemap'))->not->toContain('/admin/');
});

test('Google Search Console verification accepts a code or a pasted meta tag', function () {
    Setting::set('google_search_console', '<meta name="google-site-verification" content="abc_DEF-123" />');
    seo1Post();

    expect($this->get('/seo1-post')->getContent())->toContain('<meta name="google-site-verification" content="abc_DEF-123">');
});

test('only one h1 when the title bar shows the title', function () {
    seo1Post();
    expect(substr_count($this->get('/seo1-post')->getContent(), '<h1'))->toBe(1);

    Setting::set('bootstrap_theme_title_breadcrumb_type', 'title-breadcrumb');
    $html = $this->get('/seo1-post')->getContent();
    expect(substr_count($html, '<h1'))->toBe(1)->and($html)->toContain('<h1 class="bs-tb-title">');
});

test('the 404 page is noindex', function () {
    expect($this->get('/seo1-missing-page')->assertNotFound()->getContent())->toContain('<meta name="robots" content="noindex, follow">');
});
