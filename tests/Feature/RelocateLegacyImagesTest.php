<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * انتقال آدرس تصاویر بازمانده‌ی وردپرس به دیسک storage (۲۰۲۶-۱۱-۱۵).
 *
 * خزش کامل ۱۰۰۶ آدرس سایت زنده ۵۰ تصویر بیرون از دیسک storage پیدا کرد (۴۶ تا زیر
 * `public/wp-content/uploads/`). این‌ها نه ابعاد می‌گیرند نه WebP.
 *
 * قاعده‌ی ایمنی که این تست‌ها تثبیت می‌کنند: یک آدرس **فقط وقتی** بازنویسی می‌شود که
 * فایل مقصدش روی دیسک باشد — پس کپی‌نکردن فایل‌ها هیچ‌وقت سایت را نمی‌شکند.
 */
function rliImage(string $rel): void
{
    $gd = imagecreatetruecolor(600, 400);
    imagefill($gd, 0, 0, imagecolorallocate($gd, 10, 20, 30));
    $tmp = tempnam(sys_get_temp_dir(), 'rli') . '.jpg';
    imagejpeg($gd, $tmp, 85);
    imagedestroy($gd);
    Storage::disk('public')->put($rel, file_get_contents($tmp));
    @unlink($tmp);
}

function rliPost(string $content): Post
{
    return Post::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'تست', 'slug' => 'rli-' . bin2hex(random_bytes(3)),
        'content' => $content, 'status' => 'published', 'published_at' => now()->subDay(),
    ]);
}

test('dry-run reports but never touches the database', function () {
    rliImage('wp-legacy/2024/05/tbt-01.jpg');
    $p = rliPost('<p>متن</p><img src="/wp-content/uploads/2024/05/tbt-01.jpg">');

    $this->artisan('artacms:relocate-legacy-images')->assertSuccessful();

    expect($p->fresh()->content)->toContain('/wp-content/uploads/2024/05/tbt-01.jpg')
        ->not->toContain('/storage/wp-legacy/');
});

test('--write rewrites only when the destination file exists', function () {
    rliImage('wp-legacy/2024/05/tbt-01.jpg'); // این یکی کپی شده
    // tbt-02 عمداً کپی نشده
    $p = rliPost('<img src="/wp-content/uploads/2024/05/tbt-01.jpg"><img src="/wp-content/uploads/2024/05/tbt-02.jpg">');

    $this->artisan('artacms:relocate-legacy-images --write')->assertSuccessful();

    $c = $p->fresh()->content;
    expect($c)->toContain('/storage/wp-legacy/2024/05/tbt-01.jpg')
        // آدرس بدون فایل مقصد دست‌نخورده می‌ماند تا سایت نشکند
        ->toContain('/wp-content/uploads/2024/05/tbt-02.jpg')
        ->not->toContain('/storage/wp-legacy/2024/05/tbt-02.jpg');
});

test('absolute URLs with either protocol are rewritten to one relative path', function () {
    rliImage('wp-legacy/2023/07/ico.jpg');
    $p = rliPost(
        '<img src="https://artarasaneh.com/wp-content/uploads/2023/07/ico.jpg">' .
        '<img src="http://artarasaneh.com/wp-content/uploads/2023/07/ico.jpg">'
    );

    $this->artisan('artacms:relocate-legacy-images --write')->assertSuccessful();

    $c = $p->fresh()->content;
    expect(substr_count($c, '/storage/wp-legacy/2023/07/ico.jpg'))->toBe(2);
    expect($c)->not->toContain('wp-content')->not->toContain('http://artarasaneh.com/wp-content');
});

test('a JSON column with escaped slashes is handled', function () {
    rliImage('wp-legacy/2024/06/Capture.jpg');

    // `settings.value` یک ستون JSON واقعی بدون کلید خارجی است و در هر دو اسکیما هست.
    // ⚠️ pages.config عمداً انتخاب نشد: آن ستون در هیچ migration‌ای نیست و فقط روی
    // دیتابیس توسعه/سایت وجود دارد — خودِ دستور با Schema::hasColumn ردش می‌کند.
    \App\Models\Setting::set('rli_test_json', ['src' => 'https://artarasaneh.com/wp-content/uploads/2024/06/Capture.jpg']);

    // شکل ذخیره‌شده واقعاً اسلشِ فرار‌داده دارد
    $before = (string) DB::table('settings')->where('key', 'rli_test_json')->value('value');
    expect($before)->toContain('\\/');

    $this->artisan('artacms:relocate-legacy-images --write')->assertSuccessful();

    $raw = (string) DB::table('settings')->where('key', 'rli_test_json')->value('value');
    expect($raw)->toContain('wp-legacy')->not->toContain('wp-content');
    expect(json_decode($raw, true))->toBeArray()
        ->and(json_decode($raw, true)['src'])->toBe('/storage/wp-legacy/2024/06/Capture.jpg');
});

test('content with no legacy images is left byte-identical', function () {
    $html = '<p>بدون تصویر</p><img src="/storage/normal.jpg">';
    $p = rliPost($html);

    $this->artisan('artacms:relocate-legacy-images --write')->assertSuccessful();

    expect($p->fresh()->content)->toBe($html);
});

test('a traversal attempt in the stored path is ignored', function () {
    $html = '<img src="/wp-content/uploads/../../../etc/passwd.jpg">';
    $p = rliPost($html);

    $this->artisan('artacms:relocate-legacy-images --write')->assertSuccessful();

    expect($p->fresh()->content)->toBe($html);
});
