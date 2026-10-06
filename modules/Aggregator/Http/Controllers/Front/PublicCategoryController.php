<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Aggregator\Models\AggCategory;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Services\PublicProductListingService;

/**
 * فاز ۰۷ — صفحه‌ی عمومی بروز محصولات یک دسته‌بندی (+ زیردسته‌ها) —
 * GET /product-categories/{slug}.
 * دقیقاً همان قانون گروه‌بندی/نماینده/دیدپذیری PublicCatalogController::index
 * را تکرار می‌کند — از فاز ۰۷b به بعد از طریق یک سرویس مشترک
 * (PublicProductListingService)، نه کد تکراری، تا رفتار نمایش بین دو صفحه
 * هرگز ناسازگار نشود.
 */
class PublicCategoryController extends Controller
{
    public function __construct(private readonly PublicProductListingService $listingService)
    {
    }

    public function show(Request $request, string $slug): View
    {
        $category = AggCategory::where('slug', $slug)->firstOrFail();
        $categoryIds = AggCategory::selfAndDescendantIds($category->id);

        $filters = $this->listingService->filtersFrom($request);

        $query = AggRawProduct::publiclyVisible()
            ->whereNotNull('slug')
            ->whereHas('categories', fn ($q) => $q->whereIn('agg_categories.id', $categoryIds))
            ->with(['site', 'canonicalProduct']);

        $products = $this->listingService->paginate($query, $filters, $request);

        // زنجیره‌ی breadcrumb (والدها تا ریشه) — با همان رابطه‌ی parent() که در
        // فاز ۰۶ ساخته شده، نه یک کوئری موازی جدید
        $ancestors = collect();
        for ($node = $category; $node !== null; $node = $node->parent) {
            $ancestors->prepend($node);
        }

        return view('aggregator::front.products.category', [
            'products'  => $products,
            'category'  => $category,
            'ancestors' => $ancestors,
            'children'  => $category->children,
            'priceMin'  => $filters['price_min'],
            'priceMax'  => $filters['price_max'],
            'sort'      => $filters['sort'],
        ]);
    }
}
