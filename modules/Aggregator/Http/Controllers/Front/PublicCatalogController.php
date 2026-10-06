<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Aggregator\Models\AggCategory;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Services\PublicProductListingService;

/**
 * فهرست عمومی محصولات تجمیع‌شده — GET /products.
 * فقط محصولات سایت‌های active که is_visible=true دارند. هر گروه canonical
 * (۲ عضو یا بیشتر) فقط یک ردیف نشان داده می‌شود تا از تکرار جلوگیری شود؛
 * محصولات مستقل یا canonical تک‌عضوی (first-mover) عادی نمایش داده می‌شوند.
 * فاز ۰۷b — سایدبار دسته‌بندی (سطح‌بالا، بدون highlight) + فیلتر قیمت/
 * مرتب‌سازی اضافه شد، با همان سرویس مشترک PublicCategoryController
 * (PublicProductListingService) تا رفتار دو صفحه واگرا نشود.
 */
class PublicCatalogController extends Controller
{
    public function __construct(private readonly PublicProductListingService $listingService)
    {
    }

    public function index(Request $request): View
    {
        $filters = $this->listingService->filtersFrom($request);

        $query = AggRawProduct::publiclyVisible()
            // بدون slug نمی‌شود لینک ساخت (route() پرتاب استثنا می‌کند) — چنین
            // رکوردهایی معمولاً باقیمانده‌ی قبل از اضافه‌شدن ستون slug هستند
            ->whereNotNull('slug')
            ->with(['site', 'canonicalProduct']);

        $products = $this->listingService->paginate($query, $filters, $request);

        return view('aggregator::front.products.index', [
            'products'      => $products,
            'category'      => null,
            'children'      => collect(),
            'topCategories' => AggCategory::roots()->ordered()->get(),
            'priceMin'      => $filters['price_min'],
            'priceMax'      => $filters['price_max'],
            'sort'          => $filters['sort'],
        ]);
    }

    /**
     * فاز ۰۸ — نقطه‌ی ورود homepage، برای زمانی که Shop غیرفعال است و
     * Aggregator باید محتوای صفحه اصلی را رندر کند (به‌جای HomeController).
     *
     * فاز ۰۸b — query خودش را دارد، جدا از index()'s پاژینیت‌شده: همان قانون
     * visibility/de-duplication، بدون فیلتر قیمت/مرتب‌سازی کاربر، ۲۰ محصول
     * آخر (created_at نزولی)، بدون صفحه‌بندی. عمداً دو مسیر کد جدا نگه
     * داشته شده تا تغییر آینده در یکی، دیگری را تحت تأثیر قرار ندهد.
     */
    public function homepage(Request $request): View
    {
        $query = AggRawProduct::publiclyVisible()
            ->whereNotNull('slug')
            ->with(['site', 'canonicalProduct']);

        $products = $this->listingService->latest($query, 20);

        return view('aggregator::front.products.homepage', [
            'products'      => $products,
            'topCategories' => AggCategory::roots()->ordered()->get(),
        ]);
    }
}
