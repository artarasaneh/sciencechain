<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\TaxonomyFilter;

/**
 * ویجت «فیلتر طبقه‌بندی» آرت‌منتور (taxonomy-filter؛ Taxonomy Filter المنتور پرو) — ۲۰۲۶-۱۲-۰۹ (گام ۶ نقشه‌ی راه،
 * ویجت ۴ از ۱۱). برچسب‌ها از دو فیلم پنل فارسی المنتور کاربر. فیلتر به «شبکه حلقه»ی همان برگه وصل است؛ پارامتر آدرس
 * pbf-{key}-{tax} شبکه را روی سایت، در پاسخ AJAX صفحه‌بندی و در کانواس نسخه‌ی ۲ فیلتر می‌کند.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'template_type')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

/**
 * دسته‌ها (برنامه‌نویسی ⇐ لاراول زیردسته‌اش، طراحی، خالی) و برچسب‌ها + پنج نوشته‌ی منتشرشده.
 *
 * @return array<string, mixed>
 */
function txfData(): array
{
    $author = User::factory()->create();
    $cat = fn (string $slug, string $name, ?int $parent = null, int $order = 0) => Category::create(['name' => $name, 'slug' => $slug, 'parent_id' => $parent, 'is_active' => true, 'order_column' => $order]);
    $code = $cat('txf-code', 'برنامه‌نویسی', null, 1);
    $laravel = $cat('txf-laravel', 'لاراول', $code->id, 2);
    $design = $cat('txf-design', 'طراحی', null, 3);
    $empty = $cat('txf-empty', 'دسته‌ی خالی', null, 4);
    $tag = fn (string $slug, string $name) => Tag::create(['name' => $name, 'slug' => $slug]);
    $php = $tag('txf-php', 'پی‌اچ‌پی');
    $css = $tag('txf-css', 'سی‌اس‌اس');
    $post = function (string $title, Category $c, array $tags, int $daysAgo) use ($author) {
        $p = Post::create([
            'title' => $title, 'slug' => 'txf-' . uniqid(), 'content' => '<p>متن</p>', 'status' => 'published',
            'user_id' => $author->id, 'category_id' => $c->id, 'published_at' => now()->subDays($daysAgo),
        ]);
        $p->tags()->attach(array_map(fn ($t) => $t->id, $tags));

        return $p;
    };
    $post('نوشته‌ی کد', $code, [$php], 5);
    $post('نوشته‌ی لاراول', $laravel, [$php, $css], 4);
    $post('نوشته‌ی طراحی', $design, [$css], 3);
    $post('نوشته‌ی طراحی دو', $design, [], 2);
    Post::create(['title' => 'پیش‌نویس کد', 'slug' => 'txf-draft-' . uniqid(), 'content' => '', 'status' => 'draft', 'user_id' => $author->id, 'category_id' => $empty->id]);

    return compact('code', 'laravel', 'design', 'empty', 'php', 'css');
}

/**
 * الگوی آیتم حلقه: عنوان پویای نوشته.
 */
function txfTemplate(): Page
{
    $page = new Page([
        'title' => 'کارت', 'slug' => '__loop-item-txf-' . uniqid() . '__', 'status' => 'draft', 'content' => '',
        'config' => ['version' => '1.0', 'containers' => [[
            'id' => 'txf_card', 'type' => 'container', 'layout' => ['direction' => 'column'],
            'children' => [['id' => 'txf_t', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'عنوان', 'tag' => 'h3', 'dynamicSource' => 'title']]],
        ]]],
    ]);
    $page->forceFill(['template_type' => 'loop-item', 'loop_source' => 'posts'])->save();

    return $page;
}

/**
 * ویجت فیلتر.
 *
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function txfWidget(array $content = [], string $id = 'txf_w'): array
{
    return ['id' => $id, 'type' => 'widget', 'widget' => 'taxonomy-filter', 'style' => [], 'advanced' => [],
        'content' => array_merge(['targetGrid' => 'txf_grid', 'taxonomy' => 'category'], $content)];
}

/**
 * کانتینرهای برگه: بخش فیلتر + بخش شبکه حلقه (۲ مورد در هر صفحه).
 *
 * @param  list<array<string, mixed>>  $widgets
 * @param  array<string, mixed>  $loopGrid
 * @return list<array<string, mixed>>
 */
function txfContainers(Page $template, array $widgets, array $loopGrid = []): array
{
    return [
        ['id' => 'txf_top', 'type' => 'container', 'layout' => ['direction' => 'column'], 'children' => $widgets],
        ['id' => 'txf_sec', 'type' => 'container', 'layout' => ['direction' => 'column'], 'children' => [
            ['id' => 'txf_grid', 'type' => 'container', 'layout' => ['containerType' => 'loop-grid', 'gridCols' => 3, 'gridRowGap' => '20', 'gridColGap' => '20'],
                'loopGrid' => array_merge(['source' => 'posts', 'templatePageId' => $template->id, 'postsPerPage' => 10, 'orderBy' => 'date', 'order' => 'desc'], $loopGrid),
                'children' => []],
        ]],
    ];
}

/**
 * برگه‌ی منتشرشده با این کانتینرها.
 *
 * @param  list<array<string, mixed>>  $containers
 */
function txfPage(array $containers): Page
{
    return Page::create(['title' => 'وبلاگ', 'slug' => 'txf-blog-' . uniqid(), 'status' => 'published', 'content' => '', 'config' => ['version' => '1.0', 'containers' => $containers]]);
}

/**
 * عنوان‌های کارت‌های شبکه در HTML (به ترتیب).
 *
 * @return list<string>
 */
function txfTitles(string $html): array
{
    preg_match_all('/<h3[^>]*>(نوشته‌ی[^<]*)<\/h3>/u', $html, $m);

    return $m[1];
}

/**
 * دکمه‌های فیلتر: [برچسب => pressed].
 *
 * @return array<string, bool>
 */
function txfButtons(string $html): array
{
    preg_match_all('/<button type="button" class="pb-tf__item[^"]*" data-term="([^"]*)"[^>]*aria-pressed="(true|false)">([^<]*)<\/button>/u', $html, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $b) {
        $out[$b[3]] = $b[2] === 'true';
    }

    return $out;
}

test('lists the grid source terms in tree order: «همه» first and pressed, empty terms hidden, children only when asked', function () {
    txfData();
    $page = txfPage(txfContainers(txfTemplate(), [txfWidget()]));

    $html = $this->get('/' . $page->slug)->assertOk()->getContent();
    expect($html)->toContain('role="group" aria-label="فیلتر دسته‌ها" data-pb-tf data-grid="txf_grid" data-key="' . TaxonomyFilter::key('txf_grid') . '"')
        ->and($html)->toContain('css/artmentor/taxonomy-filter.css')
        ->and($html)->toContain('js/artmentor/taxonomy-filter.js');
    // دسته‌ی خالی (فقط پیش‌نویس دارد) پنهان؛ زیردسته (لاراول) بدون «زیرطبقه‌ها» نه
    expect(txfButtons($html))->toBe(['همه' => true, 'برنامه‌نویسی' => false, 'طراحی' => false]);
    expect(txfTitles($html))->toBe(['نوشته‌ی طراحی دو', 'نوشته‌ی طراحی', 'نوشته‌ی لاراول', 'نوشته‌ی کد']);

    $page2 = txfPage(txfContainers(txfTemplate(), [txfWidget(['showChildren' => true, 'depth' => 1, 'showEmpty' => true, 'firstTitle' => 'همه‌ی نوشته‌ها'])]));
    expect(array_keys(txfButtons($this->get('/' . $page2->slug)->getContent())))->toBe(['همه‌ی نوشته‌ها', 'برنامه‌نویسی', 'لاراول', 'طراحی', 'دسته‌ی خالی']);

    $page3 = txfPage(txfContainers(txfTemplate(), [txfWidget(['showFirst' => false, 'limit' => 1, 'taxonomy' => 'tag'])]));
    expect(txfButtons($this->get('/' . $page3->slug)->getContent()))->toBe(['سی‌اس‌اس' => false]);
});

test('the address filters the grid and presses the term; a parent category includes its subcategories', function () {
    txfData();
    $page = txfPage(txfContainers(txfTemplate(), [txfWidget()]));
    $param = TaxonomyFilter::param('txf_grid', 'category');

    $html = $this->get('/' . $page->slug . '?' . $param . '=txf-code')->assertOk()->getContent();
    expect(txfTitles($html))->toBe(['نوشته‌ی لاراول', 'نوشته‌ی کد'])
        ->and(txfButtons($html))->toBe(['همه' => false, 'برنامه‌نویسی' => true, 'طراحی' => false]);

    // نامک ناشناخته ⇒ بی‌اثر (نه صفحه‌ی خالی)
    expect(txfTitles($this->get('/' . $page->slug . '?' . $param . '=txf-gone')->getContent()))->toHaveCount(4);
});

test('multiple selection: «و» needs every term, «یا» any of them', function () {
    txfData();
    $page = txfPage(txfContainers(txfTemplate(), [txfWidget(['taxonomy' => 'tag', 'multiple' => true])]));
    $param = TaxonomyFilter::param('txf_grid', 'tag');

    $and = $this->get('/' . $page->slug . '?' . $param . '=txf-php,txf-css')->getContent();
    expect(txfTitles($and))->toBe(['نوشته‌ی لاراول'])
        ->and(txfButtons($and))->toBe(['همه' => false, 'سی‌اس‌اس' => true, 'پی‌اچ‌پی' => true]);

    $or = $this->get('/' . $page->slug . '?' . $param . '=txf-php,txf-css&' . $param . '-op=or')->getContent();
    expect(txfTitles($or))->toBe(['نوشته‌ی طراحی', 'نوشته‌ی لاراول', 'نوشته‌ی کد']);

    // دو فیلتر (دسته + برچسب) روی یک شبکه با هم
    $both = $this->get('/' . $page->slug . '?' . $param . '=txf-css&' . TaxonomyFilter::param('txf_grid', 'category') . '=txf-design')->getContent();
    expect(txfTitles($both))->toBe(['نوشته‌ی طراحی']);
});

test('the AJAX page endpoint filters too and builds pagination links on the visitor page address', function () {
    txfData();
    $page = txfPage(txfContainers(txfTemplate(), [txfWidget()], ['postsPerPage' => 1, 'paginationType' => 'numbers']));
    $param = TaxonomyFilter::param('txf_grid', 'category');
    $pbUrl = '/' . $page->slug . '?' . $param . '=txf-code&x=1';

    $res = $this->getJson(route('builder.loop-grid.widget-page', $page) . '?container_id=txf_grid&target_page=1&' . $param . '=txf-code&pb_url=' . urlencode($pbUrl))
        ->assertOk()->json();
    expect(txfTitles($res['itemsHtml']))->toBe(['نوشته‌ی لاراول'])
        ->and($res['paginationHtml'])->toContain('href="' . htmlspecialchars(url('/' . $page->slug) . '?' . http_build_query([$param => 'txf-code', 'x' => '1', 'loop_page' => 2])) . '"')
        ->and($res['paginationHtml'])->not->toContain('widget-page');

    // آدرس بیرونی پذیرفته نمی‌شود
    $evil = $this->getJson(route('builder.loop-grid.widget-page', $page) . '?container_id=txf_grid&target_page=1&pb_url=' . urlencode('//evil.test/x'))->json();
    expect($evil['paginationHtml'])->not->toContain('evil.test');
});

test('canvas v2 renders the draft with the filter address (only pbf-* keys pass through)', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $this->actingAs($admin);
    txfData();
    $template = txfTemplate();
    $page = txfPage(txfContainers($template, [txfWidget()]));
    $draft = txfContainers($template, [txfWidget(['firstTitle' => 'پیش‌نویس همه'])]);

    $res = $this->postJson(route('builder.canvas-render', $page), [
        'containers' => $draft,
        'query' => [TaxonomyFilter::param('txf_grid', 'category') => 'txf-design', 'loop_page' => '9', 'pbf-zzz' => 'x'],
    ])->assertOk()->json();
    expect(txfButtons($res['sections']['txf_top']))->toBe(['پیش‌نویس همه' => false, 'برنامه‌نویسی' => false, 'طراحی' => true])
        ->and(txfTitles($res['sections']['txf_sec']))->toBe(['نوشته‌ی طراحی دو', 'نوشته‌ی طراحی']);

    // سایت و کانواس: یک HTML برای بخش فیلتر
    $site = $this->get('/' . $page->slug . '?' . TaxonomyFilter::param('txf_grid', 'category') . '=txf-design')->getContent();
    $res2 = $this->postJson(route('builder.canvas-render', $page), ['containers' => txfContainers($template, [txfWidget()]), 'query' => [TaxonomyFilter::param('txf_grid', 'category') => 'txf-design']])->json();
    expect($site)->toContain($res2['sections']['txf_top']);
});

test('not configured: nothing on the site, a note only the editor canvas shows', function () {
    txfData();
    $template = txfTemplate();
    $cases = [
        [['targetGrid' => ''], 'یک «شبکه حلقه» انتخاب کنید'],
        [['targetGrid' => 'nope'], 'در این برگه نیست'],
        [['taxonomy' => ''], 'یک طبقه‌بندی انتخاب کنید'],
    ];
    foreach ($cases as [$c, $msg]) {
        $html = $this->get('/' . txfPage(txfContainers($template, [txfWidget($c)]))->slug)->assertOk()->getContent();
        expect($html)->toContain('<div class="pb-tf-note" data-pb-tf-note>فیلتر طبقه‌بندی: ' )
            ->and($html)->toContain($msg)
            ->and($html)->not->toContain('data-pb-tf ');
    }
    // شبکه‌ی برگه‌ها طبقه‌بندی ندارد
    $html = $this->get('/' . txfPage(txfContainers($template, [txfWidget()], ['source' => 'pages']))->slug)->getContent();
    expect($html)->toContain('منبع این شبکه حلقه طبقه‌بندی ندارد');

    $css = file_get_contents(public_path('css/artmentor/taxonomy-filter.css'));
    expect($css)->toContain('.pb-tf-note { display: none; }')
        ->and($css)->toContain('html.pb-canvas:not(.pb-canvas-chrome-off) .pb-tf-note');
});

test('style tab and layout: responsive direction/alignment/scroll, gap and the three item states', function () {
    txfData();
    $w = txfWidget([
        'direction' => 'horizontal', 'itemAlign' => 'stretch', 'direction_mobile' => 'vertical', 'itemAlign_mobile' => 'end', 'hScroll_tablet' => 'on',
        'tfStyle' => [
            'itemGap' => ['value' => 24, 'unit' => 'px'],
            'itemColor' => '#111111', 'itemColorHover' => '#1967d2', 'itemColorActive' => '#e0004f',
            'itemBgActive' => ['type' => 'classic', 'color' => '#fde7ef'],
            'itemBorderHover' => ['type' => 'solid', 'width' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'unit' => 'px'], 'color' => '#1967d2'],
            'itemTShadowActive' => ['enabled' => true, 'color' => 'rgba(0,0,0,.4)', 'x' => 0, 'y' => 1, 'blur' => 2],
            'itemRadius' => ['top' => 20, 'right' => 20, 'bottom' => 20, 'left' => 20, 'unit' => 'px'],
            'itemPadding' => ['top' => 6, 'right' => 18, 'bottom' => 6, 'left' => 18, 'unit' => 'px'],
        ],
    ]);
    $html = $this->get('/' . txfPage(txfContainers(txfTemplate(), [$w]))->slug)->getContent();
    $S = '#pb-tf-txf_w';
    expect($html)->toContain($S . '{flex-direction:row;flex-wrap:wrap;justify-content:flex-start;align-items:center;overflow:visible}')
        ->and($html)->toContain($S . ' > .pb-tf__item{flex:1 1 auto}')
        ->and($html)->toContain($S . '{gap:24px}')
        ->and($html)->toContain($S . ' > .pb-tf__item{color:#111111}')
        ->and($html)->toContain($S . ' > .pb-tf__item:hover{color:#1967d2;border-style:solid;border-color:#1967d2;border-width:2px 2px 2px 2px}')
        ->and($html)->toContain($S . ' > .pb-tf__item[aria-pressed="true"]{color:#e0004f;text-shadow:0px 1px 2px rgba(0,0,0,.4);background-color:#fde7ef}')
        ->and($html)->toContain('border-radius:20px 20px 20px 20px')
        ->and($html)->toContain('padding:6px 18px 6px 18px');
    // تبلت: اسکرول افقی (تراز «کشیده» از دسکتاپ)؛ موبایل: عمودی با تراز انتها
    expect($html)->toMatch('/@media \(max-width:\d+px\)\{[^@]*' . preg_quote($S, '/') . '\{flex-direction:row;flex-wrap:nowrap;justify-content:flex-start;align-items:center;overflow-x:auto;overflow-y:hidden\}/')
        ->and($html)->toContain($S . '{flex-direction:column;flex-wrap:nowrap;justify-content:flex-start;align-items:flex-end;overflow:visible}');
});

test('editor: Elements tile, panel labels from the user video, and every registration point', function () {
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/taxonomy-filter.blade.php'));
    foreach (['طرح بندی', 'شبکه حلقه انتخاب شده', 'یک شبکه حلقه انتخاب کنید', 'طبقه بندی', 'یک طبقه‌بندی انتخاب کنید', 'جهت', 'ترازبندی مورد',
        'تنظیمات', 'منطق فیلتر', 'چند انتخابی', 'ترکیب منطقی', 'عناصر نمایش داده شده', 'موارد خالی', 'زیرطبقه‌ها', 'عمق', 'اولین مورد',
        'عنوان اولین مورد', 'تعداد طبقه بندی ها', 'اسکرول افقی', 'آیتم‌ها', 'فاصله بین موارد', 'نرمال', 'هاور', 'فعال', 'رنگ متن', 'سایه متن',
        'حاشیه گرد', 'فاصله داخلی'] as $label) {
        expect($panel)->toContain($label);
    }
    expect(TaxonomyFilter::labels()['logic'])->toBe(['and' => 'و', 'or' => 'یا'])
        ->and(TaxonomyFilter::labels()['direction'])->toBe(['horizontal' => 'افقی', 'vertical' => 'عمودی'])
        ->and(TaxonomyFilter::labels()['scroll'])->toBe(['off' => 'غیرفعال', 'on' => 'فعال'])
        ->and(TaxonomyFilter::taxonomyLabels('posts'))->toBe(['category' => 'دسته‌ها', 'tag' => 'برچسب‌ها']);

    $index = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    expect($index)->toContain('data-widget-type="taxonomy-filter"')
        ->and($index)->toContain("@include('artmentor::partials.widget-settings.taxonomy-filter', ['tab' => 'content'])")
        ->and($index)->toContain("@include('artmentor::partials.widget-settings.taxonomy-filter', ['tab' => 'style'])");
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    expect($js)->toContain("'taxonomy-filter': TaxonomyFilterWidget.defaultContent()")
        ->and($js)->toContain("'taxonomy-filter':'فیلتر طبقه‌بندی'")
        ->and($js)->toContain("['tfLayout', 'tfSettings']");
    $bridge = file_get_contents(base_path('modules/ArtMentor/Resources/js/canvas-v2.js'));
    expect($bridge)->toContain('filterQuery(query, gridId)')
        ->and($bridge)->toContain('query: this.canvasQuery');
    // صفحه‌ی بعدِ «بارگذاری بیشتر»/اسکرول بی‌نهایت هم فیلتر آدرس را دارد
    expect(file_get_contents(public_path('js/artmentor/runtime-widgets.js')))->toContain("k.indexOf('pbf-') === 0");
});

test('the query constraint maps every source to its own taxonomy tables', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('product_categories')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        app(\Illuminate\Contracts\Console\Kernel::class)->setArtisan(null);
    }
    view('artmentor::partials._render_functions')->render();
    $cases = [
        ['products', 'category', \Modules\Shop\Models\ProductCategory::class, 'product_categories'],
        ['products', 'tag', \Modules\Shop\Models\ProductTag::class, 'product_tags'],
        ['projects', 'category', \App\Models\ProjectCategory::class, 'project_category_id'],
        ['projects', 'tag', \App\Models\ProjectTag::class, 'project_tags'],
    ];
    foreach ($cases as [$kind, $tax, $model, $needle]) {
        $term = $model::create(['name' => 'ت ' . $kind . $tax, 'slug' => 'txf-' . $kind . '-' . $tax] + ($tax === 'category' ? ['is_active' => true] : []));
        $q = $kind === 'products' ? \Modules\Shop\Models\Product::query() : \App\Models\Project::query();
        TaxonomyFilter::apply($q, $kind, [$tax => ['terms' => [$term->slug], 'op' => 'and']]);
        expect($q->toSql())->toContain($needle);
    }
    $pages = \App\Models\Page::query();
    $before = $pages->toSql();
    TaxonomyFilter::apply($pages, 'pages', ['category' => ['terms' => ['x'], 'op' => 'and']]);
    expect($pages->toSql())->toBe($before);
});
