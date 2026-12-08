<?php

use App\Models\Theme;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/**
 * قالب تجاری RedParts (و دو قالب مشتق‌شده‌اش RedShop/«قالب نمایشی») از هسته حذف شد — ۲۰۲۶-۱۲-۰۸.
 * لایسنس Envato برای یک سایت است و این فایل‌ها نمی‌توانند داخل بسته‌ی فروش ArtaCMS باشند.
 * جای خالی را «قالب پایه» (bootstrap-classic) پر می‌کند: پشتوانه‌ی هر قالب دیگر، و قالب سایت
 * وقتی قالبی فعال نیست یا پوشه‌ی قالب فعال روی دیسک نیست.
 */

/**
 * مسیر واقعی فایلی که لاراول برای یک ویو انتخاب می‌کند.
 */
function rpViewPath(string $name): string
{
    return str_replace('\\', '/', view()->getFinder()->find($name));
}

test('the RedParts template, its two derived themes and the RedShop customizer are gone', function () {
    foreach (['template', 'public/themes/default-shop', 'public/themes/demo-theme', 'resources/themes/default-shop', 'resources/themes/demo-theme'] as $dir) {
        expect(File::isDirectory(base_path($dir)))->toBeFalse("{$dir} must not ship");
    }

    expect(Route::has('admin.themes.customize'))->toBeFalse()
        ->and(File::exists(app_path('Http/Controllers/Admin/ThemeCustomizerController.php')))->toBeFalse()
        ->and(File::exists(resource_path('js/redshop-customizer.js')))->toBeFalse();
});

test('with no active theme the base theme renders the site', function () {
    Theme::query()->update(['is_active' => false]);
    app(ThemeService::class)->clearCache();

    $this->get('/')->assertOk();

    expect(app(ThemeService::class)->active()?->slug)->toBe(ThemeService::BASE_THEME)
        ->and(rpViewPath('layouts.app'))->toContain('themes/bootstrap-classic/views/layouts/app.blade.php');
});

test('an active theme whose folder no longer exists falls back to the base theme', function () {
    Theme::query()->update(['is_active' => false]);
    Theme::create(['name' => 'Gone', 'slug' => 'gone-theme', 'is_active' => true, 'version' => '1.0.0']);
    app(ThemeService::class)->clearCache();

    expect(app(ThemeService::class)->active()?->slug)->toBe(ThemeService::BASE_THEME);
});

test('a child theme overrides only what it ships; views and assets it lacks come from the base theme', function () {
    $slug = 'rp-child-' . uniqid();
    $views = resource_path("themes/{$slug}/views/frontend");
    $assets = public_path("themes/{$slug}/css");
    File::ensureDirectoryExists($views);
    File::ensureDirectoryExists($assets);
    File::put("{$views}/faq.blade.php", 'CHILD-FAQ');
    File::put("{$assets}/child.css", '/* child */');

    try {
        Theme::query()->update(['is_active' => false]);
        Theme::create(['name' => 'Child', 'slug' => $slug, 'is_active' => true, 'version' => '1.0.0']);
        $service = app(ThemeService::class);
        $service->clearCache();
        $service->applyToViewFinder();

        expect(rpViewPath('frontend.faq'))->toContain("themes/{$slug}/views/frontend/faq.blade.php")
            ->and(rpViewPath('layouts.app'))->toContain('themes/bootstrap-classic/views/layouts/app.blade.php')
            ->and(rpViewPath('shop::front.cart.index'))->toContain('themes/bootstrap-classic/views/vendor/shop/front/cart/index.blade.php')
            ->and($service->asset('css/child.css'))->toContain("/themes/{$slug}/css/child.css")
            ->and($service->asset('css/theme.css'))->toContain('/themes/bootstrap-classic/css/theme.css');
    } finally {
        File::deleteDirectory(resource_path("themes/{$slug}"));
        File::deleteDirectory(public_path("themes/{$slug}"));
    }
});

test('the migration moves a site off RedShop to the base theme and drops the removed theme rows', function () {
    Theme::query()->delete();
    Theme::create(['name' => 'Red Shop', 'slug' => 'default-shop', 'is_active' => true, 'version' => '1.0.0']);
    Theme::create(['name' => 'Demo', 'slug' => 'demo-theme', 'is_active' => false, 'version' => '1.0.0']);
    Cache::put('active_theme', 'stale');

    (require database_path('migrations/2026_12_08_000001_remove_redparts_themes.php'))->up();

    expect(Theme::pluck('slug')->all())->toBe([ThemeService::BASE_THEME])
        ->and(Theme::where('slug', ThemeService::BASE_THEME)->value('is_active'))->toBeTrue()
        ->and(Cache::has('active_theme'))->toBeFalse();
});

test('the migration leaves a site that uses its own theme untouched', function () {
    Theme::query()->update(['is_active' => false]);
    Theme::create(['name' => 'Own', 'slug' => 'own-theme', 'is_active' => true, 'version' => '1.0.0']);

    (require database_path('migrations/2026_12_08_000001_remove_redparts_themes.php'))->up();

    expect(Theme::where('is_active', true)->pluck('slug')->all())->toBe(['own-theme']);
});

test('a URL that matches no route renders the base theme 404 page instead of failing', function () {
    $this->get('/no/such/deep/path')
        ->assertNotFound()
        ->assertSee('bootstrap.rtl.min.css', false);
});

test('without the Shop module the legacy /shop route is a clean 404, not a 500', function () {
    $response = app(\App\Http\Controllers\Front\ShopController::class);

    expect(fn () => $response->index())->toThrow(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
});
