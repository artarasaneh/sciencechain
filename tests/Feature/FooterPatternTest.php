<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;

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
        ->and($html)->toContain('<div id="bsFtrPatDesk" class=""><footer class="bs-pat-footer"><section>FPSAME</section></footer></div>')
        ->toContain('<div id="bsFtrPatMob" class="d-lg-none"></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-none">');
});

test('different pages keep their own breakpoint wrappers', function () {
    $html = fpHome('page:' . fpPage('FPDESK')->id, 'page:' . fpPage('FPMOB')->id);

    expect($html)->toContain('<div id="bsFtrPatDesk" class="d-none d-lg-block"><footer class="bs-pat-footer"><section>FPDESK</section></footer></div>')
        ->toContain('<div id="bsFtrPatMob" class="d-lg-none"><footer class="bs-pat-footer"><section>FPMOB</section></footer></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-none">');
});

test('a desktop-only pattern keeps the default footer on tablet/mobile', function () {
    $html = fpHome('page:' . fpPage('FPONLY')->id, 'default');

    expect($html)->toContain('<div id="bsFtrPatDesk" class="d-none d-lg-block"><footer class="bs-pat-footer"><section>FPONLY</section></footer></div>')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-lg-none">')
        ->toContain('<footer class="site-footer');
});

test('a pattern on every screen size does not render the hidden default footer for visitors', function () {
    $id = fpPage('FPALL')->id;
    $html = fpHome('page:' . $id, 'page:' . $id);

    expect($html)->not->toContain('<footer class="site-footer')->not->toContain('id="bsFooterDividerSlot"')
        ->and(substr_count($html, '<footer class="bs-pat-footer"><section>FPALL'))->toBe(1);
});

test('admins keep the hidden default footer for the customizer live preview', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin');
    $admin->assignRole('admin');
    $id = fpPage('FPADM')->id;
    fpSet('footer', 'page:' . $id, 'page:' . $id);

    expect($this->actingAs($admin)->get('/')->assertOk()->getContent())->toContain('<footer class="site-footer')
        ->toContain('<div id="bsFtrDefault" class="bs-pat-default d-none">');
});

test('the landmark wrapper is skipped for empty patterns and patterns that already have a footer', function () {
    expect(bs_pattern_footer_landmark(''))->toBe('')
        ->and(bs_pattern_footer_landmark('<footer class="x">A</footer>'))->toBe('<footer class="x">A</footer>')
        ->and(bs_pattern_footer_landmark('<p>A</p>'))->toBe('<footer class="bs-pat-footer"><p>A</p></footer>');
});

test('the same header pattern for desktop and tablet/mobile is rendered once too', function () {
    $id = fpPage('HPSAME')->id;
    fpSet('header', 'page:' . $id, 'page:' . $id);
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'HPSAME'))->toBe(1)
        ->and($html)->toContain('<div id="bsHdrPatDesk" class=""><section>HPSAME</section></div>')
        ->toContain('<div id="bsHdrPatMob" class="d-lg-none"></div>');
});

test('a page used as the site header/footer is noindex and left out of the sitemap', function () {
    $footer = fpPage('FPSEO');
    $header = fpPage('HPSEO');
    $normal = fpPage('NORMAL');
    fpSet('footer', 'page:' . $footer->id, 'default');
    fpSet('header', 'default', 'page:' . $header->id);

    expect($this->get('/' . $footer->slug)->assertOk()->headers->get('X-Robots-Tag'))->toBe('noindex, follow')
        ->and($this->get('/' . $header->slug)->assertOk()->headers->get('X-Robots-Tag'))->toBe('noindex, follow')
        ->and($this->get('/' . $normal->slug)->assertOk()->headers->get('X-Robots-Tag'))->toBeNull();

    $map = $this->get('/sitemap-pages.xml')->assertOk()->getContent();
    expect($map)->toContain($normal->slug)->not->toContain($footer->slug)->not->toContain($header->slug);
});

test('pattern settings do not noindex anything when another theme is active', function () {
    $footer = fpPage('FPOTHER');
    fpSet('footer', 'page:' . $footer->id, 'page:' . $footer->id);
    // قالب دیگه‌ای فعاله — باید پوشه‌ی ویو داشته باشه، وگرنه ThemeService به قالب پایه برمی‌گرده
    // (از ۲۰۲۶-۱۲-۰۸؛ قبلاً «هیچ قالب فعالی» یعنی قالب RedParts ریشه که حذف شد)
    $slug = 'fp-other-' . uniqid();
    \Illuminate\Support\Facades\File::ensureDirectoryExists(resource_path("themes/{$slug}/views"));
    try {
        \App\Models\Theme::query()->update(['is_active' => false]);
        \App\Models\Theme::create(['name' => 'Other', 'slug' => $slug, 'is_active' => true, 'version' => '1.0.0']);
        app(\App\Services\ThemeService::class)->clearCache();

        expect(\App\Support\PatternPage::sitePartIds())->toBe([]);
    } finally {
        \Illuminate\Support\Facades\File::deleteDirectory(resource_path("themes/{$slug}"));
    }
});
