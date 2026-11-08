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
 * «قالب تک‌نوشته (آرت‌منتور)» — ۲۰۲۶-۱۱-۰۸. یک برگه‌ی آرت‌منتوری که در کاستومایزر («وبلاگ ‹ تنظیمات برای هر
 * نوشته» ‹ «قالب تک‌نوشته») انتخاب شده، همه‌ی نوشته‌ها را نمایش می‌دهد؛ ویجت‌های پویا مقدار نوشته‌ی جاری را
 * می‌گیرند (عنوان، تاریخ شمسی، زمان مطالعه، «محتوای نوشته»، «نوشته‌ها ‹ مرتبط با نوشته‌ی جاری»).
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
function bstW(string $type, array $content): array
{
    return ['id' => 'w_bst_' . $type . '_' . uniqid(), 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => [], 'advanced' => []];
}

function bstPosts(): array
{
    $user = User::first() ?? User::create(['name' => 'bst', 'email' => 'bst@example.test', 'password' => bcrypt('x')]);
    $cat = Category::create(['name' => 'دسته قالب', 'slug' => 'bst-cat-' . uniqid()]);
    $other = Category::create(['name' => 'دسته دیگر', 'slug' => 'bst-oth-' . uniqid()]);
    $mk = fn ($t, $c, $d) => Post::create(['user_id' => $user->id, 'category_id' => $c, 'title' => $t, 'slug' => 'bst-' . uniqid(),
        'content' => '<p>متن کامل ' . $t . '</p><h2>زیرعنوان ' . $t . '</h2>', 'status' => 'published', 'published_at' => $d]);

    return [$mk('نوشته اصلی', $cat->id, '2026-10-30 10:00:00'), $mk('هم‌دسته', $cat->id, '2026-10-20 10:00:00'), $mk('دسته دیگر', $other->id, '2026-10-10 10:00:00')];
}

test('a selected ArtMentor template page renders every post with dynamic widgets', function () {
    [$main, $sibling, $foreign] = bstPosts();
    $tpl = Page::create(['title' => 'قالب نوشته', 'slug' => 'bst-tpl-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => [[
        'id' => 'c_bst', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
            bstW('heading', ['text' => 'ثابت', 'tag' => 'h1', 'dynamicSource' => 'title']),
            bstW('heading', ['text' => '', 'tag' => 'div', 'dynamicSource' => 'jdate']),
            bstW('heading', ['text' => '', 'tag' => 'div', 'dynamicSource' => 'readtime']),
            bstW('post-content', []),
            bstW('posts', ['skin' => 'cards', 'postsPerPage' => 3, 'relatedToCurrent' => true, 'metaItems' => []]),
        ],
    ]]]]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);

    $html = $this->get(route('blog.show', $main->slug))->assertOk()->getContent();

    expect($html)->toContain('>نوشته اصلی</h1>')
        ->toContain('۱۴۰۵/۰۸/۰۸')
        ->toContain('۱ دقیقه مطالعه')
        ->toContain('<p>متن کامل نوشته اصلی</p>')
        ->toContain('هم‌دسته')          // مرتبط: هم‌دسته
        ->not->toContain('>ثابت<');
    // مرتبط: نوشته‌ی جاری و دسته‌ی دیگر در فهرست مرتبط نیستند
    expect(substr_count($html, 'data-cat="دسته قالب"'))->toBe(1)
        ->and($html)->not->toContain('data-cat="دسته دیگر"');
});

test('without a template (or with an empty/missing page) the default theme single view is used', function () {
    [$main] = bstPosts();
    Setting::set('bootstrap_theme_blog_single_template', '');
    $this->get(route('blog.show', $main->slug))->assertOk()->assertSee('bsBlogSingle', false);

    Setting::set('bootstrap_theme_blog_single_template', 'page:999999');
    $this->get(route('blog.show', $main->slug))->assertOk()->assertSee('bsBlogSingle', false);
});

test('the posts widget does not crash when saved data lacks titleTag (regression)', function () {
    view('artmentor::partials._render_functions')->render();
    bstPosts();
    foreach (['cards', 'classic'] as $skin) {
        expect(pbRenderWidget(bstW('posts', ['skin' => $skin, 'postsPerPage' => 2, 'metaItems' => []])))->toContain('<h3');
    }
});

test('related-to-current renders nothing (no «not found» message) when the post has no related posts', function () {
    view('artmentor::partials._render_functions')->render();
    [, , $foreign] = bstPosts();
    request()->attributes->set('pb_current_post', $foreign);
    expect(pbRenderWidget(bstW('posts', ['skin' => 'cards', 'relatedToCurrent' => true, 'metaItems' => []])))->not->toContain('موردی یافت نشد')->not->toContain('<article');
});

test('the customizer persists the template choice and validates its format', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);
    $base = ['primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'dark_mode' => false];

    $this->postJson('/admin/themes/bootstrap-classic/customizer', $base + ['blog_single_template' => 'page:12'])->assertOk();
    expect(Setting::get('bootstrap_theme_blog_single_template'))->toBe('page:12');

    $this->postJson('/admin/themes/bootstrap-classic/customizer', $base + ['blog_single_template' => 'evil'])->assertStatus(422);
});
