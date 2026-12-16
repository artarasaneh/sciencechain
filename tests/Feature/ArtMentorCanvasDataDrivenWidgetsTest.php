<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\Shop\Models\Product;

/**
 * محیط تست (SQLite، RefreshDatabase) هیچ ماژولی را از قبل «فعال» نمی‌داند —
 * ArtMentorServiceProvider (و route/view namespace‌هایش) فقط وقتی
 * ModuleServiceProvider::boot() ردیف فعال در جدول modules پیدا کند رجیستر
 * می‌شود (app/Modules/ModuleManager::loadActive()، با کش ۱ ساعته). بدون این،
 * هر درخواست به /api/builder/* روتی برای match نمی‌پیدا و 405/404 می‌گیرد.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();

    // جدول products لازم است چون Permalinks (یکتاییِ سراسریِ نامک) موقع ساخت
    // هر Post هم همین جدول را چک می‌کند، نه فقط تست محصولات.
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }

    // route('shop.show', ...) داخل pbRenderProductCard() لازم است؛
    // مسیر واقعی ماژول Shop (آخرین fallback با پیشوند قابل‌تنظیم از تنظیمات
    // «پیوندهای یکتا») در محیط تست SQLite/RefreshDatabase قابل‌اعتماد رجیستر
    // نمی‌شود (مال خودِ زیرساخت تست است، نه این باگ‌فیکس) — یک مسیر هم‌نام
    // حداقلی جایگزین کافی‌ست، چون فقط ساخت URL لازم است نه رفتار واقعی مسیر.
    // ۲۰۲۶-۱۰-۱۸ — نام‌های fluent («->name()» بعد از خودِ ::get()») فقط توی
    // nameList ثبت می‌شن اگه بعدش refreshNameLookups() صدا زده بشه (طبق کامنت
    // خودِ RouteCollection::refreshNameLookups؛ در اجرای عادی این‌کار موقع
    // بوت نرمال اپ یک‌بار اتفاق می‌افته، ولی فعال‌سازی ماژول/ثبت route اینجا
    // بعد از boot عادی تست انجام می‌شه، پس باید دستی صداش بزنیم).
    $router = app('router');
    if (! $router->has('shop.show')) {
        $router->get('/__test-shop-show/{slug}', fn (string $slug) => '')->name('shop.show');
        $router->getRoutes()->refreshNameLookups();
    }
});

/**
 * باگ باز «data-driven widgets در canvas placeholder نشان می‌دهند» (CLAUDE.md، اولویت بالا) — ویجت‌های
 * داده‌محور در کانواس به‌جای دیتای واقعی، کارت ساختگی («نام محصول») نشان می‌دادند.
 *
 * رفع (۲۰۲۶-۱۰-۱۸، canvas-live-parity): رندر هر ویجت در یک تابع مستقل در _render_functions.blade.php است
 * که هم سایت منتشرشده هم endpoint پیش‌نمایش کانواس صدا می‌زنند. از ۲۰۲۶-۱۲-۰۸ «شبکه محصولات» و «محصولات
 * حرفه‌ای» در «محصولات» ادغام شدند (ArtMentorWidgetMergeTest) ⇒ این تست‌ها روی همان endpoint «محصولات» است.
 */
function admwActingAdmin($test): void
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

test('productsPreview returns the real DB product title and price, not a canvas placeholder', function () {
    admwActingAdmin($this);
    Product::create([
        'title'  => 'محصولِ واقعیِ تستِ شبکه‌محصولات',
        'slug'   => 'admw-product-' . uniqid(),
        'price'  => 777000,
        'status' => 'published',
    ]);

    $res = $this->postJson('/api/builder/products-preview', [
        'content'  => ['columns' => 4, 'rows' => 2, 'querySource' => 'latest'],
        'widgetId' => 'w_test_prod',
    ])->assertOk();

    $html = $res->json('html');
    expect($html)->toContain('محصولِ واقعیِ تستِ شبکه‌محصولات')
        // قیمت با ارقام فارسی (App\Support\Price، ۲۰۲۶-۱۲-۰۸)
        ->and($html)->toContain('۷۷۷٬۰۰۰')
        ->and($html)->not->toContain('نام محصول')
        ->and($html)->not->toContain('۱۵۰,۰۰۰');
});

test('the canvas preview endpoint requires admin auth', function () {
    // درخواست JSON بدون لاگین از میدل‌ور auth وب‌استاندارد ۴۰۱ می‌گیرد (نه ریدایرکت).
    $this->postJson('/api/builder/products-preview', ['content' => []])->assertUnauthorized();
});

test('the merged products widgets no longer have their own preview endpoints', function () {
    expect(\Illuminate\Support\Facades\Route::has('builder.products-grid.preview'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('builder.products-pro.preview'))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Route::has('builder.products.preview'))->toBeTrue();
});

/**
 * اثبات «بدون تغییر رندر سایت» — pbRenderProductsGridInner() همان تابعی است که سایت منتشرشده
 * (pbRenderWidget()'s switch) هم صدا می‌زند، پس تست‌های بالا خودشان اثبات سایت منتشرشده هم هستند.
 */
test('the shared render functions are the single source for both canvas preview and the published site', function () {
    view('artmentor::partials._render_functions')->render();

    expect(function_exists('pbRenderProductsGridInner'))->toBeTrue()
        ->and(function_exists('pbRenderProductsGridWidgetInner'))->toBeFalse();
});
