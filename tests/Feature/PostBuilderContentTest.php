<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\EditorContentCss;

/**
 * ویرایش نوشته با آرت‌منتور (۲۰۲۶-۱۱-۲۴):
 * - ذخیره به متن واقعی نوشته (`content`) می‌رسد — قبلاً فقط builder_data ذخیره می‌شد که سایت هرگز نمی‌خواند.
 * - اگر بعد از آن متن در فرم معمولی عوض شود، ویرایشگر از متن تازه ساخته می‌شود (نه نسخه‌ی کهنه‌ی آرت‌منتور).
 * - تصویر شاخص پویای «قالب تک‌نوشته» alt = عنوان نوشته.
 * - تایپوگرافی بوم ویرایشگر از CSS «قالب تک‌نوشته» گرفته می‌شود.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    if (! \Illuminate\Support\Facades\Schema::hasColumn('posts', 'builder_data')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

function pbcAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

function pbcPost(string $content = '<p>متن قدیم</p>'): Post
{
    $user = User::first() ?? User::factory()->create();
    $cat = Category::create(['name' => 'دسته pbc', 'slug' => 'pbc-' . uniqid()]);

    return Post::create(['user_id' => $user->id, 'category_id' => $cat->id, 'title' => 'عنوان مقاله pbc', 'slug' => 'pbc-' . uniqid(),
        'content' => $content, 'status' => 'published', 'published_at' => now()->subDay(), 'featured_image' => 'pbc.jpg']);
}

/**
 * @param  array<int, array<string, mixed>>  $children
 * @return array<string, mixed>
 */
function pbcContainer(array $children, array $advanced = []): array
{
    return ['id' => 'c_pbc_' . uniqid(), 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => $advanced, 'children' => $children];
}

function pbcText(string $html, array $extra = []): array
{
    return ['id' => 'w_pbc_' . uniqid(), 'type' => 'widget', 'widget' => 'richtext', 'content' => array_merge(['html' => $html], $extra), 'style' => [], 'advanced' => []];
}

test('saving a post in ArtMentor writes the text to the post content the site shows', function () {
    $post = pbcPost();
    $config = ['version' => '1.0', 'containers' => [pbcContainer([pbcText('<h2>تیتر تازه</h2><p>متن تازه</p>')])]];

    $this->actingAs(pbcAdmin())->postJson(route('post-builder.save', $post), ['config' => $config])->assertOk();

    $post->refresh();
    // ساختار ساده (یک کانتینر، فقط متن بی‌استایل) ⇒ همان HTML تمیز، بدون پوسته‌ی آرت‌منتور
    expect($post->content)->toBe('<h2>تیتر تازه</h2><p>متن تازه</p>')
        ->and($post->builder_data['contentHash'])->toBe(md5($post->content));
    Setting::set('bootstrap_theme_blog_single_template', '');
    $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('متن تازه')->assertDontSee('متن قدیم');
});

test('a styled or multi-container layout is saved as fully rendered HTML', function () {
    $post = pbcPost();
    $config = ['containers' => [
        pbcContainer([pbcText('<p>ستون اول</p>', ['color' => '#ff0000'])]),
        pbcContainer([pbcText('<p>ستون دوم</p>')]),
    ]];

    $this->actingAs(pbcAdmin())->postJson(route('post-builder.save', $post), ['config' => $config])->assertOk();

    $content = $post->refresh()->content;
    expect($content)->toContain('ستون اول')->toContain('ستون دوم')
        ->toContain('class="pb-richtext"')
        ->toContain('color:#ff0000');
});

test('after the text is changed in the normal post form, the editor rebuilds from the new text', function () {
    $post = pbcPost();
    $admin = pbcAdmin();
    $this->actingAs($admin)->postJson(route('post-builder.save', $post), ['config' => ['containers' => [pbcContainer([pbcText('<p>نسخه‌ی آرت‌منتور</p>')])]]])->assertOk();
    // ویرایش در فرم معمولی (فقط content عوض می‌شود)
    $post->refresh()->update(['content' => '<p>ویرایش‌شده در فرم معمولی</p>']);

    $this->actingAs($admin)->get(route('post-builder.edit', $post))->assertOk()
        ->assertViewHas('builderConfig', function (array $c) {
            $json = json_encode($c, JSON_UNESCAPED_UNICODE);

            return str_contains($json, 'ویرایش‌شده در فرم معمولی') && ! str_contains($json, 'نسخه‌ی آرت‌منتور');
        });
});

test('the dynamic featured image of the single-post template uses the post title as alt', function () {
    $post = pbcPost();
    $tpl = Page::create(['title' => 'قالب pbc', 'slug' => 'pbc-tpl-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => [
        pbcContainer([
            ['id' => 'w_pbc_img', 'type' => 'widget', 'widget' => 'image', 'content' => ['alt' => 'تصویر شاخص نوشته', 'dynamicSource' => 'image', 'width' => '100%'], 'style' => [], 'advanced' => []],
            ['id' => 'w_pbc_pc', 'type' => 'widget', 'widget' => 'post-content', 'content' => [], 'style' => [], 'advanced' => []],
        ]),
    ]]]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);

    $html = $this->get(route('blog.show', $post->slug))->assertOk()->getContent();

    expect($html)->toContain('alt="عنوان مقاله pbc"')->not->toContain('alt="تصویر شاخص نوشته"');
});

test('editor typography takes the post-body rules of the single-post template', function () {
    $tpl = Page::create(['title' => 'قالب css', 'slug' => 'pbc-css-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => [
        pbcContainer([
            pbcContainer([['id' => 'w_pc', 'type' => 'widget', 'widget' => 'post-content', 'content' => [], 'style' => [], 'advanced' => ['cssClass' => 'ar-post-body']]]),
        ], ['customCss' => "selector .ar-post-body h2{font-size:32px;color:#14176C}\nselector .ar-post-body a{color:#F7A400}\nselector .ar-post-meta ul{display:flex}\n@media (max-width:1024px){selector .ar-post-body h2{font-size:20px}}"]),
    ]]]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);

    $css = EditorContentCss::css('body', true);

    expect($css)->toContain('body h2{font-size:32px;color:#14176C}')
        ->toContain('body a{color:#F7A400}')
        ->not->toContain('ar-post-meta')          // ربطی به بدنه‌ی نوشته ندارد
        ->not->toContain('font-size:20px')        // قواعد @media کنار می‌روند
        ->and(EditorContentCss::css('body', false))->not->toContain('#F7A400'); // برگه‌ها: فقط پیش‌فرض بوت‌استرپ
});
