<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;

/**
 * 🐛 ویجت «نوشته‌ها» ‹ «رزولوشن تصویر: کامل (اصلی)» تصویر را مثل «متوسط» به ۳۰۰px محدود می‌کرد
 * (`null ?? 300`). حالا «کامل» بدون سقف است و بقیه‌ی گزینه‌ها همان سقف قبلی را دارند.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

test('full image resolution has no width cap while the others keep theirs', function () {
    expect(pbPostsResolutionMaxWidth('full'))->toBeNull()
        ->and(pbPostsResolutionMaxWidth('medium'))->toBe(300)
        ->and(pbPostsResolutionMaxWidth('thumbnail'))->toBe(150)
        ->and(pbPostsResolutionMaxWidth('large'))->toBe(1024)
        ->and(pbPostsResolutionMaxWidth('nonsense'))->toBe(300);
});
