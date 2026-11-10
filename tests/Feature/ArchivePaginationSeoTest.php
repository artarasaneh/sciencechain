<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\PageSeo;

/**
 * ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن صفحه‌بندی) — بررسی کامل artarasaneh (۱۲۱۶ آدرس، ۱۵۷ صفحه‌ی صفحه‌بندی):
 * صفحه‌ی ۲+ هر دسته همان توضیح دسته (گاهی یک مقاله‌ی کامل) و همان meta description صفحه‌ی ۱ را داشت.
 * حالا توضیح فقط روی صفحه‌ی ۱ و meta description صفحه‌ی ۲+ پسوند «صفحه N» می‌گیرد (مثل <title>).
 * + 🐛 توضیح خودکار برگه (PageSeo) کلمه‌های بلوک‌های پشت‌سرهم را به هم می‌چسباند.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
});

function apsCategoryWithPosts(int $n): Category
{
    $user = User::first() ?? User::create(['name' => 'aps', 'email' => 'aps@example.test', 'password' => bcrypt('x')]);
    $cat = Category::create(['name' => 'دسته صفحه‌بندی', 'slug' => 'aps-cat', 'description' => '<h2>APS-DESC</h2><p>توضیح بلند دسته</p>', 'meta_description' => 'توضیح سئوی دسته']);
    foreach (range(1, $n) as $i) {
        Post::create(['user_id' => $user->id, 'category_id' => $cat->id, 'title' => 'نوشته ' . $i, 'slug' => 'aps-post-' . $i,
            'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now()->subMinutes($i)]);
    }
    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '2');

    return $cat;
}

test('the category description is shown on page 1 only', function () {
    $cat = apsCategoryWithPosts(5);

    expect($this->get(route('category.show', $cat->slug))->assertOk()->getContent())->toContain('<h2>APS-DESC</h2>')
        ->and($this->get(route('category.show', $cat->slug) . '?page=2')->assertOk()->getContent())->not->toContain('APS-DESC');
});

test('paginated archive pages get a page suffix on their meta description, page 1 does not', function () {
    $cat = apsCategoryWithPosts(5);

    expect($this->get(route('category.show', $cat->slug))->getContent())->toContain('<meta name="description" content="توضیح سئوی دسته">')
        ->and($this->get(route('category.show', $cat->slug) . '?page=2')->getContent())
        ->toContain('<meta name="description" content="توضیح سئوی دسته - صفحه ۲">')
        ->toContain('<title>دسته صفحه‌بندی - صفحه ۲ | ');
});

test('the automatic page description keeps a space between block elements', function () {
    $page = Page::create(['title' => 'برگه', 'slug' => 'aps-page', 'status' => 'published',
        'content' => '<h1>مرکز تخصصی</h1><h2>برنامه نویسی</h2><p>متن <strong>پررنگ</strong>&amp; ادامه</p>']);
    PageSeo::apply($page);

    // SEOTools خودش هنگام set escape می‌کند ⇒ یک‌بار &amp; (قبلاً entity خام دوباره escape می‌شد: &amp;amp;)
    expect(\Artesaos\SEOTools\Facades\SEOMeta::getDescription())->toBe('مرکز تخصصی برنامه نویسی متن پررنگ&amp; ادامه');
});
