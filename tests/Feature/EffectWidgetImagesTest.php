<?php

use Illuminate\Support\Facades\Storage;

/**
 * audit سه ویجت «جلوه‌های تعاملی» برای همان خانواده‌ی باگ ۲۰۲۶-۱۱-۱۶ — چهارمین و
 * آخرین دور.
 *
 * نتیجه‌ی audit:
 * - `gallery-3d`   🐛 دو تگ `<img>` خودساخته بدون ابعاد/srcset ⇒ `pbImageSizeAttrs()`
 * - `stacked-cards` 🐛 فیلد «نمای کارت» HTMLِ ذخیره‌شده است ⇒ `ContentImages::optimize()`
 * - `scroll-sequence` ✅ اصلاً `<img>` ندارد؛ فریم‌ها را JS روی `<canvas>` می‌کشد ⇒ بی‌اثر
 *
 * ⚠️ هیچ‌کدام در خزش ۱۰۰۵ آدرس ظاهر نشدند، چون هیچ صفحه‌ی زنده‌ای با تصویر محلی از
 * آن‌ها استفاده نمی‌کند. پس این تست‌ها جلوی باگی را می‌گیرند که هنوز به کاربر نرسیده
 * بود — دقیقاً برعکس سه مورد قبلی که فقط بعد از رسیدن به سایت زنده پیدا شدند.
 *
 * دو ابزار دو کار متفاوت‌اند و جایگزین هم نیستند:
 * رندرر خودش تگ می‌سازد ⇒ `pbImageSizeAttrs()`؛ HTMLِ ذخیره‌شده ⇒ `ContentImages`.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

/** یک JPEG واقعی روی دیسک public. */
function ewImage(string $rel, int $w = 1100, int $h = 700): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 60, 70, 150));
    $tmp = tempnam(sys_get_temp_dir(), 'ew') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, (string) file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

function ewWidget(string $widget, array $content): string
{
    return view('artmentor::widgets.' . $widget, [
        'content' => $content,
        'widget' => ['widget' => $widget, 'id' => 'w_ew_1'],
        'loopRecord' => null,
    ])->render();
}

// ───────────────────────────── گالری سه‌بعدی ─────────────────────────────

test('gallery-3d ring layout gives each image real dimensions and a WebP srcset', function () {
    ewImage('ew/ring.jpg');

    $html = ewWidget('gallery-3d', [
        'layout' => 'ring',
        'images' => [['src' => '/storage/ew/ring.jpg', 'alt' => 'نمونه']],
    ]);

    expect($html)
        ->toContain('width="1100"')->toContain('height="700"')
        ->toContain('srcset=')->toContain('.webp')
        ->toContain('alt="نمونه"')
        // تصمیم‌های موجود دست‌نخورده
        ->toContain('decoding="async"')->toContain('draggable="false"');
});

test('gallery-3d tunnel layout is covered too, not just ring', function () {
    ewImage('ew/tunnel.jpg');

    // 🐛 دو مسیر رندر جدا در همین فایل بود؛ دور اولِ این خانواده‌ی باگ هم با همین
    // الگو (یک مسیر رفع، یکی جا مانده) یک دور خزش اضافه ساخت.
    expect(ewWidget('gallery-3d', [
        'layout' => 'tunnel',
        'images' => [['src' => '/storage/ew/tunnel.jpg']],
    ]))->toContain('width="1100"')->toContain('.webp');
});

test('gallery-3d leaves an external image alone instead of guessing', function () {
    expect(ewWidget('gallery-3d', ['images' => [['src' => 'https://example.com/a.jpg']]]))
        ->toContain('src="https://example.com/a.jpg"')
        ->not->toContain('width="');
});

test('gallery-3d accepts a plain string image item', function () {
    ewImage('ew/plain.jpg');

    expect(ewWidget('gallery-3d', ['images' => ['/storage/ew/plain.jpg']]))
        ->toContain('width="1100"');
});

// ───────────────────────────── کارت‌های روی‌هم ─────────────────────────────

test('an image inside a stacked-cards visual field is optimized', function () {
    ewImage('ew/deck.jpg');

    $html = ewWidget('stacked-cards', [
        'items' => [[
            'title' => 'کارت',
            'visual' => '<img src="/storage/ew/deck.jpg" alt="نما">',
        ]],
    ]);

    expect($html)
        ->toContain('width="1100"')->toContain('height="700"')
        ->toContain('loading="lazy"')
        ->toContain('alt="نما"');
});

test('a stacked-cards visual without any image still renders untouched', function () {
    expect(ewWidget('stacked-cards', [
        'items' => [['title' => 'کارت', 'visual' => '<span class="x">بدون تصویر</span>']],
    ]))->toContain('<span class="x">بدون تصویر</span>');
});

// ───────────────────────────── سکانس اسکرول ─────────────────────────────

test('scroll-sequence draws frames on a canvas, so it needs no image attributes', function () {
    // تأیید صریحِ نتیجه‌ی audit، تا اگر روزی به <img> تغییر کرد این تست بشکند
    $html = ewWidget('scroll-sequence', ['frames' => 10, 'pathDesktop' => '/storage/seq/{n}.jpg']);

    expect($html)
        ->toContain('<canvas')
        ->not->toContain('<img');
});
