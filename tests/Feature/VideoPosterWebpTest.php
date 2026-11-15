<?php

use App\Support\ResponsiveImage;
use Illuminate\Support\Facades\Storage;

/**
 * پوستر ویدیو به WebP (۲۰۲۶-۱۱-۱۵) — بعد از `preload="none"`، پوسترها بزرگ‌ترین هزینه‌ی
 * باقی‌مانده‌ی ویدیوها بودند: اندازه‌گیری `/seo-site` ⇒ ۵ فایل، همه ۶۰۰×۴۰۰، مجموعاً
 * ۱۹۱٬۶۸۰ بایت JPEG. روی همان ۵ فایل واقعی، WebP هم‌اندازه ۸۴٬۶۶۴ بایت شد (−۵۶٪).
 *
 * صفت `poster` از `srcset` پشتیبانی نمی‌کند، پس یک آدرس تنها داده می‌شود —
 * `ResponsiveImage::webpUrl()`، که عمداً ابعاد را عوض نمی‌کند (این پوسترها از اندازه‌ی
 * نمایششان کوچک‌ترند؛ downscale تصویر را بی‌کیفیت‌تر می‌کرد).
 */
beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

/** یک JPEG واقعیِ «عکس‌مانند» (گرادیان نرم ⇒ WebP خوب فشرده می‌کند). */
function vpPhoto(string $rel, int $w = 600, int $h = 400): string
{
    $gd = imagecreatetruecolor($w, $h);
    for ($x = 0; $x < $w; $x++) {
        $c = imagecolorallocate($gd, (int) (255 * $x / $w), 120, (int) (255 * (1 - $x / $w)));
        imageline($gd, $x, 0, $x, $h, $c);
    }
    $tmp = tempnam(sys_get_temp_dir(), 'vp') . '.jpg';
    imagejpeg($gd, $tmp, 92);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

test('a poster gets a same-size WebP that is genuinely smaller', function () {
    $rel = vpPhoto('vp/poster.jpg');
    $originalBytes = Storage::disk('public')->size($rel);

    $url = ResponsiveImage::webpUrl($rel);

    expect($url)->toContain('.webp');

    $stored = ltrim(parse_url($url, PHP_URL_PATH) ?? '', '/');
    $stored = preg_replace('#^storage/#', '', $stored);
    expect(Storage::disk('public')->exists($stored))->toBeTrue();
    // قرارداد اصلی: نسخه فقط وقتی برمی‌گردد که واقعاً کوچک‌تر باشد
    expect(Storage::disk('public')->size($stored))->toBeLessThan($originalBytes);

    // ابعاد عوض نشده‌اند (بدون downscale)
    $info = getimagesizefromstring(Storage::disk('public')->get($stored));
    expect([$info[0], $info[1]])->toBe([600, 400]);
});

test('the same poster asked twice reuses the file instead of re-encoding', function () {
    $rel = vpPhoto('vp/twice.jpg');

    $first = ResponsiveImage::webpUrl($rel);
    $mtime = Storage::disk('public')->lastModified(preg_replace('#^storage/#', '', ltrim(parse_url($first, PHP_URL_PATH), '/')));

    expect(ResponsiveImage::webpUrl($rel))->toBe($first);
    expect(Storage::disk('public')->lastModified(preg_replace('#^storage/#', '', ltrim(parse_url($first, PHP_URL_PATH), '/'))))->toBe($mtime);
});

test('replacing the poster file produces a fresh WebP, never the stale one', function () {
    $rel = vpPhoto('vp/replaced.jpg', 600, 400);
    $first = ResponsiveImage::webpUrl($rel);

    sleep(1); // تا filemtime قطعاً عوض شود (کلید نسخه شامل آن است)
    vpPhoto($rel, 800, 500);

    $second = ResponsiveImage::webpUrl($rel);
    expect($second)->not->toBe($first);

    $info = getimagesizefromstring(Storage::disk('public')->get(
        preg_replace('#^storage/#', '', ltrim(parse_url($second, PHP_URL_PATH), '/'))
    ));
    expect([$info[0], $info[1]])->toBe([800, 500]);
});

test('external, SVG, data-URI and missing posters return empty so the original is served', function () {
    expect(ResponsiveImage::webpUrl('https://example.com/p.jpg'))->toBe('');
    expect(ResponsiveImage::webpUrl('/storage/vp/vector.svg'))->toBe('');
    expect(ResponsiveImage::webpUrl('data:image/gif;base64,R0lGODlhAQABAAAAACw='))->toBe('');
    expect(ResponsiveImage::webpUrl('vp/not-here.jpg'))->toBe('');
    expect(ResponsiveImage::webpUrl(null))->toBe('');
    expect(ResponsiveImage::webpUrl('../../etc/passwd'))->toBe('');
});

test('a WebP that would be no smaller is discarded and the original kept', function () {
    // نویز تصادفی با JPEG کیفیت پایین: WebP کیفیت ۸۲ از آن بزرگ‌تر درمی‌آید
    $gd = imagecreatetruecolor(600, 400);
    for ($x = 0; $x < 600; $x++) {
        for ($y = 0; $y < 400; $y++) {
            imagesetpixel($gd, $x, $y, imagecolorallocate($gd, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
    }
    $tmp = tempnam(sys_get_temp_dir(), 'vn') . '.jpg';
    imagejpeg($gd, $tmp, 15);
    imagedestroy($gd);
    Storage::disk('public')->put('vp/noise.jpg', file_get_contents($tmp));
    @unlink($tmp);

    expect(ResponsiveImage::webpUrl('vp/noise.jpg'))->toBe('');
    // فایل بی‌فایده روی دیسک جا نمی‌ماند
    expect(collect(Storage::disk('public')->allFiles('rs'))->filter(fn ($f) => str_contains($f, 'noise')))->toBeEmpty();
});

test('the video widget prefers the WebP poster but falls back to the original', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    expect($src)
        ->toContain('$posterWebp = \App\Support\ResponsiveImage::webpUrl($poster);')
        ->toContain("\$posterWebp !== '' ? \$posterWebp : \$poster");
});
