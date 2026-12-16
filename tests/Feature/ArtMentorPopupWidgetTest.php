<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\NestedWidgets;
use Modules\ArtMentor\Support\Popup;

/**
 * ویجت «پاپ‌آپ» آرت‌منتور — ۲۰۲۶-۱۲-۰۹ (گام ۵ نقشه‌ی راه).
 *
 * محتوای پاپ‌آپ یک کانتینر واقعی (children ویجت) است که با همان renderContainer سایت رندر می‌شود؛ wrapper ویجت روی
 * سایت بی‌اندازه است و کادر تا تریگر پنهان. پس‌زمینه/روکش/حاشیه/سایه‌ی مشترک تب استایل روی خودِ کادر می‌نشیند.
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
 * یک ویجت پاپ‌آپ با یک عنوان داخل کانتینر محتوایش.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>  $style
 * @return array<string, mixed>
 */
function ppWidget(array $content = [], array $style = [], string $id = 'pw1'): array
{
    return [
        'id' => $id, 'type' => 'widget', 'widget' => 'popup', 'content' => $content, 'style' => $style, 'advanced' => [],
        'children' => [[
            'id' => $id . '-pane', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'nestedItem' => ['title' => '', 'icon' => ''],
            'children' => [['id' => $id . '-h', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'عضویت در خبرنامه', 'tag' => 'h2'], 'style' => [], 'advanced' => []]],
        ]],
    ];
}

/**
 * برگه‌ی منتشرشده با چند ویجت در یک کانتینر.
 *
 * @param  list<array<string, mixed>>  $widgets
 */
function ppPage(array $widgets): string
{
    $page = Page::create(['title' => 'پاپ‌آپ', 'slug' => 'pp-' . uniqid(), 'content' => '', 'status' => 'published',
        'config' => ['containers' => [['id' => 'c_pp', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'children' => $widgets]]]]);

    return test()->get('/' . $page->slug)->assertOk()->getContent();
}

test('the popup is a hidden modal dialog whose content is a real container; the wrapper takes no room on the page', function () {
    $html = pbRenderWidget(ppWidget(['popupId' => 'newsletter']));

    expect($html)->toMatch('/<div class="pb-widget pb-widget-popup" style="position:absolute;width:0;height:0;margin:0;padding:0;overflow:visible" data-container-id="pw1">/')
        ->and($html)->toMatch('/id="pb-popup-pw1" data-pb-popup="newsletter" data-wid="pw1"[^>]*hidden>/')
        ->and($html)->toContain('role="dialog" aria-modal="true"')
        ->and($html)->toContain('<div class="pb-popup__backdrop" aria-hidden="true"></div>')
        // محتوا با رندرر کانتینر خودِ سایت (هر المانی داخلش)
        ->and($html)->toContain('data-container-id="pw1-pane"')
        ->and($html)->toContain('عضویت در خبرنامه')
        // پیش‌فرض: دکمه‌ی بستن با آیکون ضربدر، بستن با روکش و Esc، قفل اسکرول، بدون نمایش خودکار
        ->and($html)->toContain('class="pb-popup__close" aria-label="بستن"')
        ->and($html)->toContain('fa-solid fa-xmark')
        ->and($html)->toContain('data-overlay-close="1"')->toContain('data-esc="1"')->toContain('data-lock="1"')
        ->and($html)->toContain('data-mode=""')
        ->and($html)->not->toContain('data-delay=')->not->toContain('data-scroll=')->not->toContain('data-exit=');
});

test('the unit id is sanitized and falls back to the widget id; display mode and timed triggers are independent', function () {
    $evil = pbRenderWidget(ppWidget(['popupId' => '"><script>x</script> my id', 'mode' => 'load-once', 'delay' => 2.5, 'scroll' => 40, 'exitIntent' => true]));
    $empty = pbRenderWidget(ppWidget(['popupId' => '  ', 'mode' => 'always', 'delay' => 3], [], 'pw2'));

    expect($evil)->toContain('data-pb-popup="scriptxscriptmyid"')
        ->and($evil)->not->toContain('<script>x')
        ->and($evil)->toContain('data-mode="load-once"')->toContain('data-delay="2.5"')->toContain('data-scroll="40"')->toContain('data-exit="1"')
        ->and($empty)->toContain('data-pb-popup="popup-pw2"')
        // «حالت نمایش؟» فقط پنج گزینه‌ی پنل XTRA؛ مقدار دیگر ⇒ «انتخاب» ('')، ولی «پس از مدت زمان» جدا کار می‌کند
        ->and($empty)->toContain('data-mode=""')->toContain('data-delay="3"')
        ->and(Popup::MODES)->toBe(['', 'open-once', 'open-always', 'load-once', 'load-always'])
        ->and(Popup::popupId('Promo_2026-a', 'w'))->toBe('Promo_2026-a');

    // «یکبار» = یک بار در هر بازدید از سایت (تصمیم کاربر ۲۰۲۶-۱۲-۰۹) ⇒ sessionStorage، نه localStorage (برای همیشه)
    $runtime = file_get_contents(public_path('js/artmentor/popup.js'));
    expect($runtime)->toContain('window.sessionStorage.getItem(storeKey(root))')
        ->and($runtime)->toContain('window.sessionStorage.setItem(storeKey(root)')
        ->and($runtime)->not->toContain('localStorage');
});

test('no close icon means no close button; the closing options reach the runtime', function () {
    $html = pbRenderWidget(ppWidget(['closeIcon' => '', 'overlayClose' => false, 'escClose' => false, 'scrollLock' => false]));

    expect($html)->not->toContain('pb-popup__close')
        ->and($html)->toContain('data-overlay-close="0"')->toContain('data-esc="0"')->toContain('data-lock="0"');
});

test('style tab: page overlay, position, animation, size, padding and close icon all reach the site css', function () {
    $html = pbRenderWidget(ppWidget(['closeIcon' => 'fa-solid fa-circle-xmark', 'popupStyle' => [
        'backdrop' => 'rgba(10,20,30,0.7)', 'blur' => ['value' => 4, 'unit' => 'px'],
        'position' => 'bottom-left', 'animation' => 'from-bottom', 'duration' => 450,
        'width' => ['value' => 520, 'unit' => 'px'], 'width_tablet' => ['value' => 80, 'unit' => '%'], 'width_mobile' => ['value' => 100, 'unit' => '%'],
        'heightMode' => 'custom', 'height' => ['value' => 60, 'unit' => 'vh'],
        'padding' => ['top' => 24, 'right' => 16, 'bottom' => 24, 'left' => 16, 'unit' => 'px'],
        'edge' => ['value' => 32, 'unit' => 'px'],
        'closePosition' => 'out-right', 'closeSize' => ['value' => 40, 'unit' => 'px'], 'closeIconSize' => ['value' => 18, 'unit' => 'px'],
        'closeColor' => '#111111', 'closeBg' => '#ffffff', 'closeColorHover' => '#dc2626', 'closeBgHover' => '#fee2e2',
    ]]));

    expect($html)->toContain('pb-popup--pos-bottom-left')->toContain('pb-popup--anim-from-bottom')->toContain('pb-popup--close-out-right')
        ->and($html)->toContain('data-duration="450"')
        ->and($html)->toContain('--pb-pop-backdrop:rgba(10,20,30,0.7)')->toContain('--pb-pop-blur:4px')->toContain('--pb-pop-dur:450ms')
        ->and($html)->toContain('#pb-popup-pw1 > .pb-popup__dialog{width:520px}')
        ->and($html)->toContain('@media (max-width:1024px){#pb-popup-pw1 > .pb-popup__dialog{width:80%}}')
        ->and($html)->toContain('@media (max-width:767px){#pb-popup-pw1 > .pb-popup__dialog{width:100%}}')
        ->and($html)->toContain('height:60vh')
        ->and($html)->toContain('.pb-popup__body{padding:24px 16px 24px 16px}')
        ->and($html)->toContain('--pb-pop-edge:32px')->toContain('--pb-pop-close-size:40px')->toContain('--pb-pop-close-icon:18px')
        ->and($html)->toContain('fa-solid fa-circle-xmark')
        ->and($html)->toContain('.pb-popup__close{color:#111111;background-color:#ffffff}')
        ->and($html)->toContain('.pb-popup__close:focus-visible{color:#dc2626;background-color:#fee2e2}');
});

test('an emptied page overlay means no overlay; unknown style values fall back to safe defaults', function () {
    $html = pbRenderWidget(ppWidget(['popupStyle' => ['backdrop' => '', 'position' => 'evil;}', 'animation' => '<x>', 'closePosition' => 'nowhere']]));

    expect($html)->toContain('--pb-pop-backdrop:transparent')
        ->and($html)->toContain('pb-popup--pos-center')->toContain('pb-popup--anim-zoom')->toContain('pb-popup--close-in-left')
        ->and($html)->not->toContain('evil');
});

test('the shared background, overlay, border and shadow land on the dialog, not on the zero-size wrapper', function () {
    $html = ppPage([ppWidget([], [
        'background' => ['type' => 'color', 'color' => '#fef3c7'],
        'overlay' => ['enabled' => true, 'type' => 'color', 'color' => '#1967d2', 'opacity' => 30],
        'border' => ['type' => 'solid', 'color' => '#16a34a', 'width' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2],
            'radius' => ['tl' => 16, 'tr' => 16, 'br' => 16, 'bl' => 16, 'unit' => 'px']],
        'shadow' => ['enabled' => true, 'x' => 0, 'y' => 10, 'blur' => 30, 'spread' => 0, 'color' => 'rgba(0,0,0,0.3)'],
        'borderHover' => ['type' => 'solid', 'color' => '#dc2626', 'width' => ['top' => 2, 'right' => 2, 'bottom' => 2, 'left' => 2]],
    ])]);
    preg_match('/<div class="pb-widget pb-widget-popup" style="([^"]*)"/', $html, $wrap);

    expect($wrap[1] ?? '')->toBe('position:absolute;width:0;height:0;margin:0;padding:0;overflow:visible')
        ->and($html)->toMatch('/#pb-popup-pw1 > \.pb-popup__dialog\{[^}]*background(-color)?:#fef3c7/')
        ->and($html)->toContain('border-style:solid;border-color:#16a34a;border-width:2px 2px 2px 2px')
        ->and($html)->toContain('border-radius:16px 16px 16px 16px')
        ->and($html)->toContain('box-shadow:0px 10px 30px 0px rgba(0,0,0,0.3)')
        ->and(substr_count($html, 'pb-popup__overlay'))->toBeGreaterThanOrEqual(1)
        ->and($html)->toContain('#pb-popup-pw1 > .pb-popup__dialog:hover{border-style:solid !important;border-color:#dc2626 !important');
});

test('square corners and no shadow are possible; untouched corners and shadow keep the default look', function () {
    $square = pbRenderWidget(ppWidget([], ['border' => ['type' => 'none', 'radius' => ['tl' => 0, 'tr' => 0, 'br' => 0, 'bl' => 0, 'unit' => 'px']],
        'shadow' => ['enabled' => false, 'x' => '', 'y' => '', 'blur' => '', 'spread' => '', 'color' => 'rgba(0,0,0,0.1)']]));
    $untouched = pbRenderWidget(ppWidget([], ['border' => ['type' => 'none', 'radius' => ['tl' => '', 'tr' => '', 'br' => '', 'bl' => '', 'unit' => 'px']]], 'pw2'));

    expect($square)->toContain('border-radius:0px 0px 0px 0px')->toContain('box-shadow:none')
        ->and($untouched)->not->toContain('border-radius')->not->toContain('box-shadow');
});

test('popup assets are emitted once per page, however many popups it has', function () {
    $html = ppPage([ppWidget(['popupId' => 'a']), ppWidget(['popupId' => 'b'], [], 'pw2')]);

    expect(substr_count($html, 'css/artmentor/popup.css'))->toBe(1)
        ->and(substr_count($html, 'js/artmentor/popup.js'))->toBe(1)
        ->and(substr_count($html, 'data-pb-popup="'))->toBe(2);
});

test('the editor registers the popup: elements panel, both settings tabs, accordions and nested type', function () {
    $view = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $js = file_get_contents(base_path('modules/ArtMentor/Resources/js/pagebuilder.js'));
    $nested = file_get_contents(base_path('modules/ArtMentor/Resources/js/widgets/nested.js'));
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/widget-settings/popup.blade.php'));

    expect($view)->toContain('data-widget-type="popup"')
        ->and($view)->toContain("widget-settings.popup', ['tab' => 'content'])")
        ->and($view)->toContain("widget-settings.popup', ['tab' => 'style'])")
        ->and($js)->toContain('popupMain: true, popupStyleLayout: false, popupStyleBox: false, popupStyleClose: false')
        ->and($js)->toMatch("/'popupStyleLayout', 'popupStyleBox', 'popupStyleClose'[,\\]]/")
        // پاپ‌آپ لینک خودش را ندارد ⇒ «رنگ لینک‌ها» در تب استایلش نیست (RULES.md ۳.۵)
        ->and($js)->not->toMatch("/STYLE_LINK_WIDGETS = \\[[^\\]]*'popup'/")
        ->and($nested)->toMatch("/export const TYPES = \\[[^\\]]*'popup'/")
        ->and(NestedWidgets::TYPES)->toContain('popup')
        // ترتیب تب استایل: طرح، پاپ‌آپ، آیکون بستن (بعد ۴ آکاردئون مشترک)
        ->and(strpos($panel, "'popupStyleLayout', 'title' => 'طرح'"))->toBeLessThan(strpos($panel, "'popupStyleBox', 'title' => 'پاپ‌آپ'"))
        ->and(strpos($panel, "'popupStyleBox', 'title' => 'پاپ‌آپ'"))->toBeLessThan(strpos($panel, "'popupStyleClose', 'title' => 'آیکون بستن'"));
});
