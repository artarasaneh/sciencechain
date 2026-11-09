<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;

/**
 * سئو — فاز ۲ (۲۰۲۶-۱۱-۰۹): JSON-LD (WebSite/Organization/BlogPosting/WebPage/CollectionPage/BreadcrumbList)،
 * صفحه‌بندی بایگانی‌ها (canonical/prev/next/«صفحه N»)، sitemap index + نقشه‌ی هر نوع (کش‌شده)، تصویر شاخص برگه.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        \Illuminate\Support\Facades\Schema::table('pages', fn ($t) => $t->json('config')->nullable());
    }
});

/**
 * graph JSON-LD صفحه را برمی‌گرداند.
 *
 * @return array<int, array<string, mixed>>
 */
function seo2Graph(string $html): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

    return json_decode($m[1] ?? '{}', true)['@graph'] ?? [];
}

function seo2Node(array $graph, string $type): ?array
{
    return collect($graph)->firstWhere('@type', $type);
}

function seo2Post(string $slug, array $extra = []): Post
{
    return Post::create(array_merge(['user_id' => User::factory()->create(['name' => 'نویسنده'])->id, 'title' => 'عنوان ' . $slug,
        'slug' => $slug, 'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()], $extra));
}

test('a post page outputs WebSite, Organization, BlogPosting and BreadcrumbList JSON-LD', function () {
    seo2Post('seo2-post', ['featured_image' => 'posts/s2.jpg', 'title' => 'عنوان </script><b>x']);
    $html = $this->get('/seo2-post')->assertOk()->getContent();
    $graph = seo2Graph($html);

    expect(seo2Node($graph, 'WebSite')['potentialAction']['target']['urlTemplate'])->toContain('?q={search_term_string}')
        ->and(seo2Node($graph, 'Organization'))->not->toBeNull()
        ->and(seo2Node($graph, 'BlogPosting')['headline'])->toBe('عنوان </script><b>x')
        ->and(seo2Node($graph, 'BlogPosting')['image'])->toBe(asset('storage/posts/s2.jpg'))
        ->and(seo2Node($graph, 'BlogPosting')['author']['name'])->toBe('نویسنده')
        ->and(collect(seo2Node($graph, 'BreadcrumbList')['itemListElement'])->last()['item'])->toBe(url('/seo2-post'))
        // «</script>» عنوان با JSON_HEX_TAG escape شده و بلوک را نمی‌بندد
        ->and(substr_count($html, '</script><b>x'))->toBe(0);
});

test('a page with a featured image gets og:image and WebPage primaryImageOfPage', function () {
    Module::create(['name' => 'ArtMentor', 'slug' => 'art-mentor', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/ArtMentor')]);
    Page::create(['title' => 'برگه', 'slug' => 'seo2-page', 'status' => 'published', 'content' => '', 'featured_image' => 'uploads/pages/a.jpg',
        'config' => ['version' => '1.0', 'containers' => [['id' => 'c2', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [], 'children' => []]]]]);
    $html = $this->get('/seo2-page')->assertOk()->getContent();

    expect($html)->toContain('<meta property="og:image" content="' . asset('storage/uploads/pages/a.jpg') . '">')
        ->and(seo2Node(seo2Graph($html), 'WebPage')['primaryImageOfPage']['url'])->toBe(asset('storage/uploads/pages/a.jpg'))
        ->and(count(seo2Node(seo2Graph($html), 'BreadcrumbList')['itemListElement']))->toBe(2);
});

test('blog archive pages get self canonical, prev/next and a page suffix in the title', function () {
    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '2');
    foreach (range(1, 5) as $i) {
        seo2Post('seo2-arch-' . $i);
    }

    $p1 = $this->get('/blog')->assertOk()->getContent();
    expect($p1)->toContain('<link rel="canonical" href="' . url('/blog') . '">')
        ->toContain('<link rel="next" href="' . url('/blog') . '?page=2">')
        ->not->toContain('<link rel="prev"')
        ->not->toContain('صفحه ۲');

    $p2 = $this->get('/blog?page=2')->assertOk()->getContent();
    expect($p2)->toContain('<link rel="canonical" href="' . url('/blog') . '?page=2">')
        ->toContain('<link rel="prev" href="' . url('/blog') . '">')
        ->toContain('<link rel="next" href="' . url('/blog') . '?page=3">')
        ->toMatch('#<title>وبلاگ - صفحه ۲ \| [^<]+</title>#')
        ->and(seo2Node(seo2Graph($p2), 'CollectionPage')['url'])->toBe(url('/blog') . '?page=2');

    expect($this->get('/blog?page=3')->getContent())->not->toContain('<link rel="next"'); // (rel="next" لینک‌های صفحه‌بندی HTML جداست)
    expect($this->get('/blog?month=' . now()->format('Y-m'))->getContent())->toContain('<meta name="robots" content="noindex, follow">');
});

test('sitemap.xml is an index of per-type sitemaps; tags only with published posts', function () {
    $post = seo2Post('seo2-map-post', ['featured_image' => 'posts/m.jpg']);
    $live = Tag::create(['name' => 'زنده', 'slug' => 'seo2-live']);
    $draftOnly = Tag::create(['name' => 'پیش‌نویس', 'slug' => 'seo2-draft-only']);
    $post->tags()->attach($live);
    seo2Post('seo2-draft', ['status' => 'draft'])->tags()->attach($draftOnly);

    $index = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();
    expect($index)->toContain('<sitemapindex')
        ->toContain(route('sitemap.type', 'posts'))
        ->toContain(route('sitemap.type', 'tags'))
        ->toStartWith('<?xml');

    expect($this->get('/sitemap-posts.xml')->assertOk()->getContent())
        ->toContain(url('/seo2-map-post'))->toContain('<image:loc>' . asset('storage/posts/m.jpg') . '</image:loc>')
        ->not->toContain('seo2-draft<');
    expect($this->get('/sitemap-tags.xml')->assertOk()->getContent())->toContain('/tag/seo2-live')->not->toContain('seo2-draft-only');
    $this->get('/sitemap-unknown.xml')->assertNotFound();
});

test('sitemap cache is flushed when content changes', function () {
    seo2Post('seo2-cache-a');
    expect($this->get('/sitemap-posts.xml')->getContent())->not->toContain('seo2-cache-b');

    seo2Post('seo2-cache-b');
    expect($this->get('/sitemap-posts.xml')->getContent())->toContain(url('/seo2-cache-b'));
});

test('admin can set a page featured image from the media library; paths outside it are rejected', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $page = Page::create(['title' => 'ساده', 'slug' => 'seo2-admin', 'status' => 'published', 'content' => '<p>x</p>']);
    $data = ['title' => 'ساده', 'slug' => 'seo2-admin', 'status' => 'published', 'content' => '<p>x</p>'];

    $this->actingAs($admin)->put(route('admin.pages.update', $page), $data + ['featured_image' => 'uploads/pages/ok-1.webp'])->assertSessionHasNoErrors();
    expect($page->fresh()->featured_image)->toBe('uploads/pages/ok-1.webp');

    foreach (['../.env.jpg', 'https://evil.test/a.jpg', 'uploads/pages/a.php'] as $bad) {
        $this->actingAs($admin)->put(route('admin.pages.update', $page), $data + ['featured_image' => $bad])->assertSessionHasErrors('featured_image');
    }
    expect($page->fresh()->featured_image)->toBe('uploads/pages/ok-1.webp');

    // باکس «تصویر شاخص» در فرم ویرایش و ساخت برگه (همان باکس فرم نوشته)
    $this->flushSession(); // old() ورودی‌های ردشده‌ی بالا را پاک کن
    $this->actingAs($admin)->get(route('admin.pages.edit', $page))->assertOk()
        ->assertSee('تصویر شاخص')->assertSee('name="featured_image" id="featured_image" form="pageForm" value="uploads/pages/ok-1.webp"', false);
    $this->actingAs($admin)->get(route('admin.pages.create'))->assertOk()->assertSee('name="featured_image"', false);
});
