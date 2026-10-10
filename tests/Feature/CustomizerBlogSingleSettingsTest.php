<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «وبلاگ ‹ تنظیمات برای هر نوشته» (بوت‌استرپ کاستومایزر) — چرخه‌ی واقعی
 * ذخیره→رندر (RULES.md ۴.۲) برای هر ۷ فیلد این بخش، قبل و بعد از
 * جداسازی RULES.md ۴.۱۰ باید بدون تغییر سبز بماند.
 */
function bssActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function bssBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('every blog-single-settings field is persisted as its own setting on publish', function () {
    bssActingAdmin($this);
    $url = '/admin/themes/bootstrap-classic/customizer';

    $payload = bssBase() + [
        'blog_single_sidebar' => 'right',
        'blog_single_features' => ['author', 'date', 'views'],
        'blog_single_title_meta_enabled' => true,
        'blog_single_meta_block_enabled' => true,
        'blog_single_related_columns' => '2',
        'blog_single_related_image_size' => 'large',
        'blog_single_related_title' => 'مطالب نزدیک',
    ];

    $this->postJson($url, $payload)->assertOk();

    expect(Setting::get('bootstrap_theme_blog_single_sidebar'))->toBe('right')
        ->and(json_decode(Setting::get('bootstrap_theme_blog_single_features'), true))->toBe(['author', 'date', 'views'])
        ->and(Setting::get('bootstrap_theme_blog_single_title_meta_enabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_blog_single_meta_block_enabled'))->toBe('1')
        ->and(Setting::get('bootstrap_theme_blog_single_related_columns'))->toBe('2')
        ->and(Setting::get('bootstrap_theme_blog_single_related_image_size'))->toBe('large')
        ->and(Setting::get('bootstrap_theme_blog_single_related_title'))->toBe('مطالب نزدیک');
});

test('a publish without the blog-single-settings keys leaves them untouched', function () {
    bssActingAdmin($this);
    Setting::set('bootstrap_theme_blog_single_sidebar', 'left');
    Setting::set('bootstrap_theme_blog_single_related_title', 'قبلی');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bssBase())->assertOk();

    expect(Setting::get('bootstrap_theme_blog_single_sidebar'))->toBe('left')
        ->and(Setting::get('bootstrap_theme_blog_single_related_title'))->toBe('قبلی');
});

test('clearing the related-title text field really empties it in storage', function () {
    bssActingAdmin($this);
    Setting::set('bootstrap_theme_blog_single_related_title', 'old');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bssBase() + [
        'blog_single_related_title' => '',
    ])->assertOk();

    expect(Setting::get('bootstrap_theme_blog_single_related_title'))->toBe('');
});

function bssCreatePublishedPosts($n): \Illuminate\Support\Collection
{
    $user = User::first() ?? User::create(['name' => 'bss', 'email' => 'bss@example.test', 'password' => bcrypt('x')]);
    return collect(range(1, $n))->map(function ($i) use ($user) {
        $post = Post::create([
            'user_id' => $user->id,
            'title' => 'نوشته تک ' . $i,
            'slug' => 'bss-post-' . $i . '-' . uniqid(),
            'content' => '<p>محتوای نوشته ' . $i . '</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes($i),
        ]);
        $post->forceFill(['created_at' => now()->subMinutes($i)])->save();
        return $post;
    });
}

test('the real published single-post page reflects sidebar, features, related-columns and related-title settings', function () {
    bssActingAdmin($this);
    $posts = bssCreatePublishedPosts(3);
    $target = $posts->first();

    Setting::set('bootstrap_theme_blog_single_sidebar', 'full-width');
    Setting::set('bootstrap_theme_blog_single_features', json_encode(['author'], JSON_UNESCAPED_UNICODE));
    Setting::set('bootstrap_theme_blog_single_related_columns', '2');
    Setting::set('bootstrap_theme_blog_single_related_title', 'نوشته‌های نزدیک');

    $html = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($html)->toContain('class="bs-blog-single container-fluid px-4 py-4"')
        ->and($html)->toMatch('/data-bs-sg="author"\s*>/')
        ->and($html)->toMatch('/data-bs-sg="date"\s+style="display:none"/')
        ->and(substr_count($html, 'data-bs-sg-relcol'))->toBeGreaterThan(0)
        ->and($html)->toContain('col-md-6')
        ->and($html)->toContain('>نوشته‌های نزدیک<');
});

test('related_columns=none hides the related-posts block entirely', function () {
    bssActingAdmin($this);
    bssCreatePublishedPosts(3);
    $target = Post::first();

    Setting::set('bootstrap_theme_blog_single_related_columns', 'none');

    $html = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($html)->toMatch('/id="bsSgRelated"\s+style="display:none"/');
});

/**
 * «هانست گپ» از قبل موجود (نه رگرسیون این جداسازی): این سه کلید ذخیره/بازخوانی
 * می‌شوند و در پنل گزینه دارند، ولی هیچ‌جای posts/show.blade.php خوانده نمی‌شوند —
 * دقیقاً همان الگوی blog_archive_pattern/blog_archive_image_size. گزارش شد، رفع نه.
 */
test('title_meta_enabled, meta_block_enabled and related_image_size have zero effect on render (honest gap)', function () {
    bssActingAdmin($this);
    bssCreatePublishedPosts(1);
    $target = Post::first();

    $before = $this->get('/' . $target->slug)->assertOk()->getContent();

    Setting::set('bootstrap_theme_blog_single_title_meta_enabled', '1');
    Setting::set('bootstrap_theme_blog_single_meta_block_enabled', '1');
    Setting::set('bootstrap_theme_blog_single_related_image_size', 'large');

    $after = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($after)->toBe($before);
});
