<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;

class DashboardController extends Controller
{
    public function __construct(private readonly CommissionService $commissionService) {}

    /** صفحه اصلی پنل فروشنده */
    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        return view('multi-vendor::vendor.dashboard', [
            'vendor'           => $vendor,
            'availableBalance' => $this->commissionService->getAvailableBalance($vendor),
            'pendingBalance'   => $this->commissionService->getPendingBalance($vendor),
        ]);
    }

    /** صفحه انتظار برای تایید */
    public function pending(): View
    {
        return view('multi-vendor::vendor.pending');
    }

    /** صفحه حساب معلق/رد شده */
    public function suspended(): View
    {
        return view('multi-vendor::vendor.suspended');
    }
}
