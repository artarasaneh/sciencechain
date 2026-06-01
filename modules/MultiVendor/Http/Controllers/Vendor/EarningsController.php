<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\PayoutService;

class EarningsController extends Controller
{
    public function __construct(
        private readonly CommissionService $commissionService,
        private readonly PayoutService     $payoutService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        $commissions = $vendor->commissions()
            ->with('order')
            ->latest()
            ->paginate(30);

        $summary = [
            'available' => $this->commissionService->getAvailableBalance($vendor),
            'pending'   => $this->commissionService->getPendingBalance($vendor),
            'paid'      => $this->commissionService->getPaidBalance($vendor),
            'total_paid'=> $this->payoutService->getTotalPaid($vendor),
        ];

        return view('multi-vendor::vendor.earnings.index', compact('commissions', 'summary', 'vendor'));
    }
}
