<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggMergeRequest;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\MatchingService;

/**
 * پنل فروشنده — درخواست‌های اتصال که مقصدشان یکی از canonical productهایی
 * است که این فروشنده (به‌عنوان first-mover) ایجاد کرده — تایید/رد مالک،
 * قدم اول از گردش کار دو-تاییدی (بخش ۲.D).
 */
class MergeRequestController extends Controller
{
    public function __construct(private readonly MatchingService $matchingService)
    {
    }

    public function index(Request $request): View
    {
        $mySiteIds = AggSite::where('user_id', $request->user()->id)->pluck('id');

        $mergeRequests = AggMergeRequest::with(['rawProduct.site', 'canonicalProduct'])
            ->whereHas('canonicalProduct', fn ($q) => $q->whereIn('created_by_agg_site_id', $mySiteIds))
            ->latest()
            ->paginate(20);

        return view('aggregator::seller.merge-requests.index', compact('mergeRequests'));
    }

    public function approve(Request $request, AggMergeRequest $mergeRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $mergeRequest);
        abort_unless($mergeRequest->status === 'pending_owner_approval', 422);

        $this->matchingService->ownerApprove($mergeRequest, $request->user());

        return back()->with('success', 'درخواست تایید شد و برای بررسی نهایی ادمین ارسال شد.');
    }

    public function reject(Request $request, AggMergeRequest $mergeRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $mergeRequest);
        abort_unless($mergeRequest->status === 'pending_owner_approval', 422);

        $this->matchingService->ownerReject($mergeRequest, $request->user());

        return back()->with('success', 'درخواست رد شد.');
    }

    private function authorizeOwner(Request $request, AggMergeRequest $mergeRequest): void
    {
        $ownerUserId = $mergeRequest->canonicalProduct->createdByAggSite?->user_id;

        abort_unless($ownerUserId !== null && $ownerUserId === $request->user()->id, 403);
    }
}
