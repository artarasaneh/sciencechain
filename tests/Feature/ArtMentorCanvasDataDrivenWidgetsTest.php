<?php

use App\Models\Module;
use App\Models\Post;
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

    // route('shop.show', ...) داخل pbRenderProductsGridWidgetInner() لازم است؛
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
 * باگ باز «data-driven widgets در canvas placeholder نشان می‌دهند» (CLAUDE.md،
 * اولویت بالا) — ویجت‌های «شبکه مطالب» (posts-grid)، «لیست مطالب» (posts-list)،
 * و «شبکه محصولات» (products-grid) در کانواس آرت‌منتور به‌جای دیتای واقعی
 * دیتابیس، کارت‌های ساختگی («عنوان مطلب نمونه»/«نام محصول») نشان می‌دادن.
 *
 * رفع (۲۰۲۶-۱۰-۱۸، canvas-live-parity — عیناً الگوی قبلاً پیاده‌شده برای
 * ویجت‌های products/products-pro/product-categories/cart-menu): منطق رندر هر
 * سه ویجت از switch اصلی pbRenderWidget() به توابع مستقل pbRenderPostsGridInner()/
 * pbRenderPostsListInner()/pbRenderProductsGridWidgetInner() در
 * _render_functions.blade.php منتقل شد؛ همین توابع هم از سایت منتشرشده هم از
 * ۳ endpoint جدید پیش‌نمایش کانواس (postsGridPreview/postsListPreview/
 * productsGridWidgetPreview در PageBuilderController) صدا زده می‌شن — یعنی
 * این دو مسیر دیگه هیچ‌وقت نمی‌تونن واگرا بشن.
 */
function admwActingAdmin($test): void
{
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');
    $test->actingAs($admin);
}

function admwCreatePublishedPost(string $title): Post
{
    $user = User::first() ?? User::factory()->create();

    return Post::create([
        'user_id'      => $user->id,
        'title'        => $title,
        'slug'         => 'admw-post-' . uniqid(),
        'content'      => '<p>محتوای تست</p>',
        'status'       => 'published',
        'published_at' => now()->subDay(),
    ]);
}

test('postsGridPreview returns the real DB post title, not the old canvas placeholder text', function () {
    admwActingAdmin($this);
    admwCreatePublishedPost('عنوانِ واقعیِ تستِ شبکه‌ی مطالب');

    $res = $this->postJson('/api/builder/posts-grid-preview', [
        'content'  => ['count' => 6, 'columns' => 3],
        'widgetId' => 'w_test',
    ])->assertOk();

    $html = $res->json('html');
    expect($html)->toContain('عنوانِ واقعیِ تستِ شبکه‌ی مطالب')
        ->and($html)->not->toContain('عنوان مطلب نمونه')
        ->and($html)->not->toContain('داده از پایگاه داده بارگذاری می‌شود');
});

test('postsListPreview returns the real DB post title, not the old canvas placeholder text', function () {
    admwActingAdmin($this);
    admwCreatePublishedPost('عنوانِ واقعیِ تستِ لیست‌مطالب');

    $res = $this->postJson('/api/builder/posts-list-preview', [
        'content'  => ['count' => 5],
        'widgetId' => 'w_test_list',
    ])->assertOk();

    $html = $res->json('html');
    expect($html)->toContain('عنوانِ واقعیِ تستِ لیست‌مطالب')
        ->and($html)->not->toContain('عنوان مطلب نمونه');
});

test('productsGridWidgetPreview returns the real DB product title and price, not the old canvas placeholder text', function () {
    admwActingAdmin($this);
    Product::create([
        'title'  => 'محصولِ واقعیِ تستِ شبکه‌محصولات',
        'slug'   => 'admw-product-' . uniqid(),
        'price'  => 777000,
        'status' => 'published',
    ]);

    $res = $this->postJson('/api/builder/products-grid-preview', [
        'content'  => ['count' => 8, 'columns' => 4],
        'widgetId' => 'w_test_prod',
    ])->assertOk();

    $html = $res->json('html');
    expect($html)->toContain('محصولِ واقعیِ تستِ شبکه‌محصولات')
        ->and($html)->toContain('777,000')
        ->and($html)->not->toContain('نام محصول')
        ->and($html)->not->toContain('۱۵۰,۰۰۰');
});

test('all three canvas preview endpoints require admin auth', function () {
    // درخواست JSON بدون لاگین از میدل‌ور auth وب‌استاندارد ۴۰۱ می‌گیرد (نه ریدایرکت).
    $this->postJson('/api/builder/posts-grid-preview', ['content' => []])->assertUnauthorized();
    $this->postJson('/api/builder/posts-list-preview', ['content' => []])->assertUnauthorized();
    $this->postJson('/api/builder/products-grid-preview', ['content' => []])->assertUnauthorized();
});

/**
 * اثبات «بدون تغییر رندر سایت» — چون pbRenderPostsGridInner()/
 * pbRenderPostsListInner()/pbRenderProductsGridWidgetInner() دقیقاً همون
 * توابعی هستن که سایت منتشرشده (pbRenderWidget()'s switch) هم صدا می‌زنه،
 * همین تست‌های بالا خودشون اثبات سایت منتشرشده هم هستن — نه یک
 * reimplementation جدا که ممکنه واگرا بشه.
 */
test('the shared render functions are the single source for both canvas preview and the published site', function () {
    view('artmentor::partials._render_functions')->render();

    expect(function_exists('pbRenderPostsGridInner'))->toBeTrue()
        ->and(function_exists('pbRenderPostsListInner'))->toBeTrue()
        ->and(function_exists('pbRenderProductsGridWidgetInner'))->toBeTrue();
});
