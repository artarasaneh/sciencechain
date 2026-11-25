<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * تایپوگرافی واقعی سایت داخل ویرایشگر معمولی نوشته/برگه (Jodit) — ۲۰۲۶-۱۱-۲۵.
 *
 * قبلاً فقط بوم آرت‌منتور این CSS را داشت و فرم معمولی همه‌چیز را یک‌دست (preflight تیلویند) نشان می‌داد.
 * `App\Support\EditorContentCss` از ماژول به هسته منتقل شد تا بدون نصب آرت‌منتور هم کار کند.
 */
function aetAdmin(): User
{
    $u = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $u->assignRole('admin');

    return $u;
}

test('the normal post/page editor gets the real heading sizes instead of a flat look', function () {
    $admin = aetAdmin();
    $post = Post::create(['user_id' => $admin->id, 'title' => 'نوشته‌ی تایپوگرافی', 'slug' => 'aet-' . uniqid(),
        'content' => '<h2>تیتر</h2>', 'status' => 'published', 'published_at' => now()->subDay()]);

    foreach ([route('admin.posts.edit', $post), route('admin.posts.create'),
        route('admin.pages.create')] as $url) {
        $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();

        expect($html)->toContain('.jodit-wysiwyg h2{font-size:2rem}')
            ->toContain('.jodit-wysiwyg a{color:#0d6efd;text-decoration:underline}')
            // اندازه‌ی inline حذف شد وگرنه قواعد قالب را بازنویسی می‌کرد
            ->not->toContain("fontSize: '14px'");
    }
});

test('editing a post also applies the single-post template body CSS; a page does not', function () {
    $admin = aetAdmin();
    $post = Post::create(['user_id' => $admin->id, 'title' => 'نوشته‌ی قالب', 'slug' => 'aet-tpl-' . uniqid(),
        'content' => '<h2>تیتر</h2>', 'status' => 'published', 'published_at' => now()->subDay()]);
    // ستون `config` برگه‌ها از migrationهای آرت‌منتور می‌آید (قالب تک‌نوشته آن‌جا ساخته می‌شود)
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    $page = Page::create(['title' => 'برگه‌ی ساده', 'slug' => 'aet-page-' . uniqid(), 'content' => '<p>متن</p>', 'status' => 'published']);

    $tpl = Page::create(['title' => 'قالب تک‌نوشته', 'slug' => 'aet-single-' . uniqid(), 'content' => '', 'status' => 'draft', 'config' => ['containers' => [
        ['id' => 'c_aet', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [],
            'advanced' => ['customCss' => 'selector .ar-post-body h2{color:#14176C}'],
            'children' => [
                ['id' => 'w_aet', 'type' => 'widget', 'widget' => 'post-content', 'content' => [], 'style' => [],
                    'advanced' => ['cssClass' => 'ar-post-body']],
            ]],
    ]]]);
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . $tpl->id);

    expect($this->actingAs($admin)->get(route('admin.posts.edit', $post))->getContent())
        ->toContain('.jodit-wysiwyg h2{color:#14176C}');

    expect($this->actingAs($admin)->get(route('admin.pages.edit', $page))->getContent())
        ->not->toContain('#14176C');
});

test('the shop product editor gets the same real typography', function () {
    $admin = aetAdmin();
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'فروشگاه‌ساز', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }

    $product = \Modules\Shop\Models\Product::create(['title' => 'محصول تایپوگرافی', 'slug' => 'aet-prod-' . uniqid(),
        'description' => '<h2>تیتر</h2>', 'price' => 1000, 'status' => 'published']);

    foreach ([route('admin.shop.products.create'), route('admin.shop.products.edit', $product)] as $url) {
        expect($this->actingAs($admin)->get($url)->assertOk()->getContent())
            ->toContain('.jodit-wysiwyg h2{font-size:2rem}')
            ->toContain('.jodit-wysiwyg a{color:#0d6efd;text-decoration:underline}')
            ->not->toContain("fontSize: '14px'");
    }
});
