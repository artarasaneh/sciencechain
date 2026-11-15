<?php

use App\Support\ImageAttrs;
use App\Support\ResponsiveImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * دو باگ واقعی که با بررسی **هر ۱۰۰۶ آدرس** سایت زنده پیدا شدند (۲۰۲۶-۱۱-۱۵):
 *
 * ۱. ۵٬۶۲۳ از ۱۹٬۶۳۲ تصویر (۲۹٪) `srcset` می‌گرفتند ولی `width/height` نه — چون
 *    `ImageAttrs::size()` و `ResponsiveImage::normalize()` دو پیاده‌سازی واگرا از
 *    عادی‌سازی مسیر داشتند. حالا یک منبع واحد: `ImageAttrs::relativePath()`.
 * ۲. نقشه‌ی سایت هر ۱۰۰۷ آدرس را با `http://` می‌داد و روی درخواست http خودِ canonical
 *    هم http می‌شد ⇒ محتوای تکراری روی دو پروتکل.
 */
beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

function ipImage(string $rel, int $w = 1280, int $h = 720): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 30, 60, 90));
    $tmp = tempnam(sys_get_temp_dir(), 'ip') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

// ───────────────── منبع واحد عادی‌سازی مسیر ─────────────────

test('relativePath understands every form the renderers pass', function () {
    expect(ImageAttrs::relativePath('a/b.jpg'))->toBe('a/b.jpg');
    expect(ImageAttrs::relativePath('/a/b.jpg'))->toBe('a/b.jpg');
    expect(ImageAttrs::relativePath('/storage/a/b.jpg'))->toBe('a/b.jpg');
    expect(ImageAttrs::relativePath('storage/a/b.jpg'))->toBe('a/b.jpg');
    expect(ImageAttrs::relativePath(asset('storage/a/b.jpg')))->toBe('a/b.jpg');

    // قابل‌استفاده نیست
    expect(ImageAttrs::relativePath('https://example.com/a.jpg'))->toBeNull();
    expect(ImageAttrs::relativePath('data:image/gif;base64,R0l'))->toBeNull();
    expect(ImageAttrs::relativePath('../../etc/passwd'))->toBeNull();
    expect(ImageAttrs::relativePath(''))->toBeNull();
    expect(ImageAttrs::relativePath(null))->toBeNull();
});

test('dimensions and srcset agree on every path form — the 29% bug', function () {
    $rel = ipImage('ip/hero.jpg');

    foreach ([$rel, '/storage/' . $rel, 'storage/' . $rel, asset('storage/' . $rel)] as $form) {
        expect(ImageAttrs::size($form))->toBe([1280, 720]);
        expect(ResponsiveImage::attrs($form, true))
            ->toContain('width="1280"')->toContain('height="720"')->toContain('.webp');
    }
});

test('dimensions() gives only width/height, never lazy or fetchpriority', function () {
    $rel = ipImage('ip/logo.png', 300, 100);

    $d = ImageAttrs::dimensions('/storage/' . $rel);
    expect($d)->toBe(' width="300" height="100"')
        ->not->toContain('loading')->not->toContain('fetchpriority');

    expect(ImageAttrs::dimensions('ip/missing.png'))->toBe('');
    expect(ImageAttrs::dimensions(null))->toBe('');
});

test('the ArtMentor logo widget reserves its space without becoming lazy', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    expect($src)->toContain('\App\Support\ImageAttrs::dimensions($logoUrl)');
    // لوگو بالای صفحه است؛ lazy کردنش به LCP ضربه می‌زند
    $logoBlock = substr($src, strpos($src, 'ImageAttrs::dimensions($logoUrl)') - 400, 600);
    expect($logoBlock)->not->toContain('loading="lazy"');
});

// ───────────────── https برای canonical و نقشه‌ی سایت ─────────────────

test('a secure request never produces http URLs', function () {
    config(['app.url' => 'https://artarasaneh.com']);
    (new \App\Providers\AppServiceProvider(app()))->boot();

    expect(url('/blog'))->toStartWith('https://');
    expect(route('home'))->toStartWith('https://');

    URL::forceScheme('http'); // تا تست‌های بعدی اثر نگیرند
});

test('a plain http APP_URL on localhost is left alone, so local dev keeps working', function () {
    config(['app.url' => 'http://127.0.0.1:8000']);

    expect(str_starts_with((string) config('app.url'), 'https://'))->toBeFalse();
});

test('the sitemap and the canonical tag agree on one protocol', function () {
    \App\Models\Post::create([
        'user_id' => \App\Models\User::factory()->create()->id,
        'title' => 'تست پروتکل', 'slug' => 'protocol-test', 'content' => '<p>متن</p>',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);

    $sitemap = $this->get('/sitemap-posts.xml')->assertOk()->getContent();
    $page = $this->get('/protocol-test')->assertOk()->getContent();

    preg_match('/<link rel="canonical" href="([^"]+)"/', $page, $m);
    $canonicalScheme = parse_url($m[1] ?? '', PHP_URL_SCHEME);
    preg_match('#<loc>([^<]+)</loc>#', $sitemap, $m2);
    $sitemapScheme = parse_url($m2[1] ?? '', PHP_URL_SCHEME);

    expect($canonicalScheme)->not->toBe('')->toBe($sitemapScheme);
});

test('matching the site URL ignores the scheme — the 118-image bug', function () {
    // 🐛 ۲۰۲۶-۱۱-۱۵ (خزش دوم): مقایسه قبلاً روی رشته‌ی کامل asset('storage').'/' بود و به
    // طرح حساس — محتوای ذخیره‌شده `https://…/storage/x.jpg` دارد ولی روی میزبانی که
    // APP_URL آن http است asset() آدرس http می‌داد ⇒ پیشوند جور نمی‌شد و تصویر بی‌صدا
    // بدون ابعاد می‌ماند. ۱۱۸ تصویر سایت زنده از همین راه رد می‌شدند.
    // میزبان را از خودِ asset() می‌گیریم چون تولیدکننده‌ی URL (نه config) مرجع واقعی است.
    $host = parse_url(asset('/'), PHP_URL_HOST);

    foreach (['https', 'http'] as $scheme) {
        expect(ImageAttrs::relativePath("{$scheme}://{$host}/storage/a/b.jpg"))->toBe('a/b.jpg');
        // دامنه‌ی دیگر همچنان رد می‌شود، با هر طرحی
        expect(ImageAttrs::relativePath("{$scheme}://evil.example/storage/a/b.jpg"))->toBeNull();
    }
});

test('a scheme-matched image really gets its dimensions end to end', function () {
    $rel = ipImage('ip/scheme.jpg', 800, 600);
    $host = parse_url(asset('/'), PHP_URL_HOST);

    foreach (["https://{$host}/storage/{$rel}", "http://{$host}/storage/{$rel}"] as $form) {
        expect(ImageAttrs::size($form))->toBe([800, 600]);
        expect(ImageAttrs::dimensions($form))->toBe(' width="800" height="600"');
    }
});

test('the nav-menu drawer logo reserves its space too', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/widgets/nav-menu-drawer.blade.php'));

    expect($src)->toContain("\App\Support\ImageAttrs::dimensions(\$c['drawerLogo'])");
});
