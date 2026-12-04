<?php

use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * `artacms:extract-inline-images` — بیرون کشیدن تصاویر base64 جامانده، ۲۰۲۶-۱۲-۰۳.
 *
 * داده‌ی قدیمیِ قبل از رفع باگ ویرایشگر (`insertImageAsBase64URI`) با آن رفع عوض
 * نمی‌شود؛ این دستور همان را به فایل واقعی تبدیل می‌کند.
 */

/**
 * PNG واقعی با ابعاد دلخواه.
 *
 * `$noisy` پیکسل‌ها را **تصادفی** می‌کند، نه گرادیان: گرادیان ۶۰×۴۰ فقط ۳۵۰ بایت
 * می‌شد (PNG عالی فشرده‌اش می‌کند) و زیر `--min-bytes` می‌افتاد، پس تست‌ها بی‌صدا
 * مسیر «رد شد» را می‌رفتند نه مسیر واقعی.
 */
function eiiPng(int $w, int $h, bool $noisy = false): string
{
    mt_srand($w * 1000 + $h);
    $im = imagecreatetruecolor($w, $h);
    if ($noisy) {
        for ($x = 0; $x < $w; $x++) {
            for ($y = 0; $y < $h; $y++) {
                imagesetpixel($im, $x, $y, imagecolorallocate($im, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
            }
        }
    }
    ob_start();
    imagepng($im, null, 1);
    $bytes = (string) ob_get_clean();
    imagedestroy($im);

    return $bytes;
}

function eiiDataUri(string $bytes): string
{
    return 'data:image/png;base64,' . base64_encode($bytes);
}

function eiiPost(string $content): Post
{
    $u = User::factory()->create();

    return Post::create(['user_id' => $u->id, 'title' => 'ت', 'slug' => 'eii-' . uniqid(),
        'content' => $content, 'status' => 'published', 'published_at' => now()->subDay()]);
}

test('a base64 image in post content becomes a real file and a root-relative src', function () {
    Storage::fake('public');
    $bytes = eiiPng(60, 40, true);
    $post = eiiPost('<p>قبل</p><img src="' . eiiDataUri($bytes) . '" alt=""><p>بعد</p>');

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    $content = (string) Post::find($post->id)->content;
    $expected = 'uploads/content/inline-' . substr(sha1($bytes), 0, 16) . '.png';

    expect($content)->not->toContain('data:image')
        ->toContain('src="/storage/' . $expected . '"')
        // متن اطراف دست‌نخورده
        ->toContain('<p>قبل</p>')->toContain('<p>بعد</p>');
    expect(Storage::disk('public')->exists($expected))->toBeTrue()
        ->and(Storage::disk('public')->get($expected))->toBe($bytes);
});

test('dry-run (the default) writes nothing at all', function () {
    Storage::fake('public');
    $uri = eiiDataUri(eiiPng(60, 40, true));
    $post = eiiPost('<img src="' . $uri . '">');

    $this->artisan('artacms:extract-inline-images')->assertSuccessful();

    expect((string) Post::find($post->id)->content)->toContain('data:image')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('a JSON value keeps its escaping, so the row still decodes', function () {
    Storage::fake('public');
    $bytes = eiiPng(60, 40, true);
    // همان شکلی که کاستومایزر/آرت‌منتور ذخیره می‌کند: اسلش‌ها فرار داده شده.
    // (`pages.config` ستون ماژول آرت‌منتور است و در DB تست نیست، ولی منطق فرار یکی است.)
    $json = json_encode(['content' => ['logoUrl' => eiiDataUri($bytes), 'title' => 'لوگو']]);
    expect($json)->toContain('data:image\\/png');

    DB::table('settings')->insert(['key' => 'eii_json', 'value' => $json, 'created_at' => now(), 'updated_at' => now()]);

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    $after = (string) DB::table('settings')->where('key', 'eii_json')->value('value');
    $decoded = json_decode($after, true);

    expect($decoded)->toBeArray()
        ->and($decoded['content']['logoUrl'])->toStartWith('/storage/uploads/content/inline-')
        ->and($decoded['content']['title'])->toBe('لوگو')
        ->and($after)->toContain('\\/storage\\/uploads');
});

test('a setting holding a base64 logo becomes a url', function () {
    Storage::fake('public');
    Setting::set('bootstrap_theme_header_logo_override', eiiDataUri(eiiPng(80, 40, true)));

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    // دستور مستقیم با DB::table می‌نویسد، پس کش Setting هنوز مقدار قدیمی را دارد
    expect((string) DB::table('settings')->where('key', 'bootstrap_theme_header_logo_override')->value('value'))
        ->toStartWith('/storage/uploads/content/inline-')->toEndWith('.png');
});

test('a very large payload does not break PCRE (the JIT stack regression)', function () {
    Storage::fake('public');
    // ۲۵۹KB ردیف واقعی سایت، الگوی اول را با «JIT stack limit exhausted» می‌انداخت
    // و preg_match_all بی‌صدا false برمی‌گرداند ⇒ دستور «صفر تصویر» گزارش می‌داد.
    $bytes = eiiPng(700, 700, true);
    expect(strlen($bytes))->toBeGreaterThan(200_000);

    $post = eiiPost('<img src="' . eiiDataUri($bytes) . '">');

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    expect((string) Post::find($post->id)->content)->not->toContain('data:image')
        ->and(Storage::disk('public')->exists('uploads/content/inline-' . substr(sha1($bytes), 0, 16) . '.png'))->toBeTrue();
});

test('the same image in two rows makes one file, and a second run is a no-op', function () {
    Storage::fake('public');
    $bytes = eiiPng(60, 40, true);
    $uri = eiiDataUri($bytes);
    $a = eiiPost('<img src="' . $uri . '">');
    $b = eiiPost('<p>x</p><img src="' . $uri . '"><img src="' . $uri . '">');

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    expect(Storage::disk('public')->allFiles('uploads/content'))->toHaveCount(1);

    $afterA = (string) Post::find($a->id)->content;
    $afterB = (string) Post::find($b->id)->content;
    expect(substr_count($afterB, '/storage/uploads/content/inline-'))->toBe(2);

    // اجرای دوباره هیچ‌چیز را عوض نمی‌کند
    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();
    expect((string) Post::find($a->id)->content)->toBe($afterA)
        ->and((string) Post::find($b->id)->content)->toBe($afterB)
        ->and(Storage::disk('public')->allFiles('uploads/content'))->toHaveCount(1);
});

test('a tiny image stays inline — one more HTTP request would cost more than it saves', function () {
    Storage::fake('public');
    $tiny = eiiPng(1, 1);
    expect(strlen($tiny))->toBeLessThan(1024);

    $post = eiiPost('<img src="' . eiiDataUri($tiny) . '">');

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    expect((string) Post::find($post->id)->content)->toContain('data:image')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('an inline SVG and a broken payload are left alone', function () {
    Storage::fake('public');
    $svg = 'data:image/svg+xml;base64,' . base64_encode(str_repeat('<svg xmlns="http://www.w3.org/2000/svg"></svg>', 40));
    $broken = 'data:image/png;base64,' . str_repeat('QUJD', 500);
    $post = eiiPost('<img src="' . $svg . '"><img src="' . $broken . '">');

    $this->artisan('artacms:extract-inline-images', ['--write' => true])->assertSuccessful();

    expect((string) Post::find($post->id)->content)->toBe('<img src="' . $svg . '"><img src="' . $broken . '">')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('a bad folder name is refused before anything is touched', function () {
    Storage::fake('public');
    $post = eiiPost('<img src="' . eiiDataUri(eiiPng(60, 40, true)) . '">');

    $this->artisan('artacms:extract-inline-images', ['--folder' => '../etc', '--write' => true])->assertFailed();

    expect((string) Post::find($post->id)->content)->toContain('data:image');
});
