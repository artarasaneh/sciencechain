<?php

use App\Models\Page;
use App\Models\Setting;

/**
 * «پاورقی ‹ پاورقی (الگوی دلخواه)» (+ همون موتور در «سربرگ ‹ الگوی دلخواه») — رندر سایت قالب bootstrap-classic.
 * 🐛 یک برگه برای هر دو دراپ‌داون قبلاً دو بار رندر می‌شد ⇒ idهای تکراری ویجت‌های آرت‌منتور
 * (همبرگر منوی موبایل کار نمی‌کرد). + نشانه‌ی <footer>، رندرنشدن پاورقی پیش‌فرض پنهان، noindex/sitemap.
 */

function fpPage(string $mark): Page
{
    return Page::create(['title' => $mark, 'slug' => 'fp-' . strtolower($mark), 'status' => 'published', 'content' => '<section>' . $mark . '</section>']);
}

function fpSet(string $prefix, string $desk, string $mob): void
{
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Setting::set('bootstrap_theme_' . $prefix . '_pattern_select', $desk);
    Setting::set('bootstrap_theme_' . $prefix . '_pattern_tablet_mobile', $mob);
}

function fpHome(string $desk, string $mob): string
{
    fpSet('footer', $desk, $mob);

    return test()->get('/')->assertOk()->getContent();
}

test('the same page for desktop and tablet/mobile is rendered once, on every screen size', function () {
    $id = fpPage('FPSAME')->id;
    $html = fpHome('page:' . $id, 'page:' . $id);

    expect(substr_count($html, 'FPSAME'))->toBe(1)
        ->and($html)->toContain('<div id="bsFtrPatDesk" class=""><section>FPSAME</section></div>')
        ->toContain('<div id="bsFtrPatMob" class="d-lg-none"></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-none">');
});

test('different pages keep their own breakpoint wrappers', function () {
    $html = fpHome('page:' . fpPage('FPDESK')->id, 'page:' . fpPage('FPMOB')->id);

    expect($html)->toContain('<div id="bsFtrPatDesk" class="d-none d-lg-block"><section>FPDESK</section></div>')
        ->toContain('<div id="bsFtrPatMob" class="d-lg-none"><section>FPMOB</section></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-none">');
});

test('a desktop-only pattern keeps the default footer on tablet/mobile', function () {
    $html = fpHome('page:' . fpPage('FPONLY')->id, 'default');

    expect($html)->toContain('<div id="bsFtrPatDesk" class="d-none d-lg-block"><section>FPONLY</section></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-lg-none">');
});

test('the same header pattern for desktop and tablet/mobile is rendered once too', function () {
    $id = fpPage('HPSAME')->id;
    fpSet('header', 'page:' . $id, 'page:' . $id);
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'HPSAME'))->toBe(1)
        ->and($html)->toContain('<div id="bsHdrPatDesk" class=""><section>HPSAME</section></div>')
        ->toContain('<div id="bsHdrPatMob" class="d-lg-none"></div>');
});
