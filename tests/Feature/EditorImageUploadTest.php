<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * تصویر داخل متن = فایل واقعی + `<img src>`، نه base64 — ۲۰۲۶-۱۲-۰۳.
 *
 * تا پیش از این هر شش فرم Jodit با `insertImageAsBase64URI: true` ساخته می‌شدند و
 * تصویر داخل ستون `content` به‌شکل `data:image/...;base64,...` می‌نشست: بدون آدرس
 * قابل‌ایندکس، بدون کش مرورگر و بدون `width/height/srcset` (چون `ContentImages`
 * عمداً به `data:` دست نمی‌زند).
 */
function eiuAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('no Jodit form inserts images as base64 any more', function () {
    $admin = eiuAdmin();
    $post = Post::create(['user_id' => $admin->id, 'title' => 'نوشته', 'slug' => 'eiu-' . uniqid(),
        'content' => '<p>م</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

    $urls = [
        route('admin.posts.create'),
        route('admin.posts.edit', $post),
        route('admin.pages.create'),
    ];

    foreach ($urls as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        expect($html)
            ->not->toContain('insertImageAsBase64URI: true')
            ->toContain('uploader: window.ArtaJodit.uploader')
            // دکمه‌ی تصویر ⇒ پیکر مشترک رسانه، نه پاپ‌آپ «Drop image or click» خود Jodit
            ->toContain("'artaImage','link'")
            ->toContain('Jodit.defaultOptions.controls.artaImage')
            ->toContain(route('admin.media.store'));
    }
});

test('the uploader inserts a plain root-relative <img>, with no inline width', function () {
    $admin = eiuAdmin();
    $html = $this->actingAs($admin)->get(route('admin.pages.create'))->assertOk()->getContent();

    // تگ درج‌شده مینیمال است: width/height/srcset/lazy را ContentImages لحظه‌ی رندر می‌گذارد
    expect($html)->toContain("'<img src=\"' + relativeUrl(url).replace(/\"/g, '&quot;') + '\" alt=\"\">'")
        ->toContain('insertImageAsBase64URI: false');
});

test('a single image upload returns a real file url', function () {
    Storage::fake('public');
    $admin = eiuAdmin();

    $res = $this->actingAs($admin)->postJson(route('admin.media.store'), [
        'file'   => UploadedFile::fake()->image('shot.jpg', 800, 600),
        'folder' => 'content',
    ])->assertOk();

    expect($res->json('success'))->toBeTrue()
        ->and($res->json('path'))->toStartWith('uploads/content/')
        ->and($res->json('url'))->not->toContain('base64');
});

test('several images dropped at once upload in one request and all come back', function () {
    Storage::fake('public');
    $admin = eiuAdmin();

    $res = $this->actingAs($admin)->postJson(route('admin.media.store'), [
        'files' => [
            UploadedFile::fake()->image('a.jpg', 400, 300),
            UploadedFile::fake()->image('b.png', 400, 300),
        ],
        'folder' => 'content',
    ])->assertOk();

    expect($res->json('success'))->toBeTrue()
        ->and($res->json('files'))->toHaveCount(2)
        ->and($res->json('paths.0'))->toStartWith('uploads/content/')
        // سازگاری رو به عقب: کلیدهای تکی هم پر می‌شوند
        ->and($res->json('url'))->toBe($res->json('files.0'));
});

test('a non-image among the dropped files is rejected and nothing is stored', function () {
    Storage::fake('public');
    $admin = eiuAdmin();

    $this->actingAs($admin)->postJson(route('admin.media.store'), [
        'files' => [
            UploadedFile::fake()->image('ok.jpg', 100, 100),
            UploadedFile::fake()->create('virus.exe', 10),
        ],
        'folder' => 'content',
    ])->assertStatus(422);

    expect(Storage::disk('public')->allFiles('uploads'))->toBeEmpty();
});
