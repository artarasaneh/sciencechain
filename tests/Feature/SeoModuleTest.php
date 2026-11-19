<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Support\SeoAnalyzer;

/**
 * ماژول سئو — فاز ۴a (۲۰۲۶-۱۱-۰۹): جعبه‌ی سئوی فرم نوشته/برگه، ذخیره، تحلیلگر فارسی، اعمال روی سایت/نقشه، ستون امتیاز.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

/** ماژول را مثل «نصب + فعال‌سازی» از /admin/modules آماده می‌کند (جدول + provider). */
function seoModuleOn(): void
{
    Module::create(['name' => 'سئو', 'slug' => 'seo', 'version' => '1.0.0', 'status' => 'active', 'path' => base_path('modules/Seo')]);
    (require base_path('modules/Seo/Database/Migrations/2026_11_09_100001_create_seo_meta_table.php'))->up();
    app()->register(\Modules\Seo\Providers\SeoServiceProvider::class);
    // در اجرای واقعی provider موقع boot لود می‌شود؛ این‌جا بعد از boot ⇒ جدول نام routeها تازه شود
    app('router')->getRoutes()->refreshNameLookups();
}

function seoAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function seoPost(array $extra = []): Post
{
    return Post::create(array_merge(['user_id' => User::factory()->create()->id, 'title' => 'آموزش لاراول ۱۱', 'slug' => 'seo-mod-post',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDay()], $extra));
}

test('the analyzer scores 100 for a fully optimised Persian article and normalises Arabic letters/ZWNJ', function () {
    $kw = 'آموزش لاراول';
    $body = '<p>' . $kw . ' مقدمه‌ای کوتاه است.</p><h2>' . $kw . ' گام اول</h2>'
        . str_repeat('<p>' . str_repeat('کلمه متن نمونه برای تست ', 20) . $kw . ' <a href="/x">داخلی</a> <a href="https://laravel.com">خارجی</a></p>', 8)
        . '<img src="/a.jpg" alt="تصویر ' . $kw . '">';
    $r = SeoAnalyzer::analyze(['keyword' => $kw, 'title' => 'راهنمای کامل آموزش لاراول برای شروع سریع', 'slug' => 'آموزش-لاراول',
        'description' => str_repeat('توضیح ', 10) . $kw . ' ' . str_repeat('بیشتر ', 12), 'html' => $body, 'site_host' => 'localhost']);

    expect(collect($r['checks'])->where('status', '!=', 'pass')->pluck('id')->all())->toBe([])
        ->and($r['score'])->toBe(100)
        ->and(array_sum(array_column($r['checks'], 'max')))->toBe(100)
        // «ي/ك» عربی و نیم‌فاصله با «ی/ک» فارسی و فاصله یکی هستند
        ->and(SeoAnalyzer::normalize('كتاب‌هاي'))->toBe(SeoAnalyzer::normalize('کتاب های'));

    $empty = SeoAnalyzer::analyze(['html' => '']);
    expect($empty['score'])->toBeLessThan(15)
        ->and(collect($empty['checks'])->firstWhere('id', 'keyword_set')['status'])->toBe('fail');
});

test('without the module the core SEO card stays and nothing is hooked', function () {
    $post = seoPost();
    $this->actingAs(seoAdmin())->get(route('admin.posts.edit', $post))->assertOk()
        ->assertSee('تنظیمات SEO')->assertDontSee('id="seoBox"', false);
    expect(\App\Support\SeoExtension::get())->toBeNull();
});

test('admin form saves the SEO box: meta columns on the post, the rest in seo_meta with a score', function () {
    seoModuleOn();
    $admin = seoAdmin();
    $post = seoPost();

    $this->actingAs($admin)->get(route('admin.posts.edit', $post))->assertOk()
        ->assertSee('id="seoBox"', false)->assertSee('name="seo[focus_keyword]"', false)->assertDontSee('تنظیمات SEO');

    $this->actingAs($admin)->put(route('admin.posts.update', $post), [
        'title' => $post->title, 'slug' => $post->slug, 'content' => '<p>آموزش لاراول در این متن</p>', 'status' => 'published',
        'meta_title' => 'آموزش لاراول ۱۱ از صفر', 'meta_description' => 'توضیح آموزش لاراول',
        'seo' => ['focus_keyword' => 'آموزش لاراول', 'canonical' => 'javascript:alert(1)', 'robots_noindex' => '1', 'robots_nofollow' => '0',
            'og_title' => 'عنوان شبکه', 'og_description' => 'توضیح شبکه', 'og_image' => '../.env.jpg'],
    ])->assertSessionHasNoErrors();

    $post->refresh();
    $meta = SeoMeta::for($post);
    expect($post->meta_title)->toBe('آموزش لاراول ۱۱ از صفر')
        ->and($meta->focus_keyword)->toBe('آموزش لاراول')
        ->and($meta->robots_noindex)->toBeTrue()->and($meta->robots_nofollow)->toBeFalse()
        ->and($meta->canonical)->toBeNull()   // آدرس ناامن ذخیره نمی‌شود
        ->and($meta->og_image)->toBeNull()    // مسیر خارج از رسانه ذخیره نمی‌شود
        ->and($meta->score)->toBeGreaterThan(0);
});

test('the site applies canonical, robots and social overrides; noindex leaves the sitemap', function () {
    seoModuleOn();
    $post = seoPost(['featured_image' => 'posts/f.jpg']);
    SeoMeta::create(['seoable_type' => $post->getMorphClass(), 'seoable_id' => $post->id, 'canonical' => 'https://example.com/original',
        'robots_noindex' => true, 'og_title' => 'عنوان شبکه', 'og_description' => 'توضیح شبکه', 'og_image' => 'seo/og.jpg']);

    $html = $this->get('/seo-mod-post')->assertOk()->getContent();
    expect($html)->toContain('<link rel="canonical" href="https://example.com/original">')
        ->toContain('<meta name="robots" content="noindex, follow">')
        ->toContain('<meta property="og:title" content="عنوان شبکه">')
        ->toContain('<meta property="og:image" content="' . asset('storage/seo/og.jpg') . '">')
        ->not->toContain('og:image" content="' . asset('storage/posts/f.jpg'));

    expect($this->get('/sitemap-posts.xml')->getContent() ?: '')->not->toContain('/seo-mod-post<');

    $page = Page::create(['title' => 'برگه', 'slug' => 'seo-mod-page', 'status' => 'published', 'content' => '<p>x</p>']);
    SeoMeta::create(['seoable_type' => $page->getMorphClass(), 'seoable_id' => $page->id, 'robots_nofollow' => true]);
    expect($this->get('/seo-mod-page')->getContent())->toContain('<meta name="robots" content="index, nofollow">');
});

test('the live analyze endpoint is admin-only and returns the score and checks', function () {
    seoModuleOn();
    $post = seoPost();
    $payload = ['type' => 'post', 'id' => $post->id, 'keyword' => 'لاراول', 'title' => 'لاراول', 'content' => '<p>لاراول</p>'];

    $this->postJson(route('admin.seo.analyze'), $payload)->assertStatus(401);
    $res = $this->actingAs(seoAdmin())->postJson(route('admin.seo.analyze'), $payload)->assertOk()->json();
    expect($res['score'])->toBeInt()->and(count($res['checks']))->toBe(17);
});

test('the post and page lists show the stored SEO score', function () {
    seoModuleOn();
    $post = seoPost();
    SeoMeta::create(['seoable_type' => $post->getMorphClass(), 'seoable_id' => $post->id, 'score' => 83]);

    $this->actingAs(seoAdmin())->get(route('admin.posts.index'))->assertOk()
        ->assertSee('title="امتیاز سئو">سئو</th>', false)->assertSee('۸۳');
    $this->get(route('admin.pages.index'))->assertOk()->assertSee('title="امتیاز سئو">سئو</th>', false);
});

test('with the module active the new-post form still has the content editor and only the module SEO box', function () {
    // 🐛 ۲۰۲۶-۱۱-۱۹: سوییچ ماژول سئو به‌جای کارت پایه‌ی SEO دور کارت «محتوا» بود ⇒ فرم «پست جدید» جعبه‌ی محتوا نداشت
    seoModuleOn();
    $html = $this->actingAs(seoAdmin())->get(route('admin.posts.create'))->assertOk()->getContent();

    expect($html)->toContain('name="content" id="content"')
        ->toContain('id="seoBox"')
        ->not->toContain('تنظیمات SEO')
        ->and(substr_count($html, 'name="meta_title"'))->toBe(1);
});

test('without the module the new-post form has the content editor and the core SEO card', function () {
    $html = $this->actingAs(seoAdmin())->get(route('admin.posts.create'))->assertOk()->getContent();

    expect($html)->toContain('name="content" id="content"')->toContain('تنظیمات SEO')->not->toContain('id="seoBox"');
});
