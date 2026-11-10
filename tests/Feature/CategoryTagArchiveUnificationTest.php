<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;

/**
 * ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر، یکسان‌سازی): /category/{slug} و /tag/{slug} قبلاً دو فایل کاملاً جدا و
 * دستی‌نویس بودن و هیچ تنظیم «وبلاگ ‹ تنظیمات بایگانی» را نمی‌خواندن (الگو/نوارکناری/چکیده/توضیحات‌بعدی/
 * تعداد پست‌ها). حالا با /blog از همان بدنه‌ی مشترک frontend/partials/_blog_archive_listing.blade.php
 * استفاده می‌کنن — این تست‌ها هر سه تنظیم را واقعاً روی هر دو صفحه تأیید می‌کنن (اولین Pest coverage این
 * دو route، قبلاً هیچ تستی نداشتن).
 */
function ctauActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function ctauCreatePublishedPosts($n, ?int $categoryId = null): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'ctau', 'email' => 'ctau@example.test', 'password' => bcrypt('x')]);

    return collect(range(1, $n))->map(function ($i) use ($user, $categoryId) {
        $post = Post::create([
            'user_id' => $user->id,
            'category_id' => $categoryId,
            'title' => 'نوشته یکسان‌سازی ' . $i,
            'slug' => 'ctau-post-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای نوشته ' . $i . '</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
        ]);
        $post->forceFill(['created_at' => now()->subMinutes($i)])->save();

        return $post;
    });
}

test('a category page follows the real blog-archive sidebar, pattern and excerpt settings', function () {
    ctauActingAdmin($this);
    $cat = Category::create(['name' => 'دسته یکسان‌سازی', 'slug' => 'ctau-cat-' . uniqid()]);
    ctauCreatePublishedPosts(2, $cat->id);

    Setting::set('bootstrap_theme_blog_archive_sidebar', 'right');
    Setting::set('bootstrap_theme_blog_archive_pattern', 'pattern-3');
    Setting::set('bootstrap_theme_blog_archive_excerpt_length', '10');

    $html = $this->get('/category/' . $cat->slug)->assertOk()->getContent();
    expect($html)->toContain('<aside class="col-lg-3 bs-sbl-col bs-sbl-right"')
        ->toContain('bs-blog-card-compact')
        ->toContain('bs-blog-excerpt');
});

test('a tag page follows the real blog-archive sidebar and pattern settings too', function () {
    ctauActingAdmin($this);
    $tag = Tag::create(['name' => 'یکسان‌سازی', 'slug' => 'ctau-tag-' . uniqid()]);
    $posts = ctauCreatePublishedPosts(2);
    $posts->each(fn ($p) => $p->tags()->attach($tag->id));

    Setting::set('bootstrap_theme_blog_archive_sidebar', 'left');
    Setting::set('bootstrap_theme_blog_archive_pattern', 'pattern-5');

    $html = $this->get('/tag/' . $tag->slug)->assertOk()->getContent();
    expect($html)->toContain('<aside class="col-lg-3 bs-sbl-col bs-sbl-left"')
        ->toContain('bs-blog-card-overlay');
});

test('category description respects description_after; tag description and its real color badge still render', function () {
    ctauActingAdmin($this);
    $cat = Category::create(['name' => 'دسته توضیح‌دار', 'slug' => 'ctau-desc-cat-' . uniqid(), 'description' => 'توضیح واقعی دسته']);
    ctauCreatePublishedPosts(2, $cat->id);

    $html = $this->get('/category/' . $cat->slug)->assertOk()->getContent();
    expect(strpos($html, 'id="bsBlogCatDesc"'))->toBeLessThan(strpos($html, 'id="bsBlogGrid"'))
        ->and($html)->toContain('توضیح واقعی دسته');

    Setting::set('bootstrap_theme_blog_archive_description_after', '1');
    $html = $this->get('/category/' . $cat->slug)->getContent();
    expect(strpos($html, 'id="bsBlogCatDesc"'))->toBeGreaterThan(strpos($html, 'bs-blog-pagination'));

    $tag = Tag::create(['name' => 'رنگی', 'slug' => 'ctau-color-tag-' . uniqid(), 'color' => '#ff00aa', 'description' => 'توضیح واقعی برچسب']);
    ctauCreatePublishedPosts(1)->each(fn ($p) => $p->tags()->attach($tag->id));
    $tagHtml = $this->get('/tag/' . $tag->slug)->assertOk()->getContent();
    expect($tagHtml)->toContain('background:#ff00aa')->toContain('#رنگی')->toContain('توضیح واقعی برچسب');
});

test('posts-per-page setting is respected on category and tag pages (previously hardcoded to 12)', function () {
    ctauActingAdmin($this);
    $cat = Category::create(['name' => 'دسته صفحه‌بندی', 'slug' => 'ctau-page-cat-' . uniqid()]);
    ctauCreatePublishedPosts(3, $cat->id);
    $tag = Tag::create(['name' => 'صفحه‌بندی', 'slug' => 'ctau-page-tag-' . uniqid()]);
    ctauCreatePublishedPosts(3)->each(fn ($p) => $p->tags()->attach($tag->id));

    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '1');

    $catHtml = $this->get('/category/' . $cat->slug)->assertOk()->getContent();
    expect(substr_count($catHtml, 'card h-100 border-0 shadow-sm bs-blog-post'))->toBe(1)
        ->and($catHtml)->toContain('page=2')->toContain('page=3');

    $tagHtml = $this->get('/tag/' . $tag->slug)->assertOk()->getContent();
    expect(substr_count($tagHtml, 'card h-100 border-0 shadow-sm bs-blog-post'))->toBe(1)
        ->and($tagHtml)->toContain('page=2')->toContain('page=3');
});

test('an inactive category still 404s; a non-existent tag still 404s (unchanged)', function () {
    ctauActingAdmin($this);
    $cat = Category::create(['name' => 'غیرفعال', 'slug' => 'ctau-inactive-' . uniqid(), 'is_active' => false]);

    $this->get('/category/' . $cat->slug)->assertStatus(404);
    $this->get('/tag/ctau-no-such-tag-' . uniqid())->assertStatus(404);
});

test('an HTML category description renders as HTML, a plain-text one stays escaped', function () {
    // 🐛 ۲۰۲۶-۱۱-۱۰: توضیح HTML (درون‌ریزی از Botble) به‌صورت کد خام (&lt;p&gt;…) روی صفحه‌ی دسته دیده می‌شد
    ctauActingAdmin($this);
    $html = Category::create(['name' => 'دسته HTML', 'slug' => 'ctau-html-desc', 'description' => '<p><strong>آموزش</strong> طراحی</p><nav>فهرست</nav>']);
    $plain = Category::create(['name' => 'دسته ساده', 'slug' => 'ctau-plain-desc', 'description' => 'متن ساده با 2 < 3']);

    $this->get(route('category.show', $html->slug))->assertOk()
        ->assertSee('<div class="bs-mutedtxt mb-4 bs-blog-cat-desc" id="bsBlogCatDesc"><p><strong>آموزش</strong> طراحی</p><nav>فهرست</nav></div>', false)
        ->assertDontSee('&lt;strong&gt;', false);
    $this->get(route('category.show', $plain->slug))->assertOk()
        ->assertSee('<p class="bs-mutedtxt mb-4 bs-blog-cat-desc" id="bsBlogCatDesc">متن ساده با 2 &lt; 3</p>', false);
});
