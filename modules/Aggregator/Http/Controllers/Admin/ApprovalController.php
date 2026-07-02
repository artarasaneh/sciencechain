<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;

/**
 * صفحه ادمین برای مشاهده و تایید/رد سایت‌ها (همه وضعیت‌ها، نه فقط در انتظار بررسی).
 */
class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status');

        $sites = AggSite::with('user')
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = AggSite::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');

        return view('aggregator::admin.approvals.index', compact('sites', 'counts'));
    }

    public function show(Request $request, AggSite $site): View
    {
        $site->load('user');

        $productsCount = $site->rawProducts()->count();
        $products       = $site->rawProducts()->latest()->paginate(20)->withQueryString();

        return view('aggregator::admin.approvals.show', compact('site', 'productsCount', 'products'));
    }

    public function approve(AggSite $site): RedirectResponse
    {
        $site->update(['status' => 'active']);

        return redirect()->route('admin.aggregator.sites.index')->with('success', 'سایت تایید و فعال شد.');
    }

    public function reject(Request $request, AggSite $site): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $site->update([
            'status'           => 'rejected',
            'rejection_reason' => $validated['reason'],
        ]);

        return redirect()->route('admin.aggregator.sites.index')->with('success', 'سایت رد شد.');
    }

    /** تغییر نمایش عمومی یک محصول توسط ادمین — مستقل از تصمیم فروشنده */
    public function toggleProductVisibility(AggSite $site, AggRawProduct $product): RedirectResponse
    {
        abort_unless($product->agg_site_id === $site->id, 404);

        $product->toggleVisibility();

        return back()->with('success', $product->is_visible ? 'محصول عمومی شد.' : 'محصول از نمایش عمومی خارج شد.');
    }
}
