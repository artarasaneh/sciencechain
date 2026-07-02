<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;

/**
 * پنل فروشنده — مدیریت نمایش عمومی محصولات خودش (کدام‌ها در /products دیده شوند).
 */
class SiteProductController extends Controller
{
    public function index(Request $request, AggSite $site): View
    {
        $this->authorizeOwner($request, $site);

        $products = $site->rawProducts()->latest()->paginate(20);

        return view('aggregator::seller.sites.products', compact('site', 'products'));
    }

    public function toggleVisibility(Request $request, AggSite $site, AggRawProduct $product): RedirectResponse
    {
        $this->authorizeOwner($request, $site);
        abort_unless($product->agg_site_id === $site->id, 404);

        $product->toggleVisibility();

        return back()->with('success', $product->is_visible ? 'محصول عمومی شد.' : 'محصول از نمایش عمومی خارج شد.');
    }

    private function authorizeOwner(Request $request, AggSite $site): void
    {
        abort_unless($site->user_id === $request->user()->id, 403);
    }
}
