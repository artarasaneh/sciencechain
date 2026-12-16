<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;

/**
 * 🐛 رفع — کاروسل «محصولات حرفه‌ای» (از ۲۰۲۶-۱۲-۰۸ «چرخ و فلک» ویجت «محصولات»)، `$shadowBleedBuffer` همیشه و بدون شرط
 * ۱۲۰px بود (حتی وقتی کارت‌ها اصلاً سایه‌ای نداشتن) — چون والدِ ویوپورت
 * `overflow:visible` است (عمداً، برای BFC تمیز کردن ارتفاع)، این بافر تا
 * جایی که فضا اجازه بده از کانتینر/صفحه بیرون می‌زد (باگ باز قدیمی
 * CLAUDE.md؛ بازتولید واقعی: اندازه‌گیری هندسه‌ی DOM نشون داد scrollWidth
 * صفحه واقعاً از clientWidth بیشتر می‌شد، ویوپورت از لبه‌ی صفحه بیرون
 * می‌زد).
 *
 * رفع (تصمیم کاربر، ۲۰۲۶-۱۰-۱۸): بافر از سایه‌ی واقعاً تنظیم‌شده‌ی بخش
 * «کانتینر» (پارت‌استایل، spread+blur+max(|x|,|y|)) محاسبه می‌شه —
 * pbShadowMaxExtent() در _render_functions.blade.php. بدون سایه ⇒ صفر.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    // pbRenderProductCard() از route('shop.show', ...) برای لینک کارت
    // استفاده می‌کند؛ در محیط تست SQLite/RefreshDatabase این مسیر قابل‌اعتماد
    // رجیستر نمی‌شود (مال خودِ زیرساخت تست است، نه این باگ‌فیکس) — همون
    // الگوی ArtMentorCanvasDataDrivenWidgetsTest.php.
    $router = app('router');
    if (! $router->has('shop.show')) {
        $router->get('/__test-shop-show/{slug}', fn (string $slug) => '')->name('shop.show');
        $router->getRoutes()->refreshNameLookups();
    }
    view('artmentor::partials._render_functions')->render();
});

test('pbShadowMaxExtent returns 0 when no shadow is configured', function () {
    expect(pbShadowMaxExtent([]))->toBe(0.0)
        ->and(pbShadowMaxExtent(['shadow' => ['normal' => []]]))->toBe(0.0);
});

test('pbShadowMaxExtent computes spread + blur + max(|x|,|y|) from the normal state', function () {
    $part = ['shadow' => ['normal' => ['x' => 0, 'y' => 10, 'blur' => 20, 'spread' => 5]]];

    expect(pbShadowMaxExtent($part))->toBe(35.0);
});

test('pbShadowMaxExtent takes the larger of normal/hover and desktop/tablet/mobile', function () {
    $part = [
        'shadow' => [
            'normal' => ['x' => 0, 'y' => 2, 'blur' => 4, 'spread' => 0],
            'hover'  => ['x' => 0, 'y' => 2, 'blur' => 4, 'spread' => 0, 'blur_mobile' => 60],
        ],
    ];

    // دسکتاپ/تبلت normal+hover فقط ۶ (۰+۴+۲)، ولی hover روی موبایل: spread(0)+blur(60)+|y|(2)=۶۲.
    expect(pbShadowMaxExtent($part))->toBe(62.0);
});

test('a products carousel with no shadow on the container part gets zero bleed buffer, not a flat 120px', function () {
    Product::create(['title' => 'محصول تست بافر سایه', 'slug' => 'test-shadow-buffer-' . uniqid(), 'price' => 10000, 'status' => 'published']);

    $html = pbRenderProductsGridInner([
        'querySource' => 'latest',
        'carouselEnabled' => true,
        'carousel' => ['slidesPerView' => 4, 'infiniteLoop' => false],
    ], 'w_test_no_shadow');

    expect($html)->toContain('padding-top:0px')
        ->and($html)->toContain('margin-top:-0px')
        ->and($html)->not->toContain('padding-top:120px');
});

test('a products carousel with a configured container shadow gets a buffer matching that shadow exactly', function () {
    Product::create(['title' => 'محصول تست بافر سایه ۲', 'slug' => 'test-shadow-buffer-2-' . uniqid(), 'price' => 10000, 'status' => 'published']);

    $html = pbRenderProductsGridInner([
        'querySource' => 'latest',
        'carouselEnabled' => true,
        'carousel' => ['slidesPerView' => 4, 'infiniteLoop' => false],
        'partStyles' => [
            'container' => [
                'shadow' => ['normal' => ['x' => 0, 'y' => 10, 'blur' => 20, 'spread' => 5]],
            ],
        ],
    ], 'w_test_with_shadow');

    // spread(5) + blur(20) + max(|0|,|10|) = 35 — نه ۱۲۰ ثابت، نه صفر.
    expect($html)->toContain('padding-top:35px')
        ->and($html)->toContain('margin-top:-35px');
});
