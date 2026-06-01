<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\PayoutService;

class PayoutController extends Controller
{
    public function __construct(
        private readonly PayoutService     $payoutService,
        private readonly CommissionService $commissionService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor  = $request->attributes->get('vendor');
        $payouts = $this->payoutService->getPayoutHistory($vendor);

        $available = $this->commissionService->getAvailableBalance($vendor);
        $minAmount = (int) config('multi-vendor.min_payout_amount', 100_000);

        return view('multi-vendor::vendor.payouts.index',
            compact('payouts', 'available', 'minAmount', 'vendor'));
    }

    /** درخواست تسویه */
    public function store(Request $request): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        try {
            $this->payoutService->requestPayout($vendor);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('vendor.payouts.index')
            ->with('success', 'درخواست تسویه ثبت شد. ادمین در اسرع وقت بررسی خواهد کرد.');
    }
}
