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
 * گزارش سئوی ۴ آذر ۱۴۰۵، بند ۵ (CLS موبایل) — ۲۰۲۶-۱۱-۲۵:
 * بردکرامب و جعبه‌ی مشخصات «قالب تک‌نوشته» با اسکریپت درون‌خطی از JSON-LD پر می‌شدند و بعد از نمایش
 * اول متن را ~۲۲۶ پیکسل پایین می‌پراندند. حالا دو ویجت سمت سرور (`breadcrumb` و `post-meta`) هستند
 * و همان HTML در پاسخ اول می‌آید.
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
});

/** قالب تک‌نوشته‌ای با همان دو ویجت + بدنه‌ی نوشته. */
function ptpTemplate(): Page
{
    $widgets = [
        ['id' => 'w_bc', 'type' => 'widget', 'widget' => 'breadcrumb', 'content' => ['skipUrls' => '/blog', 'showCurrent' => true], 'style' => [], 'advanced' => []],
        ['id' => 'w_pm', 'type' => 'widget', 'widget' => 'post-meta', 'content' => [], 'style' => [], 'advanced' => ['cssClass' => 'ar-post-meta']],
        ['id' => 'w_pc', 'type' => 'widget', 'widget' => 'post-content', 'content' => [], 'style' => [], 'advanced' => []],
    ];

    return Page::create(['title' => 'قالب تک‌نوشته', 'slug' => 'ptp-' . uniqid(), 'content' => '', 'status' => 'draft',
        'config' => ['containers' => [['id' => 'c_ptp', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => $widgets]]]]);
}

function ptpPost(): Post
{
    $user = User::factory()->create(['name' => 'ملیکا نمونه']);
    $cat = Category::create(['name' => 'دسته‌ی هوش مصنوعی', 'slug' => 'ptp-cat-' . uniqid()]);

    return Post::create(['user_id' => $user->id, 'category_id' => $cat->id, 'title' => 'عنوان نوشته‌ی نمونه',
        'slug' => 'ptp-post-' . uniqid(), 'content' => '<p>' . str_repeat('واژه ', 400) . '</p>',
        'status' => 'published', 'published_at' => now()->subDays(3)]);
}

test('breadcrumb and post meta come from the server, with no inline script and no JSON-LD dependency', function () {
    $tpl = ptpTemplate();
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);
    $post = ptpPost();

    $html = $this->get('/' . $post->slug)->assertOk()->getContent();

    // بردکرامب: خانه ⇒ دسته ⇒ عنوان (آیتم «وبلاگ» طبق تنظیم ویجت کنار می‌رود)
    expect($html)->toContain('<nav class="ar-crumbs" aria-label="مسیر راهنما">')
        ->toContain('title="خانه"')
        ->toContain($post->category->name)
        ->toContain('<li aria-current="page">' . $post->title . '</li>')
        ->not->toContain(route('blog.index') . '" title="وبلاگ"')
        // مشخصات نوشته: نویسنده، دسته، تاریخ شمسی و زمان خواندن، همه در HTML اولیه
        ->toContain('<ul class="ar-meta-list">')
        ->toContain('class="ar-m-author">توسط <strong>ملیکا نمونه</strong>')
        ->toContain('class="ar-m-date">منتشرشده ')
        ->toContain(' دقیقه زمان خواندن')
        ->toContain(\App\Support\JalaliDate::formatLong($post->published_at))
        // هیچ اسکریپتی این دو بخش را پر نمی‌کند (علت اصلی CLS)
        ->not->toContain('document.currentScript.previousElementSibling');
});

test('post meta toggles hide items, reading time follows the post length', function () {
    $tpl = ptpTemplate();
    $cfg = $tpl->config;
    $cfg['containers'][0]['children'][1]['content'] = ['showAuthor' => false, 'showCategory' => false,
        'showPublished' => true, 'showUpdated' => false, 'showReadingTime' => true];
    $tpl->update(['config' => $cfg]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);
    $post = ptpPost();

    $html = $this->get('/' . $post->slug)->assertOk()->getContent();

    expect($html)->not->toContain('ar-m-author')
        ->not->toContain('ar-m-cat')
        ->toContain('ar-m-date')
        // ۴۰۰ واژه ÷ ۲۰۰ = ۲ دقیقه (با ارقام فارسی)
        ->toContain('class="ar-m-read">۲ دقیقه زمان خواندن');
});

test('viewing the template page itself shows sample values instead of breaking', function () {
    $tpl = ptpTemplate();
    $tpl->update(['status' => 'published']);

    $html = $this->get('/' . $tpl->slug)->assertOk()->getContent();

    expect($html)->toContain('ar-meta-list')->toContain('نویسنده‌ی نمونه')->toContain('ar-crumbs');
});

test('the migration turns the old JS html widgets into the server-side widgets, keeping id/style/classes', function () {
    $old = Page::create(['title' => 'قالب قدیمی', 'slug' => 'ptp-old-' . uniqid(), 'content' => '', 'status' => 'draft',
        'config' => ['containers' => [['id' => 'c_old', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => [
            ['id' => 'w_old_bc', 'type' => 'widget', 'widget' => 'html', 'style' => ['x' => 1], 'advanced' => ['cssClass' => 'ar-crumbs-wrap'],
                'content' => ['html' => '<nav class="ar-crumbs" aria-label="مسیر راهنما"><ol><li><a href="/">خانه</a></li></ol></nav><script>/* JSON-LD */</script>']],
            ['id' => 'w_old_pm', 'type' => 'widget', 'widget' => 'html', 'style' => [], 'advanced' => ['cssClass' => 'ar-post-meta'],
                'content' => ['html' => '<ul class="ar-meta-list"></ul><script>/* JSON-LD */</script>']],
            ['id' => 'w_keep', 'type' => 'widget', 'widget' => 'html', 'style' => [], 'advanced' => [], 'content' => ['html' => '<p>یک HTML دلخواه</p>']],
        ]]]]]);

    (require base_path('modules/ArtMentor/Database/Migrations/2026_11_25_000001_swap_js_post_parts_for_server_widgets.php'))->up();

    $children = Page::find($old->id)->config['containers'][0]['children'];
    expect($children[0]['widget'])->toBe('breadcrumb')
        ->and($children[0]['id'])->toBe('w_old_bc')
        ->and($children[0]['style'])->toBe(['x' => 1])
        ->and($children[0]['advanced']['cssClass'])->toBe('ar-crumbs-wrap')
        ->and($children[0]['content'])->toBe(['skipUrls' => '/blog', 'showCurrent' => true])
        ->and($children[1]['widget'])->toBe('post-meta')
        ->and($children[1]['advanced']['cssClass'])->toBe('ar-post-meta')
        // هر HTML دیگری دست نمی‌خورد
        ->and($children[2]['widget'])->toBe('html')
        ->and($children[2]['content']['html'])->toBe('<p>یک HTML دلخواه</p>');
});
