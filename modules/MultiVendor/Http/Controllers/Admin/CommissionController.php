<?php

namespace Modules\MultiVendor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\CommissionRule;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Models\VendorCommission;
use Modules\MultiVendor\Services\CommissionService;

class CommissionController extends Controller
{
    public function __construct(private readonly CommissionService $commissionService) {}

    /** لیست کمیسیون‌ها */
    public function index(Request $request): View
    {
        $query = VendorCommission::with(['vendor', 'order'])
            ->when($request->vendor_id, fn ($q, $v) => $q->where('vendor_id', $v))
            ->when($request->status,    fn ($q, $s) => $q->where('status', $s))
            ->latest();

        $commissions = $query->paginate(30);

        $vendors = Vendor::active()->orderBy('shop_name')->get(['id', 'shop_name']);
        $rules   = CommissionRule::orderByDesc('priority')->get();

        return view('multi-vendor::admin.commissions.index', compact('commissions', 'vendors', 'rules'));
    }

    /** آزادسازی دستی کمیسیون‌های سررسید */
    public function clearDue(): \Illuminate\Http\RedirectResponse
    {
        $count = $this->commissionService->clearDueCommissions();

        return back()->with('success', "{$count} کمیسیون آزادسازی شد.");
    }

    /** ذخیره قانون کمیسیون جدید */
    public function storeRule(Request $request): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:100',
            'type'         => 'required|in:global,vendor,category,product',
            'reference_id' => 'nullable|integer',
            'rate'         => 'required|numeric|min:0|max:100',
            'priority'     => 'required|integer|min:0|max:100',
        ]);

        CommissionRule::create($validated + ['is_active' => true]);

        return back()->with('success', 'قانون کمیسیون ذخیره شد.');
    }

    /** حذف قانون کمیسیون */
    public function destroyRule(CommissionRule $rule): \Illuminate\Http\RedirectResponse
    {
        $rule->delete();

        return back()->with('success', 'قانون حذف شد.');
    }
}
