<?php

use App\Models\Module;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\ShopTemplateSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\ArtMentor\Support\ProductTemplate;
use Modules\ArtMentor\Support\ProductTemplateSample;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;
use Modules\Shop\Models\ProductVariation;

/**
 * «قالب تک‌محصول (آرت‌منتور)» — ۲۰۲۶-۱۲-۰۸.
 *
 * صفحه‌ی محصول با برگه‌ی انتخاب‌شده در کاستومایزر رندر می‌شود و ویجت‌های بخش «محصول» مقدار همان محصول را
 * نشان می‌دهند؛ کانواس ویرایشگر همان رندرر را با «محصول پیش‌نمایش» صدا می‌زند (برابری کانواس/سایت).
 */
beforeEach(function () {
    if (! Schema::hasColumn('pages', 'config')) {
        $this->artisan('migrate', ['--path' => 'modules/ArtMentor/Database/Migrations', '--force' => true]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
    }
    Cache::forget('active_modules');
    foreach ([['art-mentor', 'ArtMentor', 'modules/ArtMentor'], ['shop', 'Shop', 'modules/Shop']] as [$slug, $name, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $name, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    app(ModuleManager::class)->loadActive();
    // مسیرهای ماژول بعد از بوت عادی تست ثبت می‌شوند ⇒ نام‌ها باید دستی تازه شوند (الگوی ArtMentorCanvasDataDrivenWidgetsTest)
    $router = app('router');
    foreach (['shop.show' => '/__pt-shop-show/{slug}', 'shop.category' => '/__pt-shop-cat/{slug}', 'shop.index' => '/__pt-shop'] as $name => $uri) {
        if (! $router->has($name)) {
            $router->get($uri, fn () => '')->name($name);
        }
    }
    $router->getRoutes()->refreshNameLookups();
    view('artmentor::partials._render_functions')->render();
});

/**
 * محصول متغیر با دو رنگ (یکی ناموجود)، تخفیف و دو دیدگاه تأییدشده.
 *
 * @return Product
 */
function ptProduct(): Product
{
    $product = Product::create([
        'title' => 'ساعت آزمایشی قالب', 'slug' => 'pt-watch-' . uniqid(), 'status' => 'published',
        'price' => 3450000, 'compare_price' => 4200000, 'sku' => 'PT-W-1',
        'short_description' => "خط اول خلاصه\nخط دوم", 'description' => '<p>توضیح کامل محصول آزمایشی</p>',
        'published_at' => now(),
    ]);
    ProductVariation::create(['product_id' => $product->id, 'sku' => 'PT-W-1-BK', 'price' => 3450000, 'compare_price' => 4200000,
        'stock' => 6, 'manage_stock' => true, 'stock_status' => 'in_stock', 'is_default' => true, 'is_active' => true, 'attributes' => ['رنگ' => 'مشکی']]);
    ProductVariation::create(['product_id' => $product->id, 'sku' => 'PT-W-1-BR', 'price' => 3650000,
        'stock' => 0, 'manage_stock' => true, 'stock_status' => 'out_of_stock', 'is_default' => false, 'is_active' => true, 'attributes' => ['رنگ' => 'قهوه‌ای']]);
    foreach ([5, 4] as $r) {
        ProductReview::create(['product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'rating' => $r,
            'title' => 'عالی', 'body' => 'متن دیدگاه <b>آزمایشی</b>', 'status' => 'approved']);
    }

    return $product->fresh();
}

/**
 * برگه‌ی قالب نمونه، انتخاب‌شده در کاستومایزر.
 *
 * @return Page
 */
function ptTemplate(): Page
{
    $page = ProductTemplateSample::create();
    Setting::set(ShopTemplateSettings::SINGLE_KEY, 'page:' . $page->id);

    return $page;
}

/**
 * رندر صفحه‌ی محصول با قالب — همان شاخه‌ی ShopController::show (بدون وابستگی به ثبت مسیرهای فروشگاه در تست).
 *
 * @return string
 */
function ptRender(Page $page, Product $product): string
{
    ProductTemplate::load($product);

    return view('artmentor::single-product', ['page' => $page, 'product' => $product]
        + ProductTemplate::viewData($page, $product))->render();
}

test('the sample template renders every product widget with the real product', function () {
    $product = ptProduct();
    $html = ptRender(ptTemplate(), $product);

    expect($html)
        ->toContain('<h1')->toContain('ساعت آزمایشی قالب')                      // «عنوان محصول» = heading با منبع پویا
        ->toContain('data-pb-product-gallery')                                    // تصاویر
        ->toContain('۳٬۴۵۰٬۰۰۰')->toContain('<del class="pb-pp__compare"')        // قیمت (ارقام فارسی) + قبل از تخفیف (متغیر پیش‌فرض)
        ->toContain('class="pb-pr"')->toContain('aria-label="امتیاز ۴٫۵ از ۵"')   // امتیاز
        ->toContain('data-pb-product-stock')                                      // موجودی
        ->toContain('data-pb-variations')->toContain('PT-W-1-BR')                 // انتخاب متغیر (داده‌ی JSON)
        ->toContain('data-variation-id=')                                         // دکمه‌ی سبد با متغیر
        ->toContain('class="pb-pm')->toContain('PT-W-1')                          // متا
        ->toContain('role="tablist"')->toContain('توضیح کامل محصول آزمایشی')      // زبانه‌ها
        ->toContain('خط اول خلاصه<br />')                                         // توضیح کوتاه (سطرها حفظ)
        ->not->toContain('<b>آزمایشی</b>');                                       // متن دیدگاه escape می‌شود
});

test('the template page itself is not indexable and is left out of the sitemap', function () {
    $page = ptTemplate();

    expect(\App\Support\PageSeo::nonIndexableIds())->toContain($page->id);
});

test('the out-of-stock value is marked and the default variation preselected', function () {
    $product = ptProduct();
    $html = ptRender(ptTemplate(), $product);

    $data = ProductTemplate::variationsData($product);
    expect($data['variations'] ?? $data)->not->toBeEmpty();
    // دراپ‌داون: متغیر پیش‌فرض انتخاب‌شده و مقدار ناموجود با «(ناموجود)» (انتخاب‌پذیر، نه غیرفعال)
    expect($html)->toMatch('/<option value="مشکی"[^>]*selected/u')
        ->and($html)->toMatch('/<option value="قهوه‌ای"(?![^>]*disabled)[^>]*>قهوه‌ای \(ناموجود\)<\/option>/u');
});

test('rating schema is emitted only when the template shows the rating', function () {
    $product = ptProduct();
    $page = ptTemplate();
    expect(ProductTemplate::showsRating($page))->toBeTrue();

    // بدون ویجت امتیاز و بدون زبانه‌ی دیدگاه‌ها ⇒ aggregateRating در داده‌ی ساختاریافته نمی‌آید (قاعده‌ی گوگل)
    $config = $page->config;
    array_walk_recursive($config, function (&$v, $k) {
        if ($k === 'widget' && $v === 'product-rating') $v = 'spacer';
        if ($k === 'showReviews') $v = false;
    });
    $page->update(['config' => $config]);
    expect(ProductTemplate::showsRating($page->fresh()))->toBeFalse();
});

test('related products and add-to-cart use the current product of the page', function () {
    $product = ptProduct();
    request()->attributes->set(ProductTemplate::CURRENT, $product);

    expect(ProductTemplate::current()?->id)->toBe($product->id)
        ->and(ProductTemplate::product(null)?->id)->toBe($product->id);

    $html = pbRenderWidget(['id' => 'w_atc', 'type' => 'widget', 'widget' => 'add-to-cart',
        'content' => ['target' => ['type' => 'all'], 'showVariations' => ''], 'style' => []],
        null, ['source' => 'products', 'model' => ProductTemplate::load($product)]);
    expect($html)->toContain('data-pb-variations')->toContain('data-variation-id="');

    // «انتخاب متغیر: پنهان» ⇒ بدون فهرست متغیرها
    $hidden = pbRenderWidget(['id' => 'w_atc2', 'type' => 'widget', 'widget' => 'add-to-cart',
        'content' => ['target' => ['type' => 'all'], 'showVariations' => 'hide'], 'style' => []],
        null, ['source' => 'products', 'model' => $product]);
    expect($hidden)->not->toContain('data-pb-variations');
});

test('canvas render of the template uses the same renderer and the preview product', function () {
    $product = ptProduct();
    $page = ptTemplate();
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $res = $this->actingAs($admin)->postJson('/api/builder/' . $page->id . '/canvas-render', [
        'containers' => $page->config['containers'],
    ])->assertOk();

    $body = json_encode($res->json(), JSON_UNESCAPED_UNICODE);
    expect($body)->toContain('ساعت آزمایشی قالب')->toContain('pb-pg')->toContain('۳٬۴۵۰٬۰۰۰');
});

test('admin can create the sample template from the customizer endpoint', function () {
    $admin = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $admin->assignRole('admin');

    $res = $this->actingAs($admin)->postJson('/api/builder/product-template')->assertOk();
    $page = Page::find($res->json('id'));

    expect($page)->not->toBeNull()
        ->and($page->status)->toBe('draft')
        ->and(json_encode($page->config, JSON_UNESCAPED_UNICODE))->toContain('product-images')->toContain('product-tabs');
    $this->postJson('/api/builder/product-template')->assertOk(); // دوباره ⇒ نامک تازه، بدون خطای یکتایی
    expect(Page::where('slug', 'like', 'product-template%')->count())->toBe(2);
});

test('guests cannot create a template', function () {
    $this->postJson('/api/builder/product-template')->assertUnauthorized();
});

test('the breadcrumb default look is opt-in so saved breadcrumbs keep their markup', function () {
    \App\Support\SeoSchema::breadcrumb([['name' => 'خانه', 'url' => url('/')], ['name' => 'فروشگاه', 'url' => url('/shop')]]);
    $old = pbRenderWidget(['id' => 'w_bc', 'type' => 'widget', 'widget' => 'breadcrumb', 'content' => ['showCurrent' => true], 'style' => []]);
    $new = pbRenderWidget(['id' => 'w_bc2', 'type' => 'widget', 'widget' => 'breadcrumb', 'content' => ['showCurrent' => true, 'styled' => true], 'style' => []]);

    expect($old)->toContain('ar-crumbs')->not->toContain('ar-crumbs--styled')
        ->and($new)->toContain('ar-crumbs ar-crumbs--styled');
});

/**
 * «افزودن به سبد» محصول جاری صفحه.
 *
 * @param  Product  $product
 * @param  array  $content
 * @return string
 */
function ptAddToCart(Product $product, array $content = []): string
{
    request()->attributes->set(ProductTemplate::CURRENT, $product);

    return pbRenderWidget(['id' => 'w_atc_' . uniqid(), 'type' => 'widget', 'widget' => 'add-to-cart',
        'content' => $content + ['target' => ['type' => 'all'], 'showVariations' => 'show', 'showQuantity' => true], 'style' => []],
        null, ['source' => 'products', 'model' => ProductTemplate::load($product)]);
}

test('variants are one native select per attribute by default and buttons are opt-in', function () {
    $product = ptProduct();

    $select = ptAddToCart($product);
    expect($select)->toContain('<select class="pb-pv__select')
        ->toContain('<label class="pb-pv__label"')
        ->toContain('یک گزینه را انتخاب کنید')
        ->not->toContain('type="radio"')
        ->toContain('pb-add-to-cart--buy');                       // جعبه‌ی خرید: هم‌قد ۴۸px و تمام‌عرض

    $buttons = ptAddToCart($product, ['variationStyle' => 'buttons']);
    expect($buttons)->toContain('type="radio"')->not->toContain('<select class="pb-pv__select');
});

test('an incomplete variant choice leaves the add-to-cart button enabled for inline validation', function () {
    $product = ptProduct();
    $product->variations()->update(['is_default' => false]);
    $html = ptAddToCart($product->fresh());

    expect($html)->toMatch('/<button type="button" class="pb-cart-add-btn"(?![^>]*\sdisabled)[^>]*data-variation-id=""/u')
        ->toContain('class="pb-pv__error"');
});

test('options with no variation for the other chosen attributes are disabled', function () {
    $product = Product::create(['title' => 'تی‌شرت آزمایشی', 'slug' => 'pt-tee-' . uniqid(), 'status' => 'published', 'price' => 100, 'published_at' => now()]);
    foreach ([['سبز', 'S', 5], ['سبز', 'M', 0], ['آبی', 'S', 5]] as [$c, $z, $stock]) {
        ProductVariation::create(['product_id' => $product->id, 'sku' => "PT-T-$c-$z", 'price' => 100, 'stock' => $stock, 'manage_stock' => true,
            'stock_status' => $stock ? 'in_stock' : 'out_of_stock', 'is_default' => false, 'is_active' => true, 'attributes' => ['رنگ' => $c, 'اندازه' => $z]]);
    }
    $product = ProductTemplate::load($product->fresh());
    $data = ProductTemplate::variationsData($product);
    $groups = ProductTemplate::variationGroups($product);

    $blue = ProductTemplate::optionStates($data, $groups, ['رنگ' => 'آبی']);
    expect($blue['اندازه']['M'])->toBe(['exists' => false, 'inStock' => false])   // آبیِ M وجود ندارد ⇒ غیرفعال
        ->and($blue['اندازه']['S'])->toBe(['exists' => true, 'inStock' => true]);
    $green = ProductTemplate::optionStates($data, $groups, ['رنگ' => 'سبز']);
    expect($green['اندازه']['M'])->toBe(['exists' => true, 'inStock' => false]);   // سبزِ M هست ولی ناموجود
});

test('a variable product without a default shows an RTL-safe price range and a plain stock summary', function () {
    $product = ptProduct();
    $product->variations()->update(['is_default' => false]);
    $html = ptRender(ptTemplate(), ProductTemplate::load($product->fresh()));

    // «کمترین تا بیشترین» با ارقام فارسی؛ نه «3,450,000 – 3,650,000» که در RTL برعکس خوانده می‌شد
    expect($html)->toContain('۳٬۴۵۰٬۰۰۰ تا ۳٬۶۵۰٬۰۰۰ تومان')
        ->not->toContain(' – ')
        ->toMatch('/<p class="pb-ps is-in[^"]*"[^>]*data-summary-state="in"[^>]*>موجود در انبار<\/p>/u');
});

test('an empty related products section is marked so the site hides it with its heading', function () {
    $product = ptProduct();
    request()->attributes->set(ProductTemplate::CURRENT, $product);
    $html = pbRenderWidget(['id' => 'w_rel', 'type' => 'widget', 'widget' => 'products',
        'content' => ['querySource' => 'related', 'columns' => 4, 'rows' => 1], 'style' => []], null, null);

    expect($html)->toContain('data-pb-related-empty')->not->toContain('موردی برای نمایش وجود ندارد');
    expect(file_get_contents(public_path('css/artmentor/runtime.css')))
        ->toContain('html:not(.pb-canvas) .pb-c:has(> .pb-ci > .pb-widget > [data-pb-related-empty])');
});

test('the gallery frame follows the main image ratio so product photos are not cropped', function () {
    $product = ptProduct();
    $dir = storage_path('app/public/pt-test');
    @mkdir($dir, 0775, true);
    $file = 'pt-test/landscape-' . uniqid() . '.jpg';
    $im = imagecreatetruecolor(1600, 1200);
    imagejpeg($im, storage_path('app/public/' . $file));
    imagedestroy($im);
    \Modules\Shop\Models\ProductImage::create(['product_id' => $product->id, 'image_path' => $file, 'is_main' => true, 'order_column' => 1]);

    try {
        $html = pbRenderWidget(['id' => 'w_pimg', 'type' => 'widget', 'widget' => 'product-images', 'content' => [], 'style' => []],
            null, ['source' => 'products', 'model' => ProductTemplate::load($product->fresh())]);
        expect($html)->toContain('.pb-pg__slide{aspect-ratio:1.3333}')
            ->toContain('.pb-pg__img{object-fit:contain}')
            ->toContain('class="pb-pg__zoom"');
    } finally {
        @unlink(storage_path('app/public/' . $file));
    }
});

test('every price the product page shows uses one Persian format: product cards, cart menu and dynamic price', function () {
    $product = ptProduct();

    expect(\App\Support\Price::format(1850000))->toBe('۱٬۸۵۰٬۰۰۰ تومان')
        ->and(ProductTemplate::money(1850000))->toBe(\App\Support\Price::format(1850000));

    // کارت محصول (شبکه‌ی «محصولات مرتبط» همین صفحه)
    $card = pbRenderProductCard($product);
    expect($card)->toContain('۳٬۴۵۰٬۰۰۰ تومان')->toContain('۴٬۲۰۰٬۰۰۰ تومان')
        ->not->toContain('3,450,000');

    // هیچ قیمت لاتینی در ویجت‌های آرت‌منتور نمانده باشد
    $src = file_get_contents(base_path('modules/ArtMentor/Resources/views/partials/_render_functions.blade.php'));
    expect($src)->not->toContain(" تومان'")->not->toContain(' تومان"')->not->toContain(" تومان</");
});

test('product tabs become an accordion on mobile by default and stay tabs when asked', function () {
    $product = ptProduct();
    $render = fn (array $content) => pbRenderWidget(['id' => 'w_pt', 'type' => 'widget', 'widget' => 'product-tabs', 'content' => $content, 'style' => []],
        null, ['source' => 'products', 'model' => ProductTemplate::load($product)]);

    $acc = $render([]);
    expect($acc)->toContain('pb-pt pb-pt--acc')
        ->toContain('data-pb-acc="description"')
        ->toContain('role="heading" aria-level="2"')
        ->toContain('aria-expanded="true" data-pb-acc="description"')
        ->toContain('aria-expanded="false" data-pb-acc="reviews"');

    $tabs = $render(['mobileLayout' => 'tabs']);
    expect($tabs)->not->toContain('data-pb-acc')->not->toContain('pb-pt--acc')->toContain('role="tablist"');
});

test('the sticky mobile buy bar is rendered once, only for the product of the page', function () {
    $product = ProductTemplate::load(ptProduct());
    $atc = fn (array $content = [], string $id = 'w_atc') => pbRenderWidget(['id' => $id, 'type' => 'widget', 'widget' => 'add-to-cart',
        'content' => $content + ['target' => ['type' => 'all']], 'style' => []], null, ['source' => 'products', 'model' => $product]);

    // کارت/دکمه‌ی محصولی که محصولِ صفحه نیست ⇒ بدون نوار
    expect($atc())->not->toContain('data-pb-buybar');

    request()->attributes->set(ProductTemplate::CURRENT, $product);
    $html = $atc();
    expect($html)->toContain('data-pb-buybar')
        ->toContain('data-pb-buybar-btn')
        // متغیر پیش‌فرض انتخاب است ⇒ قیمت همان متغیر؛ خلاصه برای «پاک کردن انتخاب» = «از کمترین»
        ->toContain('۳٬۴۵۰٬۰۰۰ تومان')
        ->toContain('data-summary="از ۳٬۴۵۰٬۰۰۰ تومان"');
    // یک نوار در هر صفحه
    expect($atc([], 'w_atc_2'))->not->toContain('data-pb-buybar');

    request()->attributes->remove('pb_buybar');
    expect($atc(['stickyMobile' => false], 'w_atc_3'))->not->toContain('data-pb-buybar');
});
