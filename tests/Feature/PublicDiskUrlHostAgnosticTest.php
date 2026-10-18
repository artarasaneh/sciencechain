<?php

use Illuminate\Support\Facades\Storage;

/**
 * 🐛 رفع باگ باز اولویت‌بالای CLAUDE.md «آپلود تصویر: CORS بین localhost:8000
 * و 127.0.0.1:8000» — بازتولید واقعی (Playwright روی سرور واقعی): آپلود مدیا
 * از `/api/builder/media-upload` وقتی صفحه از `http://localhost:8000` باز شده
 * بود، URL برگشتی همیشه `http://127.0.0.1:8000/storage/...` بود (APP_URL
 * ثابت، مستقل از host واقعی درخواست) — یک origin واقعاً متفاوت از صفحه.
 * ریشه: `config/filesystems.php` دیسک public قبلاً `'url' => env('APP_URL').'/storage'`
 * داشت. رفع: حذف کلید `url` ⇒ Laravel خودش مسیر نسبی `/storage/...` برمی‌گرداند
 * (بدون scheme/host) که روی هر host ای صفحه باز شده باشد درست کار می‌کند.
 */
test('the public disk does not hardcode APP_URL as an absolute host for its url()', function () {
    expect(config('filesystems.disks.public.url'))->toBeNull();
});

test('Storage::disk(public)->url() returns a host-agnostic relative path, not an absolute APP_URL-based URL', function () {
    $url = Storage::disk('public')->url('uploads/builder/example.png');

    expect($url)->toBe('/storage/uploads/builder/example.png')
        ->and($url)->not->toContain(config('app.url'))
        ->and($url)->not->toContain('127.0.0.1')
        ->and($url)->not->toContain('http://')
        ->and($url)->not->toContain('https://');
});
