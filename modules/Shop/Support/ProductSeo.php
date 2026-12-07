<?php

namespace Modules\Shop\Support;

use App\Models\Setting;
use App\Support\Money;
use App\Support\SeoExtension;
use App\Support\SeoSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Throwable;

/**
 * سئوی صفحه‌ی محصول و فهرست/دسته‌ی محصول — ۲۰۲۶-۱۲-۰۷.
 *
 * چرا: ویوهای فروشگاه از `frontend.layouts.theme` ارث می‌برند که (برخلاف `frontend.layouts.app`) SEOMeta را چاپ
 * نمی‌کند؛ پس صفحه‌ی محصول نه اسکیمای Product داشت، نه meta description، و «عنوان/توضیحات سئو»ی پنل محصول
 * (`product_metas`) و دسته (`product_categories.meta_*`) هیچ‌جا رندر نمی‌شد. سایت زنده (Botble) هر سه را دارد.
 *
 * - title(): عنوان سئوی دستی، وگرنه عنوان محصول (ویو پسوند نام سایت را می‌گذارد، مثل نوشته‌ها).
 * - description(): توضیح سئوی دستی، وگرنه خلاصه‌ی ۱۶۰ نویسه‌ای توضیح کوتاه/توضیح.
 * - schema(): گره Product در همان `@graph` هسته (App\Support\SeoSchema). قیمت **همان** عددی است که صفحه نشان می‌دهد
 *   (زبان پیش‌فرض: تومان × ۱۰ با کد IRR؛ زبان دوم: دلار با کد USD — App\Support\Money).
 * - applyToProductView()/applyToListingView(): از view composerهای ShopServiceProvider؛ تگ‌ها را در stack «head»
 *   می‌گذارند تا لایوت تم (که توضیح صفحه را از همان stack می‌خواند) توضیح سراسری را جایش نگذارد.
 *
 * ⚠️ واحد قیمت: فروشگاه همه‌جا به تومان حساب می‌کند ولی ISO 4217 «تومان» ندارد. Botble روی سایت زنده عدد تومانی را با
 * `IRR` اعلام می‌کرد (۵۸٬۰۰۰ تومان ⇒ «58000 IRR» یعنی یک‌دهم قیمت واقعی) و روی /en قیمت دلاری را هم با `IRR`
 * («11.6 IRR»). این‌جا عمداً تکرار نشده: ریال = تومان × ۱۰.
 */
class ProductSeo
{
    /** سقف طول توضیح متنی در اسکیما. */
    private const SCHEMA_DESC_MAX = 1000;

    /** حداکثر تعداد تصویر در اسکیما. */
    private const SCHEMA_IMAGES_MAX = 5;

    /**
     * عنوان سئوی محصول (بدون نام سایت).
     *
     * @param  Product  $product
     * @return string
     */
    public static function title(Product $product): string
    {
        return self::clean($product->meta?->meta_title) ?: (string) $product->title;
    }

    /**
     * توضیح سئوی دستیِ محصول ('' = ندارد).
     *
     * @param  Product  $product
     * @return string
     */
    public static function customDescription(Product $product): string
    {
        return self::clean($product->meta?->meta_description);
    }

    /**
     * meta description صفحه‌ی محصول: دستی، وگرنه خلاصه‌ی متن محصول.
     *
     * @param  Product  $product
     * @return string
     */
    public static function description(Product $product): string
    {
        return self::customDescription($product) ?: self::excerpt($product->short_description ?: $product->description);
    }

    /**
     * زمینه‌ی قالب عنوان/توضیحات ماژول سئو برای صفحه‌ی محصول (App\Support\SeoContext).
     *
     * `has_desc`: محصولِ دارای توضیح سئوی دستی نباید با قالب توضیحات ماژول سئو بازنویسی شود.
     *
     * @param  Product  $product
     * @return array<string, mixed>
     */
    public static function context(Product $product): array
    {
        return [
            'title'    => self::title($product),
            'excerpt'  => self::excerpt($product->short_description ?: $product->description),
            'has_desc' => self::customDescription($product) !== '',
        ];
    }

    /**
     * عنوان سئوی فهرست/دسته (بدون نام سایت).
     *
     * @param  ?ProductCategory  $category
     * @param  string  $fallback  عنوان /shop
     * @return string
     */
    public static function categoryTitle(?ProductCategory $category, string $fallback): string
    {
        if ($category === null) {
            return $fallback;
        }

        return self::clean($category->meta_title) ?: (string) $category->name;
    }

    /**
     * meta description دسته: دستی، وگرنه خلاصه‌ی توضیح دسته ('' = هیچ‌کدام ⇒ توضیح سراسری لایوت).
     *
     * @param  ProductCategory  $category
     * @return string
     */
    public static function categoryDescription(ProductCategory $category): string
    {
        return self::clean($category->meta_description) ?: self::excerpt($category->description);
    }

    /**
     * آدرس مطلق تصویر شبکه‌های اجتماعی: تصویر سئوی دستی، وگرنه تصویر اصلی محصول.
     *
     * @param  Product  $product
     * @return string|null
     */
    public static function ogImage(Product $product): ?string
    {
        $custom = self::clean($product->meta?->og_image);
        if ($custom !== '') {
            return preg_match('#^https?://#i', $custom) ? $custom : asset('storage/' . ltrim($custom, '/'));
        }

        return self::imageUrls($product)[0] ?? null;
    }

    /**
     * گره Product برای `@graph`.
     *
     * @param  Product  $product
     * @param  string  $url  آدرس canonical محصول
     * @param  array<string, mixed>  $data  داده‌ی ویو: reviewAvg، reviewCount، vendor، flashEndsAt
     * @return array<string, mixed>
     */
    public static function schema(Product $product, string $url, array $data = []): array
    {
        $node = [
            '@type'       => 'Product',
            '@id'         => $url . '#product',
            'name'        => (string) $product->title,
            'url'         => $url,
            'description' => self::schemaDescription($product),
            'image'       => self::imageUrls($product) ?: null,
            'sku'         => self::clean($product->sku) ?: null,
            'category'    => $product->relationLoaded('categories') ? ($product->categories->last()?->name ?: null) : null,
        ];

        $brand = self::brandName($product);
        if ($brand !== null) {
            $node['brand'] = ['@type' => 'Brand', 'name' => $brand];
        }

        $offer = self::offer($product, $url, $data);
        if ($offer !== null) {
            $node['offers'] = $offer;
        }

        $count = (int) ($data['reviewCount'] ?? 0);
        $avg = (float) ($data['reviewAvg'] ?? 0);
        if ($count > 0 && $avg > 0) {
            $node['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($avg, 1), 'reviewCount' => $count,
                'bestRating' => 5, 'worstRating' => 1];
        }

        return array_filter($node, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * پیشنهاد فروش (Offer) — همان قیمت و واحدی که صفحه نشان می‌دهد؛ null وقتی صفحه قیمت اعلام نمی‌کند
     * (محصولِ قیمت صفر با تنظیم «برای استعلام قیمت تماس بگیرید»).
     *
     * @param  Product  $product
     * @param  string  $url
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function offer(Product $product, string $url, array $data = []): ?array
    {
        $toman = max(0, (int) $product->price);
        $pricedOn = filter_var(Setting::get('bootstrap_theme_shop_single_priced_or_numeric', true), FILTER_VALIDATE_BOOLEAN);
        if ($toman === 0 && ! $pricedOn) {
            return null;
        }

        [$price, $currency] = self::price($product);

        $offer = [
            '@type'         => 'Offer',
            'url'           => $url,
            'price'         => $price,
            'priceCurrency' => $currency,
            'availability'  => 'https://schema.org/' . self::availability($product),
            'itemCondition' => 'https://schema.org/NewCondition',
        ];

        // پایان حراج فلش فعال (ماژول FlashSale) — بدون آن priceValidUntil عمداً نیست: Botble «فردا» را می‌گذاشت که در
        // HTML کش‌شده (PageCache) زود به گذشته می‌رفت و هشدار سرچ کنسول می‌ساخت
        $ends = $data['flashEndsAt'] ?? null;
        if (is_int($ends) && $ends > time()) {
            $offer['priceValidUntil'] = date('Y-m-d', $ends);
        }

        $vendor = $data['vendor'] ?? null;
        if (is_object($vendor) && trim((string) ($vendor->shop_name ?? '')) !== '') {
            $offer['seller'] = array_filter(['@type' => 'Organization', 'name' => (string) $vendor->shop_name,
                'url' => method_exists($vendor, 'shopUrl') ? $vendor->shopUrl() : null]);
        }

        return $offer;
    }

    /**
     * قیمت و کد ارز اسکیما در زبان جاری.
     *
     * @param  Product  $product
     * @return array{0: int|float, 1: string}
     */
    public static function price(Product $product): array
    {
        if (class_exists(Money::class) && Money::showsUsd()) {
            $usd = Money::usd((float) $product->price, $product->price_usd !== null ? (float) $product->price_usd : null);

            return [round($usd, Money::usdDecimals($usd)), 'USD'];
        }

        return [max(0, (int) $product->price) * 10, 'IRR'];
    }

    /**
     * اعمال روی صفحه‌ی محصول (view composer «shop::front.shop.show»).
     *
     * @param  View  $view
     * @param  string  $url  آدرس canonical محصول
     * @return void
     */
    public static function applyToProductView(View $view, string $url): void
    {
        $data = $view->getData();
        $product = $data['product'] ?? null;
        if (! $product instanceof Product || ! self::once('product:' . $product->getKey())) {
            return;
        }

        SeoSchema::add(self::schema($product, $url, $data));
        // BreadcrumbList (سایت زنده دارد) — اگر ویو نوار عنوان با راهنمای مسیر خودش داشته باشد، بعداً جای این را می‌گیرد
        SeoSchema::breadcrumb(self::crumbs($product));

        $tags = ['description' => self::description($product), 'og:type' => 'product', 'og:image' => self::ogImage($product),
            'robots' => self::robots($product)];
        self::pushHead($view, $tags);
    }

    /**
     * اعمال روی فهرست/دسته (view composer «shop::front.shop.index»): meta description دسته و robots (noindex) آن.
     *
     * @param  View  $view
     * @return void
     */
    public static function applyToListingView(View $view): void
    {
        $category = $view->getData()['category'] ?? null;
        if ($category instanceof ProductCategory && self::once('category:' . $category->getKey())) {
            self::pushHead($view, ['description' => self::categoryDescription($category), 'robots' => self::robots($category)]);
        }
    }

    /**
     * مقدار متای robots محصول/دسته از ماژول سئو (`seo_meta.robots_noindex/robots_nofollow`)، یا null = ایندکس عادی.
     *
     * صفحه‌های فروشگاه SEOMeta::generate() پکیج را چاپ نمی‌کنند، پس SeoMetaService::applyFrontend() روی آن‌ها اثری
     * ندارد و robots همین‌جا به stack «head» می‌رود (۲۰۲۶-۱۲-۰۷: دسته‌ی /category/website که در سایت زنده
     * «noindex, nofollow» است — buysell:import --only=seo-meta آن را از Botble می‌آورد). همان قالب مقدار
     * SeoMetaService::applyFrontend(). صفحه‌ی noindex canonical نمی‌گیرد (App\Support\CanonicalUrl) و از نقشه‌ی سایت
     * هم بیرون می‌ماند (SeoOverrides::sitemapExcludedIds). بدون ماژول سئو ⇒ همیشه null.
     *
     * @param  Model  $model  Product یا ProductCategory
     * @return string|null
     */
    public static function robots(Model $model): ?string
    {
        if (! class_exists(\Modules\Seo\Models\SeoMeta::class) || SeoExtension::get() === null) {
            return null;
        }
        try {
            $meta = \Modules\Seo\Models\SeoMeta::for($model);
        } catch (Throwable) {
            return null;   // جدول seo_meta نیست (ماژول نصب نشده) — صفحه نباید بشکند
        }
        if ($meta === null || (! $meta->robots_noindex && ! $meta->robots_nofollow)) {
            return null;
        }

        return ($meta->robots_noindex ? 'noindex' : 'index') . ', ' . ($meta->robots_nofollow ? 'nofollow' : 'follow');
    }

    /**
     * یک‌بار در هر درخواست: اگر ShopServiceProvider دوباره ثبت شود (تست‌ها، ثبت اجباری ماژول) composer دو بار صدا
     * می‌شود و بدون این نگهبان دو meta description و دو گره Product چاپ می‌شد.
     */
    private static function once(string $key): bool
    {
        $attr = 'product_seo_applied:' . $key;
        if (request()->attributes->has($attr)) {
            return false;
        }
        request()->attributes->set($attr, true);

        return true;
    }

    /**
     * افزودن تگ‌های meta به stack «head» (همان جایی که لایوت تم توضیح صفحه را از آن می‌خواند).
     *
     * @param  View  $view
     * @param  array<string, ?string>  $tags  description | robots | og:*
     * @return void
     */
    private static function pushHead(View $view, array $tags): void
    {
        $html = '';
        foreach ($tags as $name => $content) {
            $content = trim((string) $content);
            if ($content === '') {
                continue;
            }
            $attr = str_starts_with($name, 'og:') ? 'property' : 'name';
            $html .= '<meta ' . $attr . '="' . e($name) . '" content="' . e($content) . '">' . "\n    ";
        }
        if ($html !== '' && method_exists($view, 'getFactory')) {
            $view->getFactory()->startPush('head', $html);
        }
    }

    /**
     * راهنمای مسیر محصول: خانه › فروشگاه › زنجیره‌ی والدهای دسته‌ی اصلی › محصول (قالب App\Support\SeoSchema::breadcrumb).
     *
     * دسته‌ی اصلی = آخرین دسته‌ی محصول (همان `category` اسکیما؛ Botble هم آخری را می‌گیرد).
     *
     * @param  Product  $product
     * @return array<int, array{0: string, 1?: ?string}>
     */
    public static function crumbs(Product $product): array
    {
        $label = fn (string $key, string $fa) => function_exists('t_string') ? t_string($key, $fa) : $fa;
        $crumbs = [[$label('nav.home', 'خانه'), url('/')], [$label('nav.shop', 'فروشگاه'), route('shop.index')]];

        $chain = [];
        $category = $product->relationLoaded('categories') ? $product->categories->last() : $product->categories()->get()->last();
        for ($depth = 0; $category instanceof ProductCategory && $depth < 6; $depth++) { // سقف عمق: حلقه‌ی والد خراب ⇒ بی‌نهایت نه
            array_unshift($chain, [(string) $category->name, \App\Support\Permalinks::productCategoryUrl((string) $category->slug)]);
            $category = $category->parent_id ? $category->parent : null;
        }

        return array_merge($crumbs, $chain, [[(string) $product->title, null]]);
    }

    /**
     * آدرس‌های مطلق تصاویر محصول (اصلی اول).
     *
     * @param  Product  $product
     * @return array<int, string>
     */
    private static function imageUrls(Product $product): array
    {
        $images = $product->relationLoaded('images') ? $product->images : $product->images()->get();
        $main = $product->relationLoaded('mainImage') ? $product->mainImage : $images->firstWhere('is_main', true);
        $paths = collect([$main?->image_path])->merge($images->pluck('image_path'))
            ->filter(fn ($p) => trim((string) $p) !== '')->unique()->take(self::SCHEMA_IMAGES_MAX);

        return $paths->map(fn ($p) => preg_match('#^https?://#i', (string) $p) ? (string) $p : asset('storage/' . ltrim((string) $p, '/')))
            ->values()->all();
    }

    /**
     * توضیح متنی اسکیما: توضیح کوتاه، وگرنه توضیح کامل، وگرنه توضیح سئو.
     *
     * @param  Product  $product
     * @return string
     */
    private static function schemaDescription(Product $product): string
    {
        foreach ([$product->short_description, $product->description] as $html) {
            $text = self::plain($html);
            if ($text !== '') {
                return mb_strlen($text) > self::SCHEMA_DESC_MAX ? rtrim(mb_substr($text, 0, self::SCHEMA_DESC_MAX - 1)) . '…' : $text;
            }
        }

        return self::customDescription($product);
    }

    /**
     * وضعیت موجودی schema.org.
     *
     * @param  Product  $product
     * @return string
     */
    private static function availability(Product $product): string
    {
        return match ((string) $product->stock_status) {
            'on_backorder', 'backorder' => 'BackOrder',
            'preorder', 'pre_order'     => 'PreOrder',
            default                     => $product->isInStock() ? 'InStock' : 'OutOfStock',
        };
    }

    /**
     * نام برند (جدول برند یا ویژگی «برند»)؛ null اگر ندارد.
     *
     * @param  Product  $product
     * @return string|null
     */
    private static function brandName(Product $product): ?string
    {
        if (! $product->relationLoaded('brand') && ! $product->relationLoaded('attributeLinks')) {
            return null; // بدون eager-load کوئری اضافه نزن
        }
        try {
            $name = trim((string) ($product->brandValues()[0]['name'] ?? ''));
        } catch (Throwable) {
            return null;
        }

        return $name !== '' ? $name : null;
    }

    /**
     * خلاصه‌ی متنی برای meta description (سقف ۱۶۰ نویسه، مثل App\Support\SeoContext::excerpt).
     *
     * @param  ?string  $html
     * @param  int  $len
     * @return string
     */
    public static function excerpt(?string $html, int $len = 160): string
    {
        return trim(mb_substr(self::plain($html), 0, $len));
    }

    /**
     * متن ساده‌ی یک‌خطی از HTML.
     *
     * پایان بلوک‌ها (p، li، تیترها، br، …) فاصله می‌شود؛ strip_tags خالی «TemplateSecure» می‌ساخت.
     */
    private static function plain(?string $html): string
    {
        $html = (string) preg_replace('~<(br|hr)\b[^>]*>|</(p|div|li|ul|ol|h[1-6]|tr|td|th|blockquote|section|article)\s*>~i', ' ', (string) $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** رشته‌ی تمیز یک‌خطی ('' برای خالی). */
    private static function clean(mixed $value): string
    {
        return self::plain(is_string($value) ? $value : (string) ($value ?? ''));
    }
}
