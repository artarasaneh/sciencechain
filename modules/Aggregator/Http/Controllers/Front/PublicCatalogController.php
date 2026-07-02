<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * فهرست عمومی محصولات تجمیع‌شده — GET /products.
 * فقط محصولات سایت‌های active که is_visible=true دارند.
 */
class PublicCatalogController extends Controller
{
    public function index(): View
    {
        $products = AggRawProduct::publiclyVisible()
            ->with('site')
            ->latest()
            ->paginate(24);

        return view('aggregator::front.products.index', compact('products'));
    }
}
