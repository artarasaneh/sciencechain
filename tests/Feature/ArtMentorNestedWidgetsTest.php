<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Modules\ArtMentor\Support\LegacyWidgets;
use Modules\ArtMentor\Support\NestedWidgets;

/**
 * تب‌بندی، آکاردئون و کاروسل تودرتوی آرت‌منتور — ۲۰۲۶-۱۲-۰۸.
 *
 * هر تب/آیتم/اسلاید یک کانتینر واقعی (children ویجت) است که با همان renderContainer سایت رندر می‌شود؛
 * داده‌ی قدیمی (items با متن HTML) هم لحظه‌ی رندر و هم با migration به همین شکل درمی‌آید.
 */
beforeEach(function () {
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

/**
 * یک پنل (کانتینر) با یک عنوان ساده داخلش.
 *
 * @return array<string, mixed>
 */
function amNestedPane(string $id, string $title, string $text, array $item = []): array
{
    return [
        'id' => $id, 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
        'nestedItem' => array_merge(['title' => $title, 'icon' => ''], $item),
        'children' => [[
            'id' => $id . '-h', 'type' => 'widget', 'widget' => 'heading',
            'content' => ['text' => $text, 'tag' => 'h3'], 'style' => [], 'advanced' => [],
        ]],
    ];
}

/**
 * @param  array<string, mixed>  $content
 * @param  list<array<string, mixed>>  $panes
 * @return array<string, mixed>
 */
function amNestedWidget(string $type, array $content, array $panes, string $id = 'nw1'): array
{
    return ['id' => $id, 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => [], 'advanced' => [], 'children' => $panes];
}

test('tabs render a tablist whose tabs control panels holding real containers', function () {
    $html = pbRenderWidget(amNestedWidget('tabs', ['activeTab' => 1], [
        amNestedPane('p0', 'اول', 'محتوای اول'),
        amNestedPane('p1', 'دوم', 'محتوای دوم'),
    ]));

    expect($html)->toContain('role="tablist"')
        ->and(substr_count($html, 'role="tab"'))->toBe(2)
        ->and(substr_count($html, 'role="tabpanel"'))->toBe(2)
        ->and($html)->toContain('id="pb-ntabs-nw1-tab-1" aria-controls="pb-ntabs-nw1-panel-1"')
        ->and($html)->toContain('aria-labelledby="pb-ntabs-nw1-tab-1"')
        // تب دوم فعال: فقط پنل اول پنهان است و tabindex روی تب فعال
        ->and($html)->toMatch('/id="pb-ntabs-nw1-tab-1"[^>]*aria-selected="true" tabindex="0"/')
        ->and($html)->toMatch('/id="pb-ntabs-nw1-panel-0"[^>]*hidden/')
        ->and($html)->not->toMatch('/id="pb-ntabs-nw1-panel-1"[^>]*hidden/')
        // محتوای پنل با رندرر کانتینر خودِ سایت
        ->and($html)->toContain('data-container-id="p0"')
        ->and($html)->toContain('محتوای دوم');
});

test('an empty item title falls back to a numbered Persian title, never an empty button', function () {
    $tabs = pbRenderWidget(amNestedWidget('tabs', [], [amNestedPane('p0', '', 'x'), amNestedPane('p1', '  ', 'y')]));
    $acc = pbRenderWidget(amNestedWidget('accordion', [], [amNestedPane('a0', '', 'x')], 'nw2'));

    expect($tabs)->toContain('<span class="pb-ntabs__title">زبانه ۱</span>')
        ->and($tabs)->toContain('<span class="pb-ntabs__title">زبانه ۲</span>')
        ->and($acc)->toContain('<span>آیتم ۱</span>');
});

test('accordion renders details with the first item open and an FAQ schema from real titles only', function () {
    $html = pbRenderWidget(amNestedWidget('accordion', ['defaultState' => 'first', 'maxExpanded' => 'one', 'faqSchema' => true], [
        amNestedPane('a0', 'پرسش یک', 'پاسخ یک'),
        amNestedPane('a1', '', 'پاسخ بی‌عنوان'),
    ], 'nw3'));

    expect(substr_count($html, '<details'))->toBe(2)
        ->and($html)->toMatch('/<details class="pb-nacc__item" data-index="0" open/')
        ->and($html)->not->toMatch('/data-index="1" open/')
        ->and($html)->toContain('data-max="one"')
        ->and($html)->toContain('aria-controls="pb-nacc-nw3-p-0"')
        ->and($html)->toContain('"@type":"FAQPage"')
        ->and($html)->toContain('"name":"پرسش یک"')
        ->and($html)->toContain('"text":"پاسخ یک"')
        // آیتم بی‌عنوان در اسکیما نمی‌آید (عنوان «آیتم ۲» پرسش واقعی نیست)
        ->and($html)->not->toContain('"name":"آیتم ۲"');
});

test('carousel renders an accessible region with numbered slides, per-breakpoint slides per view and runtime options', function () {
    $html = pbRenderWidget(amNestedWidget('nested-carousel', [
        'slidesPerView' => 3, 'slidesPerView_tablet' => 2, 'slidesPerView_mobile' => 1,
        'autoplay' => true, 'autoplaySpeed' => 4000, 'infinite' => false, 'pagination' => 'fraction',
    ], [amNestedPane('s0', 'الف', 'یک'), amNestedPane('s1', 'ب', 'دو'), amNestedPane('s2', 'ج', 'سه'), amNestedPane('s3', 'د', 'چهار')], 'nw4'));

    expect($html)->toContain('aria-roledescription="کاروسل"')
        ->and(substr_count($html, 'class="pb-ncar__slide"'))->toBe(4)
        ->and($html)->toContain('aria-label="۲ از ۴"')
        ->and($html)->toContain('data-autoplay="4000"')
        ->and($html)->toContain('data-loop="0"')
        ->and($html)->toContain('<span class="pb-ncar__fraction-total">۴</span>')
        ->and($html)->toContain('--pb-ncar-spv:3')
        ->and($html)->toMatch('/@media \(max-width:\d+px\)\{#pb-ncar-nw4\{--pb-ncar-spv:2/')
        ->and($html)->toContain('data-container-id="s3"');
});

test('legacy tabs and accordion become nested widgets with their text, colors and ids kept', function () {
    [$tabs] = LegacyWidgets::upgrade(['id' => 'wt', 'type' => 'widget', 'widget' => 'tabs', 'style' => ['x' => 1], 'advanced' => ['cssClass' => 'k'],
        'content' => ['items' => [['label' => 'معرفی', 'content' => '<p>سلام</p>'], ['label' => '', 'content' => '']],
            'activeTab' => 1, 'activeTabBg' => '#ff0000', 'activeTabColor' => '#000000', 'tabBg' => '#eeeeee', 'borderRadius' => 4]]);
    [$acc] = LegacyWidgets::upgrade(['id' => 'wa', 'type' => 'widget', 'widget' => 'accordion',
        'content' => ['items' => [['title' => 'سؤال', 'content' => 'جواب']], 'openFirst' => false, 'headerBg' => '#123456']]);

    expect($tabs['widget'])->toBe('tabs')
        ->and($tabs['id'])->toBe('wt')
        ->and($tabs['style'])->toBe(['x' => 1])
        ->and($tabs['advanced'])->toBe(['cssClass' => 'k'])
        ->and($tabs['content'])->not->toHaveKey('items')
        ->and($tabs['children'])->toHaveCount(2)
        ->and($tabs['children'][0]['nestedItem']['title'])->toBe('معرفی')
        ->and($tabs['children'][1]['nestedItem']['title'])->toBe('تب ۲')
        ->and($tabs['children'][0]['children'][0]['widget'])->toBe('richtext')
        ->and($tabs['children'][0]['children'][0]['content']['html'])->toBe('<p>سلام</p>')
        ->and($tabs['children'][1]['children'])->toBe([])
        ->and($tabs['content']['activeTab'])->toBe(1)
        ->and($tabs['content']['breakpoint'])->toBe('none')
        ->and($tabs['content']['tabsStyle']['titleBgActive'])->toBe('#ff0000')
        ->and($tabs['content']['tabsStyle']['titleBg'])->toBe('#eeeeee')
        ->and(NestedWidgets::isLegacyShape($tabs))->toBeFalse()
        ->and($acc['children'][0]['nestedItem']['title'])->toBe('سؤال')
        ->and($acc['content']['defaultState'])->toBe('collapsed')
        ->and($acc['content']['maxExpanded'])->toBe('multiple')
        ->and($acc['content']['accStyle']['headerBg'])->toBe('#123456')
        // ارتقا دوباره چیزی را عوض نمی‌کند
        ->and(LegacyWidgets::upgrade($tabs)[0])->toBe($tabs);
});

test('a legacy tabs widget saved before the update still renders on the site as the nested widget', function () {
    $html = pbRenderWidget(['id' => 'wl', 'type' => 'widget', 'widget' => 'tabs', 'style' => [], 'advanced' => [],
        'content' => ['items' => [['label' => 'یک', 'content' => '<p>متن قدیمی</p>'], ['label' => 'دو', 'content' => 'دوم']]]]);

    expect($html)->toContain('role="tablist"')
        ->and($html)->toContain('<span class="pb-ntabs__title">یک</span>')
        ->and($html)->toContain('متن قدیمی')
        ->and($html)->not->toContain('pbSwitchTab');
});

test('responsive CSS reaches widgets inside tabs, accordion items and slides', function () {
    $inner = amNestedPane('p0', 'الف', 'x');
    $inner['children'][0]['content']['fontSize_mobile'] = ['value' => 13, 'unit' => 'px'];
    $tree = [['id' => 'c1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
        'children' => [amNestedWidget('tabs', [], [$inner])]]];

    expect(pbBuildResponsiveCss($tree))->toContain('[data-container-id="p0-h"] > *{font-size:13px');
});

test('style values cannot break out of the scoped style block', function () {
    $html = pbRenderWidget(amNestedWidget('tabs', ['tabsStyle' => [
        'titleColor' => 'red;}</style><script>alert(1)</script>',
        'titleTypography' => ['fontFamily' => "Inter'</style><script>x()</script>"],
    ]], [amNestedPane('p0', 'الف', 'x')], 'nw5'));

    expect($html)->not->toContain('<script>alert(1)')
        ->and($html)->not->toContain('<script>x()')
        ->and(substr_count($html, '</style>'))->toBe(substr_count($html, '<style'));
});

test('the migration nests saved tabs and accordions once and keeps a backup of the original', function () {
    $legacy = ['id' => 'wdb', 'type' => 'widget', 'widget' => 'accordion', 'style' => [], 'advanced' => [],
        'content' => ['items' => [['title' => 'سؤال', 'content' => '<p>جواب</p>']], 'openFirst' => true]];
    $cfg = ['version' => '1.0', 'containers' => [['id' => 'c1', 'type' => 'container', 'layout' => ['direction' => 'column'], 'children' => [$legacy]]]];
    $page = Page::create(['title' => 'nested', 'slug' => 'nested-test-' . uniqid(), 'status' => 'published', 'content' => '', 'config' => $cfg]);
    $untouched = Page::create(['title' => 'plain', 'slug' => 'plain-test-' . uniqid(), 'status' => 'published', 'content' => '',
        'config' => ['version' => '1.0', 'containers' => [['id' => 'c2', 'type' => 'container', 'children' => [
            amNestedWidget('tabs', [], [amNestedPane('p0', 'الف', 'x')], 'already-nested'),
        ]]]]]);
    $untouchedBefore = $untouched->fresh()->getRawOriginal('config');

    $backup = storage_path('app/artmentor-backups/nested-widgets-2026-12-08/pages-' . $page->id . '.json');
    File::delete($backup);

    $migration = require base_path('modules/ArtMentor/Database/Migrations/2026_12_08_000005_nest_tabs_and_accordion_widgets.php');
    $migration->up();
    $migration->up(); // قابل‌تکرار

    $w = $page->fresh()->config['containers'][0]['children'][0];
    expect($w['widget'])->toBe('accordion')
        ->and($w['children'][0]['nestedItem']['title'])->toBe('سؤال')
        ->and($w['children'][0]['children'][0]['content']['html'])->toBe('<p>جواب</p>')
        ->and(File::exists($backup))->toBeTrue()
        ->and(json_decode(File::get($backup), true)['containers'][0]['children'][0]['content']['items'][0]['title'])->toBe('سؤال')
        ->and($untouched->fresh()->getRawOriginal('config'))->toBe($untouchedBefore);

    File::delete($backup);
});

test('nested widget code is written from scratch (no Elementor names)', function () {
    $files = [
        'modules/ArtMentor/Support/NestedWidgets.php',
        'modules/ArtMentor/Resources/views/widgets/tabs.blade.php',
        'modules/ArtMentor/Resources/views/widgets/accordion.blade.php',
        'modules/ArtMentor/Resources/views/widgets/nested-carousel.blade.php',
        'modules/ArtMentor/Resources/js/widgets/nested.js',
        'public/css/artmentor/nested.css',
        'public/js/artmentor/nested.js',
    ];
    foreach ($files as $f) {
        expect(stripos(File::get(base_path($f)), 'elementor'))->toBeFalse("«elementor» in {$f}");
    }
});
