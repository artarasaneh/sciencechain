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
 * «هانست گپ» باقی‌مانده (از قبل موجود، نه رگرسیون): related_image_size ذخیره/بازخوانی
 * می‌شود و در پنل گزینه دارد، ولی هیچ‌جای posts/show.blade.php خوانده نمی‌شود — دقیقاً
 * همان الگوی blog_archive_pattern/blog_archive_image_size. گزارش شد، رفع نه.
 */
test('related_image_size has zero effect on render (honest gap)', function () {
    bssActingAdmin($this);
    bssCreatePublishedPosts(1);
    $target = Post::first();

    $before = $this->get('/' . $target->slug)->assertOk()->getContent();

    Setting::set('bootstrap_theme_blog_single_related_image_size', 'large');

    $after = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($after)->toBe($before);
});

/**
 * «عنوان متا پست»: پیشوند متنی توصیفی («منتشر شده توسط»/«منتشر شده در») فقط جلوی
 * نویسنده/تاریخ ظاهر می‌شود — نه جلوی دسته‌بندی/بازدید. طبق مرجع تصویری کاربر (۲۰۲۶-۱۰-۱۰).
 */
test('title_meta_enabled prefixes author and date with descriptive labels, not category', function () {
    bssActingAdmin($this);
    bssCreatePublishedPosts(1);
    $target = Post::first();

    // برچسب‌ها همیشه در DOM هستن (پیش‌نمایش زنده‌ی JS بدون ری‌لود صفحه قابل toggle باشه)،
    // پس تفاوت واقعی «display:none» روی خودِ <span class="bs-bsg-meta-label"> است.
    $withoutLabel = $this->get('/' . $target->slug)->assertOk()->getContent();
    expect($withoutLabel)->toMatch('/bs-bsg-meta-label"\s+style="display:none"\s*>منتشر شده توسط/')
        ->and($withoutLabel)->toMatch('/bs-bsg-meta-label"\s+style="display:none"\s*>منتشر شده در/');

    Setting::set('bootstrap_theme_blog_single_title_meta_enabled', '1');
    $withLabel = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($withLabel)->toMatch('/bs-bsg-meta-label"\s*>منتشر شده توسط/')
        ->and($withLabel)->toMatch('/bs-bsg-meta-label"\s*>منتشر شده در/')
        ->and($withLabel)->not->toContain('bs-bsg-meta-label" style="display:none"');
});

/**
 * «بلوک متا پست»: چیدمان ردیف افقی → ستون عمودی (کلاس bs-bsg-meta-block روی کانتینر).
 */
test('meta_block_enabled switches the meta row to a vertical block layout', function () {
    bssActingAdmin($this);
    bssCreatePublishedPosts(1);
    $target = Post::first();

    // توجه: کلاس «bs-bsg-meta-block» به‌عنوان رشته همیشه توی <style> لایوت هست (تعریف CSS)؛
    // پس باید دقیقاً خودِ attribute class روی #bsBsgTitleMeta رو چک کنیم، نه substring خام.
    $row = $this->get('/' . $target->slug)->assertOk()->getContent();
    expect($row)->toContain('id="bsBsgTitleMeta" class="d-flex align-items-center gap-3 small bs-mutedtxt mb-4 flex-wrap bs-bsg-title-meta"');

    Setting::set('bootstrap_theme_blog_single_meta_block_enabled', '1');
    $block = $this->get('/' . $target->slug)->assertOk()->getContent();

    expect($block)->toContain('id="bsBsgTitleMeta" class="d-flex align-items-center gap-3 small bs-mutedtxt mb-4 flex-wrap bs-bsg-title-meta bs-bsg-meta-block"');
});
