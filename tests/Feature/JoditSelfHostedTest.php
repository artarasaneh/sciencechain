<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * ویرایشگر Jodit باید self-hosted باشد — ۲۰۲۶-۱۱-۲۶.
 *
 * باگ باز از ۲۰۲۶-۱۰-۱۳ («Jodit is not defined» در صفحه‌ی ویرایش محصول): هر شش فرم
 * نوشته/برگه/محصول فایل‌های Jodit را از `cdn.jsdelivr.net` می‌گرفتند — هم نقض «ممنوعات مطلق:
 * CDN» در CLAUDE.md، هم دلیل خطا وقتی CDN در دسترس نیست (از ایران اغلب نیست).
 */

function joditAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

test('the Jodit files ship with the project and are listed in package.json', function () {
    expect(is_file(public_path('vendor/jodit/jodit.min.js')))->toBeTrue();
    expect(is_file(public_path('vendor/jodit/jodit.min.css')))->toBeTrue();

    $package = json_decode((string) file_get_contents(base_path('package.json')), true);

    expect($package['dependencies']['jodit'] ?? $package['devDependencies']['jodit'] ?? null)->not->toBeNull();
    expect($package['scripts']['jodit:sync'] ?? null)->not->toBeNull();
});

test('no admin view loads Jodit from a CDN any more', function () {
    $roots = [resource_path('views'), base_path('modules')];
    $hits = [];

    foreach ($roots as $root) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($it as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')
                && str_contains((string) file_get_contents($file->getPathname()), 'cdn.jsdelivr.net/npm/jodit')) {
                $hits[] = $file->getPathname();
            }
        }
    }

    expect($hits)->toBe([]);
});

test('the post and page forms serve Jodit from the local path with a cache-busting stamp', function () {
    $admin = joditAdmin();
    $post = Post::create(['user_id' => $admin->id, 'title' => 'نوشته', 'slug' => 'jodit-post',
        'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()]);
    $page = Page::create(['title' => 'برگه', 'slug' => 'jodit-page', 'content' => '<p>متن</p>',
        'status' => 'published', 'template' => 'default']);

    foreach ([route('admin.posts.edit', $post), route('admin.posts.create'),
        route('admin.pages.edit', $page), route('admin.pages.create')] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        expect($html)->toContain('/vendor/jodit/jodit.min.js?v=')
            ->toContain('/vendor/jodit/jodit.min.css?v=')
            ->not->toContain('cdn.jsdelivr.net');
    }
});

test('the shop product form serves Jodit locally too (the page the open bug was reported on)', function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'shop'],
        ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    app('router')->getRoutes()->refreshNameLookups();

    $admin = joditAdmin();
    $product = \Modules\Shop\Models\Product::create(['title' => 'محصول', 'slug' => 'jodit-product',
        'price' => 1000, 'status' => 'published']);

    foreach ([route('admin.shop.products.edit', $product), route('admin.shop.products.create')] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        expect($html)->toContain('/vendor/jodit/jodit.min.js?v=')
            ->not->toContain('cdn.jsdelivr.net');
    }
});

test('the Jodit script tag stays a classic script, so the inline Jodit.make() still finds it', function () {
    $admin = joditAdmin();
    $page = Page::create(['title' => 'برگه', 'slug' => 'jodit-classic', 'content' => '<p>م</p>',
        'status' => 'published', 'template' => 'default']);

    $html = $this->actingAs($admin)->get(route('admin.pages.edit', $page))->assertOk()->getContent();

    // تگ Jodit نباید type="module" بگیرد: ماژول با defer بعد از اسکریپت درون‌خطی اجرا می‌شود
    expect($html)->toMatch('/<script src="[^"]*vendor\/jodit\/jodit\.min\.js\?v=\d+"><\/script>/');
    expect($html)->toContain('Jodit.make(');
});
