<?php

use App\Support\ContentImages;
use App\Support\ResponsiveImage;
use Illuminate\Support\Facades\Storage;

/**
 * بهینه‌سازی PageSpeed، دور دوم (۲۰۲۶-۱۱-۱۵) — بر اساس اندازه‌گیری واقعی `/seo-site`:
 *
 * ۱. ۵ ویدیوی آن صفحه مجموعاً ~۷۹MB بود و **کامل** لحظه‌ی باز شدن صفحه دانلود می‌شد،
 *    چون تگ <video> هیچ صفت `preload` نداشت ⇒ `preload="none"` (بدون autoplay).
 * ۲. از ۱۴ تصویر صفحه، ۱۳ تا width/height نداشتند و ۱۲ تا srcset — چون داخل HTML
 *    ذخیره‌شده‌ی محتوا بودند (ویجت «متن»/«HTML خام»، ستون content) و هیچ کمک‌کننده‌ای
 *    به آن‌ها دست نمی‌زد ⇒ App\Support\ContentImages.
 */
beforeEach(fn () => app(\App\Services\ThemeService::class)->activate('bootstrap-classic'));

/** یک JPEG واقعی روی دیسک public. */
function ciImage(string $rel, int $w = 1280, int $h = 720): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 7, 90, 180));
    $tmp = tempnam(sys_get_temp_dir(), 'ci') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

// ───────────────────────── تصاویر داخل HTML محتوا ─────────────────────────

test('a local image inside content HTML gets real dimensions, lazy loading and a WebP srcset', function () {
    ciImage('ci/inside.jpg');

    $out = ContentImages::optimize('<p>متن</p><img src="/storage/ci/inside.jpg" alt="نمودار">');

    expect($out)
        ->toContain('width="1280"')->toContain('height="720"')
        ->toContain('loading="lazy"')->toContain('decoding="async"')
        ->toContain('.webp')->toContain('sizes=')
        // ساختار اصلی دست‌نخورده می‌ماند
        ->toContain('<p>متن</p>')->toContain('alt="نمودار"')
        ->toContain('src="/storage/ci/inside.jpg"');
});

test('the absolute URL form of a local image works too', function () {
    ciImage('ci/abs.jpg');

    expect(ContentImages::optimize('<img src="' . asset('storage/ci/abs.jpg') . '">'))
        ->toContain('width="1280"')->toContain('.webp');
});

test('attributes the admin already set are never overwritten', function () {
    ciImage('ci/keep.jpg');

    $out = ContentImages::optimize('<img src="/storage/ci/keep.jpg" width="400" height="225" loading="eager">');

    expect($out)
        ->toContain('width="400"')->toContain('height="225"')->toContain('loading="eager"')
        ->not->toContain('width="1280"')
        ->not->toContain('loading="lazy"');
    // فقط یک width روی تگ باشد، نه دو تا
    expect(substr_count($out, 'width='))->toBe(1);
});

test('an existing srcset is left alone', function () {
    ciImage('ci/hassrcset.jpg');

    $out = ContentImages::optimize('<img src="/storage/ci/hassrcset.jpg" srcset="/a.jpg 100w">');

    expect($out)->toContain('srcset="/a.jpg 100w"');
    expect(substr_count($out, 'srcset='))->toBe(1);
});

test('external, data-URI, SVG and missing images are left untouched', function () {
    foreach ([
        '<img src="https://example.com/x.jpg">',
        '<img src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">',
        '<img src="/storage/ci/vector.svg">',
        '<img src="/storage/ci/does-not-exist.jpg">',
        '<img src="/storage/../../etc/passwd">',
    ] as $tag) {
        expect(ContentImages::optimize($tag))->toBe($tag);
    }
});

test('HTML with no images, empty and null input come back unchanged', function () {
    expect(ContentImages::optimize('<p>بدون تصویر</p>'))->toBe('<p>بدون تصویر</p>');
    expect(ContentImages::optimize(''))->toBe('');
    expect(ContentImages::optimize(null))->toBe('');
});

test('a self-closing tag keeps its slash and several images are all handled', function () {
    ciImage('ci/a.jpg');
    ciImage('ci/b.jpg');

    $out = ContentImages::optimize('<img src="/storage/ci/a.jpg" /><img src="/storage/ci/b.jpg">');

    expect($out)->toContain('/>')
        ->and(substr_count($out, 'width="1280"'))->toBe(2);
});

test('the post page runs content images through the optimizer', function () {
    ciImage('ci/post.jpg');
    \App\Models\Post::create([
        'user_id' => \App\Models\User::factory()->create()->id,
        'title' => 'نوشته با تصویر درون متن', 'slug' => 'inline-image',
        'content' => '<p>متن</p><img src="/storage/ci/post.jpg" alt="تصویر درون متن">',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);

    $html = $this->get('/inline-image')->assertOk()->getContent();

    expect($html)->toContain('alt="تصویر درون متن"')
        ->toContain('width="1280" height="720"');
});

test('post and page content sit in ar-content, whose CSS shrinks wide images to the screen', function () {
    \App\Models\Post::create([
        'user_id' => \App\Models\User::factory()->create()->id,
        'title' => 'نوشته با تصویر پهن', 'slug' => 'wide-image-post',
        'content' => '<img src="https://cdn.example.test/wide.jpg" width="1600" height="900" alt="پهن">',
        'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    \App\Models\Page::create(['title' => 'برگه', 'slug' => 'wide-image-page', 'content' => '<p>متن برگه</p>', 'status' => 'published']);

    $this->get('/wide-image-post')->assertOk()->assertSee('class="fs-6 lh-lg ar-content"', false);
    $this->get('/wide-image-page')->assertOk()->assertSee('class="fs-6 lh-lg ar-content"', false);

    // استایل ساخته‌شده در تست بارگذاری نمی‌شود: خود قاعده در منبع
    expect(file_get_contents(resource_path('css/frontend.css')))
        ->toMatch('/\.ar-content img,\s*\.pb-post-content img\s*\{\s*max-width: 100%;\s*height: auto;/');
});

// ───────────────────────── preload ویدیو ─────────────────────────

test('the ArtMentor video widget asks the browser not to preload the file', function () {
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    // بدون autoplay ⇒ preload="none"؛ با autoplay ⇒ دست‌نخورده (وگرنه پخش خودکار می‌شکند)
    expect($src)
        ->toContain('if (! $autoplay) {')
        ->toContain('$attrs .= \' preload="none"\';');
});

test('ResponsiveImage and ContentImages agree on the srcset, so the browser fetches one file', function () {
    $rel = ciImage('ci/agree.jpg');

    $fromHelper = ResponsiveImage::srcset($rel);
    $out = ContentImages::optimize('<img src="/storage/' . $rel . '">');

    expect($fromHelper)->not->toBe('');
    expect($out)->toContain('srcset="' . e($fromHelper) . '"');
});

test('content images work whichever protocol their stored URL uses', function () {
    // 🐛 ۲۰۲۶-۱۱-۱۵ (خزش سوم): ContentImages نسخه‌ی **سوم** همان منطق عادی‌سازی مسیر را
    // داشت و مثل دو نسخه‌ی قبلی به طرح حساس بود ⇒ ۲۰۳ تصویر داخل متن محتوا که آدرسشان
    // https بود، حتی بعد از رفع دو نسخه‌ی دیگر همچنان بدون ابعاد می‌ماندند.
    $rel = ciImage('ci/proto.jpg', 1280, 720);
    $host = parse_url(asset('/'), PHP_URL_HOST);

    foreach (["https://{$host}/storage/{$rel}", "http://{$host}/storage/{$rel}", "/storage/{$rel}"] as $src) {
        expect(ContentImages::optimize('<img src="' . $src . '">'))
            ->toContain('width="1280"')->toContain('height="720"')->toContain('.webp');
    }

    // دامنه‌ی بیرونی همچنان دست‌نخورده
    $ext = '<img src="https://example.com/storage/x.jpg">';
    expect(ContentImages::optimize($ext))->toBe($ext);
});

test('an entity-encoded src is still resolved', function () {
    $rel = ciImage('ci/ent.jpg', 800, 600);
    $host = parse_url(asset('/'), PHP_URL_HOST);

    expect(ContentImages::optimize('<img src="https://' . $host . '/storage/' . $rel . '?a=1&amp;b=2">'))
        ->toContain('width="800"');
});
