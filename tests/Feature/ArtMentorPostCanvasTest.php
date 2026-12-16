<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * کانواس نسخه‌ی ۲ ویرایشگر نوشته (۲۰۲۶-۱۲-۰۸): iframe = خودِ صفحه‌ی نوشته و متن نوشته دقیقاً همان که سایت از
 * `posts.content` نشان می‌دهد (Modules\ArtMentor\Support\PostContent) — حالت «ساده» (HTML خام) با «پوسته‌ی شفاف»،
 * هر چیدمان دیگر با رندر کامل؛ + 🐛 runtime آرت‌منتور برای متن چیدمان‌دار روی صفحه‌ی نوشته.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

/**
 * ادمین لاگین‌شده.
 */
function pcAdmin($test): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);

    return $admin;
}

/**
 * یک نوشته‌ی منتشرشده.
 */
function pcPost(string $content, string $status = 'published'): Post
{
    return Post::create([
        'title' => 'نوشته‌ی کانواس', 'slug' => 'pc-post-' . uniqid(), 'content' => $content, 'status' => $status,
        'user_id' => User::factory()->create()->id, 'published_at' => now()->subDay(),
    ]);
}

/**
 * چیدمان «ساده» (همان که ویرایشگر از متن نوشته می‌سازد) یا با یک کانتینر دوم.
 */
function pcContainers(bool $second = false): array
{
    $c = [['id' => 'pc_c1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'children' => [
        ['id' => 'pc_t1', 'type' => 'widget', 'widget' => 'richtext', 'content' => ['html' => '<h2>زیرعنوان</h2><p>پاراگراف نوشته.</p>']],
    ]]];
    if ($second) {
        $c[] = ['id' => 'pc_c2', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
            ['id' => 'pc_h1', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'بخش دوم', 'tag' => 'h3', 'align_tablet' => 'center'], 'style' => [], 'advanced' => []],
        ]];
    }

    return $c;
}

test('post canvas frame is the real post page with the anchor inside the post content, without counting a view', function () {
    $post = pcPost('<p>متن ذخیره‌شده</p>', 'draft');
    pcAdmin($this);

    $edit = $this->get(route('post-builder.edit', $post))->assertOk()->getContent();
    expect($edit)->toContain(json_encode(route('post-builder.canvas-frame', $post)))
        ->and($edit)->toContain('href="' . route('admin.posts.edit', $post) . '"')   // 🐛 نه فرم «برگه»ای با همان شناسه
        ->and($edit)->not->toContain('href="' . route('admin.pages.edit', $post->id) . '"');

    $frame = $this->get(route('post-builder.canvas-frame', $post))->assertOk()->getContent();
    $content = strpos($frame, '<div class="fs-6 lh-lg ar-content">');
    expect(substr_count($frame, 'id="pb-canvas-anchor"'))->toBe(1)
        ->and($content)->not->toBeFalse()
        ->and(strpos($frame, 'id="pb-canvas-anchor"'))->toBeGreaterThan($content)
        ->and(strpos($frame, 'id="pb-canvas-responsive-css"'))->toBeGreaterThan($content)
        ->and($frame)->toContain('نوشته‌ی کانواس')          // عنوان نوشته (قالب واقعی)
        ->and($frame)->toContain('pb-runtime-css')
        ->and($frame)->not->toContain('متن ذخیره‌شده');
    expect($post->fresh()->content)->toBe('<p>متن ذخیره‌شده</p>')
        ->and((int) $post->fresh()->views_count)->toBe(0);
});

test('post canvas frame puts the anchor inside the post-content widget of the single-post template', function () {
    $tpl = Page::create(['title' => 'TPL', 'slug' => 'pc-tpl-' . uniqid(), 'content' => '', 'status' => 'published', 'config' => ['containers' => [
        ['id' => 'tpl_c', 'type' => 'container', 'layout' => [], 'style' => [], 'advanced' => [], 'children' => [
            ['id' => 'tpl_pc', 'type' => 'widget', 'widget' => 'post-content', 'content' => [], 'style' => [], 'advanced' => []],
        ]],
    ]]]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);
    $post = pcPost('<p>متن ذخیره‌شده</p>');
    pcAdmin($this);

    $frame = $this->get(route('post-builder.canvas-frame', $post))->assertOk()->getContent();
    $widget = strpos($frame, '<div class="pb-post-content">');
    expect(substr_count($frame, 'id="pb-canvas-anchor"'))->toBe(1)
        ->and($widget)->not->toBeFalse()
        ->and(strpos($frame, 'id="pb-canvas-anchor"'))->toBeGreaterThan($widget)
        ->and(substr_count($frame, 'id="pb-runtime-css"'))->toBe(1);
});

test('post canvas-render matches what saving writes to the post content, in both modes', function () {
    $post = pcPost('<p>قدیمی</p>');
    pcAdmin($this);

    // ساده: HTML خام روی سایت ⇒ پوسته‌ی شفاف در کانواس، بدون CSS
    $simple = $this->postJson(route('post-builder.canvas-render', $post), ['containers' => pcContainers()])->assertOk()->json();
    expect($simple['responsiveCss'])->toBe('')
        ->and($simple['sections']['pc_c1'])->toBe('<div class="pb-c" data-container-id="pc_c1" style="display:block;margin:0;padding:0;border:0"><div class="pb-ci" style="display:block;margin:0;padding:0;border:0">'
            . '<div class="pb-widget" data-container-id="pc_t1" style="display:block;margin:0;padding:0;border:0"><h2>زیرعنوان</h2><p>پاراگراف نوشته.</p></div></div></div>');
    $this->postJson(route('post-builder.save', $post), ['config' => ['containers' => pcContainers()]])->assertOk();
    expect($post->fresh()->content)->toBe('<h2>زیرعنوان</h2><p>پاراگراف نوشته.</p>');

    // دو کانتینر: رندر کامل — همان HTML و CSS که در متن نوشته ذخیره می‌شود
    $full = $this->postJson(route('post-builder.canvas-render', $post), ['containers' => pcContainers(true), 'sections' => ['pc_c2']])->assertOk()->json();
    expect(array_keys($full['sections']))->toBe(['pc_c2']);
    $all = $this->postJson(route('post-builder.canvas-render', $post), ['containers' => pcContainers(true)])->assertOk()->json();
    $this->postJson(route('post-builder.save', $post), ['config' => ['containers' => pcContainers(true)]])->assertOk();
    $saved = $post->fresh()->content;
    expect($all['responsiveCss'])->not->toBe('')
        ->and($saved)->toBe('<style>' . $all['responsiveCss'] . '</style>' . $all['sections']['pc_c1'] . $all['sections']['pc_c2']);
});

test('a post laid out with ArtMentor gets the ArtMentor runtime on the theme post page; plain text does not', function () {
    $plain = pcPost('<p>فقط متن</p>');
    expect($this->get(route('blog.show', $plain->slug))->assertOk()->getContent())->not->toContain('pb-runtime-css');

    $built = pcPost('<div data-container-id="pc_c1" class="pb-c" style="display:block"><div class="pb-ci"></div></div>');
    $html = $this->get(route('blog.show', $built->slug))->assertOk()->getContent();
    expect(substr_count($html, 'id="pb-runtime-css"'))->toBe(1)
        ->and($html)->toContain('runtime-core');
});
