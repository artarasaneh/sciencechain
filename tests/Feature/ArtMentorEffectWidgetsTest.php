<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * ویجت‌های «جلوه‌های تعاملی» آرت‌منتور (۲۰۲۶-۱۱-۰۷): scroll-sequence، gallery-3d، stacked-cards، dot-globe.
 * سمت رندرر PHP سایت (قانون ۴.۲ RULES.md؛ سمت کانواس: e2e/artmentor-effect-widgets.spec.mjs).
 * هر ویجت فایل مستقل دارد (قانون ۴.۷): modules/ArtMentor/Resources/views/widgets/{type}.blade.php
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

/**
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function fxWidget(string $type, array $content): array
{
    return ['id' => 'w_fx_' . $type, 'type' => 'widget', 'widget' => $type, 'content' => $content, 'style' => [], 'advanced' => []];
}

it('renders scroll-sequence with frame paths, scroll length and loader', function () {
    $html = pbRenderWidget(fxWidget('scroll-sequence', [
        'frames' => 100, 'pathDesktop' => '/s/Wom_{i}.webp', 'pathMobile' => '/s/WomM_{i}.webp',
        'height' => 500, 'heightMobile' => 420, 'focusX' => 50, 'focusY' => 40, 'hintText' => 'اسکرول کنید',
    ]));
    expect($html)->toContain('data-pb-seq')
        ->toContain('data-frames="100"')
        ->toContain('data-path="/s/Wom_{i}.webp"')
        ->toContain('data-path-portrait="/s/WomM_{i}.webp"')
        ->toContain('data-focus-y="0.4"')
        ->toContain('--pb-seq-h:500vh;--pb-seq-hm:420vh')
        ->toContain('pb-seq__loader')
        ->toContain('اسکرول کنید');
});

it('omits the scroll-sequence loader when no frame path is set (old/empty data is safe)', function () {
    $html = pbRenderWidget(fxWidget('scroll-sequence', []));
    expect($html)->toContain('data-pb-seq')->not->toContain('pb-seq__loader');
});

it('renders gallery-3d ring and tunnel layouts with one button per image', function () {
    $images = [['src' => '/g/1.webp', 'alt' => 'یک'], ['src' => '/g/2.webp', 'alt' => ''], ['src' => '', 'alt' => 'خالی']];
    $ring = pbRenderWidget(fxWidget('gallery-3d', ['layout' => 'ring', 'images' => $images, 'title' => 'گالری']));
    expect($ring)->toContain('data-pb-g3d="ring"')->toContain('pb-g3d__ring')->toContain('--step:180deg')
        ->and(substr_count($ring, 'data-g3d-lb='))->toBe(2)
        ->and($ring)->toContain('alt="یک"')->toContain('alt="تصویر 2"')->toContain('>گالری</h2>');

    $tunnel = pbRenderWidget(fxWidget('gallery-3d', ['layout' => 'tunnel', 'images' => $images]));
    expect($tunnel)->toContain('data-pb-g3d="tunnel"')->toContain('pb-g3d__space')->not->toContain('pb-g3d__ring');
});

it('renders stacked-cards: one card per item, list lines as <li>, raw visual HTML, step buttons', function () {
    $html = pbRenderWidget(fxWidget('stacked-cards', [
        'title' => 'زمینه‌های همکاری',
        'items' => [
            ['title' => 'مشاوره', 'list' => "بند ۱\n\nبند ۲", 'visual' => '<div class="iso">X</div>'],
            ['title' => 'وب', 'list' => 'بند', 'visual' => ''],
        ],
    ]));
    expect(substr_count($html, 'class="pb-deck__card"'))->toBe(2)
        ->and(substr_count($html, 'class="pb-deck__step"'))->toBe(2)
        ->and($html)->toContain('<li>بند ۱</li><li>بند ۲</li>')
        ->toContain('<div class="iso">X</div>')
        ->toContain('زمینه‌های همکاری');
});

it('escapes stacked-cards titles/list text (only the visual field is raw HTML)', function () {
    $html = pbRenderWidget(fxWidget('stacked-cards', ['items' => [['title' => '<b>x</b>', 'list' => '<i>y</i>']]]));
    expect($html)->toContain('&lt;b&gt;x&lt;/b&gt;')->toContain('&lt;i&gt;y&lt;/i&gt;');
});

it('renders dot-globe canvas with clamped settings', function () {
    $html = pbRenderWidget(fxWidget('dot-globe', ['dots' => 99999, 'arcs' => 8, 'dotColor' => '#ff783c', 'size' => 500, 'align' => 'right']));
    expect($html)->toContain('data-pb-globe')->toContain('data-dots="4000"')->toContain('data-dot="#ff783c"')
        ->toContain('justify-content:flex-start')->toContain('--pb-globe-size:500px');
});

it('renders back-to-top with progress ring and sweep line', function () {
    $html = pbRenderWidget(fxWidget('back-to-top', ['size' => 48, 'ringColor' => '#ff6a00']));
    expect($html)->toContain('data-pb-btt')->toContain('pb-btt__ring')->toContain('stroke:#ff6a00')->toContain('pb-btt__line');
    expect(pbRenderWidget(fxWidget('back-to-top', ['ring' => false, 'line' => false])))->not->toContain('pb-btt__ring')->not->toContain('pb-btt__line');
});

it('emits container motion attributes on the site (mouse effect was canvas-only before)', function () {
    $attrs = pbContainerScrollFxAttrs([
        'mouse' => ['enabled' => true, 'effect' => 'tilt', 'speed' => 1, 'hoverOnly' => true, 'glare' => true, 'glareColor' => 'rgba(1,2,3,.1)'],
        'scrollBg' => ['enabled' => true, 'offset' => 40, 'color' => 'rgba(11,11,12,.72)', 'blur' => 14],
        'scrollProgress' => ['enabled' => true, 'side' => 'right', 'offset' => 28, 'width' => 1, 'color' => '#ff6a00'],
        'scrollVar' => ['enabled' => true],
        'centerClass' => ['enabled' => true],
    ]);
    expect($attrs)->toContain('data-pb-mouse=')->toContain('&quot;hover&quot;:true')->toContain('rgba(1,2,3,.1)')
        ->toContain('data-pb-scrollbg="40"')->toContain('data-pb-progress=')->toContain('data-pb-scrollvar="1"')->toContain('data-pb-center="1"');
    expect(pbContainerScrollFxAttrs([]))->toBe('')
        ->and(pbContainerScrollFxAttrs(['mouse' => ['enabled' => false]]))->toBe('');
});

it('formats Jalali dates with Persian digits and reading time for the posts widget meta', function () {
    expect(\App\Support\JalaliDate::format(new DateTime('2026-10-30')))->toBe('۱۴۰۵/۰۸/۰۸')
        ->and(\App\Support\JalaliDate::format(new DateTime('2026-03-21')))->toBe('۱۴۰۵/۰۱/۰۱')
        ->and(\App\Support\JalaliDate::readMinutes(str_repeat('واژه ', 450)))->toBe(2)
        ->and(\App\Support\JalaliDate::readMinutes(''))->toBe(1);
});

it('keeps the tunnel layout full-height even with a top offset (compact sticky is ring-only)', function () {
    $html = pbRenderWidget(fxWidget('gallery-3d', ['layout' => 'tunnel', 'images' => [['src' => '/g/1.webp']], 'topOffset' => 88, 'scrollLength' => 520]));
    expect($html)->toContain('height:520vh')->toContain('padding-top:108px')->not->toContain('pb-g3d--compact');
});
