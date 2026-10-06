<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    /**
     * تغییر گروهی نمایش عمومی — فقط برای محصولات همان سایتی که فروشنده مالک آن است.
     * اگر حتی یک شناسه محصول متعلق به سایت دیگری باشد، کل درخواست رد می‌شود (403).
     */
    public function bulkUpdateVisibility(Request $request, AggSite $site): RedirectResponse
    {
        $this->authorizeOwner($request, $site);

        $validated = $request->validate([
            'product_ids'   => 'required|array|min:1',
            'product_ids.*' => 'integer',
            'visible'       => 'required|boolean',
        ]);

        $ids = array_unique($validated['product_ids']);

        $ownedCount = AggRawProduct::whereIn('id', $ids)->where('agg_site_id', $site->id)->count();
        abort_unless($ownedCount === count($ids), 403);

        $updated = DB::transaction(
            fn () => AggRawProduct::whereIn('id', $ids)
                ->where('agg_site_id', $site->id)
                ->update(['is_visible' => $validated['visible']]),
        );

        $message = $validated['visible']
            ? "{$updated} محصول عمومی شد."
            : "{$updated} محصول از نمایش عمومی خارج شد.";

        return back()->with('success', $message);
    }

    private function authorizeOwner(Request $request, AggSite $site): void
    {
        abort_unless($site->user_id === $request->user()->id, 403);
    }
}
