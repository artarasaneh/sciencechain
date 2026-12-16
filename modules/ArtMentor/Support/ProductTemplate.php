<?php

namespace Modules\ArtMentor\Support;

use App\Models\Page;
use App\Support\SeoSchema;
use App\Support\ShopTemplateSettings;
use Modules\Shop\Models\Product;

/**
 * «قالب تک‌محصول (آرت‌منتور)» — ۲۰۲۶-۱۲-۰۸. همه‌ی منطق مشترک بین صفحه‌ی محصول سایت و کانواس ویرایشگر.
 *
 * ▓▓ نقشه‌ی فایل‌های این قابلیت ▓▓
 * - انتخاب قالب: App\Support\ShopTemplateSettings (کاستومایزر «فروشگاه ‹ تنظیمات برای هر نوشته» ‹ «قالب تک‌محصول»)
 * - رندر سایت: Modules\Shop\Http\Controllers\Front\ShopController::show() ⇒ artmentor::single-product
 * - کانواس: PageRenderer::boot()/PageBuilderController::canvasFrame() — همان view و همان رکورد محصول
 * - ویجت‌ها: Resources/views/widgets/product-*.blade.php (+ add-to-cart: انتخاب متغیر، post-content: توضیحات)
 * - پنل: Resources/views/partials/widget-settings/product-*.blade.php؛ JS: Resources/js/widgets/product-*.js
 * - runtime سایت: public/js/artmentor/product.js + public/css/artmentor/product.css
 *
 * قاعده‌ی کاربر: کانواس = صفحه‌ی منتشرشده. برگه‌ی قالب «محصول جاری» ندارد، پس در کانواس (و اگر برگه‌ی قالب
 * مستقیم باز شود) یک محصول واقعی منتشرشده به‌جای آن می‌نشیند — همان کاری که «پیش‌نمایش با» المنتور می‌کند؛
 * هیچ داده‌ی ساختگی‌ای نشان داده نمی‌شود.
 */
class ProductTemplate
{
    /** ویجت‌هایی که فقط با «محصول جاری» معنا دارند — برگه‌ای که یکی از این‌ها را دارد قالب محصول است. */
    public const PRODUCT_WIDGETS = [
        'product-images', 'product-price', 'product-rating', 'product-stock',
        'product-meta', 'product-tabs', 'product-attributes',
    ];

    /** کلید محصول جاری در request attributes (هم‌ارز `pb_current_post` قالب تک‌نوشته). */
    public const CURRENT = 'pb_current_product';

    /**
     * آیا ماژول فروشگاه در دسترس است؟
     *
     * @return bool
     */
    public static function available(): bool
    {
        return class_exists(Product::class) && module_active('shop');
    }

    /**
     * محصولی که ویجت‌ها نشان می‌دهند: محصول حلقه/صفحه، وگرنه محصول جاری درخواست، وگرنه محصول پیش‌نمایش.
     *
     * @param  array|null  $loopRecord
     * @return Product|null
     */
    public static function product(?array $loopRecord): ?Product
    {
        if (! self::available()) {
            return null;
        }
        if (($loopRecord['source'] ?? '') === 'products' && ($loopRecord['model'] ?? null) instanceof Product) {
            return $loopRecord['model'];
        }
        $current = request()->attributes->get(self::CURRENT);

        return $current instanceof Product ? $current : self::previewProduct();
    }

    /**
     * محصول جاری این درخواست (صفحه‌ی محصول یا پیش‌نمایش قالب)، یا null — مرجع «محصولات مرتبط» بی‌مرجع.
     *
     * @return Product|null
     */
    public static function current(): ?Product
    {
        $current = request()->attributes->get(self::CURRENT);

        return $current instanceof Product ? $current : null;
    }

    /**
     * محصول پیش‌نمایش برگه‌ی قالب: کامل‌ترین محصول منتشرشده (متغیر، تصویر، دیدگاه) تا همه‌ی حالت‌های ویجت‌ها
     * در ویرایشگر دیده شوند. یک‌بار در هر درخواست.
     *
     * @return Product|null
     */
    public static function previewProduct(): ?Product
    {
        if (! self::available()) {
            return null;
        }
        $attrs = request()->attributes;
        if ($attrs->has('pb_preview_product')) {
            return $attrs->get('pb_preview_product');
        }
        try {
            $product = Product::published()
                ->withCount([
                    'variations as pb_var_count' => fn ($q) => $q->where('is_active', true),
                    'images as pb_img_count',
                    'reviews as pb_rev_count' => fn ($q) => $q->where('status', 'approved'),
                ])
                ->orderByDesc('pb_var_count')
                ->orderByDesc('pb_img_count')
                ->orderByDesc('pb_rev_count')
                ->orderByDesc('published_at')
                ->first();
            $product = $product ? self::load($product) : null;
        } catch (\Throwable) {
            $product = null; // جدول‌های فروشگاه هنوز migrate نشده‌اند
        }
        $attrs->set('pb_preview_product', $product);

        return $product;
    }

    /**
     * رابطه‌هایی که ویجت‌های محصول لازم دارند (یک‌جا، بدون N+1).
     *
     * @param  Product  $product
     * @return Product
     */
    public static function load(Product $product): Product
    {
        $product->loadMissing([
            'images', 'mainImage', 'categories', 'tags',
            'variations' => fn ($q) => $q->where('is_active', true),
            'attributeLinks.attribute.values',
        ]);
        if (\Illuminate\Support\Facades\Schema::hasTable('brands') && \Illuminate\Support\Facades\Schema::hasColumn('products', 'brand_id')) {
            $product->loadMissing('brand');
        }

        return $product;
    }

    /**
     * آیا این برگه قالب محصول است (انتخاب‌شده در کاستومایزر، یا دارای ویجت مخصوص محصول)؟
     *
     * @param  Page  $page
     * @param  array|null  $containers  درخت در حافظه‌ی ویرایشگر (کانواس)؛ null ⇒ نسخه‌ی ذخیره‌شده
     * @return bool
     */
    public static function isTemplate(Page $page, ?array $containers = null): bool
    {
        if (! self::available()) {
            return false;
        }

        return ShopTemplateSettings::isSingleTemplate($page)
            || self::containsAny($containers ?? ($page->config['containers'] ?? []), self::PRODUCT_WIDGETS);
    }

    /**
     * رکورد حلقه‌ی برگه‌ی قالب محصول (کانواس / دیدن مستقیم برگه) با محصول پیش‌نمایش.
     *
     * @param  Page  $page
     * @param  array|null  $containers  درخت در حافظه‌ی ویرایشگر (کانواس)
     * @return array|null  null ⇒ برگه‌ی عادی
     */
    public static function recordFor(Page $page, ?array $containers = null): ?array
    {
        if (! self::isTemplate($page, $containers) || ($product = self::previewProduct()) === null) {
            return null;
        }
        // مسیر راهنمای محصول فقط برای قالبِ انتخاب‌شده (= صفحه‌ی محصول سایت)؛ برگه‌ی عادی‌ای که ویجت محصول دارد
        // مسیر خودش را نگه می‌دارد (PageSeo) — وگرنه کانواس و صفحه‌ی منتشرشده‌ی آن برگه دو مسیر متفاوت نشان می‌دادند
        self::prepare($product, ShopTemplateSettings::isSingleTemplate($page));

        return ['source' => 'products', 'model' => $product];
    }

    /**
     * زمینه‌ی درخواست برای رندر ویجت‌ها با این محصول: محصول جاری (برای «محصولات مرتبط») و راهنمای مسیر
     * (ویجت «بردکرامب» همان آرایه‌ی BreadcrumbList را رندر می‌کند). صفحه‌ی محصول سایت همین را از composer
     * سئوی فروشگاه می‌گیرد؛ کانواس از این‌جا ⇒ هر دو یکسان.
     *
     * @param  Product  $product
     * @param  bool  $crumbs  مسیر راهنمای محصول هم تنظیم شود (فقط قالب انتخاب‌شده)
     * @return void
     */
    public static function prepare(Product $product, bool $crumbs = true): void
    {
        request()->attributes->set(self::CURRENT, $product);
        if ($crumbs && SeoSchema::crumbs() === [] && class_exists(\Modules\Shop\Support\ProductSeo::class)) {
            SeoSchema::breadcrumb(\Modules\Shop\Support\ProductSeo::crumbs($product));
        }
    }

    /**
     * آیا قالب امتیاز/دیدگاه را نشان می‌دهد؟ (aggregateRating اسکیما فقط وقتی امتیاز روی صفحه دیده می‌شود —
     * راهنمای داده‌ی ساختاریافته‌ی گوگل.)
     *
     * @param  Page  $page
     * @return bool
     */
    public static function showsRating(Page $page): bool
    {
        $found = false;
        self::walk($page->config['containers'] ?? [], function (array $node) use (&$found) {
            $w = $node['widget'] ?? '';
            if ($w === 'product-rating' || ($w === 'product-tabs' && ($node['content']['showReviews'] ?? true))) {
                $found = true;
            }
        });

        return $found;
    }

    /**
     * داده‌ی اضافه‌ی view برای composer سئوی فروشگاه (ProductSeo::schema): امتیاز فقط وقتی قالب آن را نشان می‌دهد.
     *
     * @param  Page  $page
     * @param  Product  $product
     * @return array<string, mixed>
     */
    public static function viewData(Page $page, Product $product): array
    {
        if (! self::showsRating($page)) {
            return [];
        }
        $rating = self::rating($product);

        return ['reviewAvg' => $rating['avg'], 'reviewCount' => $rating['count']];
    }

    /**
     * میانگین و تعداد دیدگاه‌های تأییدشده.
     *
     * @param  Product  $product
     * @return array{avg: float, count: int}
     */
    public static function rating(Product $product): array
    {
        $key = 'pb_product_rating_' . $product->getKey();
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $row = $product->reviews()->where('status', 'approved')->selectRaw('COUNT(*) as c, AVG(rating) as a')->first();
            $attrs->set($key, ['avg' => round((float) ($row->a ?? 0), 2), 'count' => (int) ($row->c ?? 0)]);
        }

        return $attrs->get($key);
    }

    /**
     * عدد با ارقام فارسی و جداکننده‌ی هزارگان «٬»؛ منبع واحد: App\Support\Price (هم‌ارز money()/fa() در product.js).
     *
     * @param  int|float|null  $n
     * @return string
     */
    public static function number($n): string
    {
        return \App\Support\Price::number($n);
    }

    /**
     * قیمت با واحد، ارقام فارسی (۲۰۲۶-۱۲-۰۸: یکدست با امتیاز و موجودی همین صفحه؛ رقم لاتین در متن فارسی
     * و بازه‌ی «690,000 – 730,000» در RTL برعکس خوانده می‌شد).
     *
     * @param  int|float|null  $amount
     * @return string
     */
    public static function money($amount): string
    {
        return \App\Support\Price::format($amount);
    }

    /**
     * واحد پول فروشگاه.
     *
     * @return string
     */
    public static function currency(): string
    {
        return \App\Support\Price::currency();
    }

    /**
     * وضعیت هر مقدار هر ویژگی با توجه به انتخاب ویژگی‌های دیگر (هم‌ارز refresh() در product.js):
     * exists = متغیر فعالی با این مقدار و بقیه‌ی انتخاب‌ها هست؛ inStock = دست‌کم یکی از آن‌ها موجود است.
     * مقداری که exists ندارد در دراپ‌داون غیرفعال می‌شود (ترکیبی که فروشگاه ندارد).
     *
     * @param  array<int, array<string, mixed>>  $data  خروجی variationsData()
     * @param  array<string, array<string, ?string>>  $groups  خروجی variationGroups()
     * @param  array<string, string>  $sel  انتخاب فعلی [ویژگی => مقدار]
     * @return array<string, array<string, array{exists: bool, inStock: bool}>>
     */
    public static function optionStates(array $data, array $groups, array $sel): array
    {
        $out = [];
        foreach ($groups as $name => $values) {
            $others = $sel;
            unset($others[$name]);
            foreach (array_keys($values) as $value) {
                $exists = false;
                $inStock = false;
                foreach ($data as $v) {
                    $attrs = (array) $v['attrs'];
                    if (array_key_exists($name, $attrs) && (string) $attrs[$name] !== (string) $value) {
                        continue;
                    }
                    foreach ($others as $k => $ov) {
                        if (array_key_exists($k, $attrs) && (string) $attrs[$k] !== (string) $ov) {
                            continue 2;
                        }
                    }
                    $exists = true;
                    $inStock = $inStock || (bool) $v['inStock'];
                }
                $out[$name][(string) $value] = ['exists' => $exists, 'inStock' => $inStock];
            }
        }

        return $out;
    }

    /**
     * گروه‌های ویژگی متغیرها: [نام ویژگی => [مقدار => کد رنگ|null]] به ترتیب ظهور.
     *
     * @param  Product  $product
     * @return array<string, array<string, ?string>>
     */
    public static function variationGroups(Product $product): array
    {
        $colors = [];
        foreach ($product->attributeLinks as $link) {
            foreach ($link->attribute?->values ?? [] as $v) {
                if (! empty($v->color_code)) {
                    $colors[(string) $link->attribute->name][(string) $v->value] = (string) $v->color_code;
                }
            }
        }
        $groups = [];
        foreach ($product->variations->where('is_active', true) as $var) {
            foreach ((array) $var->attributes as $name => $value) {
                $groups[(string) $name][(string) $value] = $colors[(string) $name][(string) $value] ?? null;
            }
        }

        return $groups;
    }

    /**
     * داده‌ی متغیرها برای runtime (انتخاب متغیر ⇒ قیمت/موجودی/تصویر/شناسه‌ی کالا).
     *
     * @param  Product  $product
     * @return array<int, array<string, mixed>>
     */
    public static function variationsData(Product $product): array
    {
        return $product->variations->where('is_active', true)->map(function ($v) {
            $images = collect((array) ($v->images ?? []))->filter()->map(fn ($p) => asset('storage/' . ltrim((string) $p, '/')))->values()->all();

            return [
                'id'      => (int) $v->id,
                'attrs'   => (object) array_map('strval', (array) $v->attributes),
                'price'   => (int) $v->price,
                'compare' => (int) ($v->compare_price ?? 0),
                'inStock' => $v->isInStock(),
                'stock'   => $v->manage_stock ? (int) $v->stock : null,
                'sku'     => (string) ($v->sku ?? ''),
                'images'  => $images,
                'default' => (bool) $v->is_default,
            ];
        })->values()->all();
    }

    /**
     * ردیف‌های «اطلاعات تکمیلی» (هم‌ارز additional_information ووکامرس): ویژگی‌های محصول با مقدارهایش،
     * و در صورت خواستن وزن و ابعاد.
     *
     * @param  Product  $product
     * @param  bool  $weight
     * @param  bool  $dimensions
     * @return array<int, array{0: string, 1: string}>  [عنوان، مقدار]
     */
    public static function attributeRows(Product $product, bool $weight = true, bool $dimensions = true): array
    {
        $fa = fn ($n) => \App\Support\JalaliDate::faDigits(rtrim(rtrim(number_format((float) $n, 3, '٫', ''), '0'), '٫'));
        $rows = [];
        foreach ($product->attributeLinks as $link) {
            $attr = $link->attribute;
            if (! $attr) {
                continue;
            }
            $ids = array_map('intval', (array) $link->value_ids);
            $values = $attr->values->filter(fn ($v) => in_array((int) $v->id, $ids, true))->pluck('value')->map(fn ($v) => (string) $v)->all();
            if ($values) {
                $rows[] = [(string) $attr->name, implode('، ', $values)];
            }
        }
        if ($weight && (float) $product->weight > 0) {
            $rows[] = ['وزن', $fa($product->weight) . ' کیلوگرم'];
        }
        $dim = is_array($product->dimensions) ? $product->dimensions : [];
        $parts = array_values(array_filter([$dim['length'] ?? null, $dim['width'] ?? null, $dim['height'] ?? null], fn ($v) => is_numeric($v) && (float) $v > 0));
        if ($dimensions && $parts) {
            $rows[] = ['ابعاد', implode(' × ', array_map($fa, $parts)) . ' سانتی‌متر'];
        }

        return $rows;
    }

    /**
     * آیا در درخت کانتینرها یکی از این ویجت‌ها هست؟
     *
     * @param  array  $containers
     * @param  string[]  $types
     * @return bool
     */
    private static function containsAny(array $containers, array $types): bool
    {
        $found = false;
        self::walk($containers, function (array $node) use (&$found, $types) {
            if (in_array($node['widget'] ?? '', $types, true)) {
                $found = true;
            }
        });

        return $found;
    }

    /**
     * پیمایش همه‌ی گره‌های درخت.
     *
     * @param  array  $nodes
     * @param  callable(array): void  $fn
     * @return void
     */
    private static function walk(array $nodes, callable $fn): void
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            $fn($node);
            if (! empty($node['children']) && is_array($node['children'])) {
                self::walk($node['children'], $fn);
            }
        }
    }
}
