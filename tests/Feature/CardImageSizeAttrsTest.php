<?php

use Illuminate\Support\Facades\Storage;

/**
 * 🐛 ۲۰۲۶-۱۱-۱۶ — کارت‌های حلقه‌ی «نوشته‌ها»/«محصولات» هم بدون ابعاد بودند.
 *
 * خزش بعد از نصب ۰.۹.۱۵: تصویر بدون `width`/`height` از ۲۸ به ۶ رسید — ۳ تای‌شان
 * SVG بود (عمدی) و ۳ تای دیگر تصویر کارت‌های نوشته در صفحه‌ی اصلی.
 *
 * ⚠️ همین منطق در یک روز **سه بار** جا افتاد: ویجت «محتوای نوشته»، «اسلایدر
 * تصاویر»، و این کارت‌ها. پس این بار به‌جای کپیِ چهارم، یک کمک‌کننده‌ی واحد
 * (`pbImageSizeAttrs`) ساخته شد و هر چهار جا از آن استفاده می‌کنند — همان درسی که
 * ۲۰۲۶-۱۱-۱۵ از سه کپیِ واگرای «عادی‌سازی مسیر تصویر» گرفته شد.
 *
 * این تست خودِ کمک‌کننده را می‌سنجد، چون قرارداد مشترک هر چهار فراخوان است.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
    view('artmentor::partials._render_functions')->render();
});

/** یک JPEG واقعی روی دیسک public. */
function cisImage(string $rel, int $w = 1670, int $h = 941): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 40, 90, 160));
    $tmp = tempnam(sys_get_temp_dir(), 'cis') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, (string) file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

test('the shared helper gives real dimensions plus a WebP srcset and card sizes', function () {
    cisImage('cis/card.jpg');

    $out = pbImageSizeAttrs('cis/card.jpg');

    expect($out)
        ->toContain('width="1670"')->toContain('height="941"')
        ->toContain('srcset=')->toContain('.webp')
        ->toContain('sizes=')
        // تصمیم بارگذاری مال فراخوان است، نه این کمک‌کننده
        ->not->toContain('loading=')
        ->not->toContain('fetchpriority');
});

test('every form of a local address is understood', function () {
    cisImage('cis/forms.jpg');

    foreach (['cis/forms.jpg', '/storage/cis/forms.jpg', asset('storage/cis/forms.jpg')] as $form) {
        expect(pbImageSizeAttrs($form))->toContain('width="1670"');
    }
});

test('a custom sizes value is used instead of the card default', function () {
    cisImage('cis/sizes.jpg');

    expect(pbImageSizeAttrs('cis/sizes.jpg', '100vw'))
        ->toContain('sizes="100vw"')
        ->not->toContain(\App\Support\ResponsiveImage::SIZES_CARD);
});

test('an external address, an empty value and a data URI give nothing at all', function () {
    expect(pbImageSizeAttrs('https://example.com/a.jpg'))->toBe('');
    expect(pbImageSizeAttrs(''))->toBe('');
    expect(pbImageSizeAttrs(null))->toBe('');
    expect(pbImageSizeAttrs('data:image/gif;base64,R0lGOD'))->toBe('');
});

test('an image smaller than the smallest target width gets dimensions but no srcset', function () {
    // ۴۸۰ کوچک‌ترین عرض هدف است؛ بزرگ‌نمایی = حجم بیشتر با کیفیت کمتر
    cisImage('cis/tiny.jpg', 200, 120);

    $out = pbImageSizeAttrs('cis/tiny.jpg');

    expect($out)->toContain('width="200"')->toContain('height="120"')
        ->not->toContain('srcset=');
});
