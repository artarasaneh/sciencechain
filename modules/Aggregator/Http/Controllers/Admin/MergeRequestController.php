<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggMergeRequest;
use Modules\Aggregator\Services\MatchingService;

/**
 * پنل ادمین — بررسی نهایی merge requestها (قدم دوم گردش کار دو-تاییدی)،
 * مقایسه‌ی کنار-هم محصول درخواست‌دهنده با canonical product مقصد، و لغو
 * اتصال (un-merge) هر زمان برای اتصال‌های تایید‌شده.
 */
class MergeRequestController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->get('status', 'pending_admin_approval');

        $mergeRequests = AggMergeRequest::with(['rawProduct.site', 'canonicalProduct.createdByAggSite'])
            ->when($status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('aggregator::admin.merge-requests.index', compact('mergeRequests', 'status'));
    }

    public function approve(AggMergeRequest $mergeRequest): RedirectResponse
    {
        abort_unless($mergeRequest->status === 'pending_admin_approval', 422);

        $this->matchingService->adminApprove($mergeRequest, request()->user());

        return back()->with('success', 'درخواست تایید و محصولات به هم متصل شدند.');
    }

    public function reject(Request $request, AggMergeRequest $mergeRequest): RedirectResponse
    {
        abort_unless($mergeRequest->status === 'pending_admin_approval', 422);

        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $this->matchingService->adminReject($mergeRequest, $request->user(), $validated['reason']);

        return back()->with('success', 'درخواست رد شد.');
    }

    public function unlink(AggMergeRequest $mergeRequest): RedirectResponse
    {
        abort_unless($mergeRequest->status === 'approved', 422);

        $this->matchingService->unlink($mergeRequest);

        return back()->with('success', 'اتصال لغو شد — محصول دوباره مستقل نمایش داده می‌شود.');
    }
}
