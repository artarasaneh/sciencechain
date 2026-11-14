<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\BuilderRuntime;
use App\Support\HeaderLogo;
use App\Support\ImageAttrs;

/**
 * سئو — فاز ۳ / PageSpeed (۲۰۲۶-۱۱-۰۹): آینه‌ی JS پیش‌نمایش زنده فقط برای مدیر، tsParticles بدون CDN و تنبل، runtime
 * آرت‌منتور بدون «سر» تکراری، لوگوی data-URI قدیمی ⇒ فایل، ویژگی‌های img (lazy/priority/ابعاد)، نسخه‌ی asset قالب.
 */

beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
});

/** یک PNG واقعی ۳×۲ (برای ابعاد و data-URI). */
function seo3Png(): string
{
    $im = imagecreatetruecolor(3, 2);
    ob_start();
    imagepng($im);

    return (string) ob_get_clean();
}

test('visitors get only the runtime script; the live-preview mirror is admin-only', function () {
    $guest = $this->get('/')->assertOk()->getContent();
    expect($guest)->toContain('window.bsSetCartCount = function')
        ->toContain('function bscMiniCartRefresh()')
        ->toContain('var BSC_PARTICLES_URL')
        ->toContain('var BSC_PAGE_URL')
        ->not->toContain("window.addEventListener('message', function (event) {")
        ->not->toContain('function bscRenderTopbarElement(')
        ->not->toContain('var BSC_MENUS');

    actingAsPreviewAdmin($this);
    $admin = $this->get('/')->assertOk()->getContent();
    expect($admin)->toContain("window.addEventListener('message', function (event) {")
        ->toContain('function bscRenderTopbarElement(')
        ->toContain('window.bsSetCartCount = function')
        ->and(strlen($guest))->toBeLessThan(strlen($admin) - 50000);
});

test('ArtMentor runtime has no CDN script and loads particles lazily from the self-hosted bundle', function () {
    $html = view('artmentor::partials._runtime_scripts', ['page' => null])->render();
    $core = file_get_contents(public_path('js/artmentor/runtime-core.js')); // ۲۰۲۶-۱۱-۱۰: کد ثابت runtime استاتیک شد

    expect($html . $core)->not->toContain('cdn.jsdelivr')
        ->and($html)->toContain('window.PB_PARTICLES_URL')->toContain('bs-particles')
        ->and($core)->toContain('window.pbLoadParticles')->toContain('s.src = window.PB_PARTICLES_URL;')
        ->toContain("if (!pEls.length) return;");
});

test('BuilderRuntime tail does not repeat the runtime head that open() already printed', function () {
    $head = BuilderRuntime::open();
    $tail = BuilderRuntime::tail();

    expect(substr_count($head . $tail, 'builder-animations.css'))->toBe(1)
        ->and($tail)->toContain('js/artmentor/runtime-core.js?v=');
});

test('a legacy data-URI header logo is served as a real file without touching the stored setting', function () {
    $uri = 'data:image/png;base64,' . base64_encode(seo3Png());
    Setting::set('bootstrap_theme_header_logo_override', $uri);

    $url = HeaderLogo::url();
    expect($url)->toStartWith('/uploads/branding/legacy_')->toEndWith('.png')
        ->and(is_file(real_public_path(ltrim($url, '/'))))->toBeTrue()
        ->and(Setting::get('bootstrap_theme_header_logo_override'))->toBe($uri)
        ->and(HeaderLogo::url())->toBe($url); // idempotent

    @unlink(real_public_path(ltrim($url, '/')));

    Setting::set('bootstrap_theme_header_logo_override', 'data:image/svg+xml;base64,' . base64_encode('<svg/>'));
    expect(HeaderLogo::url())->toStartWith('data:image/svg+xml'); // SVG: همان رفتار قبلی
});

test('image attributes: real dimensions, lazy by default, high priority for the LCP image', function () {
    $dir = storage_path('app/public/seo3-test');
    @mkdir($dir, 0755, true);
    file_put_contents($dir . '/a.png', seo3Png());

    expect(ImageAttrs::for('seo3-test/a.png'))->toBe(' loading="lazy" decoding="async" width="3" height="2"')
        ->and(ImageAttrs::for('seo3-test/a.png', true))->toBe(' fetchpriority="high" decoding="async" width="3" height="2"')
        ->and(ImageAttrs::for('seo3-test/missing.png'))->toBe(' loading="lazy" decoding="async"')
        ->and(ImageAttrs::for('../.env'))->toBe(' loading="lazy" decoding="async"');

    Post::create(['user_id' => User::factory()->create()->id, 'title' => 'ت', 'slug' => 'seo3-post', 'content' => '<p>x</p>',
        'status' => 'published', 'published_at' => now()->subDay(), 'featured_image' => 'seo3-test/a.png']);
    expect($this->get('/seo3-post')->assertOk()->getContent())
        ->toContain('fetchpriority="high" decoding="async" width="3" height="2" class="img-fluid rounded mb-4 w-100 bs-bsg-image"');

    @unlink($dir . '/a.png');
    @rmdir($dir);
});

test('theme assets carry a file-mtime version for long browser caching', function () {
    expect(theme_asset('css/theme.css'))->toMatch('#/themes/bootstrap-classic/css/theme\.css\?v=\d+$#')
        ->and(theme_asset('css/does-not-exist.css'))->toEndWith('/css/does-not-exist.css');
});
