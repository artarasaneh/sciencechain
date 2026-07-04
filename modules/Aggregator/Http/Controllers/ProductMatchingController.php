<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggCanonicalProduct;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\MatchingService;

/**
 * پنل فروشنده — پیشنهادهای تطبیق خودکار + جستجوی دستی canonical product برای
 * درخواست اتصال (بخش ۲.C این فاز).
 */
class ProductMatchingController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService)
    {
    }

    public function show(Request $request, AggSite $site, AggRawProduct $product): View
    {
        $this->authorizeOwner($request, $site, $product);

        $suggestions   = $product->canonical_product_id ? collect() : $this->matchingService->suggestionsFor($product);
        $searchQuery   = trim((string) $request->get('q', ''));
        $searchResults = $searchQuery !== '' ? $this->matchingService->search($searchQuery) : collect();

        return view('aggregator::seller.products.matching', compact('site', 'product', 'suggestions', 'searchQuery', 'searchResults'));
    }

    public function requestMerge(Request $request, AggSite $site, AggRawProduct $product): RedirectResponse
    {
        $this->authorizeOwner($request, $site, $product);
        abort_if($product->canonical_product_id !== null, 422, 'این محصول قبلاً به یک canonical product متصل است.');

        $validated = $request->validate([
            'canonical_product_id' => 'required|integer|exists:agg_canonical_products,id',
            'confidence_score'     => 'nullable|integer|min:0|max:100',
        ]);

        $canonical = AggCanonicalProduct::findOrFail($validated['canonical_product_id']);

        $this->matchingService->requestMerge($product, $canonical, $request->user(), $validated['confidence_score'] ?? null);

        return redirect()
            ->route('aggregator.sites.products.index', $site)
            ->with('success', 'درخواست اتصال ثبت شد و برای تایید فروشنده مقصد ارسال شد.');
    }

    private function authorizeOwner(Request $request, AggSite $site, AggRawProduct $product): void
    {
        abort_unless($site->user_id === $request->user()->id, 403);
        abort_unless($product->agg_site_id === $site->id, 404);
    }
}
