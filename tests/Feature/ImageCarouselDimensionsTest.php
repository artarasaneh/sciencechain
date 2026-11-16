<?php

use Illuminate\Support\Facades\Storage;

/**
 * 🐛 ۲۰۲۶-۱۱-۱۶ — ویجت «اسلایدر تصاویر» هیچ ابعادی و هیچ srcset نمی‌داد.
 *
 * خزش بعد از نصب ۰.۹.۱۴: از ۱۹٬۵۹۹ تصویر سایت، ۲۸ ارجاع هنوز بدون `width`/`height`
 * بودند. ۳ تای‌شان SVG بود (عمدی — `getimagesize` ابعاد SVG را نمی‌خواند) و ۲۵ تای
 * دیگر اسلایدهای همین ویجت روی ۴ صفحه.
 *
 * ⚠️ چرا دیر پیدا شد: فایل‌ها سالم بودند، روی دیسک بودند، و `ContentImages::optimize()`
 * از داخل خود اپ روی همان مسیرها درست جواب می‌داد (روی هاست هم تأیید شد). علت این بود
 * که این تگ‌ها **هرگز از آن مسیر نمی‌گذرند**: رندرر خودش رشته‌ی `<img>` را می‌سازد.
 * یافتنش فقط با نگاه‌کردن به HTML اطراف تصویر در صفحه‌ی زنده ممکن شد (کلاس
 * `pb-image-carousel-slide`).
 *
 * قاعده‌ی برآمده: هر جا رندرر **خودش** `<img>` می‌سازد، باید `ImageAttrs`/`ResponsiveImage`
 * را صدا بزند؛ `ContentImages` فقط HTMLِ ذخیره‌شده را پوشش می‌دهد.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

/** یک JPEG واقعی روی دیسک public با ابعاد غیرمتعارف. */
function icdImage(string $rel, int $w = 800, int $h = 800): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 30, 120, 210));
    $tmp = tempnam(sys_get_temp_dir(), 'icd') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, (string) file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

function icdRender(array $images, array $extra = []): string
{
    return pbRenderWidget([
        'id' => 'w_icd_1',
        'widget' => 'image-carousel',
        'content' => array_merge([
            'images' => $images,
            'infinite' => false,
            'autoplay' => false,
        ], $extra),
    ]);
}

test('each carousel slide gets the real file dimensions and a WebP srcset', function () {
    icdImage('icd/slide.jpg');

    $html = icdRender([['src' => '/storage/icd/slide.jpg', 'alt' => 'تاچ ویترین']]);

    expect($html)
        ->toContain('pb-image-carousel-slide')
        ->toContain('width="800"')->toContain('height="800"')
        ->toContain('srcset=')->toContain('.webp')->toContain('sizes=')
        ->toContain('alt="تاچ ویترین"');
});

test('the deliberate eager loading of carousel slides is preserved', function () {
    icdImage('icd/eager.jpg');

    // کامنت خودِ رندرر: کاروسل عمداً lazy نمی‌شود؛ fetchpriority هم روی چند اسلاید بی‌معنی است
    expect(icdRender([['src' => '/storage/icd/eager.jpg']]))
        ->not->toContain('loading="lazy"')
        ->not->toContain('fetchpriority');
});

test('the inline style that controls the visual result is untouched', function () {
    icdImage('icd/style.jpg');

    expect(icdRender([['src' => '/storage/icd/style.jpg']], ['height' => 420, 'objectFit' => 'cover', 'borderRadius' => 16]))
        ->toContain('height:420px')
        ->toContain('object-fit:cover')
        ->toContain('border-radius:16px');
});

test('an external image is left without dimensions instead of guessing', function () {
    expect(icdRender([['src' => 'https://example.com/a.jpg', 'alt' => 'بیرونی']]))
        ->toContain('src="https://example.com/a.jpg"')
        ->not->toContain('width="');
});

test('a plain string item (not an array) still works', function () {
    icdImage('icd/plain.jpg');

    expect(icdRender(['/storage/icd/plain.jpg']))
        ->toContain('width="800"');
});
