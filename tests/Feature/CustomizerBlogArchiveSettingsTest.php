<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «وبلاگ ‹ تنظیمات بایگانی» (بوت‌استرپ کاستومایزر) — چرخه‌ی واقعی
 * ذخیره→رندر (RULES.md ۴.۲) برای هر ۱۶ فیلد این بخش، قبل و بعد از
 * جداسازی RULES.md ۴.۱۰ باید بدون تغییر سبز بماند.
 */
function basActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function basBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every blog-archive-settings field is persisted as its own setting on publish', function () {
    basActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $payload = basBase() + [
        'blog_archive_title_type' => 'custom-shortcode',
        'blog_archive_title_image' => '/img.png',
        'blog_archive_title_shortcode' => '<p>کد</p>',
        'blog_archive_title_page' => '3',
        'blog_archive_pattern' => 'pattern-5',
        'blog_archive_sidebar' => 'right',
        'blog_archive_description_after' => true,
        'blog_archive_placeholder_enabled' => false,
        'blog_archive_dual_image_height' => false,
        'blog_archive_image_size' => 'medium',
        'blog_archive_posts_per_page' => 7,
        'blog_archive_excerpt_by' => 'chars',
        'blog_archive_excerpt_length' => 55,
        'blog_archive_readmore_text' => 'بیشتر بخوانید',
        'blog_archive_readmore_icon' => 'fa-solid fa-angle-left',
        'blog_archive_hover_icon' => 'fa-solid fa-star',
    ];

    $this->postJson($url, $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_blog_archive_title_type'))->toBe('custom-shortcode')
        ->and(Setting::get('bootstrap_theme_blog_archive_title_image'))->toBe('/img.png')
        ->and(Setting::get('bootstrap_theme_blog_archive_title_shortcode'))->toBe('<p>کد</p>')
        ->and(Setting::get('bootstrap_theme_blog_archive_title_page'))->toBe('3')
        ->and(Setting::get('bootstrap_theme_blog_archive_pattern'))->toBe('pattern-5')
        ->and(Setting::get('bootstrap_theme_blog_archive_sidebar'))->toBe('right')
        ->and(Setting::get('bootstrap_theme_blog_archive_description_after'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_blog_archive_placeholder_enabled'))->toBe('0')
        ->and(Setting::get('bootstrap_theme_blog_archive_dual_image_height'))->toBe('0')
        ->and(Setting::get('bootstrap_theme_blog_archive_image_size'))->toBe('medium')
        ->and(Setting::get('bootstrap_theme_blog_archive_posts_per_page'))->toBe('7')
        ->and(Setting::get('bootstrap_theme_blog_archive_excerpt_by'))->toBe('chars')
        ->and(Setting::get('bootstrap_theme_blog_archive_excerpt_length'))->toBe('55')
        ->and(Setting::get('bootstrap_theme_blog_archive_readmore_text'))->toBe('بیشتر بخوانید')
        ->and(Setting::get('bootstrap_theme_blog_archive_readmore_icon'))->toBe('fa-solid fa-angle-left')
        ->and(Setting::get('bootstrap_theme_blog_archive_hover_icon'))->toBe('fa-solid fa-star');
});

test('a publish without the blog-archive-settings keys leaves them untouched', function () {
    basActingAdmin($this);
    Setting::set('bootstrap_theme_blog_archive_readmore_text', 'قبلی');
    Setting::set('bootstrap_theme_blog_archive_sidebar', 'left');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', basBase())->assertOk();

    expect(Setting::get('bootstrap_theme_blog_archive_readmore_text'))->toBe('قبلی')
        ->and(Setting::get('bootstrap_theme_blog_archive_sidebar'))->toBe('left');
});

test('clearing text fields (title image/shortcode, readmore text/icon, hover icon) really empties them', function () {
    basActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';
    Setting::set('bootstrap_theme_blog_archive_title_image', '/old.png');
    Setting::set('bootstrap_theme_blog_archive_title_shortcode', 'old');
    Setting::set('bootstrap_theme_blog_archive_readmore_text', 'old');
    Setting::set('bootstrap_theme_blog_archive_readmore_icon', 'fa-old');
    Setting::set('bootstrap_theme_blog_archive_hover_icon', 'fa-old');

    $this->postJson($url, basBase() + [
        'blog_archive_title_image' => '',
        'blog_archive_title_shortcode' => '',
        'blog_archive_readmore_text' => '',
        'blog_archive_readmore_icon' => '',
        'blog_archive_hover_icon' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_blog_archive_title_image'))->toBe('')
        ->and(Setting::get('bootstrap_theme_blog_archive_title_shortcode'))->toBe('')
        ->and(Setting::get('bootstrap_theme_blog_archive_readmore_text'))->toBe('')
        ->and(Setting::get('bootstrap_theme_blog_archive_readmore_icon'))->toBe('')
        ->and(Setting::get('bootstrap_theme_blog_archive_hover_icon'))->toBe('');
});

function basCreatePublishedPosts($n): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'bas', 'email' => 'bas@example.test', 'password' => bcrypt('x')]);
    return collect(range(1, $n))->map(function ($i) use ($user) {
        $post = Post::create([
            'user_id' => $user->id,
            'title' => 'نوشته تست ' . $i,
            'slug' => 'bas-post-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای نوشته ' . $i . '</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
        ]);
        // ترتیب latest() بر اساس created_at است؛ برای این‌که ترتیب نوشته‌ها در صفحه‌بندی قابل‌پیش‌بینی باشد.
        $post->forceFill(['created_at' => now()->subMinutes($i)])->save();
        return $post;
    });
}

test('the real published page reflects title type disabled, sidebar, posts-per-page, excerpt and readmore settings', function () {
    basActingAdmin($this);
    $posts = basCreatePublishedPosts(5);
    $posts->first()->update(['featured_image' => 'posts/bas-featured.png']);

    Setting::set('bootstrap_theme_blog_archive_title_type', 'disabled');
    Setting::set('bootstrap_theme_blog_archive_sidebar', 'full-width');
    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '2');
    Setting::set('bootstrap_theme_blog_archive_excerpt_by', 'chars');
    Setting::set('bootstrap_theme_blog_archive_excerpt_length', '5');
    Setting::set('bootstrap_theme_blog_archive_readmore_text', 'ادامه‌ی تست');
    Setting::set('bootstrap_theme_blog_archive_readmore_icon', 'fa-solid fa-angle-left');
    Setting::set('bootstrap_theme_blog_archive_hover_icon', 'fa-solid fa-star');
    Setting::set('bootstrap_theme_blog_archive_placeholder_enabled', '0');

    $html = $this->get('/blog')->assertOk()->getContent();

    expect($html)->toContain('id="bsBlogBreadcrumb"')
        ->and($html)->toMatch('/id="bsBlogBreadcrumb"\s+style="display:none"/')
        ->and($html)->toMatch('/id="bsBlogTitle"\s+style="display:none"/')
        ->and(substr_count($html, 'card h-100 border-0 shadow-sm bs-blog-post">'))->toBe(2)
        ->and($html)->toContain('data-bs-blog-readmore>ادامه‌ی تست')
        ->and($html)->toContain('fa-solid fa-angle-left ms-1 bs-blog-readmore-icon')
        ->and($html)->toContain('<i class="fa-solid fa-star" data-bs-blog-hover-icon>')
        ->and($html)->not->toContain('class="d-flex align-items-center justify-content-center bg-light text-muted bs-blog-placeholder"');
});

test('custom-page-content title type renders the chosen page content, custom-image and custom-shortcode render their own content', function () {
    basActingAdmin($this);
    $page = Page::create(['title' => 'برگه آزمون', 'slug' => 'bas-page-' . uniqid(), 'content' => '<p data-bas-page>محتوای برگه</p>', 'status' => 'published']);

    Setting::set('bootstrap_theme_blog_archive_title_type', 'custom-page-content');
    Setting::set('bootstrap_theme_blog_archive_title_page', (string) $page->id);
    $html = $this->get('/blog')->assertOk()->getContent();
    expect($html)->toContain('<p data-bas-page>محتوای برگه</p>');

    Setting::set('bootstrap_theme_blog_archive_title_type', 'custom-image');
    Setting::set('bootstrap_theme_blog_archive_title_image', '/custom-title.png');
    $html = $this->get('/blog')->assertOk()->getContent();
    expect($html)->toContain('<img src="/custom-title.png" alt="" class="img-fluid w-100 rounded">');

    Setting::set('bootstrap_theme_blog_archive_title_type', 'custom-shortcode');
    Setting::set('bootstrap_theme_blog_archive_title_shortcode', '<p data-marker>شورت‌کد</p>');
    $html = $this->get('/blog')->assertOk()->getContent();
    expect($html)->toContain('<p data-marker>شورت‌کد</p>');
});
