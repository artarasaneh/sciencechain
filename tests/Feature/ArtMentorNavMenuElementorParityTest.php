<?php

use App\Models\Menu;

/**
 * «منوی ناوبری» آرت‌منتور در برابر عکس‌های پنل Nav Menu المنتور کاربر (Capture36-46، ۲۰۲۶-۱۲-۰۹؛ گام ۶ ‹ ویجت ۳):
 * Menu Name (= aria-label)، «دکمه تغییر: هیچکدام» (کرکره‌ای همیشه باز، بی‌دکمه)، انیمیشن اشارگر «هیچ»، برچسب‌های
 * پنل، و مگامنوی «فهرست‌ها» (App\Support\MegaMenu) که نوار قالب رندرش می‌کرد ولی این ویجت نادیده می‌گرفت.
 */
beforeEach(function () {
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

/**
 * یک منوی آزمایشی با یک آیتم مگامنوی سه‌ستونه و یک زیرمنوی معمولی.
 */
function nmMegaMenu(string $location = 'nm_mega'): void
{
    Menu::create(['name' => 'دموی مگا', 'location' => $location, 'items' => [
        ['label' => 'خانه', 'url' => '/'],
        ['label' => 'محصولات', 'url' => '/shop', 'mega' => true, 'mega_columns' => 3, 'children' => [
            ['label' => 'گوشی', 'url' => '/phones', 'children' => [['label' => 'سامسونگ', 'url' => '/s1'], ['label' => 'اپل', 'url' => '/s2']]],
            ['label' => 'لپ‌تاپ', 'url' => '', 'children' => [['label' => 'گیمینگ', 'url' => '/l1']]],
            ['label' => 'لوازم جانبی', 'url' => '/acc', 'children' => []],
        ]],
        ['label' => 'وبلاگ', 'url' => '/blog', 'children' => [['label' => 'آموزش', 'url' => '/b1']]],
    ]]);
}

/**
 * @param  array<string, mixed>  $content
 */
function nmRender(array $content): string
{
    return pbRenderWidget(['id' => 'w_nm', 'type' => 'widget', 'widget' => 'nav-menu', 'content' => $content + ['menuLocation' => 'nm_mega'], 'style' => [], 'advanced' => []]);
}

test('a mega item from the menus renders a full-width multi-column panel; other items keep their flyout', function () {
    nmMegaMenu();
    $html = nmRender(['layout' => 'horizontal']);

    expect(substr_count($html, 'pb-nm-mega-item'))->toBe(1)
        ->and(substr_count($html, 'class="pb-nm-mega-col"'))->toBe(3)
        ->and($html)->toContain('<a href="/phones" class="pb-nm-link pb-nm-dditem ')
        // ستون بی‌لینک فقط عنوان است
        ->and($html)->toMatch('/<span class="pb-nm-s\d+">لپ‌تاپ<\/span>/')
        ->and($html)->toContain('سامسونگ')->toContain('گیمینگ')
        // grid سه‌ستونه و پنل به عرض خودِ منو (absolute از راست تا چپ، آیتم static)
        ->and($html)->toContain('grid-template-columns:repeat(3,minmax(0,1fr))')
        ->and($html)->toContain('position:absolute;top:100%;right:0;left:0;')
        ->and($html)->toContain('{position:static}')
        // زیرمنوی معمولی «وبلاگ» همان فلای‌اوت قبلی است
        ->and(preg_match_all('/class="pb-nm-fly-bridge pb-nm-s\d+"/', $html))->toBe(1)
        ->and(substr_count($html, 'class="pb-nm-fly-bridge pb-nm-mega '))->toBe(1)
        // موبایل: همان آکاردئون سه‌سطحی
        ->and(substr_count($html, 'data-nm-panel='))->toBeGreaterThanOrEqual(3);
});

test('vertical layout keeps the classic flyout for a mega item', function () {
    nmMegaMenu('nm_mega');
    $html = nmRender(['layout' => 'vertical']);

    expect($html)->not->toContain('pb-nm-mega-item')->not->toContain('pb-nm-mega-col');
});

test('Menu Name becomes the nav aria-label; toggle button «هیچکدام» shows the collapsed menu open in flow, without a button', function () {
    nmMegaMenu();
    $named = nmRender(['menuName' => 'منوی اصلی', 'breakpoint' => 'tablet']);
    expect($named)->toContain('<nav class="pb-nm-nm_w_nm" id="nm_w_nm" aria-label="منوی اصلی"')
        ->and($named)->toContain('@media(max-width:1024px){#nm_w_nm_desktop{display:none!important}#nm_w_nm_toggle_wrap{display:flex!important}}');

    $none = nmRender(['toggleButton' => 'none', 'breakpoint' => 'mobile', 'mobileMode' => 'drawer']);
    expect($none)->not->toContain('aria-label=""')
        ->and($none)->toContain('@media(max-width:767px){#nm_w_nm_desktop{display:none!important}#nm_w_nm_toggle_wrap{display:none!important}#nm_w_nm_mobile_panel{display:block!important;position:static!important;')
        // کشوی کناری بی‌دکمه باز نمی‌شود ⇒ همان فهرست کرکره‌ای
        ->and($none)->toContain('id="nm_w_nm_mobile_panel"');

    $dropdown = nmRender(['layout' => 'dropdown', 'toggleButton' => 'none']);
    expect($dropdown)->toContain('#nm_w_nm_desktop{display:none!important}#nm_w_nm_toggle_wrap{display:none!important}#nm_w_nm_mobile_panel{display:block!important');
});

test('pointer animation «هیچ» shows the line without motion', function () {
    $css = pbPointerAnimationCss('#x a', '#x a:hover', 'underline', 'none', '16px', '#f00');

    expect($css)->toContain('transition:transform .25s,opacity .25s;opacity:0;transform:none;transition:none}')
        ->and($css)->toContain('#x a:hover::after{opacity:1}');
});

test('the panel uses the labels of the user\'s Elementor Nav Menu screenshots', function () {
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    $start = strpos($view, "<template x-if=\"selected.widget === 'nav-menu'\">");
    $panel = substr($view, $start, strpos($view, '<!-- search-bar -->', $start) - $start);

    expect($panel)->toContain('>نام منو</label>')->toContain('placeholder="منو" x-model="selected.content.menuName"')
        ->and($panel)->toContain('برای مدیریت منوهای خود به صفحه منوها بروید.')
        ->and($panel)->toContain('>طرح بندی</label>')->toContain('<option value="dropdown">کرکره‌ای</option>')
        ->and($panel)->toContain('>اشارگر</label>')
        ->and($panel)->toContain('<option value="none">هیچکدام</option>')->toContain('<option value="underline">زیر خط</option>')
        ->and($panel)->toContain('<option value="overline">رو خط دار</option>')->toContain('<option value="double-line">خط دو</option>')
        ->and($panel)->toContain('<option value="framed">قاب شده</option>')->toContain('<option value="background">پیش زمینه</option>')
        ->and($panel)->toContain('>شاخص ساب منو</label>')->toContain('>کرکره‌ای موبایل</div>')
        ->and($panel)->toContain('حالت عمودی موبایل (&gt; 767px)')->toContain('حالت عمودی تبلت (&gt; 1024px)')
        ->and($panel)->toContain('>تمام عرض</label>')
        ->and($panel)->toContain('<option value="right">ستون کناری</option>')
        ->and($panel)->toContain('>دکمه تغییر</label>')->toContain('<option value="burger">همبرگر</option>')
        ->and($panel)->toContain("@click=\"stateTab.navMenuToggle='normal'\">نرمال</button>")
        ->and($panel)->toContain('انیمیشن به هنگام قرارگیری موس')
        ->and($panel)->toContain('>ترازبندی تاگل</label>')
        ->and($js)->toContain("menuName: '',")->toContain("toggleButton: 'burger',")
        ->and(substr_count($js, "{ value: 'none', label: 'هیچ' },\n    ],"))->toBe(3);
});
