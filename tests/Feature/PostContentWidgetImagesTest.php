<?php

use App\Models\Category;
use App\Models\Post;
use Illuminate\Support\Facades\Storage;

/**
 * 🐛 ۲۰۲۶-۱۱-۱۶ — ویجت «محتوای نوشته» آرت‌منتور تصاویر داخل متن را بهینه نمی‌کرد.
 *
 * دور بهینه‌سازی ۲۰۲۶-۱۱-۱۵ `ContentImages::optimize()` را به ویجت‌های `html`/`richtext`
 * و به blade قالب (`frontend/posts/show.blade.php` خط ۵۲) وصل کرد — ولی هر نوشته‌ای که با
 * آرت‌منتور ساخته شده بدنه‌اش از ویجت `post-content` می‌آید، نه از آن blade. نتیجه: در آن
 * مقاله‌ها هیچ تصویر داخل متن `width`/`height`/`srcset`/`loading` نمی‌گرفت.
 *
 * ⚠️ درس این باگ: تستِ خودِ `ContentImages` سبز بود و از داخل اپ هم جواب درست می‌داد؛
 * چیزی که کم بود، تستِ **مسیر رندر** بود. پس این تست عمداً خودِ ویو را رندر می‌کند،
 * نه تابع را.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    // ماژول آرت‌منتور در محیط تست ثبت نمی‌شود (الگوی بقیه‌ی تست‌های آرت‌منتور)
    view()->addNamespace('artmentor', base_path('modules/ArtMentor/Resources/views'));
});

/** یک JPEG واقعی روی دیسک public (ابعاد غیرمتعارف، تا با پیش‌فرض‌ها اشتباه نشود). */
function pcwImage(string $rel, int $w = 1014, int $h = 586): string
{
    $gd = imagecreatetruecolor($w, $h);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 20, 110, 200));
    $tmp = tempnam(sys_get_temp_dir(), 'pcw') . '.jpg';
    imagejpeg($gd, $tmp, 90);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, (string) file_get_contents($tmp));
    @unlink($tmp);

    return $rel;
}

/** ویجت را با همان ورودی‌هایی که رندرر PHP می‌دهد رندر می‌کند. */
function pcwRender(?array $loopRecord): string
{
    return view('artmentor::widgets.post-content', [
        'content' => [],
        'widget' => ['widget' => 'post-content', 'id' => 'w1'],
        'loopRecord' => $loopRecord,
    ])->render();
}

test('an image inside a post body rendered by the post-content widget gets dimensions, lazy loading and a WebP srcset', function () {
    pcwImage('pcw/body.jpg');

    $post = new Post(['content' => '<p>متن مقاله</p><img src="/storage/pcw/body.jpg" alt="نوایندکس">']);

    $out = pcwRender(['source' => 'posts', 'model' => $post]);

    expect($out)
        ->toContain('width="1014"')->toContain('height="586"')
        ->toContain('loading="lazy"')->toContain('decoding="async"')
        ->toContain('.webp')->toContain('sizes=')
        // ساختار و متن محتوا دست‌نخورده می‌ماند
        ->toContain('<p>متن مقاله</p>')
        ->toContain('alt="نوایندکس"')
        ->toContain('src="/storage/pcw/body.jpg"');
});

test('the absolute URL form inside a post body works too', function () {
    pcwImage('pcw/abs.jpg');

    $post = new Post(['content' => '<img src="' . asset('storage/pcw/abs.jpg') . '">']);

    expect(pcwRender(['source' => 'posts', 'model' => $post]))
        ->toContain('width="1014"')->toContain('.webp');
});

test('width and height the admin already wrote are kept, and lazy loading is still added', function () {
    pcwImage('pcw/keep.jpg');

    // همان شکلی که وردپرس ذخیره می‌کرد: ابعاد هست، lazy و srcset نیست
    $post = new Post(['content' => '<img src="/storage/pcw/keep.jpg" alt="x" width="1014" height="586">']);

    $out = pcwRender(['source' => 'posts', 'model' => $post]);

    expect(substr_count($out, 'width='))->toBe(1);
    expect($out)->toContain('loading="lazy"')->toContain('.webp');
});

test('an image in a category description is optimized on page one', function () {
    pcwImage('pcw/cat.jpg');

    $cat = new Category(['description' => '<p>توضیح دسته</p><img src="/storage/pcw/cat.jpg">']);

    expect(pcwRender(['source' => 'post-categories', 'model' => $cat]))
        ->toContain('width="1014"')->toContain('loading="lazy"')
        ->toContain('<p>توضیح دسته</p>');
});

test('an external or unknown image is left exactly as it was', function () {
    $post = new Post(['content' => '<img src="https://example.com/a.jpg" alt="بیرونی">']);

    expect(pcwRender(['source' => 'posts', 'model' => $post]))
        ->toContain('<img src="https://example.com/a.jpg" alt="بیرونی">')
        ->not->toContain('loading=');
});

test('with no current post the canvas sample text still renders', function () {
    expect(pcwRender(null))->toContain('این متن نمونه است');
});
