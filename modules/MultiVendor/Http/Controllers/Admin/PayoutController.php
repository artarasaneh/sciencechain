<?php

namespace Modules\MultiVendor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\VendorPayout;
use Modules\MultiVendor\Services\PayoutService;

class PayoutController extends Controller
{
    public function __construct(private readonly PayoutService $payoutService) {}

    /** لیست درخواست‌های تسویه */
    public function index(Request $request): View
    {
        $query = VendorPayout::with('vendor')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('requested_at');

        $payouts = $query->paginate(20);

        $counts = VendorPayout::selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')->pluck('cnt', 'status');

        return view('multi-vendor::admin.payouts.index', compact('payouts', 'counts'));
    }

    /** تایید و پردازش تسویه */
    public function process(Request $request, VendorPayout $payout): RedirectResponse
    {
        $request->validate([
            'reference_number' => 'required|string|max:100',
            'notes'            => 'nullable|string|max:500',
        ]);

        $this->payoutService->processPayout(
            $payout,
            auth()->id(),
            $request->reference_number,
            $request->notes,
        );

        return back()->with('success', 'تسویه تکمیل شد و به فروشنده واریز گردید.');
    }

    /** رد تسویه */
    public function fail(Request $request, VendorPayout $payout): RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $this->payoutService->failPayout($payout, $request->reason, auth()->id());

        return back()->with('success', 'تسویه رد شد و مبلغ به موجودی فروشنده برگشت.');
    }
}
