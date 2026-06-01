<?php

namespace Modules\MultiVendor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\CommissionService;
use Modules\MultiVendor\Services\VendorService;

class VendorController extends Controller
{
    public function __construct(
        private readonly VendorService    $vendorService,
        private readonly CommissionService $commissionService,
    ) {}

    /** لیست فروشندگان با فیلتر */
    public function index(Request $request): View
    {
        $query = Vendor::with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $s) => $q->where('shop_name', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")))
            ->latest();

        $vendors = $query->paginate(20);

        $counts = Vendor::selectRaw('status, COUNT(*) as cnt')->groupBy('status')
            ->pluck('cnt', 'status');

        return view('multi-vendor::admin.vendors.index', compact('vendors', 'counts'));
    }

    /** جزئیات و گزارش یک فروشنده */
    public function show(Vendor $vendor): View
    {
        $vendor->load('user', 'reviews');

        $stats = [
            'available_balance' => $this->commissionService->getAvailableBalance($vendor),
            'pending_balance'   => $this->commissionService->getPendingBalance($vendor),
            'paid_balance'      => $this->commissionService->getPaidBalance($vendor),
        ];

        $recentCommissions = $vendor->commissions()->with('order')->latest()->limit(10)->get();
        $recentPayouts     = $vendor->payouts()->latest()->limit(5)->get();

        return view('multi-vendor::admin.vendors.show',
            compact('vendor', 'stats', 'recentCommissions', 'recentPayouts'));
    }

    /** فرم ویرایش فروشنده توسط ادمین */
    public function edit(Vendor $vendor): View
    {
        return view('multi-vendor::admin.vendors.edit', compact('vendor'));
    }

    /** ذخیره تغییرات ادمین */
    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validate([
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'payout_method'   => 'nullable|in:bank_transfer,wallet',
            'admin_notes'     => 'nullable|string|max:500',
        ]);

        $vendor->update($validated);

        return redirect()->route('admin.vendors.show', $vendor)->with('success', 'اطلاعات فروشنده بروزرسانی شد.');
    }

    /** تایید فروشنده */
    public function approve(Vendor $vendor): RedirectResponse
    {
        $this->vendorService->approve($vendor);

        return redirect()->route('admin.vendors.show', $vendor)
            ->with('success', "فروشنده {$vendor->shop_name} تایید و فعال شد.");
    }

    /** رد فروشنده */
    public function reject(Request $request, Vendor $vendor): RedirectResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $this->vendorService->reject($vendor, $request->reason);

        return redirect()->route('admin.vendors.show', $vendor)
            ->with('success', 'فروشنده رد شد.');
    }

    /** معلق کردن فروشنده */
    public function suspend(Request $request, Vendor $vendor): RedirectResponse
    {
        $this->vendorService->suspend($vendor, $request->reason ?? '');

        return redirect()->route('admin.vendors.show', $vendor)
            ->with('success', 'حساب فروشنده معلق شد.');
    }

    /** بازفعال‌سازی فروشنده معلق */
    public function reactivate(Vendor $vendor): RedirectResponse
    {
        $this->vendorService->reactivate($vendor);

        return redirect()->route('admin.vendors.show', $vendor)
            ->with('success', 'حساب فروشنده مجدداً فعال شد.');
    }
}
