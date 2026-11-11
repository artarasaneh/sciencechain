<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * 🐛 ویجت «ویدیو» آرت‌منتور روی سایت منتشرشده: pbMediaStreamUrl() آدرس هر ویدیوی کتابخانه‌ی رسانه (/storage/...)
 * را به /api/builder/media-stream/... می‌برد، ولی آن مسیر پشت ['auth','admin'] بود ⇒ بازدیدکننده‌ی مهمان 401
 * می‌گرفت و ویدیو پخش نمی‌شد. حالا مسیر عمومی است و همچنان فقط فایل‌های storage/app/public را سرو می‌کند.
 */

beforeEach(function () {
    // محیط تست هیچ ماژولی را فعال نمی‌داند ⇒ همان الگوی PageBuilderNormalizeWidthsAutoWidthTest.php
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();

    $this->streamFile = 'pest-media-stream-' . uniqid() . '.mp4';
    file_put_contents(storage_path('app/public/' . $this->streamFile), str_repeat('0123456789', 100));
});

afterEach(function () {
    @unlink(storage_path('app/public/' . $this->streamFile));
});

test('a guest can stream a public media file (video widget on the live site)', function () {
    $this->get('/api/builder/media-stream/' . $this->streamFile)->assertOk();
});

test('the stream honours HTTP Range requests with 206 Partial Content', function () {
    $this->get('/api/builder/media-stream/' . $this->streamFile, ['Range' => 'bytes=0-9'])
        ->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 0-9/1000');
});

test('paths outside storage/app/public are still refused', function () {
    $this->get('/api/builder/media-stream/../../../.env')->assertNotFound();
    $this->get('/api/builder/media-stream/does-not-exist.mp4')->assertNotFound();
});
