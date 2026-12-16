<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * قانون تب استایل ویجت‌ها (RULES.md ۳.۵، دستور کاربر ۲۰۲۶-۱۲-۰۹): بعد از آکاردئون‌های خود ویجت، پس‌زمینه، روکش
 * پس‌زمینه، حاشیه و جدا کننده برای همه‌ی ویجت‌ها؛ «رنگ لینک‌ها» پنجم و فقط برای ویجت لینک‌دار. این بخش‌ها باید روی
 * سایت (و کانواس نسخه‌ی ۲ که همین رندرر است) واقعاً اثر کنند — روکش، تصویر/ویدیو و رنگ لینک ویجت قبلاً اثری نداشتند.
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

/**
 * برگه‌ی منتشرشده با یک ویجت و یک کانتینر که هر دو «رنگ لینک‌ها» دارند.
 *
 * @param  array<string, mixed>  $widgetStyle
 */
function stPage(string $type, array $widgetStyle): string
{
    $page = Page::create(['title' => 'استایل', 'slug' => 'st-' . uniqid(), 'content' => '', 'status' => 'published',
        'config' => ['containers' => [['id' => 'c_st', 'type' => 'container', 'layout' => ['direction' => 'column'], 'advanced' => [],
            'style' => ['globalColors' => ['linkColor' => '#00aa00']],
            'children' => [['id' => 'w_st', 'type' => 'widget', 'widget' => $type, 'content' => ['text' => 'تیتر'], 'style' => $widgetStyle, 'advanced' => []]]]]]]);

    return test()->get('/' . $page->slug)->assertOk()->getContent();
}

test('a widget background overlay is drawn between the background and the content', function () {
    $html = stPage('heading', ['background' => ['type' => 'color', 'color' => '#1967d2'],
        'overlay' => ['enabled' => true, 'type' => 'color', 'color' => '#000000', 'opacity' => 60]]);

    expect($html)
        ->toContain('<div class="pb-widget-overlay" aria-hidden="true" style="position:absolute;inset:0;pointer-events:none;z-index:-1;border-radius:inherit;background:#000000;opacity:0.60"></div>')
        ->toMatch('/data-container-id="w_st"/')
        ->and(preg_match('/<div class="pb-widget"[^>]*isolation:isolate[^>]*data-container-id="w_st"/', $html))->toBe(1);
});

test('no overlay layer and no isolation when the overlay is off', function () {
    $html = stPage('heading', ['overlay' => ['enabled' => false]]);

    expect($html)->not->toContain('pb-widget-overlay')
        ->and(preg_match('/<div class="pb-widget"[^>]*isolation:isolate/', $html))->toBe(0);
});

test('image and video backgrounds now reach a widget', function () {
    $img = stPage('heading', ['background' => ['type' => 'image', 'image' => ['src' => '/storage/bg.jpg', 'size' => 'contain']]]);
    $vid = stPage('heading', ['background' => ['type' => 'video', 'video' => ['url' => '/storage/bg.mp4']]]);

    expect($img)->toContain("background-image:url('/storage/bg.jpg');background-position:center center;background-size:contain")
        ->and($vid)->toContain('<source src="/storage/bg.mp4" type="video/mp4"></video>')
        ->and(preg_match('/<div class="pb-widget"[^>]*isolation:isolate[^>]*overflow:hidden/', $vid))->toBe(1);
});

test('a widget link color beats the widget\'s own link colors; a container link color is unchanged', function () {
    $html = stPage('button', ['globalColors' => ['linkColor' => '#ff00ff']]);

    expect($html)
        ->toContain('[data-container-id="w_st"] a,[data-container-id="w_st"] a *{color:#ff00ff !important}')
        ->toContain('[data-container-id="c_st"] a{color:#00aa00}');
});

test('the editor keeps the four shared accordions for every widget and link colors only for link widgets', function () {
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    preg_match('/const STYLE_LINK_WIDGETS = \[([^\]]+)\]/', $js, $m);
    $links = array_map(fn ($s) => trim($s, " '"), explode(',', $m[1] ?? ''));

    expect($view)
        ->toContain("<template x-if=\"styleKitShows('background')\">")
        ->toContain("<template x-if=\"styleKitShows('overlay')\">")
        ->toContain("<template x-if=\"styleKitShows('border')\">")
        ->toContain("<template x-if=\"styleKitShows('divider')\">")
        ->toContain("<template x-if=\"styleKitShows('kit')\">")
        ->not->toContain("x-if=\"!(selected.type === 'widget' && (selected.widget === 'video'")
        ->not->toContain('selected.id.substring(0,12)')
        ->and($links)->toContain('posts', 'nav-menu', 'button', 'share-buttons', 'post-navigation', 'breadcrumb')
        ->and(array_intersect($links, ['tabs', 'accordion', 'nested-carousel', 'spacer', 'video', 'divider', 'form', 'google-map']))->toBe([]);
});

test('no Alpine click handler starts with var (Alpine only wraps let/const statements)', function () {
    $files = array_merge([base_path('modules/ArtMentor/Resources/views/index.blade.php')],
        glob(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/*.blade.php')));
    foreach ($files as $f) {
        expect(preg_match('/(@click[a-z.]*|x-on:click[a-z.]*)="\s*var\s/', file_get_contents($f)))->toBe(0, $f);
    }
});

test('price table: overlay, border and shadow land on the card, not on the outer wrapper', function () {
    $html = stPage('price-table', [
        'overlay' => ['enabled' => true, 'type' => 'color', 'color' => '#1967d2', 'opacity' => 40],
        'border' => ['type' => 'solid', 'color' => '#16a34a', 'width' => ['top' => 3, 'right' => 3, 'bottom' => 3, 'left' => 3],
            'radius' => ['tl' => 20, 'tr' => 20, 'br' => 20, 'bl' => 20, 'unit' => 'px']],
        'shadow' => ['enabled' => true, 'x' => 0, 'y' => 8, 'blur' => 20, 'spread' => 0, 'color' => 'rgba(0,0,0,0.2)'],
        'borderHover' => ['type' => 'solid', 'color' => '#dc2626', 'width' => ['top' => 3, 'right' => 3, 'bottom' => 3, 'left' => 3]],
    ]);
    preg_match('/<div class="pb-widget"[^>]*data-container-id="w_st"[^>]*>/', $html, $wrap);
    preg_match('/<div class="pb-widget-price-table" style="([^"]+)">\s*<div class="pb-widget-overlay"/', $html, $card);

    expect($card[1] ?? '')
        ->toContain('border-style:solid;border-color:#16a34a;border-width:3px 3px 3px 3px')
        ->toContain('border-radius:20px 20px 20px 20px')
        ->toContain('box-shadow:0px 8px 20px 0px rgba(0,0,0,0.2)')
        ->toContain('isolation:isolate')
        ->not->toContain('#e5e7eb')
        ->and($wrap[0] ?? '')->toContain('data-container-id="w_st"')->not->toContain('border-style')->not->toContain('box-shadow')->not->toContain('isolation')
        ->and(substr_count($html, 'pb-widget-overlay'))->toBe(1)
        ->and($html)->toContain('[data-container-id="w_st"] .pb-widget-price-table:hover{border-style:solid !important;border-color:#dc2626 !important');
});

test('price table: untouched shared sections keep the card look; the editor shows only the card background', function () {
    $html = stPage('price-table', ['border' => ['type' => 'none', 'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0]]]);
    preg_match('/<div class="pb-widget-price-table" style="([^"]+)">/', $html, $card);
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));

    expect($card[1] ?? '')->toContain('border:1px solid #e5e7eb;border-radius:12px')->not->toContain('isolation')
        ->and($html)->not->toContain('pb-widget-overlay')
        ->and($js)->toContain("if (part === 'background') return s.widget !== 'price-table' && s.widget !== 'off-canvas';")
        ->and(strpos($view, "price-table-style', ['part' => 'background'])"))->toBeLessThan(strpos($view, "<template x-if=\"styleKitShows('background')\">"))
        ->and(strpos($view, "price-table-style', ['part' => 'background'])"))->toBeGreaterThan(strpos($view, "@include('artmentor::partials.widget-settings.price-table-style')"));
});
