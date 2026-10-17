<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «وبلاگ ‹ استایل دهی به آرشیو» (بوت‌استرپ کاستومایزر) — audit دوم، ۲۰۲۶-۱۰-۱۷.
 * این صفحه فقط ۱۴ کاشی GSE خالی است (بدون هیچ فیلد/رفتار اختصاصی)؛ ذخیره/قوانین/dirty-tracking
 * از قبل توسط تست‌های عمومی GSE پوشش داده شده (CustomizerPublishChangesOnlyTest). تست‌های زیر فقط
 * دو چیز اختصاصی همین بخش را اثبات می‌کنند: پنل همان ۱۴ کاشی را دارد، و هیچ «هانست گپ»ی نیست —
 * هر ۱۴ کلید واقعاً یک سلکتور CSS معتبر دارد که روی صفحه‌ی منتشرشده‌ی وبلاگ اثر واقعی می‌گذارد.
 */
function bastyActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function bastyBase(): array
{
    return ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];
}

test('the customizer panel page loads with all 14 blog-archive-styling tiles', function () {
    bastyActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="blog-archive-styling"')
        ->and(substr_count($html, 'data-gse-open="blog-archive-'))->toBe(14);
});

test('each of the 14 blog_archive_*_style keys renders real CSS on the published /blog page (no honest gap)', function () {
    bastyActingAdmin($this);
    $user = User::first() ?? User::create(['name' => 'bas', 'email' => 'bas@example.test', 'password' => bcrypt('x')]);
    Post::create([
        'user_id' => $user->id, 'title' => 'نوشته‌ی تست استایل آرشیو', 'slug' => 'bas-styling-' . uniqid(),
        'content' => '<p>x</p>', 'status' => 'published', 'published_at' => now(),
    ]);

    $selectors = [
        'blog_archive_container_style' => '.bs-blog-container',
        'blog_archive_posts_style' => '.bs-blog-post',
        'blog_archive_image_style' => '.bs-blog-image',
        'blog_archive_hover_icon_style' => '.bs-blog-hover-icon',
        'blog_archive_package_style' => '.bs-blog-package',
        'blog_archive_title_style' => '.bs-blog-title',
        'blog_archive_pagination_style' => '.bs-blog-pagination .page-link',
        'blog_archive_readmore_style' => '.bs-blog-readmore',
        'blog_archive_readmore_icon_style' => '.bs-blog-readmore-icon',
        'blog_archive_excerpt_style' => '.bs-blog-excerpt',
        'blog_archive_meta_container_style' => '.bs-blog-meta',
        'blog_archive_meta_avatar_style' => '.bs-blog-meta-avatar',
        'blog_archive_meta_title_style' => '.bs-blog-meta-title',
        'blog_archive_meta_date_style' => '.bs-blog-meta-date',
    ];

    foreach ($selectors as $key => $cssSelector) {
        Setting::set('bootstrap_theme_' . $key, json_encode(['typography' => ['normal' => ['color' => '#123456']]], JSON_UNESCAPED_UNICODE));
    }

    $html = $this->get('/blog')->assertOk()->getContent();

    foreach ($selectors as $key => $cssSelector) {
        expect($html)->toContain($cssSelector . '{color:#123456}');
    }
});

test('a publish without the blog_archive_*_style keys leaves them untouched', function () {
    bastyActingAdmin($this);
    Setting::set('bootstrap_theme_blog_archive_title_style', json_encode(['typography' => ['normal' => ['color' => '#654321']]]));

    $this->postJson('/admin/themes/bootstrap-classic/customizer', bastyBase())->assertOk();

    expect(Setting::get('bootstrap_theme_blog_archive_title_style'))->toBe(json_encode(['typography' => ['normal' => ['color' => '#654321']]]));
});
