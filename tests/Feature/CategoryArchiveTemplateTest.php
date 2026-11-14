<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * «قالب بایگانی دسته (آرت‌منتور)» — ۲۰۲۶-۱۱-۱۰. برگه‌ی آرت‌منتوری انتخاب‌شده در «وبلاگ ‹ تنظیمات بایگانی» ‹ «قالب بایگانی
 * دسته» صفحه‌ی هر دسته‌بندی را نمایش می‌دهد: «عنوان» پویا = نام دسته، «محتوای نوشته» = توضیحات دسته، «نوشته‌ها ‹ نوشته‌های
 * دسته‌ی جاری» = فقط نوشته‌های همین دسته با صفحه‌بندی ?page و «تعداد پست‌ها»ی تنظیمات بایگانی.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
});

/**
 * @return array<string, mixed>
 */
function catTplW(string $type, array $content): array
{
    return ['id' => 'w_ctt_' . $type . '_' . uniqid(), 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => [], 'advanced' => []];
}

/**
 * @return array{0: Category, 1: Category}
 */
function catTplData(): array
{
    $user = User::first() ?? User::create(['name' => 'ctt', 'email' => 'ctt@example.test', 'password' => bcrypt('x')]);
    $cat = Category::create(['name' => 'دسته‌ی قالب بایگانی', 'slug' => 'ctt-cat-' . uniqid(), 'description' => '<p>توضیح <strong>HTML</strong> دسته</p>']);
    $other = Category::create(['name' => 'دسته‌ی دیگر', 'slug' => 'ctt-oth-' . uniqid()]);
    foreach ([['اول هم‌دسته', $cat, '2026-10-30'], ['دوم هم‌دسته', $cat, '2026-10-20'], ['سوم هم‌دسته', $cat, '2026-10-10'], ['نوشته‌ی بیگانه', $other, '2026-10-25']] as [$t, $c, $d]) {
        Post::create(['user_id' => $user->id, 'category_id' => $c->id, 'title' => $t, 'slug' => 'ctt-' . uniqid(), 'content' => '<p>' . $t . '</p>', 'status' => 'published', 'published_at' => $d . ' 10:00:00']);
    }

    return [$cat, $other];
}

function catTplPage(): Page
{
    return Page::create(['title' => 'قالب بایگانی', 'slug' => 'ctt-tpl-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => [[
        'id' => 'c_ctt', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
            catTplW('heading', ['text' => 'ثابت', 'tag' => 'h1', 'dynamicSource' => 'title']),
            catTplW('post-content', []),
            catTplW('posts', ['skin' => 'classic', 'columns' => 2, 'postsPerPage' => 20, 'currentArchive' => true, 'metaItems' => [], 'paginationType' => 'numbers']),
            catTplW('heading', ['text' => 'CTT-SIDE-MARK', 'tag' => 'h4']),
            catTplW('posts', ['skin' => 'classic', 'columns' => 1, 'postsPerPage' => 1, 'currentArchive' => true, 'metaItems' => [], 'paginationType' => 'none']),
        ],
    ]]]]);
}

test('a selected archive template renders the category with its name, HTML description and only its own posts, paginated with ?page', function () {
    [$cat] = catTplData();
    Setting::set('bootstrap_theme_blog_archive_template', 'page:' . catTplPage()->id);
    Setting::set('bootstrap_theme_blog_archive_posts_per_page', '2');

    $html = $this->get(route('category.show', $cat->slug))->assertOk()->getContent();
    expect($html)->toContain('>دسته‌ی قالب بایگانی</h1>')
        ->toContain('<p>توضیح <strong>HTML</strong> دسته</p>')
        ->toContain('اول هم‌دسته')->toContain('دوم هم‌دسته')
        ->not->toContain('سوم هم‌دسته')          // «تعداد پست‌ها» = ۲ از تنظیمات بایگانی، نه ۲۰ِ ویجت
        ->not->toContain('نوشته‌ی بیگانه')
        ->not->toContain('>ثابت<')
        ->not->toContain('bsBlogContainer')
        ->toContain('page=2');

    // صفحه‌ی ۲: فهرست اصلی جلو می‌رود؛ فهرست بدون صفحه‌بندی (نوار کناری، «تعداد» ۱ِ خودِ ویجت) همان جدیدترین می‌ماند
    $page2 = $this->get(route('category.show', $cat->slug) . '?page=2')->assertOk()->getContent();
    [$main2, $side2] = explode('CTT-SIDE-MARK', $page2, 2);
    expect($main2)->toContain('سوم هم‌دسته')->not->toContain('اول هم‌دسته')
        ->and($side2)->toContain('اول هم‌دسته')->not->toContain('دوم هم‌دسته')
        // ۲۰۲۶-۱۱-۱۰ (سئو، کنیبالیزیشن): توضیح دسته فقط روی صفحه‌ی ۱
        ->and($page2)->not->toContain('<p>توضیح <strong>HTML</strong> دسته</p>');
});

test('without a template, or with a missing page, the default theme category view is used', function () {
    [$cat] = catTplData();
    Setting::set('bootstrap_theme_blog_archive_template', '');
    $this->get(route('category.show', $cat->slug))->assertOk()->assertSee('bsBlogContainer', false);

    Setting::set('bootstrap_theme_blog_archive_template', 'page:999999');
    $this->get(route('category.show', $cat->slug))->assertOk()->assertSee('bsBlogContainer', false);
});

test('the posts widget current-category option is inert outside an archive template (normal page shows all posts)', function () {
    catTplData();
    $page = catTplPage();
    $page->update(['status' => 'published']);

    $html = $this->get('/' . $page->slug)->assertOk()->getContent();
    expect($html)->toContain('نوشته‌ی بیگانه')->toContain('اول هم‌دسته');
});

test('tag pages use the same archive template: tag name, its description and only posts with that tag', function () {
    [$cat, $other] = catTplData();
    $tag = \App\Models\Tag::create(['name' => 'برچسب قالب', 'slug' => 'ctt-tag-' . uniqid(), 'description' => 'توضیح برچسب']);
    $tagged = Post::where('title', 'دوم هم‌دسته')->first();
    $tagged->tags()->attach($tag->id);
    Post::where('title', 'نوشته‌ی بیگانه')->first()->tags()->attach($tag->id);
    Setting::set('bootstrap_theme_blog_archive_template', 'page:' . catTplPage()->id);

    $html = $this->get(route('tag.show', $tag->slug))->assertOk()->getContent();
    expect($html)->toContain('>برچسب قالب</h1>')->toContain('توضیح برچسب')
        ->toContain('دوم هم‌دسته')->toContain('نوشته‌ی بیگانه')
        ->not->toContain('اول هم‌دسته')->not->toContain('سوم هم‌دسته')
        ->not->toContain('bsBlogContainer');
});
