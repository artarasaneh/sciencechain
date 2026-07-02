<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * صفحه‌ی عمومی محصول تجمیع‌شده — GET /products/{slug}.
 * فقط محصولات سایت‌های تایید‌شده (status = active) نمایش داده می‌شوند؛ بقیه 404.
 */
class PublicProductController extends Controller
{
    public function show(string $slug): View
    {
        $product = AggRawProduct::publiclyVisible()
            ->with('site')
            ->where('slug', $slug)
            ->firstOrFail();

        return view('aggregator::front.products.show', compact('product'));
    }
}
