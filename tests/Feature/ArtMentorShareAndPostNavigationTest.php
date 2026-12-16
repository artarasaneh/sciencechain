<?php

use App\Models\Category;
use App\Models\Module;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Modules\ArtMentor\Support\ShareButtons;

/**
 * گام ۴ نقشه‌ی راه آرت‌منتور (۲۰۲۶-۱۲-۰۹): «دکمه‌های اشتراک‌گذاری» (share-buttons) و «ناوبری نوشته»
 * (post-navigation) — هم‌ارز رفتار Share Buttons و Post Navigation المنتور پرو، با کد خودمان.
 * رندر سایت و کانواس نسخه‌ی ۲ یک view است؛ برابری بصری در e2e/artmentor-canvas-parity.spec.mjs.
 */
beforeEach(function () {
    app(\App\Services\ThemeService::class)->activate('bootstrap-classic');
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    app('router')->getRoutes()->refreshNameLookups();
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
});

/** سه نوشته با تاریخ انتشار پشت‌سرهم؛ دو تای اول در یک دسته. */
function spnPosts(): array
{
    $user = User::factory()->create();
    $catA = Category::create(['name' => 'دسته‌ی الف', 'slug' => 'spn-a-' . uniqid()]);
    $catB = Category::create(['name' => 'دسته‌ی ب', 'slug' => 'spn-b-' . uniqid()]);
    $mk = fn (string $t, int $days, Category $cat) => Post::create(['user_id' => $user->id, 'category_id' => $cat->id, 'title' => $t,
        'slug' => 'spn-' . uniqid(), 'content' => '<p>متن</p>', 'status' => 'published', 'published_at' => now()->subDays($days)]);

    return [$mk('نوشته‌ی قدیمی', 30, $catA), $mk('نوشته‌ی میانی', 20, $catB), $mk('نوشته‌ی تازه', 10, $catA)];
}

/** قالب تک‌نوشته با دو ویجت. */
function spnTemplate(array $shareContent = [], array $navContent = []): Page
{
    $w = fn (string $id, string $type, array $c) => ['id' => $id, 'type' => 'widget', 'widget' => $type, 'content' => $c, 'style' => [], 'advanced' => []];

    return Page::create(['title' => 'قالب', 'slug' => 'spn-tpl-' . uniqid(), 'content' => '', 'status' => 'draft',
        'config' => ['containers' => [['id' => 'c_spn', 'type' => 'container', 'layout' => ['direction' => 'column'], 'style' => [], 'advanced' => [],
            'children' => [$w('w_sb', 'share-buttons', $shareContent), $w('w_pn', 'post-navigation', $navContent)]]]]]);
}

test('post template: share links point at the current post and navigation links its real neighbours', function () {
    [$old, $mid, $new] = spnPosts();
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . spnTemplate([
        'items' => [['network' => 'telegram'], ['network' => 'whatsapp'], ['network' => 'copy'], ['network' => 'bogus']],
    ])->id);

    $html = $this->get('/' . $mid->slug)->assertOk()->getContent();
    $url = rawurlencode(route('blog.show', $mid->slug));

    expect($html)
        // اشتراک: آدرس و عنوان همین نوشته، با کد درست
        ->toContain('class="pb-share pb-share--skin-gradient pb-share--shape-square pb-share--view-icon-text"')
        ->toContain('href="https://t.me/share/url?url=' . $url . '&amp;text=' . rawurlencode('نوشته‌ی میانی') . '"')
        ->toContain('aria-label="اشتراک‌گذاری در تلگرام"')
        ->toContain('<button type="button" class="pb-share__btn pb-share__btn--copy" data-pb-share="copy"')
        ->not->toContain('bogus')
        ->toContain('css/artmentor/share-buttons.css')
        ->toContain('js/artmentor/share-buttons.js')
        // ناوبری: قبلی = قدیمی‌تر، بعدی = تازه‌تر
        ->toContain('<nav class="pb-postnav pb-postnav--borders" id="pb-pn-w_pn" aria-label="ناوبری نوشته">')
        ->toContain('href="' . route('blog.show', $old->slug) . '" rel="prev"')
        ->toContain('href="' . route('blog.show', $new->slug) . '" rel="next"')
        ->toContain('<span class="pb-postnav__label">قبلی</span>')
        ->toContain('<span class="pb-postnav__label">بعد</span>')
        ->toContain('<i class="fa-solid fa-angle-right" aria-hidden="true"></i>')
        ->toContain('<i class="fa-solid fa-angle-left" aria-hidden="true"></i>');
});

test('in the same category skips posts of other categories; first post has no previous link', function () {
    [$old, $mid, $new] = spnPosts();
    Setting::set('bootstrap_theme_blog_single_template', 'page:' . spnTemplate([], ['sameTerm' => 'category'])->id);

    $html = $this->get('/' . $old->slug)->assertOk()->getContent();
    expect($html)
        ->toContain('href="' . route('blog.show', $new->slug) . '" rel="next"') // نوشته‌ی میانی دسته‌ی دیگری است
        ->not->toContain('rel="prev"')
        ->not->toContain(route('blog.show', $mid->slug) . '" rel=');
});

test('style controls become per-instance CSS with real media queries', function () {
    spnPosts();
    $page = spnTemplate([
        'items' => [['network' => 'x', 'label' => 'بفرست']], 'skin' => 'framed', 'shape' => 'circle', 'view' => 'text',
        'columns' => '3', 'columns_mobile' => '0', 'align_mobile' => 'justify',
        'sbStyle' => ['columnGap' => ['value' => 14, 'unit' => 'px'], 'buttonSize' => 1.5, 'colorSource' => 'custom', 'primaryColor' => '#123456', 'primaryColorHover' => '#654321'],
    ], ['showBorders' => false, 'showArrow' => false, 'pnStyle' => ['titleColor' => '#ff0000', 'arrowSize_mobile' => ['value' => 18, 'unit' => 'px']]]);
    $page->update(['status' => 'published']);

    $html = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    expect($html)
        ->toContain('pb-share--skin-framed pb-share--shape-circle pb-share--view-text')
        ->toContain('#pb-sb-w_sb{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}')
        ->toContain('#pb-sb-w_sb{column-gap:14px}')
        ->toContain('#pb-sb-w_sb{--pb-share-fs:21px}')
        ->toContain('#pb-sb-w_sb .pb-share__btn{--sb-p:#123456;--sb-ph:#654321}')
        ->toContain('@media (max-width:767px){#pb-sb-w_sb{display:flex}#pb-sb-w_sb{justify-content:stretch}#pb-sb-w_sb .pb-share__btn{flex:1 1 auto}')
        ->toContain('aria-label="بفرست"')
        ->not->toContain('pb-share__icon')                 // «متن» ⇒ بدون آیکون
        ->toContain('<nav class="pb-postnav" id="pb-pn-w_pn"')  // بدون حاشیه
        ->not->toContain('pb-postnav__arrow')
        ->toContain('#pb-pn-w_pn{--pb-pn-title:#ff0000}');
});

test('on a page that is not a post, navigation previews with real posts and share uses the page address', function () {
    [$old, $mid, $new] = spnPosts();
    $page = spnTemplate();
    $page->update(['status' => 'published']);

    $html = $this->get(route('page.show', $page->slug))->assertOk()->getContent();
    expect($html)
        // نوشته‌ی نمونه = دومین نوشته‌ی تازه ⇒ هر دو طرف دیده می‌شوند
        ->toContain('href="' . route('blog.show', $old->slug) . '" rel="prev"')
        ->toContain('href="' . route('blog.show', $new->slug) . '" rel="next"')
        ->toContain('data-pb-share-url="' . route('page.show', $page->slug) . '"');
});

test('custom target url overrides the current page; non-http urls are ignored', function () {
    $t = ShareButtons::target(['shareUrlType' => 'custom', 'shareUrl' => 'https://example.com/x'], null);
    expect($t['url'])->toBe('https://example.com/x')
        ->and(ShareButtons::target(['shareUrlType' => 'custom', 'shareUrl' => 'javascript:alert(1)'], null)['url'])->not->toContain('javascript')
        ->and(ShareButtons::href('print', $t))->toBeNull()
        ->and(ShareButtons::href('email', $t))->toStartWith('mailto:?subject=');

    // هر شبکه یا لینک دارد یا یکی از دکمه‌های اسکریپتی است
    foreach (array_keys(ShareButtons::NETWORKS) as $net) {
        expect(ShareButtons::href($net, $t) !== null || in_array($net, ShareButtons::ACTIONS, true))->toBeTrue();
    }
});

test('on a product, navigation links the neighbouring products and share uses the product address', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'Shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
    $router = app('router');
    if (! $router->has('shop.show')) {
        $router->get('/__spn-shop/{slug}', fn () => '')->name('shop.show');
    }
    $router->getRoutes()->refreshNameLookups();
    view('artmentor::partials._render_functions')->render();

    $mk = fn (string $t) => \Modules\Shop\Models\Product::create(['title' => $t, 'slug' => 'spn-p-' . uniqid(), 'status' => 'published', 'price' => 100, 'published_at' => now()]);
    [$a, $b, $c] = [$mk('محصول اول'), $mk('محصول دوم'), $mk('محصول سوم')];
    $rec = ['source' => 'products', 'model' => $b];
    $w = fn (string $type) => ['id' => 'w_' . $type, 'type' => 'widget', 'widget' => $type, 'content' => [], 'style' => [], 'advanced' => []];

    expect(pbRenderWidget($w('post-navigation'), null, $rec))
        ->toContain('aria-label="ناوبری محصول"')
        ->toContain('href="' . route('shop.show', $a->slug) . '" rel="prev"')
        ->toContain('href="' . route('shop.show', $c->slug) . '" rel="next"')
        ->and(pbRenderWidget($w('share-buttons'), null, $rec))
        ->toContain('data-pb-share-url="' . route('shop.show', $b->slug) . '"');
});

test('each arrow is its own icon: a custom class shows, an empty one removes that side, junk is dropped', function () {
    [$old, $mid, $new] = spnPosts();
    view('artmentor::partials._render_functions')->render();
    $html = pbRenderWidget(['id' => 'w_pi', 'type' => 'widget', 'widget' => 'post-navigation', 'style' => [], 'advanced' => [],
        'content' => ['prevIcon' => 'fa-solid fa-arrow-right-long', 'nextIcon' => '']], null, ['source' => 'posts', 'model' => $mid]);

    expect($html)
        ->toContain('<span class="pb-postnav__arrow" aria-hidden="true"><i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></span>')
        ->and(substr_count($html, 'pb-postnav__arrow'))->toBe(1)
        ->and(pbRenderWidget(['id' => 'w_pj', 'type' => 'widget', 'widget' => 'post-navigation', 'style' => [], 'advanced' => [],
            'content' => ['prevIcon' => '"><script>x</script>']], null, ['source' => 'posts', 'model' => $mid]))
        ->not->toContain('<script>x');
});
