<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;

/**
 * «وبلاگ ‹ طرح‌ها برای هر نوشته» (بوت‌استرپ کاستومایزر) — قبل و بعد از جداسازی RULES.md
 * ۴.۱۰ باید بدون تغییر سبز بماند. ۱۸ کلید blog_single_*_style توسط GSE_STYLE_KEYS
 * مشترک کنترلر پوشش داده می‌شن (تست‌های عمومی GSE قبلاً اون‌ها رو چک می‌کنن، اینجا
 * تکرار نشد). این بخش برخلاف سیبلینگ «پروژه‌ها»، توگل مادر ندارد.
 *
 * 🐛 رفع شد (audit، ۲۰۲۶-۱۰-۱۷): لینک «دسته‌بندی» در ردیف متای عنوان دو attribute
 * `class` جدا داشت (`class="bs-bsg-meta" ... class="badge ..."`) — مرورگر فقط اولی را
 * می‌خواند، کلاس‌های بج (رنگ/شکل) واقعاً روی سایت اعمال نمی‌شدن.
 */
function bsgActingAdmin($test): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function bsgPost(array $overrides = []): Post
{
    $user = User::first() ?? User::create(['name' => 'bsg', 'email' => 'bsg@example.test', 'password' => bcrypt('x')]);

    return Post::create(array_merge([
        'user_id' => $user->id,
        'title' => 'نوشته‌ی تست استایل',
        'slug' => 'bsg-styling-' . uniqid(),
        'content' => '<p>x</p>',
        'status' => 'published',
        'published_at' => now(),
        'is_commentable' => true,
    ], $overrides));
}

test('the customizer panel page loads with exactly the 18 blog-single-styling tiles', function () {
    bsgActingAdmin($this);

    $html = $this->get('/admin/themes/bootstrap-classic/customizer')->assertOk()->getContent();

    expect($html)->toContain('data-page="blog-single-styling"')
        ->and(substr_count($html, 'data-gse-open="blog-single-'))->toBe(18);
});

/**
 * اثبات مستقیم: یک GSE style واقعی برای «عنوان» ست می‌شه و باید CSS واقعی روی
 * صفحه‌ی منتشرشده‌ی نوشته تولید بشه (نه فقط ذخیره در DB بدون اثر).
 */
test('a saved blog_single_title_style actually renders real CSS on the published post page', function () {
    bsgActingAdmin($this);
    $post = bsgPost();

    Setting::set('bootstrap_theme_blog_single_title_style', json_encode(['typography' => ['normal' => ['color' => '#ff0000']]], JSON_UNESCAPED_UNICODE));

    $html = $this->get('/' . $post->slug)->assertOk()->getContent();

    expect($html)->toContain('.bs-bsg-title{color:#ff0000}');
});

/**
 * رگرسیون باگ «دسته‌بندی»: لینک متای دسته‌بندی باید هم کلاس GSE (`bs-bsg-meta`)
 * هم کلاس‌های بج بوت‌استرپ را همزمان داشته باشد — نه یک attribute class دوم جدا
 * که اولی را overwrite کند.
 */
test('the category meta link keeps both the GSE class and the badge classes', function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    $category = \App\Models\Category::create(['name' => 'دسته‌ی تست', 'slug' => 'bsg-cat-' . uniqid()]);
    $post = bsgPost(['category_id' => $category->id]);

    $html = $this->get('/' . $post->slug)->assertOk()->getContent();

    // دقیقاً یک attribute class روی این تگ — نه دو `class=` جدا.
    preg_match('/<a[^>]*data-bs-sg="categories"[^>]*>/', $html, $m);
    expect($m)->not->toBeEmpty();
    expect(substr_count($m[0], 'class="'))->toBe(1);
    expect($m[0])->toContain('bs-bsg-meta')->toContain('badge');
});
