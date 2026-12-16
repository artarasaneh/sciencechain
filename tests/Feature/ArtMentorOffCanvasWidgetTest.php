<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\NestedWidgets;
use Modules\ArtMentor\Support\OffCanvas;

/**
 * ویجت «پنل کناری» (Off-Canvas) آرت‌منتور — ۲۰۲۶-۱۲-۰۹ (گام ۶ نقشه‌ی راه، ویجت ۱ از ۱۱).
 *
 * محتوای پنل یک کانتینر واقعی است؛ مارک‌آپ همان قلاب‌های پاپ‌آپ را دارد (runtime مشترک popup.js) با data-pb-offcanvas،
 * بدون دکمه‌ی بستن، و لینک ‎#نام‎ پنل را باز/بسته می‌کند. چیدمان و انیمیشن‌ها: public/css/artmentor/off-canvas.css.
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
    view('artmentor::partials._render_functions')->render();
});

/**
 * یک ویجت پنل کناری با یک عنوان داخل کانتینر محتوایش.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>  $style
 * @return array<string, mixed>
 */
function amOcWidget(array $content = [], array $style = [], string $id = 'ow1'): array
{
    return [
        'id' => $id, 'type' => 'widget', 'widget' => 'off-canvas', 'content' => $content, 'style' => $style, 'advanced' => [],
        'children' => [[
            'id' => $id . '-pane', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'nestedItem' => ['title' => '', 'icon' => ''],
            'children' => [['id' => $id . '-h', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'منوی کشویی', 'tag' => 'h2'], 'style' => [], 'advanced' => []]],
        ]],
    ];
}

/**
 * برگه‌ی منتشرشده با چند ویجت در یک کانتینر.
 *
 * @param  list<array<string, mixed>>  $widgets
 */
function amOcPage(array $widgets): string
{
    $page = Page::create(['title' => 'پنل کناری', 'slug' => 'oc-' . uniqid(), 'content' => '', 'status' => 'published',
        'config' => ['containers' => [['id' => 'c_oc', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'children' => $widgets]]]]);

    return test()->get('/' . $page->slug)->assertOk()->getContent();
}

test('the off-canvas is a hidden dialog on the popup runtime, its content a real container, with no close button', function () {
    $html = pbRenderWidget(amOcWidget(['ocName' => 'menu']));

    expect($html)->toContain('<div class="pb-widget pb-widget-popup" style="position:absolute;width:0;height:0;margin:0;padding:0;overflow:visible" data-container-id="ow1">')
        ->and($html)->toMatch('/class="pb-popup pb-offcanvas" id="pb-popup-ow1" data-pb-popup="menu" data-pb-offcanvas data-wid="ow1" data-mode="" data-toggle="1"/')
        ->and($html)->toContain('<div class="pb-popup__dialog" role="dialog" aria-modal="true" aria-label="پنل کناری" tabindex="-1">')
        ->and($html)->toContain('<div class="pb-popup__backdrop" aria-hidden="true"></div>')
        ->and($html)->toContain('data-container-id="ow1-pane"')->toContain('منوی کشویی')
        // مثل المنتور: بستن با پوشش/Esc/لینک، بدون دکمه‌ی ضربدر؛ اسکرول صفحه پیش‌فرض قفل نمی‌شود
        ->and($html)->not->toContain('pb-popup__close')
        ->and($html)->toContain('data-overlay-close="1"')->toContain('data-esc="1"')->toContain('data-lock="0"')
        ->and($html)->toContain('data-duration="0"')
        ->and($html)->toMatch('/data-duration="0" hidden>/');
});

test('defaults follow Elementor: 400px wide, full height, docked top-right, 50% black overlay, no animation', function () {
    $html = pbRenderWidget(amOcWidget());

    expect($html)->toContain('data-pb-popup="offcanvas-ow1"')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{margin:0 0 auto auto;height:100vh}')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{width:400px}')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__backdrop{background-color:rgba(0,0,0,0.5)}')
        ->and($html)->toContain('#pb-popup-ow1{--pb-oc-in:none;--pb-oc-out:none;--pb-oc-dur:1500ms;--pb-pop-dur:0ms}');
});

test('the name is sanitized; interaction toggles and the html tag reach the markup', function () {
    $evil = pbRenderWidget(amOcWidget(['ocName' => '"><script>x</script> side', 'preventOverlayClose' => true, 'preventEscClose' => true, 'disableScroll' => true, 'htmlTag' => 'nav']));
    $badTag = pbRenderWidget(amOcWidget(['htmlTag' => 'script'], [], 'ow2'));

    expect($evil)->toContain('data-pb-popup="scriptxscriptside"')->not->toContain('<script>x')
        ->and($evil)->toContain('data-overlay-close="0"')->toContain('data-esc="0"')->toContain('data-lock="1"')
        ->and($evil)->toContain('<nav class="pb-popup__dialog"')->toContain('</nav>')
        ->and($badTag)->toContain('<div class="pb-popup__dialog"')
        ->and(OffCanvas::TAGS)->toBe(['div', 'main', 'article', 'header', 'footer', 'section', 'aside', 'nav']);
});

test('position, width and height are responsive; each breakpoint inherits from the larger one', function () {
    $html = pbRenderWidget(amOcWidget([
        'hPos' => 'left', 'vPos' => 'center', 'hPos_mobile' => 'center', 'vPos_mobile' => 'bottom',
        'width' => ['value' => 360, 'unit' => 'px'], 'width_mobile' => ['value' => 85, 'unit' => 'vw'],
        'heightMode' => 'custom', 'height' => ['value' => 70, 'unit' => 'vh'], 'heightMode_tablet' => 'fit',
    ]));

    expect($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{margin:auto auto auto 0;height:70vh}')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{width:360px}')
        // تبلت: جای دسکتاپ را ارث می‌برد، «متناسب با محتوا»
        ->and($html)->toContain('@media (max-width:1024px){#pb-popup-ow1 > .pb-popup__dialog{margin:auto auto auto 0;height:auto}')
        // موبایل: «متناسب با محتوا»ی تبلت را ارث می‌برد، جای خودش
        ->and($html)->toContain('@media (max-width:767px){#pb-popup-ow1 > .pb-popup__dialog{margin:auto auto 0 auto;height:auto}')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{width:85vw}}')
        ->and(OffCanvas::margin('center', 'center'))->toBe('margin:auto auto auto auto')
        ->and(OffCanvas::margin('right', 'bottom'))->toBe('margin:auto 0 0 auto');
});

test('entrance and exit animations map to own keyframes; empty exit reverses the entrance; durations are responsive', function () {
    $html = pbRenderWidget(amOcWidget([
        'entrance' => 'slideInRight', 'exit' => '', 'duration' => ['value' => 0.8, 'unit' => 's'],
        'entrance_mobile' => 'fadeInUp', 'exit_mobile' => 'zoomOutDown', 'duration_mobile' => ['value' => 300, 'unit' => 'ms'],
    ]));
    $none = pbRenderWidget(amOcWidget(['entrance' => 'none', 'exit' => 'fadeOut'], [], 'ow2'));
    $evil = pbRenderWidget(amOcWidget(['entrance' => 'x;}body{', 'exit' => 'evil'], [], 'ow3'));

    expect($html)->toContain('data-duration="1"')
        ->and($html)->toContain('#pb-popup-ow1{--pb-oc-in:pb-oc-slideInRight;--pb-oc-out:pb-oc-slideInRight;--pb-oc-dur:800ms;--pb-pop-dur:800ms}')
        ->and($html)->toContain('#pb-popup-ow1{--pb-oc-in:pb-oc-fadeInUp;--pb-oc-out:pb-oc-zoomInUp;--pb-oc-dur:300ms;--pb-pop-dur:300ms}')
        // فقط خروج ⇒ ورود فوری، خروج متحرک
        ->and($none)->toContain('--pb-oc-in:none;--pb-oc-out:pb-oc-fadeIn;')->toContain('data-duration="1"')
        ->and($evil)->toContain('--pb-oc-in:none;--pb-oc-out:none;')->not->toContain('body{')
        ->and(OffCanvas::seconds(['value' => 20, 'unit' => 's']))->toBe(10000)
        ->and(OffCanvas::seconds(['value' => '', 'unit' => 's']))->toBeNull();
});

test('every entrance has its own keyframe and a Persian label; every exit reverses an existing entrance', function () {
    $css = file_get_contents(public_path('css/artmentor/off-canvas.css'));
    $entrances = array_merge(...array_values(OffCanvas::ENTRANCE));
    $labelled = array_merge(...array_map('array_keys', array_values(OffCanvas::entranceOptions())));
    $exitLabelled = array_merge(...array_map('array_keys', array_values(OffCanvas::exitOptions())));

    foreach ($entrances as $k) {
        expect($css)->toContain('@keyframes pb-oc-' . $k . ' {');
    }
    expect($labelled)->toBe($entrances)
        ->and($exitLabelled)->toBe(array_keys(OffCanvas::EXIT))
        ->and(array_diff(array_values(OffCanvas::EXIT), $entrances))->toBe([])
        ->and(substr_count($css, '@keyframes '))->toBe(count($entrances))
        // از نو نوشته شده — بدون کلاس/نام المنتور یا Animate.css در قواعد
        ->and(preg_match('/^[^\/*]*(elementor|animate__)/mi', $css))->toBe(0);
});

test('the overlay can be switched off, a gradient or a colour with an image', function () {
    $off = pbRenderWidget(amOcWidget(['ocStyle' => ['overlay' => false]]));
    $grad = pbRenderWidget(amOcWidget(['ocStyle' => ['overlay' => true, 'overlayType' => 'gradient',
        'overlayGradient' => ['type' => 'linear', 'angle' => 90, 'color' => '#ff0000', 'location' => 10, 'color2' => 'rgba(0,0,0,0.2)', 'location2' => 90]]], [], 'ow2'));
    $img = pbRenderWidget(amOcWidget(['ocStyle' => ['overlay' => true, 'overlayType' => 'classic', 'overlayColor' => 'rgba(255,255,255,0.4)',
        'overlayImage' => ['src' => "/storage/bg.jpg');}x{", 'position' => 'top left', 'size' => 'contain;}', 'repeat' => 'repeat']]], [], 'ow3'));

    expect($off)->toContain('#pb-popup-ow1 > .pb-popup__backdrop{background:transparent}')
        ->and($grad)->toContain('#pb-popup-ow2 > .pb-popup__backdrop{background:linear-gradient(90deg,#ff0000 10%,rgba(0,0,0,0.2) 90%)}')
        ->and($img)->toContain("background-color:rgba(255,255,255,0.4);background-image:url('/storage/bg.jpg);}x{');background-position:top left;background-size:cover;background-repeat:repeat");
});

test('the shared background, border, corners and shadow land on the panel, not on the zero-size wrapper', function () {
    $html = amOcPage([amOcWidget([], [
        'background' => ['type' => 'color', 'color' => '#fef3c7'],
        'border' => ['type' => 'solid', 'color' => '#16a34a', 'width' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2],
            'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px']],
        'shadow' => ['enabled' => true, 'x' => 2, 'y' => 8, 'blur' => 23, 'spread' => 3, 'color' => 'rgba(0,0,0,0.2)'],
    ])]);
    preg_match('/<div class="pb-widget pb-widget-popup" style="([^"]*)"/', $html, $wrap);

    expect($wrap[1] ?? '')->toBe('position:absolute;width:0;height:0;margin:0;padding:0;overflow:visible')
        ->and($html)->toMatch('/#pb-popup-ow1 > \.pb-popup__dialog\{[^}]*background(-color)?:#fef3c7/')
        ->and($html)->toContain('border-style:solid;border-color:#16a34a;border-width:2px 2px 2px 2px')
        ->and($html)->toContain('border-radius:0px 0px 0px 0px')
        ->and($html)->toContain('box-shadow:2px 8px 23px 3px rgba(0,0,0,0.2)');
});

test('«پیش زمینه»: classic colour + image, border type/width/colour, responsive radius and box shadow reach the panel', function () {
    $html = pbRenderWidget(amOcWidget([], [
        'background' => ['type' => 'classic', 'color' => '#fef3c7', 'image' => ['src' => '/storage/p.jpg', 'position' => 'top left', 'size' => 'contain', 'repeat' => 'no-repeat']],
        'border' => ['type' => 'solid', 'color' => '#16a34a',
            'width' => ['top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'unit' => 'px'], 'width_mobile' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2, 'unit' => 'px'],
            'radius' => ['tl' => 24, 'tr' => 0, 'br' => 0, 'bl' => 24, 'unit' => 'px'], 'radius_tablet' => ['tl' => 8, 'tr' => 8, 'br' => 8, 'bl' => 8, 'unit' => 'px']],
        'shadow' => ['enabled' => true, 'x' => 0, 'y' => 10, 'blur' => 30, 'spread' => 0, 'color' => 'rgba(0,0,0,0.3)', 'inset' => true],
    ]));

    expect($html)->toContain("#pb-popup-ow1 > .pb-popup__dialog{background-color:#fef3c7;background-image:url('/storage/p.jpg');background-position:top left;background-size:contain;background-repeat:no-repeat;border-style:solid;border-color:#16a34a;border-width:4px 4px 4px 4px;border-radius:24px 0px 0px 24px;box-shadow:inset 0px 10px 30px 0px rgba(0,0,0,0.3)}")
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{border-radius:8px 8px 8px 8px}}')
        ->and($html)->toContain('#pb-popup-ow1 > .pb-popup__dialog{border-width:2px 2px 2px 2px}}');
});

test('«پیش زمینه»: gradient, «هیچ» border and the defaults', function () {
    $grad = pbRenderWidget(amOcWidget([], ['background' => ['type' => 'gradient', 'gradient' => ['type' => 'linear', 'angle' => 90, 'stops' => [['color' => '#ff0000', 'position' => 0], ['color' => '#0000ff', 'position' => 100]]]],
        'border' => ['type' => 'hidden', 'color' => '#000', 'width' => ['top' => 3, 'right' => 3, 'bottom' => 3, 'left' => 3]]]));
    $plain = pbRenderWidget(amOcWidget([], ['background' => ['type' => null, 'color' => ''], 'border' => ['type' => 'none', 'width' => ['top' => 1, 'right' => 1, 'bottom' => 1, 'left' => 1]]], 'ow2'));

    expect($grad)->toContain('background:linear-gradient(90deg,#ff0000 0%,#0000ff 100%);border-style:none')
        ->and($grad)->not->toContain('border-width:3px')
        // تنظیم‌نشده ⇒ ظاهر پایه‌ی off-canvas.css (سفید، گوشه‌ی صاف، سایه‌ی نرم)
        ->and($plain)->not->toMatch('/#pb-popup-ow2 > \.pb-popup__dialog\{[^}]*(background|border-style|box-shadow)/');
});

test('«پوشش» image is responsive like Elementor', function () {
    $html = pbRenderWidget(amOcWidget(['ocStyle' => ['overlay' => true, 'overlayType' => 'classic', 'overlayColor' => 'rgba(0,0,0,0.5)',
        'overlayImage' => ['src' => '/storage/d.jpg', 'src_mobile' => '/storage/m.jpg', 'position' => 'center center', 'size' => 'cover', 'repeat' => 'no-repeat']]]));
    $grad = pbRenderWidget(amOcWidget(['ocStyle' => ['overlay' => true, 'overlayType' => 'gradient', 'overlayImage' => ['src' => '', 'src_tablet' => '/storage/t.jpg']]], [], 'ow2'));

    expect($html)->toMatch("~@media \\(max-width:767px\\)\\{[^@]*#pb-popup-ow1 > \\.pb-popup__backdrop\\{background-image:url\\('/storage/m\\.jpg'\\)~")
        ->and(substr_count($html, "url('/storage/d.jpg')"))->toBe(1)
        ->and($grad)->not->toContain('/storage/t.jpg');
});

test('assets are emitted once per page, shared with popups', function () {
    $html = amOcPage([amOcWidget(['ocName' => 'a']), amOcWidget(['ocName' => 'b'], [], 'ow2'), [
        'id' => 'pp1', 'type' => 'widget', 'widget' => 'popup', 'content' => ['popupId' => 'promo'], 'style' => [], 'advanced' => [],
        'children' => [['id' => 'pp1-pane', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [], 'children' => []]],
    ]]);

    expect(substr_count($html, 'css/artmentor/off-canvas.css'))->toBe(1)
        ->and(substr_count($html, 'css/artmentor/popup.css'))->toBe(1)
        ->and(substr_count($html, 'js/artmentor/popup.js'))->toBe(1)
        ->and(substr_count($html, 'data-pb-offcanvas'))->toBe(2);
});

test('the runtime handles link actions (#name, :open, :close, :toggle) and the reversed exit', function () {
    $js = file_get_contents(public_path('js/artmentor/popup.js'));

    expect($js)->toContain('function linkAction(')
        ->and($js)->toContain("'toggle'")->toContain("'open'")->toContain("'close'")
        ->and($js)->toContain("root.hasAttribute('data-pb-offcanvas')")
        ->and($js)->toContain("classList.add('is-closing')");
});

test('the editor registers the off-canvas: elements panel, both settings tabs, accordions, nested type and the link action picker', function () {
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    $nested = file_get_contents(base_path('modules/ArtMentor/Resources/js/widgets/nested.js'));
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/off-canvas.blade.php'));

    expect($view)->toContain('data-widget-type="off-canvas"')
        ->and($view)->toContain("widget-settings.off-canvas', ['tab' => 'content'])")
        ->and($view)->toContain("widget-settings.off-canvas', ['tab' => 'style'])")
        // ⚡ «عملیات» کنار فیلدهای لینک (دکمه، تصویر، آیکون، جعبه‌ها، فراخوان، دکمه‌ی سربرگ)
        ->and(substr_count($view, "widget-settings._link_action', ['path' =>"))->toBe(14)
        ->and($js)->toContain('ocLayout: true, ocSettings: false, ocStyleBox: false, ocStyleOverlay: false')
        ->and($js)->toContain("'ocStyleBox', 'ocStyleOverlay',")
        // تصمیم کاربر: «پیش زمینه» جای «پس‌زمینه» و «حاشیه»ی مشترک را می‌گیرد؛ «روکش پس‌زمینه» و «جدا کننده» می‌مانند
        ->and($js)->toContain("if (part === 'background') return s.widget !== 'price-table' && s.widget !== 'off-canvas';")
        ->and($js)->toContain("if (part === 'border') return s.widget !== 'button' && s.widget !== 'off-canvas';")
        ->and($js)->toContain("['ocLayout', 'ocSettings']")
        ->and($js)->not->toMatch("/STYLE_LINK_WIDGETS = \\[[^\\]]*'off-canvas'/")
        ->and($nested)->toMatch("/export const TYPES = \\[[^\\]]*'off-canvas'/")
        ->and(NestedWidgets::TYPES)->toContain('off-canvas')
        // تب محتوا: طرح‌بندی، تنظیمات؛ تب استایل (عکس‌های المنتور کاربر): پیش زمینه، پوشش — بعد چهار آکاردئون مشترک
        ->and(strpos($panel, "'ocLayout'"))->toBeLessThan(strpos($panel, "'ocSettings'"))
        ->and(strpos($panel, "'ocStyleBox', 'title' => 'پیش زمینه'"))->toBeLessThan(strpos($panel, "'ocStyleOverlay', 'title' => 'پوشش'"))
        ->and($panel)->toContain("'label' => 'نوع حاشیه'")->toContain("'label' => 'حاشیه گرد'")->toContain('سایه جعبه')
        ->and($panel)->toContain("'hidden' => 'هیچ', 'solid' => 'یکپارچه', 'double' => 'دوبل', 'dotted' => 'نقطه‌ای', 'dashed' => 'خط‌فاصله‌دار'");
});
