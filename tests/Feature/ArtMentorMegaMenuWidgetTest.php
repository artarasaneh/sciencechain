<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\MegaMenuWidget;
use Modules\ArtMentor\Support\NestedWidgets;

/**
 * ویجت «منو» آرت‌منتور (mega-menu؛ «Menu»ی تودرتوی المنتور) — ۲۰۲۶-۱۲-۰۹ (گام ۶ نقشه‌ی راه، ویجت ۳ از ۱۱).
 *
 * هر مورد = یک کانتینر واقعی که محتوای کشویی همان مورد است؛ برچسب‌ها از عکس‌های تب المان و فیلم تب استایل
 * المنتور فارسی کاربر. رفتار (هاور/کلیک/Esc/کرکره‌ای): public/js/artmentor/mega-menu.js؛ رندر: views/widgets/mega-menu.blade.php.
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
 * یک مورد منو: کانتینر پنل با یک عنوان داخلش (محتوای کشویی).
 *
 * @param  array<string, mixed>  $item
 * @return array<string, mixed>
 */
function mmItem(string $title, array $item = [], string $pid = 'p'): array
{
    return [
        'id' => $pid, 'type' => 'container', 'layout' => ['direction' => 'row'], 'style' => [], 'advanced' => [],
        'nestedItem' => array_merge(['title' => $title, 'icon' => '', 'url' => '', 'target' => '_self', 'nofollow' => false, 'dropdown' => true, 'cssId' => ''], $item),
        'children' => [['id' => $pid . '-h', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'داخل ' . $title, 'tag' => 'h4'], 'style' => [], 'advanced' => []]],
    ];
}

/**
 * ویجت «منو» با موردهای داده‌شده (پیش‌فرض: «محصولات» کشویی بی‌پیوند + «وبلاگ» پیوندی بدون کشویی).
 *
 * @param  array<string, mixed>  $content
 * @param  list<array<string, mixed>>|null  $items
 * @return array<string, mixed>
 */
function mmWidget(array $content = [], ?array $items = null, string $id = 'mw1'): array
{
    $items ??= [mmItem('محصولات', [], $id . '-a'), mmItem('وبلاگ', ['url' => '/blog', 'dropdown' => false], $id . '-b')];

    return ['id' => $id, 'type' => 'widget', 'widget' => 'mega-menu', 'content' => $content, 'style' => [], 'advanced' => [], 'children' => $items];
}

test('items render as a disclosure nav: each dropdown is a real container behind an aria-expanded button', function () {
    $html = pbRenderWidget(mmWidget(['menuName' => 'منوی اصلی']));

    expect($html)->toContain('<nav class="pb-mm pb-mm--full" id="pb-mm-mw1" data-pb-mm data-wid="mw1"')
        ->and($html)->toContain('data-open-on="hover" data-width="full" aria-label="منوی اصلی">')
        // دکمه‌ی منو (حالت کرکره‌ای) فهرست را کنترل می‌کند
        ->and($html)->toContain('<button type="button" class="pb-mm__toggle" aria-expanded="false" aria-controls="pb-mm-mw1-list" aria-label="منوی اصلی">')
        ->and($html)->toContain('<ul class="pb-mm__list" id="pb-mm-mw1-list">')
        // مورد کشویی بی‌پیوند ⇒ خودِ عنوان دکمه است
        ->and($html)->toContain('<li class="pb-mm__item has-dd" data-index="0">')
        ->and($html)->toContain('<button type="button" class="pb-mm__link pb-mm__trigger" aria-expanded="false" aria-controls="pb-mm-mw1-dd-0"><span class="pb-mm__text">محصولات</span>')
        ->and($html)->toContain('<div class="pb-mm__dd" id="pb-mm-mw1-dd-0">')
        ->and($html)->toContain('data-container-id="mw1-a"')->toContain('داخل محصولات')
        // «محتوای کشویی» خاموش ⇒ پنل اصلاً رندر نمی‌شود (المنتور هم نشانش نمی‌دهد)
        ->and($html)->toContain('<li class="pb-mm__item" data-index="1">')
        ->and($html)->toMatch('#<a class="pb-mm__link" href="/blog" ?><span class="pb-mm__text">وبلاگ</span></a>#')
        ->and($html)->not->toContain('داخل وبلاگ')->not->toContain('pb-mm-mw1-dd-1')
        // نشانگر کشویی: آیکون بسته + «آیکون فعال»
        ->and($html)->toContain('<span class="pb-mm__ind-icon pb-mm__ind-icon--closed has-active"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span><span class="pb-mm__ind-icon pb-mm__ind-icon--active"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></span>')
        // دارایی‌ها یک بار در هر صفحه
        ->and(substr_count($html . pbRenderWidget(mmWidget([], null, 'mw9')), 'js/artmentor/mega-menu.js'))->toBe(1);

    // نام منو خالی ⇒ برچسب «منو»
    expect(pbRenderWidget(mmWidget([], null, 'mw2')))->toContain('aria-label="منو">');
});

test('an item with both a link and dropdown content keeps the link and gets a separate indicator button', function () {
    $html = pbRenderWidget(mmWidget([], [mmItem('فروشگاه', ['url' => '/shop'], 'q0')]));

    expect($html)->toContain('<a class="pb-mm__link" href="/shop"')
        ->and($html)->toContain('<button type="button" class="pb-mm__ind pb-mm__trigger" aria-expanded="false" aria-controls="pb-mm-mw1-dd-0" aria-label="فروشگاه — زیرمنو">')
        ->and($html)->toContain('داخل فروشگاه');
});

test('links are made safe: script URLs dropped, new window gets noopener, nofollow kept, CSS ID sanitized', function () {
    $html = pbRenderWidget(mmWidget([], [
        mmItem('خطرناک', ['url' => 'javascript:alert(1)', 'cssId' => 'my item"><x'], 'q1'),
        mmItem('بیرونی', ['url' => 'https://example.com', 'target' => '_blank', 'nofollow' => true, 'dropdown' => false], 'q2'),
    ]));

    expect($html)->not->toContain('javascript:')
        // پیوند ناامن حذف شد ⇒ مورد کشویی به دکمه برمی‌گردد
        ->and($html)->toContain('aria-controls="pb-mm-mw1-dd-0"><span class="pb-mm__text">خطرناک</span>')
        ->and($html)->toContain('<li class="pb-mm__item has-dd" id="myitemx" data-index="0">')
        ->and($html)->toMatch('#<a class="pb-mm__link" href="https://example.com" target="_blank"\s+rel="noopener nofollow">#')
        ->and(MegaMenuWidget::safeUrl(' data:text/html,x'))->toBe('')
        ->and(MegaMenuWidget::safeUrl('VBScript:x'))->toBe('')
        ->and(MegaMenuWidget::safeUrl('#close-popup'))->toBe('#close-popup');
});

test('content width, open-on and animation reach the markup the runtime reads', function () {
    $html = pbRenderWidget(mmWidget(['contentWidth' => 'fit', 'openOn' => 'click', 'animation' => 'fadeIn']));

    expect($html)->toContain('<nav class="pb-mm pb-mm--fit pb-mm--fade" id="pb-mm-mw1"')
        ->and($html)->toContain('data-open-on="click" data-width="fit"');

    // مقدار ناشناخته ⇒ پیش‌فرض المنتور (تمام عرض، هاور، بی‌انیمیشن)
    expect(pbRenderWidget(mmWidget(['contentWidth' => 'x', 'openOn' => 'y', 'animation' => 'z'], null, 'mw3')))
        ->toContain('<nav class="pb-mm pb-mm--full" id="pb-mm-mw3"')->toContain('data-open-on="hover" data-width="full"');
});

test('breakpoint switches the item layout to the dropdown (toggle + stacked list) below the chosen width', function () {
    $toggleOn = '#pb-mm-%s.pb-mm > .pb-mm__toggle{display:inline-flex}';

    // پیش‌فرض المنتور: «حالت عمودی تبلت (> 1024px)»
    expect(pbRenderWidget(mmWidget([], null, 'b1')))->toContain('@media (max-width:1024px){' . sprintf($toggleOn, 'b1'));
    expect(pbRenderWidget(mmWidget(['breakpoint' => 'mobile'], null, 'b2')))->toContain('@media (max-width:767px){' . sprintf($toggleOn, 'b2'));
    expect(pbRenderWidget(mmWidget(['breakpoint' => 'none'], null, 'b3')))->not->toContain(sprintf($toggleOn, 'b3'));

    // «طرح بندی مورد: کرکره‌ای» ⇒ همیشه کرکره‌ای، بیرون از هر @media
    $html = pbRenderWidget(mmWidget(['itemLayout' => 'dropdown', 'breakpoint' => 'mobile'], null, 'b4'));
    expect($html)->toContain('}' . sprintf($toggleOn, 'b4'))
        ->and($html)->not->toContain('@media (max-width:767px){' . sprintf($toggleOn, 'b4'))
        ->and($html)->toContain('#pb-mm-b4.pb-mm.is-expanded > .pb-mm__list{display:flex}')
        // «متناسب با محتوا» نیست ⇒ فهرست کرکره‌ای تمام‌عرض
        ->and($html)->toContain('#pb-mm-b4.pb-mm > .pb-mm__list{left:0;right:0}');
});

test('the Style tab reaches the site: item states, border, shadow, divider, hover animation, icon, indicator, toggle, content box, dropdown', function () {
    $html = pbRenderWidget(mmWidget(['mmStyle' => [
        'itemColor' => '#ff0000', 'itemColorHover' => '#00ff00', 'itemColorActive' => '#0000ff',
        'itemBorder' => ['type' => 'dashed', 'color' => '#111111'],
        'itemShadow' => ['enabled' => true, 'color' => 'rgba(0,0,0,.2)', 'x' => 0, 'y' => 2, 'blur' => 6, 'spread' => 0],
        'itemHoverAnimation' => 'grow', 'itemTransition' => 450,
        'divider' => true, 'dividerStyle' => 'dotted', 'dividerWidth' => 2, 'dividerColor' => '#abcdef',
        'iconPosition' => 'top', 'iconColorHover' => '#123456',
        'indRotate' => ['value' => 90, 'unit' => 'deg'], 'indColorActive' => '#654321',
        'toggleColorActive' => '#222222',
        'contentBg' => ['type' => 'classic', 'color' => '#fafafa'], 'contentShadow' => ['enabled' => false],
        'ddItemColor' => '#333333', 'ddBoxBorder' => ['type' => 'solid', 'color' => '#eeeeee'],
    ]]));

    $T = '#pb-mm-mw1 > .pb-mm__list > .pb-mm__item > .pb-mm__title';
    expect($html)->toContain($T . '{color:#ff0000;box-shadow:0px 2px 6px 0px rgba(0,0,0,.2);border-style:dashed;border-color:#111111;border-width:1px}')
        ->and($html)->toContain($T . ':hover{color:#00ff00}')
        ->and($html)->toContain('#pb-mm-mw1 > .pb-mm__list > .pb-mm__item.is-open > .pb-mm__title,#pb-mm-mw1 > .pb-mm__list > .pb-mm__item.is-current > .pb-mm__title{color:#0000ff}')
        ->and($html)->toContain($T . '{transition-duration:450ms}')
        ->and($html)->toContain('<div class="pb-mm__title pb-hover-anim-grow">')
        // تقسیم کننده: فقط بین موردها
        ->and($html)->toContain('border-inline-start:2px dotted #abcdef')
        ->and(substr_count($html, '<li class="pb-mm__sep" role="presentation" aria-hidden="true"></li>'))->toBe(1)
        ->and($html)->toContain($T . ' .pb-mm__link{flex-direction:column}')
        ->and($html)->toContain($T . ':hover .pb-mm__icon{color:#123456}')
        ->and($html)->toContain($T . ' .pb-mm__ind-icon{transform:rotate(90deg)}')
        ->and($html)->toContain('.is-open > .pb-mm__title .pb-mm__ind,')->toContain('{color:#654321}')
        ->and($html)->toContain('#pb-mm-mw1.is-expanded > .pb-mm__toggle{color:#222222}')
        ->and($html)->toContain('background-color:#fafafa')->toContain('box-shadow:none')
        ->and($html)->toContain('color:#333333')->toContain('border-color:#eeeeee');
});

test('the widget is registered everywhere: nested types, renderer, panel, elements tile, link colors', function () {
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    $nested = file_get_contents(base_path('modules/ArtMentor/Resources/js/widgets/nested.js'));
    $render = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/mega-menu.blade.php'));
    $items = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/nested-items.blade.php'));

    expect(NestedWidgets::TYPES)->toContain('mega-menu')
        ->and($nested)->toMatch("/export const TYPES = \\[[^\\]]*'mega-menu'/")
        ->and($render)->toContain("case 'mega-menu':")
        // نام‌ها به خواست کاربر: «منوی سایت» (nav-menu) و «مگامنو» (mega-menu)
        ->and($js)->toContain("'mega-menu':'مگامنو'")->and($js)->toContain("'nav-menu':'منوی سایت'")
        ->and($view)->toContain('<span>مگامنو</span>')->and($view)->toContain('<span>منوی سایت</span>')
        // منو لینک دارد ⇒ «رنگ لینک‌ها» آخر تب استایل (RULES.md ۳.۵)
        ->and($js)->toMatch("/STYLE_LINK_WIDGETS = \\[[^\\]]*'mega-menu'/")
        ->and($view)->toContain('data-widget-type="mega-menu"')
        ->and($view)->toContain("widget-settings.mega-menu', ['tab' => 'content'])")
        ->and($view)->toContain("widget-settings.mega-menu', ['tab' => 'style'])");

    // تب المان به ترتیب عکس‌های کاربر
    $order = ["'title' => 'طرح بندی'", "'title' => 'افکت کشویی'", "'title' => 'تنظیم منو'", "'title' => 'تنظیمات اضافی'"];
    $pos = array_map(fn ($t) => strpos($panel, $t), $order);
    expect($pos)->not->toContain(false)->and($pos)->toBe(array_values(array_unique($pos)))->and($pos)->toEqual(collect($pos)->sort()->values()->all());

    // تب استایل به ترتیب فیلم کاربر
    $style = ["'mmStyleItems'", "'mmStyleIcon'", "'mmStyleInd'", "'mmStyleToggle'", "'mmStyleContent'", "'mmStyleDd'"];
    $sp = array_map(fn ($t) => strpos($panel, $t), $style);
    expect($sp)->not->toContain(false)->and($sp)->toEqual(collect($sp)->sort()->values()->all());

    // فیلدهای هر مورد: پیوند، «محتوای کشویی» با راهنمای المنتور، شناسه CSS
    expect($items)->toContain('محتوای کشویی')
        ->and($items)->toContain('روی مورد منو کلیک کنید تا محتوای کشویی آن را ویرایش کنید.')
        ->and($items)->toContain('شناسه CSS');
});

test('dropdown labels match the user\'s Elementor screenshots', function () {
    $l = MegaMenuWidget::labels();

    expect($l['contentWidth'])->toBe(['full' => 'تمام عرض', 'fit' => 'متناسب با محتوا'])
        ->and($l['itemLayout'])->toBe(['horizontal' => 'افقی', 'dropdown' => 'کرکره‌ای'])
        ->and($l['animation'])->toBe(['none' => 'هیچ', 'fadeIn' => 'محو به داخل'])
        ->and($l['breakpoint'])->toBe(['none' => 'هیچکدام', 'mobile' => 'حالت عمودی موبایل (> 767px)', 'tablet' => 'حالت عمودی تبلت (> 1024px)'])
        ->and(array_values($l['border']))->toBe(['پیش فرض', 'هیچ', 'یکپارچه', 'دوبل', 'نقطه ای', 'خط فاصله دار', 'شیاردار'])
        // هر انیمیشن هاور یک کلاس واقعی در builder-animations.css دارد
        ->and(collect(array_keys(MegaMenuWidget::hoverAnimations()))->filter()->reject(
            fn ($k) => str_contains(file_get_contents(public_path('css/builder-animations.css')), '.pb-hover-anim-' . $k)
        )->values()->all())->toBe([]);
});

test('a published page serves the menu with its runtime and stylesheet', function () {
    $page = Page::create(['title' => 'منو', 'slug' => 'mm-' . uniqid(), 'content' => '', 'status' => 'published',
        'config' => ['containers' => [['id' => 'c_mm', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'children' => [mmWidget(['menuName' => 'منوی سایت'])]]]]]);

    $html = $this->get('/' . $page->slug)->assertOk()->getContent();

    expect($html)->toContain('aria-label="منوی سایت"')
        ->and($html)->toContain('css/artmentor/mega-menu.css')
        ->and($html)->toContain('js/artmentor/mega-menu.js')
        ->and($html)->toContain('داخل محصولات')
        ->and(file_exists(public_path('js/artmentor/mega-menu.js')))->toBeTrue()
        ->and(file_exists(public_path('css/artmentor/mega-menu.css')))->toBeTrue();
});

test('hover intent keeps the dropdown open while the pointer travels diagonally to it', function () {
    $js = file_get_contents(public_path('js/artmentor/mega-menu.js'));

    // ترک مورد باز ⇒ نقطه‌ی خروج ثبت و بستن با مهلت (wait)، نه setTimeout خام
    expect($js)->toContain('self.aimFrom = { x: ptr.x, y: ptr.y };')
        ->and($js)->toContain('Menu.prototype.wait = function (li)')
        ->and($js)->toContain('if (self.aiming(li)) { self.wait(li); return; }')
        // گذر از روی مورد دیگر در مسیر کادر باز ⇒ فقط با مکث SWITCH_DELAY عوض می‌شود
        ->and($js)->toContain('if (cur && cur !== li && self.aiming(cur))')
        ->and($js)->toMatch('/var SWITCH_DELAY = \d+;/');

    // مثلث امن: همان تابع سورس در node روی چند نقطه
    expect(preg_match('/function inTri\(.*?\n  \}/s', $js, $m))->toBe(1);
    $res = \Illuminate\Support\Facades\Process::run(['node', '-e', $m[0]
        . '; process.stdout.write(JSON.stringify([inTri(50,50, 0,0, 100,0, 50,100), inTri(5,90, 0,0, 100,0, 50,100), inTri(50,0, 0,0, 100,0, 50,100)]));']);
    expect($res->successful())->toBeTrue($res->errorOutput())
        ->and(json_decode($res->output(), true))->toBe([true, false, true]);
});

test('the canvas keeps an open dropdown usable while building inside it', function () {
    $frame = file_get_contents(base_path('modules/ArtMentor/Resources/js/canvas-frame.js'));
    $v2 = file_get_contents(base_path('modules/ArtMentor/Resources/js/canvas-v2.js'));
    $js = file_get_contents(public_path('js/artmentor/mega-menu.js'));
    $css = file_get_contents(public_path('css/artmentor/mega-menu.css'));

    // لایه‌ی «افزودن کانتینر» روی کشوی باز ⇒ پنهان، تا رها کردن به خود کشو برسد
    // ۲۰۲۶-۱۲-۰۹ — همان بررسی کشوی باز نتایج زنده‌ی «جستجو» را هم می‌پوشاند
    expect($frame)->toContain("document.querySelectorAll('.pb-mm__item.is-open > .pb-mm__dd, .pb-sw__results:not([hidden])')")
        ->and($frame)->toMatch('/\n        covered\(r\) \{/')
        ->and($v2)->toContain('agent.covered({ ...zr, height: el.offsetHeight / s })')
        ->and($v2)->toContain("el.style.visibility = (popup || under) ? 'hidden' : '';")
        // «محتوای کشویی» تازه روشن‌شده ⇒ بعد از رندر بعدی باز می‌شود
        ->and($frame)->toContain('if (pendingReveal) { const id = pendingReveal; pendingReveal = null; revealPane(id, false); }')
        // انتخاب خود منو یا هیچ‌چیز سنجاق را رها نمی‌کند
        ->and($js)->toContain("if (!mine && (!el || el === m.root || el === m.root.closest('[data-container-id]'))) return;")
        // کشوی باز روی بخش‌های بعدی صفحه
        ->and($css)->toContain('.pb-c:has(.pb-mm__item.is-open) { z-index: 60; }');
});
