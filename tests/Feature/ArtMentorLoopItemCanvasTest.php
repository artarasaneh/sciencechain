<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * کانواس نسخه‌ی ۲ «الگوی آیتم حلقه» (۲۰۲۶-۱۲-۰۸، Modules\ArtMentor\Support\LoopItemCanvas): iframe = بخش سایتی که
 * شبکه‌ی میزبان الگو در آن است؛ خانه‌ی اول = پیش‌نویس الگو با رکورد اول (همان HTML سایت)، بقیه‌ی خانه‌ها کارت‌های
 * کناری؛ + 🐛 «ساخت الگوی جدید» نوع/منبع الگو را ذخیره نمی‌کرد.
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
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'template_type')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

/**
 * ادمین لاگین‌شده.
 */
function licAdmin($test): User
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);

    return $admin;
}

/**
 * سه نوشته‌ی منتشرشده (جدیدترین اول: «نوشته‌ی ۳»).
 */
function licPosts(): void
{
    $author = User::factory()->create();
    foreach ([1, 2, 3] as $i) {
        Post::create([
            'title' => 'نوشته‌ی ' . $i, 'slug' => 'lic-post-' . $i . '-' . uniqid(), 'content' => '<p>متن</p>',
            'status' => 'published', 'user_id' => $author->id, 'published_at' => now()->subDays(10 - $i),
        ]);
    }
}

/**
 * کانتینرهای الگو: یک کارت با عنوان پویا و متن ثابت.
 */
function licTemplateContainers(string $text = 'متن ثابت کارت'): array
{
    return [[
        'id' => 'lic_root', 'type' => 'container',
        'layout' => ['direction' => 'column', 'align_tablet' => 'center'],
        'style' => ['background' => ['type' => 'classic', 'color' => '#f8fafc']],
        'children' => [
            ['id' => 'lic_title', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'عنوان', 'tag' => 'h3', 'dynamicSource' => 'title']],
            ['id' => 'lic_text', 'type' => 'widget', 'widget' => 'text', 'content' => ['text' => $text]],
        ],
    ]];
}

/**
 * الگوی آیتم حلقه (نوع/منبع با forceFill، مثل createLoopTemplate).
 */
function licTemplate(): Page
{
    $page = new Page([
        'title' => 'کارت', 'slug' => '__loop-item-lic-' . uniqid() . '__', 'status' => 'draft', 'content' => '',
        'config' => ['version' => '1.0', 'containers' => licTemplateContainers()],
    ]);
    $page->forceFill(['template_type' => 'loop-item', 'loop_source' => 'posts'])->save();

    return $page;
}

/**
 * برگه‌ی میزبان: عنوان + شبکه‌ی حلقه‌ی سه‌ستونه با همین الگو.
 */
function licHost(Page $template, string $status = 'published'): Page
{
    return Page::create([
        'title' => 'میزبان', 'slug' => 'lic-host-' . uniqid(), 'status' => $status, 'content' => '',
        'config' => ['version' => '1.0', 'containers' => [[
            'id' => 'lic_section', 'type' => 'container', 'layout' => ['direction' => 'column'],
            'children' => [
                ['id' => 'lic_head', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'آخرین نوشته‌ها', 'tag' => 'h2']],
                ['id' => 'lic_grid', 'type' => 'container',
                    'layout' => ['containerType' => 'loop-grid', 'gridCols' => 3, 'gridRowGap' => '20', 'gridColGap' => '20'],
                    'loopGrid' => ['source' => 'posts', 'templatePageId' => $template->id, 'postsPerPage' => 6, 'orderBy' => 'date', 'order' => 'desc'],
                    'children' => []],
            ],
        ]]],
    ]);
}

it('frames the host section: template draft in the first grid cell, the other records beside it', function () {
    licAdmin($this);
    licPosts();
    $template = licTemplate();
    licHost($template);

    $edit = $this->get(route('builder.edit', $template))->assertOk()->getContent();
    expect($edit)->toContain(str_replace('/', '\\/', route('builder.canvas-frame', $template)))
        ->and($edit)->toContain('window.PB_CANVAS_LOOP_ITEM = true');

    $frame = $this->get(route('builder.canvas-frame', $template))->assertOk()->getContent();
    expect($frame)->toContain('آخرین نوشته‌ها')
        ->and($frame)->toMatch('/data-container-id="lic_grid".*?<div class="pb-ci"[^>]*>\s*<div style="min-width:0"><template id="pb-canvas-anchor"><\/template><\/div>/s')
        ->and(substr_count($frame, 'data-pb-loop-ghost'))->toBe(2)
        ->and($frame)->toContain('نوشته‌ی 2');
});

it('canvas-render gives the exact cell HTML of the published host page, with the draft applied everywhere', function () {
    licAdmin($this);
    licPosts();
    $template = licTemplate();
    $host = licHost($template);

    $site = $this->get('/' . $host->slug)->assertOk()->getContent();

    $res = $this->postJson(route('builder.canvas-render', $template), ['containers' => licTemplateContainers()])->assertOk()->json();
    $section = $res['sections']['lic_root'];
    // خانه‌ی اول = رکورد اول (جدیدترین) با همان HTML سایت
    expect($section)->toContain('نوشته‌ی 3')
        ->and($site)->toContain('<div style="min-width:0">' . $section . '</div>')
        ->and($site)->toContain(str_replace(' data-pb-loop-ghost', '', $res['loopGhosts']))
        ->and(substr_count($res['loopGhosts'], 'data-pb-loop-ghost'))->toBe(2)
        ->and($res['responsiveCss'])->toContain('lic_root');

    // پیش‌نویس (ذخیره‌نشده) در خانه‌ی اول و کارت‌های کناری، نه نسخه‌ی ذخیره‌شده
    $draft = $this->postJson(route('builder.canvas-render', $template), ['containers' => licTemplateContainers('متن پیش‌نویس')])->json();
    expect($draft['sections']['lic_root'])->toContain('متن پیش‌نویس')
        ->and(substr_count($draft['loopGhosts'], 'متن پیش‌نویس'))->toBe(2)
        ->and($draft['loopGhosts'])->not->toContain('متن ثابت کارت');
});

it('previews an unused template in a fresh default loop grid, even when it is still empty', function () {
    licAdmin($this);
    licPosts();
    $template = licTemplate();
    $template->update(['config' => ['version' => '1.0', 'containers' => []]]);

    $frame = $this->get(route('builder.canvas-frame', $template))->assertOk()->getContent();
    expect($frame)->toContain('data-container-id="pb-loop-preview-grid"')
        ->and($frame)->toContain('<template id="pb-canvas-anchor"></template>')
        ->and($frame)->not->toContain('هنوز خالی است');

    $res = $this->postJson(route('builder.canvas-render', $template), ['containers' => licTemplateContainers()])->json();
    expect($res['sections']['lic_root'])->toContain('نوشته‌ی 3')
        ->and(substr_count($res['loopGhosts'], 'data-pb-loop-ghost'))->toBe(2);
});

it('fills the grid with unsaved sample records when the source has none yet, and says so', function () {
    licAdmin($this);
    $template = licTemplate();
    licHost($template);
    $postsBefore = Post::count();

    $edit = $this->get(route('builder.edit', $template))->assertOk()->getContent();
    expect($edit)->toContain('کارت‌ها نمونه‌اند');

    $res = $this->postJson(route('builder.canvas-render', $template), ['containers' => licTemplateContainers()])->assertOk()->json();
    expect($res['sections']['lic_root'])->toContain('عنوان نوشته‌ی نمونه‌ی اول')
        ->and($res['loopGhosts'])->toContain('عنوان نوشته‌ی نمونه‌ی دوم')
        ->and($res['loopGhosts'])->toContain('عنوان نوشته‌ی نمونه‌ی سوم')
        ->and(Post::count())->toBe($postsBefore);
});

it('stores the template type and source when a loop template is created', function () {
    licAdmin($this);

    $id = $this->postJson(route('builder.loop-templates.create'), ['title' => 'کارت محصول', 'source' => 'products'])
        ->assertOk()->json('id');

    $page = Page::find($id);
    expect($page->template_type)->toBe('loop-item')
        ->and($page->loop_source)->toBe('products');
    $this->getJson(route('builder.loop-templates.list', ['source' => 'products']))
        ->assertOk()->assertJsonFragment(['id' => $id, 'title' => 'کارت محصول']);
});

it('repairs loop templates that were saved without their type and source', function () {
    $broken = Page::create([
        'title' => 'کارت قدیمی', 'slug' => '__loop-item-' . \Illuminate\Support\Str::uuid() . '__', 'status' => 'draft', 'content' => '',
        'config' => ['version' => '1.0', 'containers' => licTemplateContainers()],
    ]);
    $unused = Page::create([
        'title' => 'کارت بی‌استفاده', 'slug' => '__loop-item-' . \Illuminate\Support\Str::uuid() . '__', 'status' => 'draft', 'content' => '',
        'config' => ['version' => '1.0', 'containers' => []],
    ]);
    $normal = Page::create(['title' => 'برگه‌ی معمولی', 'slug' => 'loop-item-about', 'status' => 'published', 'content' => '']);
    $host = licHost($broken);
    $config = $host->config;
    $config['containers'][0]['children'][1]['loopGrid']['source'] = 'manual';
    $config['containers'][0]['children'][1]['loopGrid']['itemType'] = 'products';
    $host->update(['config' => $config]);
    expect($broken->fresh()->template_type)->toBeNull();

    (require base_path('modules/ArtMentor/Database/Migrations/2026_12_08_000002_repair_loop_item_template_type.php'))->up();

    expect($broken->fresh()->template_type)->toBe('loop-item')
        ->and($broken->fresh()->loop_source)->toBe('products')
        ->and($unused->fresh()->template_type)->toBe('loop-item')
        ->and($unused->fresh()->loop_source)->toBe('posts')
        ->and($normal->fresh()->template_type)->toBeNull();
});
