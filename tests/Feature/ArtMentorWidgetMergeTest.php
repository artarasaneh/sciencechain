<?php

use App\Models\Module;
use App\Models\Page;
use App\Modules\ModuleManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Modules\ArtMentor\Support\LegacyWidgets;

/**
 * ادغام ویجت‌های تکراری آرت‌منتور — ۲۰۲۶-۱۲-۰۸.
 *
 * ویجت حذف‌شده از پنل نباید روی هیچ‌کدام از شش سایت زنده چیزی را خراب کند: دیتای ذخیره‌شده با
 * migration تبدیل می‌شود و اگر دیتای قدیمی بعداً برسد، رندرر همان تبدیل را لحظه‌ی رندر انجام می‌دهد.
 */
beforeEach(function () {
    // ستون config برگه از مهاجرت‌های آرت‌منتور می‌آید (همان الگوی CategoryArchiveTemplateTest)
    if (! \Illuminate\Support\Facades\Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    Cache::forget('active_modules');
    Module::updateOrCreate(
        ['slug' => 'art-mentor'],
        ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]
    );
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();
});

/**
 * یک صفحه‌ی سازنده با یک کانتینر و ویجت‌های داده‌شده.
 *
 * @param  list<array<string, mixed>>  $widgets
 * @return array<string, mixed>
 */
function amMergeConfig(array $widgets): array
{
    return ['version' => '1.0', 'containers' => [[
        'id' => 'c1', 'type' => 'container', 'layout' => ['direction' => 'column'],
        'children' => $widgets,
    ]]];
}

/**
 * @param  array<string, mixed>  $content
 * @return array<string, mixed>
 */
function amLegacyWidget(string $type, array $content, string $id = 'w_old'): array
{
    return ['id' => $id, 'type' => 'widget', 'widget' => $type, 'content' => $content,
        'style' => ['padding' => ['top' => 4, 'right' => 4, 'bottom' => 4, 'left' => 4, 'unit' => 'px']],
        'advanced' => ['cssClass' => 'my-class']];
}

test('image-gallery maps to gallery and keeps id, style, advanced and look', function () {
    $old = amLegacyWidget('image-gallery', [
        'images' => [['src' => '/storage/a.jpg', 'alt' => 'الف'], '/storage/b.jpg', ['src' => '']],
        'columns' => 2, 'gap' => 8, 'borderRadius' => 12, 'imgHeight' => 150, 'lightbox' => true, 'hoverEffect' => 'zoom',
    ]);

    [$new] = LegacyWidgets::upgrade($old);

    expect($new['widget'])->toBe('gallery')
        ->and($new['id'])->toBe('w_old')
        ->and($new['style'])->toBe($old['style'])
        ->and($new['advanced'])->toBe($old['advanced'])
        ->and($new['content'])->toMatchArray([
            'galleryType' => 'single', 'columns' => 2, 'gap' => 8, 'imageRatio' => 'fixed',
            'imageHeight' => 150, 'borderRadius' => 12, 'link' => 'file', 'lightbox' => true,
        ])
        ->and($new['content']['images'])->toBe([['src' => '/storage/a.jpg', 'alt' => 'الف'], ['src' => '/storage/b.jpg', 'alt' => '']]);

    $noLightbox = LegacyWidgets::upgrade(amLegacyWidget('image-gallery', ['images' => [], 'lightbox' => false]))[0];
    expect($noLightbox['content']['link'])->toBe('none');
});

test('a legacy image-gallery still renders on the site as the merged gallery', function () {
    $html = pbRenderWidget(amLegacyWidget('image-gallery', [
        'images' => [['src' => '/storage/a.jpg', 'alt' => 'الف']], 'columns' => 3, 'borderRadius' => 12, 'imgHeight' => 150,
    ]));

    expect($html)->toContain('data-pb-gallery-item')
        ->toContain('height:150px')
        ->toContain('border-radius:12px')
        ->toContain('loading="lazy"')
        ->toContain('data-lightbox="gallery_w_old_all"')
        ->toContain('my-class');
});

test('gallery keeps its old look by default and renders nothing on the site when empty', function () {
    $html = pbRenderWidget(['id' => 'g1', 'type' => 'widget', 'widget' => 'gallery', 'content' => [
        'images' => [['src' => '/storage/a.jpg', 'alt' => '']], 'imageRatio' => '4:3',
    ]]);
    expect($html)->toContain('aspect-ratio:4/3')->toContain('border-radius:6px');

    $empty = pbRenderWidget(['id' => 'g2', 'type' => 'widget', 'widget' => 'gallery', 'content' => []]);
    expect($empty)->not->toContain('گالری خالی است');
});

test('upgradeTree walks nested containers and leaves other widgets alone', function () {
    $cfg = amMergeConfig([
        ['id' => 'h', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'x']],
        ['id' => 'c2', 'type' => 'container', 'children' => [amLegacyWidget('image-gallery', ['images' => []], 'w_nested')]],
    ]);

    $changed = 0;
    $out = LegacyWidgets::upgradeTree($cfg, $changed);

    expect($changed)->toBe(1)
        ->and($out['containers'][0]['children'][0])->toBe($cfg['containers'][0]['children'][0])
        ->and($out['containers'][0]['children'][1]['children'][0]['widget'])->toBe('gallery');
});

test('the migration rewrites saved pages once and keeps a backup of the original', function () {
    $cfg = amMergeConfig([amLegacyWidget('image-gallery', ['images' => ['/storage/a.jpg']], 'w_db')]);
    $page = Page::create(['title' => 'merge', 'slug' => 'merge-test-' . uniqid(), 'status' => 'published', 'content' => '', 'config' => $cfg]);
    $untouched = Page::create(['title' => 'plain', 'slug' => 'plain-test-' . uniqid(), 'status' => 'published', 'content' => '',
        'config' => amMergeConfig([['id' => 'h', 'type' => 'widget', 'widget' => 'heading', 'content' => []]])]);
    $untouchedBefore = $untouched->fresh()->getRawOriginal('config');

    $backup = storage_path('app/artmentor-backups/widget-merge-2026-12-08/pages-' . $page->id . '.json');
    File::delete($backup);

    $migration = require base_path('modules/ArtMentor/Database/Migrations/2026_12_08_000001_merge_duplicate_artmentor_widgets.php');
    $migration->up();
    $migration->up(); // قابل‌تکرار

    $saved = $page->fresh()->config;
    expect($saved['containers'][0]['children'][0]['widget'])->toBe('gallery')
        ->and($saved['containers'][0]['children'][0]['content']['images'][0]['src'])->toBe('/storage/a.jpg')
        ->and(File::exists($backup))->toBeTrue()
        ->and(json_decode(File::get($backup), true)['containers'][0]['children'][0]['widget'])->toBe('image-gallery')
        ->and($untouched->fresh()->getRawOriginal('config'))->toBe($untouchedBefore);

    File::delete($backup);
});

test('removed widget types are gone from the elements panel and the renderer', function () {
    $panel = file_get_contents(base_path('modules/ArtMentor/Resources/views/index.blade.php'));
    $renderer = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));

    foreach (array_keys(LegacyWidgets::MAP) as $type) {
        expect($panel)->not->toContain('data-widget-type="' . $type . '"')
            ->and($renderer)->not->toContain("case '" . $type . "':");
    }
});

/**
 * ماژول فروشگاه برای ویجت‌های سبد/محصول (همان الگوی CategoryArchiveTemplateTest).
 */
function amMergeWithShop(): void
{
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'Shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    Cache::forget('active_modules');
    app(ModuleManager::class)->loadActive();
}

test('header-cart maps to cart-menu in link mode with its own colors and size', function () {
    [$new] = LegacyWidgets::upgrade(amLegacyWidget('header-cart', [
        'cartUrl' => '/cart', 'iconColor' => '#112233', 'badgeColor' => '#445566', 'iconSize' => 26, 'showLabel' => true,
    ]));

    expect($new['widget'])->toBe('cart-menu')
        ->and($new['content'])->toMatchArray([
            'cartType' => 'link', 'cartUrl' => '/cart', 'iconClass' => 'fa-solid fa-cart-shopping',
            'iconColor' => '#112233', 'badgeColor' => '#445566', 'iconSize' => 26, 'showLabel' => true, 'showCount' => 'bubble',
        ]);

    // کلید غایب ⇒ همان مقداری که رندرر قدیمی به کار می‌برد
    $defaults = LegacyWidgets::upgrade(amLegacyWidget('header-cart', []))[0]['content'];
    expect($defaults)->toMatchArray(['iconColor' => '#1e293b', 'badgeColor' => '#6366f1', 'iconSize' => 22, 'cartUrl' => '/cart']);
});

test('a legacy header-cart renders as a cart-menu link without a drawer', function () {
    amMergeWithShop();

    $html = pbRenderWidget(amLegacyWidget('header-cart', [
        'cartUrl' => '/cart', 'iconColor' => '#112233', 'badgeColor' => '#445566', 'iconSize' => 26, 'showLabel' => true,
    ]));

    expect($html)->toContain('class="pb-cart-menu"')
        ->toContain('<a href="/cart" class="pb-cart-menu-trigger"')
        ->toContain('fa-solid fa-cart-shopping')
        ->toContain('font-size:26px;color:#112233')
        ->toContain('background:#445566')
        ->toContain('سبد خرید</span>')
        ->not->toContain('pb-cart-menu-panel');

    // آدرس ناامن به صفحه‌ی واقعی سبد برمی‌گردد
    $unsafe = pbRenderCartMenuInner(['cartType' => 'link', 'cartUrl' => 'javascript:alert(1)'], 'x');
    expect($unsafe)->not->toContain('javascript:')->toContain('class="pb-cart-menu-trigger"');
});

test('an existing cart-menu without the new keys renders exactly as before', function () {
    amMergeWithShop();

    $html = pbRenderCartMenuInner(['iconType' => 'library', 'iconClass' => 'ti ti-shopping-cart', 'showCount' => 'bubble', 'cartType' => 'side'], 'cm1');

    expect($html)->toContain('<i class="ti ti-shopping-cart" style="font-size:22px" aria-hidden="true"></i>')
        ->toContain('background:#ef4444')
        ->toContain('color:#1e293b;padding:6px')
        ->toContain('pb-cart-menu-panel')
        ->not->toContain('pb-cart-menu-label');
});

/**
 * یک نوشته‌ی منتشرشده (جدول products برای یکتایی سراسری نامک لازم است — همان دلیل ArtMentorCanvasDataDrivenWidgetsTest).
 *
 * @param  array<string, mixed>  $attrs
 */
function amMergePost(string $title, array $attrs = []): \App\Models\Post
{
    if (! \Illuminate\Support\Facades\Schema::hasTable('products')) {
        test()->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    $user = \App\Models\User::first() ?? \App\Models\User::factory()->create(['name' => 'نویسنده']);

    return \App\Models\Post::create(array_merge([
        'user_id' => $user->id, 'title' => $title, 'slug' => 'am-merge-' . uniqid(),
        'content' => '<p>متن</p>', 'excerpt' => 'خلاصه‌ی ' . $title,
        'status' => 'published', 'published_at' => now()->subDay(),
    ], $attrs));
}

test('posts-grid maps to posts with its card look and a separate heading for the section title', function () {
    $cat = \App\Models\Category::create(['name' => 'اخبار', 'slug' => 'news']);
    $old = amLegacyWidget('posts-grid', [
        'title' => 'آخرین مطالب', 'count' => 4, 'columns' => 2, 'category' => 'news', 'orderBy' => 'featured',
        'showImage' => true, 'showExcerpt' => false, 'showDate' => true, 'showCategory' => true, 'showAuthor' => true,
        'btnText' => 'ادامه', 'cardBg' => '#fafafa', 'cardRadius' => 12,
    ], 'w_pg');
    $old['advanced']['hideMobile'] = true;

    [$heading, $posts] = LegacyWidgets::upgrade($old);

    expect($heading)->toMatchArray(['id' => 'w_pg_title', 'type' => 'widget', 'widget' => 'heading'])
        ->and($heading['content'])->toMatchArray(['text' => 'آخرین مطالب', 'tag' => 'h2', 'color' => '#1e293b', 'fontWeight' => 700])
        ->and($heading['content']['fontSize'])->toBe(['value' => 22, 'unit' => 'px'])
        ->and($heading['style']['margin']['bottom'])->toBe(20)
        ->and($heading['advanced']['hideMobile'])->toBeTrue();

    expect($posts)->toMatchArray(['id' => 'w_pg', 'widget' => 'posts', 'advanced' => $old['advanced']])
        ->and($posts['content'])->toMatchArray([
            'skin' => 'classic', 'columns' => 2, 'postsPerPage' => 4, 'imagePosition' => 'top',
            'imageResolution' => 'full', 'imageHeight' => 180, 'showExcerpt' => false, 'readMoreText' => 'ادامه',
            'metaItems' => [['type' => 'category'], ['type' => 'date'], ['type' => 'author']],
            'orderBy' => 'date', 'featuredOnly' => true, 'paginationType' => 'none',
        ])
        ->and($posts['content']['includeBy'])->toBe([['type' => 'term', 'items' => [['id' => $cat->id, 'label' => 'اخبار']]]])
        ->and($posts['content']['postsStyle'])->toMatchArray([
            'boxBorderColor' => '#e2e8f0', 'boxBgColor' => '#fafafa', 'boxBorderRadius' => ['value' => 12, 'unit' => 'px'], 'readMoreColor' => '#6366f1',
        ]);

    // بدون عنوان ⇒ فقط یک ویجت
    expect(LegacyWidgets::upgrade(amLegacyWidget('posts-grid', ['title' => '  ']))) ->toHaveCount(1);
});

test('posts-list maps to posts keeping numbered pagination, side image, divider and its empty message', function () {
    [$new] = LegacyWidgets::upgrade(amLegacyWidget('posts-list', [
        'count' => 3, 'category' => 'missing-cat', 'orderBy' => 'popular', 'imageWidth' => 110, 'imgHeight' => 80,
        'divider' => true, 'excerptWords' => 9, 'showReadMore' => false, 'noResultsMessage' => 'چیزی نیست', 'paginationType' => 'numbers',
    ], 'w_pl'));

    expect($new['widget'])->toBe('posts')
        ->and($new['content'])->toMatchArray([
            'columns' => 1, 'postsPerPage' => 3, 'imagePosition' => 'left', 'imageWidth' => 110, 'imageWidthUnit' => 'px',
            'imageHeight' => 80, 'excerptLength' => 9, 'showReadMore' => false, 'nothingFoundMessage' => 'چیزی نیست',
            'paginationType' => 'numbers', 'orderBy' => 'popular', 'featuredOnly' => false,
            // نامک ناموجود: «لیست مطالب» هیچ نشان نمی‌داد ⇒ همان رفتار
            'category' => 'missing-cat',
        ])
        ->and($new['content']['pagination']['perInstance'])->toBeTrue()
        ->and($new['content']['postsStyle']['boxBorderWidth']['bottom'])->toBe(1)
        ->and($new['content']['postsStyle']['boxBorderColor'])->toBe('#f1f5f9');
});

test('a legacy posts-grid renders on the site as a heading plus the posts widget', function () {
    $cat = \App\Models\Category::create(['name' => 'اخبار', 'slug' => 'news']);
    amMergePost('نوشته‌ی ویژه', ['category_id' => $cat->id, 'is_featured' => true]);
    amMergePost('نوشته‌ی معمولی', ['category_id' => $cat->id]);

    $html = pbRenderWidget(amLegacyWidget('posts-grid', ['title' => 'برگزیده‌ها', 'orderBy' => 'featured', 'category' => 'news'], 'w_pg'));

    expect($html)->toContain('برگزیده‌ها')
        ->toContain('<h2')
        ->toContain('نوشته‌ی ویژه')
        ->not->toContain('نوشته‌ی معمولی')
        ->toContain('class="pb-posts-grid"')
        ->toContain('border-color:#e2e8f0')
        ->toContain('>اخبار</a>');
});

test('posts nothing-found message and fixed image height are honoured; old posts look is unchanged', function () {
    $empty = pbRenderPostsInner(['skin' => 'classic', 'featuredOnly' => true, 'nothingFoundMessage' => 'فعلاً خبری نیست'], 'w1');
    expect($empty)->toContain('فعلاً خبری نیست');
    expect(pbRenderPostsInner(['skin' => 'cards', 'featuredOnly' => true], 'w2'))->toContain('موردی یافت نشد');

    amMergePost('یک نوشته');
    $fixed = pbRenderPostsInner(['skin' => 'classic', 'imageWidth' => 120, 'imageWidthUnit' => 'px', 'imageHeight' => 90], 'w3');
    $old = pbRenderPostsInner(['skin' => 'classic'], 'w4');

    // نوشته‌ی بدون تصویر ⇒ جای‌نگهدار با همان ابعاد
    expect($fixed)->toContain('width:120px;')->toContain('height:90px;')
        ->and($old)->toContain('width:100%;')->toContain('height:160px;');
});

/**
 * ماژول فروشگاه + مسیر shop.show برای کارت محصول (همان الگوی ArtMentorCanvasDataDrivenWidgetsTest).
 */
function amMergeProduct(string $title, array $attrs = []): \Modules\Shop\Models\Product
{
    amMergeWithShop();
    $router = app('router');
    if (! $router->has('shop.show')) {
        $router->get('/__test-shop-show/{slug}', fn (string $slug) => '')->name('shop.show');
        $router->getRoutes()->refreshNameLookups();
    }

    return \Modules\Shop\Models\Product::create(array_replace([
        'title' => $title, 'slug' => 'am-merge-' . uniqid(), 'price' => 100000, 'status' => 'published', 'published_at' => now(),
    ], $attrs));
}

test('products-pro maps to products with its query, carousel and part styles, keeping the old card sizes', function () {
    $carousel = ['slidesPerView' => 3, 'autoplay' => false, 'arrowsPosition' => 'bottom-split'];
    $old = amLegacyWidget('products-pro', [
        'queryType' => 'sale', 'limit' => 10, 'orderBy' => 'title', 'order' => 'asc',
        'termItems' => [['type' => 'category', 'id' => 7, 'label' => 'کفش']],
        'carouselEnabled' => true, 'carouselType' => 'panorama3d', 'carousel' => $carousel,
        'partStyles' => ['title' => ['typography' => ['normal' => ['fontSize' => ['value' => 18, 'unit' => 'px']]]]],
    ]);

    [$new] = LegacyWidgets::upgrade($old);
    $c = $new['content'];

    expect($new['widget'])->toBe('products')
        ->and($new['id'])->toBe('w_old')
        ->and($new['advanced']['cssClass'])->toBe('my-class')
        ->and($c['querySource'])->toBe('on_sale')
        ->and([$c['columns'], $c['rows']])->toBe([5, 2])
        ->and([$c['orderBy'], $c['order']])->toBe(['title', 'asc'])
        ->and($c['activeFilterRows'])->toBe(['term'])
        ->and($c['termItems'][0])->toBe(['type' => 'category', 'id' => 7, 'label' => 'کفش'])
        ->and($c['carouselEnabled'])->toBeTrue()
        ->and($c['carouselType'])->toBe('panorama3d')
        ->and($c['carousel'])->toBe($carousel)
        // مقدار خود کاربر می‌ماند؛ جاهای خالی همان اندازه‌های کارت قدیمی را می‌گیرند
        ->and($c['partStyles']['title']['typography']['normal']['fontSize']['value'])->toBe(18)
        ->and($c['partStyles']['image']['sizes']['normal']['height'])->toBe(['value' => 180, 'unit' => 'px'])
        ->and($c['partStyles']['priceCurrent']['typography']['normal']['fontSize'])->toBe(['value' => 13, 'unit' => 'px']);

    $top = LegacyWidgets::upgrade(amLegacyWidget('products-pro', ['queryType' => 'top', 'topCriterion' => 'top_rated', 'limit' => 7]))[0]['content'];
    expect($top['querySource'])->toBe('top_rated')
        ->and([$top['columns'], $top['rows']])->toBe([4, 2]);
});

test('products-grid maps to products plus a heading, with its toggles and purple colors as part styles', function () {
    $out = LegacyWidgets::upgrade(amLegacyWidget('products-grid', [
        'title' => 'پیشنهاد ویژه', 'count' => 6, 'columns' => 3, 'orderBy' => 'price_asc',
        'showImage' => false, 'showComparePrice' => false, 'cardRadius' => 16,
    ], 'w_pgr'));

    expect($out)->toHaveCount(2)
        ->and($out[0]['widget'])->toBe('heading')
        ->and($out[0]['content']['text'])->toBe('پیشنهاد ویژه');

    $c = $out[1]['content'];
    expect($out[1]['widget'])->toBe('products')
        ->and($out[1]['id'])->toBe('w_pgr')
        ->and([$c['columns'], $c['rows'], $c['columns_mobile']])->toBe([3, 2, null])
        ->and([$c['querySource'], $c['orderBy'], $c['order']])->toBe(['latest', 'price', 'asc'])
        ->and($c['showAddToCart'])->toBeTrue()
        ->and($c['partStyles']['image']['display']['normal']['display'])->toBe('none')
        ->and($c['partStyles']['priceRegular']['display']['normal']['display'])->toBe('none')
        ->and($c['partStyles'])->not->toHaveKey('priceCurrent.display')
        ->and($c['partStyles']['priceCurrent']['typography']['normal']['color'])->toBe('#6366f1')
        ->and($c['partStyles']['addToCart']['background']['normal']['gradient']['stops'][0]['color'])->toBe('#6366f1')
        ->and($c['partStyles']['container']['border']['normal']['radius'])->toBe(['value' => 16, 'unit' => 'px'])
        ->and($c['partStyles']['image']['customCss'])->toContain('15px 15px 0 0');

    // «جدیدترین» قدیمی بر اساس created_at بود ⇒ «شناسه» نزولی (نه «تاریخ» = published_at)
    $latest = LegacyWidgets::upgrade(amLegacyWidget('products-grid', ['orderBy' => 'featured']))[0]['content'];
    expect([$latest['querySource'], $latest['orderBy'], $latest['order']])->toBe(['featured', 'id', 'desc']);
});

test('a legacy products-grid renders on the site as a heading plus the products widget, ordered by price', function () {
    amMergeProduct('گران', ['price' => 900000]);
    amMergeProduct('ارزان', ['price' => 50000]);

    $html = pbRenderWidget(amLegacyWidget('products-grid', ['title' => 'فروشگاه', 'orderBy' => 'price_asc', 'count' => 2, 'columns' => 2], 'w_lpg'));

    expect($html)->toContain('فروشگاه')->toContain('<h2')
        ->toContain('class="pb-products-grid"')
        ->toContain('data-pp-part="add-to-cart"')
        ->toContain('[data-container-id="w_lpg"] [data-pp-part="add-to-cart"]{background-color:#6366f1 !important}')
        ->and(strpos($html, 'ارزان'))->toBeLessThan(strpos($html, 'گران'));
});

test('a legacy products-pro carousel renders on the site as a products carousel with the old card sizes', function () {
    amMergeProduct('محصول اسلاید');

    $html = pbRenderWidget(amLegacyWidget('products-pro', ['carouselEnabled' => true, 'carousel' => ['slidesPerView' => 2, 'infiniteLoop' => false]], 'w_lpp'));

    expect($html)->toContain('class="pb-loop-carousel')
        ->toContain('محصول اسلاید')
        ->toContain('[data-container-id="w_lpp"] [data-pp-part="image"]{height:180px !important}')
        ->not->toContain('pb-loop-pagination');
});

test('an existing products widget without the new keys keeps its card, order and no cart button', function () {
    amMergeProduct('قدیمی', ['published_at' => now()->subDay()]);
    amMergeProduct('جدید', ['published_at' => now()]);

    $html = pbRenderProductsGridInner(['columns' => 2, 'rows' => 1, 'querySource' => 'latest'], 'w_keep');

    expect($html)->toContain('class="pb-products-grid" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px"')
        ->toContain('height:200px')
        ->toContain('font-size:14px;font-weight:700;color:#1e293b')
        ->not->toContain('data-pp-part="add-to-cart"')
        ->not->toContain('<style')
        ->and(strpos($html, 'جدید'))->toBeLessThan(strpos($html, 'قدیمی'));

    // «مرتب با» صریح
    $byTitle = pbRenderProductsGridInner(['columns' => 2, 'rows' => 1, 'querySource' => 'latest', 'orderBy' => 'title', 'order' => 'asc'], 'w_t');
    expect(strpos($byTitle, 'جدید'))->toBeLessThan(strpos($byTitle, 'قدیمی'));
});

test('responsive and hover CSS of a legacy widget match its merged widget before the migration runs', function () {
    // درخت قدیمیِ مهاجرت‌نشده (مثلاً قالب واردشده یا سایتی که هنوز migrate نکرده) باید همان CSSی را بگیرد
    // که داده‌ی تبدیل‌شده می‌گیرد؛ پیش از رفع، CSS ستون‌های موبایل «محصولات» فقط بعد از migration
    // ساخته می‌شد (محصولات حرفه‌ای روی موبایل به‌جای یک ستون، چهار ستون فشرده نشان داده می‌شد).
    $legacy = [
        amLegacyWidget('products-pro', ['queryType' => 'all', 'limit' => 8], 'w_pp'),
        amLegacyWidget('products-grid', ['title' => 'محصولات', 'count' => 8, 'columns' => 4], 'w_pg'),
        amLegacyWidget('posts-grid', ['title' => 'مطالب', 'count' => 4, 'columns' => 2], 'w_po'),
        amLegacyWidget('posts-list', ['count' => 4], 'w_pl'),
        amLegacyWidget('image-gallery', ['images' => []], 'w_ig'),
        amLegacyWidget('header-cart', [], 'w_hc'),
    ];
    foreach ($legacy as $i => $w) {
        $legacy[$i]['advanced']['hideMobile'] = true;
    }
    $tree = amMergeConfig($legacy)['containers'];
    $merged = LegacyWidgets::upgradeTree($tree);

    expect(pbBuildResponsiveCss($tree))->toBe(pbBuildResponsiveCss($merged))
        ->and(pbBuildCustomCss($tree))->toBe(pbBuildCustomCss($merged))
        ->and(pbBuildResponsiveCss($tree))->toContain('[data-container-id="w_pp"] .pb-products-grid{grid-template-columns:repeat(1,minmax(0,1fr))');
});

test('posts and products grids use shrinkable columns so narrow cards never widen the page', function () {
    // 🐛 «شبکه مطالب» سه‌ستونه بعد از تبدیل به «نوشته‌ها» روی موبایل ۳۹۰ سرریز افقی ۶۴px می‌داد: ستون 1fr
    // یعنی minmax(auto,1fr) و ردیف متای nowrap و کلمه‌ی بلند عنوان ستون را پهن‌تر از صفحه می‌کرد.
    amMergePost('توسعه‌دهندگان');
    amMergeProduct('محصول');
    foreach (['classic', 'cards'] as $skin) {
        expect(pbRenderPostsInner(['skin' => $skin, 'columns' => 3, 'metaItems' => [['type' => 'date']]], 'w_' . $skin))
            ->toContain('grid-template-columns:repeat(3,minmax(0,1fr))')
            ->toContain('overflow-wrap:break-word')
            ->toContain('display:flex;flex-wrap:wrap;gap:6px');
    }
    expect(pbRenderProductsGridInner(['columns' => 4, 'rows' => 1, 'querySource' => 'latest'], 'w_p'))
        ->toContain('grid-template-columns:repeat(4,minmax(0,1fr))');

    $css = pbBuildResponsiveCss(amMergeConfig([
        ['id' => 'w_po', 'type' => 'widget', 'widget' => 'posts', 'content' => ['columns_tablet' => 2, 'columns_mobile' => 1]],
        ['id' => 'w_pr', 'type' => 'widget', 'widget' => 'products', 'content' => ['columns_tablet' => 2, 'columns_mobile' => 1]],
    ])['containers']);
    expect($css)->toContain('[data-container-id="w_po"] .pb-posts-grid{grid-template-columns:repeat(2,minmax(0,1fr))')
        ->toContain('[data-container-id="w_po"] .pb-posts-grid{grid-template-columns:repeat(1,minmax(0,1fr))')
        ->toContain('[data-container-id="w_pr"] .pb-products-grid{grid-template-columns:repeat(2,minmax(0,1fr))')
        ->not->toContain(',1fr) !important');
});
