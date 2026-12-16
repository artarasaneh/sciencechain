<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductAttribute;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Support\CatalogExclusions;

class ShopController extends Controller
{
    /**
     * صفحه‌ی دسته‌بندی محصول (/product-category/{slug}) — همان لیست فیلترشده‌ی index
     */
    public function category(Request $request, string $slug): View|RedirectResponse
    {
        $request->query->set('category', $slug);

        return $this->index($request);
    }

    /** لیست محصولات با فیلتر */
    public function index(Request $request): View|RedirectResponse
    {
        // آدرس قدیمی /shop?category=x (بدون فیلتر دیگر) → 301 به آدرس دسته‌بندی جدید
        if ($request->routeIs('shop.index') && $request->filled('category') && count($request->query()) === 1) {
            return redirect()->route('shop.category', $request->query('category'), 301);
        }

        $query = Product::with(['mainImage', 'images', 'variations', 'categories', 'attributeLinks.attribute.values'])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->published()
            ->whereNotNull('published_at');
        if ($this->brandsAvailable()) { $query->with('brand'); } // جدول برند بعد از migration

        // فیلتر دسته‌بندی
        $category = null;
        if ($slug = $request->query('category')) {
            $category = ProductCategory::where('slug', $slug)->where('is_active', true)->first();
            if ($category) {
                $query->whereHas('categories', fn ($q) => $q->where('product_categories.id', $category->id));
            }
        }

        // فیلتر برند: ?brand=slug (جدول brands)
        if ($this->brandsAvailable() && ($brandSlug = $request->query('brand'))) {
            $brandId = \Modules\Shop\Models\Brand::where('slug', $brandSlug)->where('is_active', true)->value('id');
            $query->where('brand_id', $brandId ?: 0);
        }

        // جستجو
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                                       ->orWhere('short_description', 'like', "%{$search}%")
                                       ->orWhere('sku', 'like', "%{$search}%"));
        }

        // فیلتر فقط موجود
        if ($request->boolean('in_stock')) {
            $query->where(fn ($q) => $q->where('stock', '>', 0)
                                       ->orWhereHas('variations', fn ($v) => $v->where('stock', '>', 0)));
        }

        // فیلتر حداقل امتیاز: ?min_rating=1-5 (ابزارک «فیلتر محصولات بر
        // اساس امتیاز»). عمداً having('rating_avg', ...) نشد — paginate()
        // برای شمارش کل، کوئری رو توی یک subquery «select count(*) from
        // (...) as aggregate_table» می‌پیچه که دیگه هیچ ستونی جز count
        // نداره؛ SQLite (برخلاف MySQL) روی having بدون GROUP BY توی این
        // حالت خطای «HAVING clause on a non-aggregate query» می‌ده (دقیقاً
        // همون کلاس باگِ قبلاً پیداشده‌ی having()/withCount در این پروژه).
        // عیناً همون subquery همبسته‌ی واقعیِ sort=top-rated (چند خط
        // پایین‌تر) اینجا هم به‌عنوان یک whereRaw پرتابل استفاده شد.
        if ($minRating = (int) $request->query('min_rating', 0)) {
            $minRating = max(1, min(5, $minRating));
            $query->whereRaw(
                '(select coalesce(avg(pr.rating), 0) from product_reviews pr where pr.product_id = products.id and pr.status = ?) >= ?',
                ['approved', $minRating]
            );
        }

        // فیلتر بازه‌ی قیمت: ?price_min=/?price_max= (ابزارک «فیلتر
        // محصولات بر اساس قیمت») — روی همون ستون واقعیِ price (نه
        // compare_price)، دقیقاً همون نام پارامتری که ماژول Aggregator
        // (فیلتر محصولات front/products) از قبل برای همین مفهوم استفاده
        // می‌کنه. برخلاف min_rating، price یک ستون معمولیه نه آلیاس
        // withAvg، پس where() ساده مشکلی با paginate() نداره.
        if ($request->filled('price_min')) {
            $query->where('price', '>=', max(0, (int) $request->query('price_min')));
        }
        if ($request->filled('price_max')) {
            $query->where('price', '<=', max(0, (int) $request->query('price_max')));
        }

        // فیلتر ویژگی‌ها (Layered Navigation، مثل ووکامرس): ?attr[شناسه‌ویژگی][]=شناسه‌مقدار
        // بین مقادیرِ یک ویژگی OR (مثلاً رنگ قرمز یا آبی)، بین ویژگی‌های مختلف AND
        // (مثلاً رنگ قرمز و سایز L)، دقیقاً رفتار استاندارد Layered Navigation.
        // ?attr_query[شناسه‌ویژگی]=and (ابزارک «فیلتر کردن محصولات بر اساس صفت» با
        // «نوع جستجو: و»، مثل query_type ووکامرس): محصول باید **همه‌ی** مقادیر
        // انتخاب‌شده‌ی همون ویژگی رو داشته باشه. بدون این پارامتر رفتار قبلی (OR) می‌مونه.
        $attrFilters = array_filter((array) $request->query('attr', []));
        $attrQueryTypes = (array) $request->query('attr_query', []);
        foreach ($attrFilters as $attributeId => $valueIds) {
            $valueIds = array_filter((array) $valueIds, fn ($v) => $v !== '' && $v !== null);
            if (empty($valueIds)) {
                continue;
            }

            if (($attrQueryTypes[$attributeId] ?? 'or') === 'and') {
                foreach ($valueIds as $valueId) {
                    $query->whereHas('attributeLinks', fn ($q) => $q->where('attribute_id', (int) $attributeId)
                        ->whereJsonContains('value_ids', (int) $valueId));
                }
                continue;
            }

            $query->whereHas('attributeLinks', function ($q) use ($attributeId, $valueIds) {
                $q->where('attribute_id', (int) $attributeId)
                  ->where(function ($q2) use ($valueIds) {
                      foreach ($valueIds as $valueId) {
                          $q2->orWhereJsonContains('value_ids', (int) $valueId);
                      }
                  });
            });
        }

        // مرتب‌سازی — پارامتر sort یا «مرتب‌سازی پیش‌فرض» پنل Customizer (فروشگاه ‹ کاتالوگ محصول)
        $sort = (string) $request->query('sort', '');
        if ($sort === '') {
            $sort = (string) \App\Models\Setting::get('bootstrap_theme_shop_catalog_default_sort', 'default');
        }
        $sort = match ($sort) { 'price_asc' => 'price-asc', 'price_desc' => 'price-desc', 'newest', 'default' => 'date-desc', default => $sort };
        match ($sort) {
            'price-asc'     => $query->orderBy('price'),
            'price-desc'    => $query->orderByDesc('price'),
            'popular'       => $query->orderByDesc('is_featured')->orderByDesc('id'),
            'featured'      => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
            'top-rated'     => $query->orderByDesc(\Modules\Shop\Models\ProductReview::selectRaw('COALESCE(AVG(rating), 0)')
                                    ->whereColumn('product_reviews.product_id', 'products.id')->where('status', 'approved'))
                                    ->orderByDesc('published_at'),
            'relevance'     => $request->filled('q')
                                    ? $query->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ['%' . $request->query('q') . '%'])->orderByDesc('published_at')
                                    : $query->orderByDesc('published_at'),
            'date-asc'      => $query->orderBy('published_at'),
            'discount-desc' => $query->orderByRaw('CASE WHEN compare_price > price THEN (compare_price - price) / compare_price ELSE 0 END DESC'),
            'discount-asc'  => $query->orderByRaw('CASE WHEN compare_price > price THEN (compare_price - price) / compare_price ELSE 0 END ASC'),
            'title-asc'     => $query->orderBy('title'),
            'title-desc'    => $query->orderByDesc('title'),
            default         => $query->orderByDesc('published_at'),
        };

        // «تعداد محصولات در هر صفحه» از تنظیمات «فروشگاه ‹ تنظیمات بایگانی» (پنل Customizer)
        $perPage = max(1, min(50, (int) \App\Models\Setting::get('bootstrap_theme_shop_archive_products_per_page', 12)));
        // «کشویی شمارش» — وقتی فعاله، بازدیدکننده می‌تونه با ?per_page= از بین
        // گزینه‌های مجاز (همون‌هایی که دراپ‌داون نشون می‌ده)، تعداد پیش‌فرض رو عوض کنه
        if (filter_var(\App\Models\Setting::get('bootstrap_theme_shop_archive_accordion_dropdown', false), FILTER_VALIDATE_BOOLEAN)) {
            $perPageOptions = array_unique(array_merge([12, 24, 48, 96], [$perPage]));
            $requestedPerPage = (int) $request->query('per_page', 0);
            if (in_array($requestedPerPage, $perPageOptions, true)) {
                $perPage = $requestedPerPage;
            }
        }
        $products   = $query->paginate($perPage)->withQueryString();
        $categories = ProductCategory::whereNull('parent_id')->where('is_active', true)
                        ->withCount(['products' => fn ($q) => $q->published()])
                        ->orderBy('order_column')
                        ->get();

        // فقط ویژگی‌هایی که ادمین صراحتاً «قابل فیلتر» علامت زده در سایدبار نشان داده می‌شوند
        $filterableAttributes = ProductAttribute::with('values')
            ->where('is_filterable', true)
            ->orderBy('order_column')
            ->get();

        // زیردسته‌های دسته‌ی جاری (برای «نمایش زیردسته‌ها» در پنل)
        $subcategories = $category
            ? ProductCategory::where('parent_id', $category->id)->where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->published()])->orderBy('order_column')->get()
            : collect();

        return view('shop::front.shop.index', compact(
            'products', 'categories', 'category', 'filterableAttributes', 'attrFilters', 'subcategories', 'sort'
        ));
    }

    /** صفحه محصول */
    public function show(string $slug): View|RedirectResponse
    {
        // عمداً نه `published()`: محصولی که ماژولش (آموزش) آن را در صفحه‌ی خودش می‌فروشد باید پیدا شود
        // تا به همان صفحه ۳۰۱ بگیرد، نه ۴۰۴
        $product = Product::with([
            'images',
            'mainImage',
            'variations' => fn ($q) => $q->where('is_active', true),
            'categories',
            'attributeLinks.attribute.values',
        ])
        ->where('slug', $slug)
        ->where('status', 'published')
        ->when($this->brandsAvailable(), fn ($q) => $q->with('brand'))
        ->firstOrFail();

        if (CatalogExclusions::hides($product)) {
            $moduleUrl = CatalogExclusions::urlFor($product);
            abort_if($moduleUrl === null, 404);

            return redirect()->to($moduleUrl, 301);
        }

        // افزایش شمارنده بازدید
        $product->increment('views_count');

        // محصولات مشابه از همان دسته
        $related = Product::with('mainImage')
            ->published()
            ->where('id', '!=', $product->id)
            ->whereHas('categories', fn ($q) =>
                $q->whereIn('product_categories.id', $product->categories->pluck('id'))
            )
            ->limit(4)
            ->get();

        // «اخیراً مشاهده‌شده»: شناسه‌ی آخرین محصولات دیده‌شده در سشن (بدون خودِ محصول فعلی در خروجی)
        $seen = array_values(array_unique(array_merge([$product->id], (array) session('bs_recent_products', []))));
        session(['bs_recent_products' => array_slice($seen, 0, 12)]);
        $recentIds = array_values(array_diff($seen, [$product->id]));
        $recent = $recentIds === []
            ? collect()
            : Product::with('mainImage')->published()->whereIn('id', $recentIds)->get()
                ->sortBy(fn ($p) => array_search($p->id, $recentIds))->take(4)->values();

        // «بینندگان زنده»: تعداد بینندگان فعال (بدون خودِ بازدیدکننده‌ی فعلی) و تعداد افزودن به سبد در ۷ روز اخیر
        $liveViewers = count($this->activeViewers($product->id));
        $liveCartAdds = (int) \Modules\Shop\Models\CartItem::where('product_id', $product->id)
            ->where('created_at', '>=', now()->subDays(7))->distinct()->count('cart_id');

        // «شمارش معکوس»: پایان حراج فلش فعلیِ این محصول (ماژول FlashSale)؛ بدون حراج فعال = null
        $flashEndsAt = null;
        if (class_exists(\Modules\FlashSale\Models\FlashSale::class) && \Modules\FlashSale\Models\FlashSale::isModuleInstalled()) {
            $flashEndsAt = \Modules\FlashSale\Models\FlashSale::currentlyActive()
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->first()?->ends_at?->getTimestamp();
        }

        // پرسش و پاسخ مشتریان (فقط تأییدشده‌ها). قبل از اجرای migration جدول وجود ندارد → خالی
        try {
            $questions = \Modules\Shop\Models\ProductQuestion::approved()->where('product_id', $product->id)->latest()->limit(30)->get();
        } catch (\Throwable) {
            $questions = collect();
        }

        // ۲۰۲۶-۱۲-۰۸ — «قالب تک‌محصول (آرت‌منتور)»: اگر در کاستومایزر برگه‌ای انتخاب شده، محصول با همان برگه نمایش
        // داده می‌شود؛ ویجت‌های محصول مقدارشان را از همین محصول می‌گیرند (Modules\ArtMentor\Support\ProductTemplate)
        $templatePage = \App\Support\ShopTemplateSettings::singleTemplatePage();
        if ($templatePage !== null && class_exists(\Modules\ArtMentor\Support\ProductTemplate::class)) {
            \Modules\ArtMentor\Support\ProductTemplate::load($product);

            return view('artmentor::single-product', ['page' => $templatePage]
                + compact('product', 'related', 'recent', 'liveViewers', 'liveCartAdds', 'flashEndsAt', 'questions')
                + \Modules\ArtMentor\Support\ProductTemplate::viewData($templatePage, $product));
        }

        return view('shop::front.shop.show', compact('product', 'related', 'recent', 'liveViewers', 'liveCartAdds', 'flashEndsAt', 'questions'));
    }

    /**
     * ضربان «بینندگان زنده» — بازدیدکننده‌ی فعلی را ثبت می‌کند و تعداد بینندگان فعال ۶۰ ثانیه‌ی اخیر را برمی‌گرداند.
     */
    public function viewing(Request $request, Product $product): \Illuminate\Http\JsonResponse
    {
        $viewers = $this->activeViewers($product->id);
        $viewers[$request->session()->getId()] = time();
        \Illuminate\Support\Facades\Cache::put('shop:viewers:' . $product->id, $viewers, 300);

        return response()->json(['count' => count($viewers)]);
    }

    /**
     * بینندگان فعال یک محصول (شناسه‌ی سشن ← آخرین ضربان) در ۶۰ ثانیه‌ی اخیر.
     *
     * @return array<string,int>
     */
    private function activeViewers(int $productId): array
    {
        $all = (array) \Illuminate\Support\Facades\Cache::get('shop:viewers:' . $productId, []);
        $cut = time() - 60;

        return array_filter($all, fn ($t) => (int) $t >= $cut);
    }

    /** آیا جدول برندها (migration) وجود دارد؟ — تا قبل از migration سایت خطا ندهد */
    private function brandsAvailable(): bool
    {
        static $ok = null;

        return $ok ??= \Illuminate\Support\Facades\Schema::hasTable('brands') && \Illuminate\Support\Facades\Schema::hasColumn('products', 'brand_id');
    }
}
