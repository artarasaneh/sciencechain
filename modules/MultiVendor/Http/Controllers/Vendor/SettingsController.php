<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\MultiVendor\Services\VendorService;

class SettingsController extends Controller
{
    public function __construct(private readonly VendorService $vendorService) {}

    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        return view('multi-vendor::vendor.settings.index', compact('vendor'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        $data = $request->validate([
            'shop_name'         => 'required|string|max:100',
            'short_description' => 'nullable|string|max:300',
            'description'       => 'nullable|string',
            'phone'             => 'nullable|string|max:20',
            'email'             => 'nullable|email|max:191',
            'website'           => 'nullable|url|max:255',
            'address'           => 'nullable|string|max:500',
            'payout_method'     => 'nullable|in:bank_transfer,wallet',
            'payout_details'    => 'nullable|array',
            'payout_details.iban'       => 'nullable|string|max:30',
            'payout_details.owner_name' => 'nullable|string|max:100',
            'logo'              => 'nullable|image|max:2048',
            'banner'            => 'nullable|image|max:4096',
        ]);

        $this->vendorService->updateSettings($vendor, $data);

        return redirect()->route('vendor.settings.index')->with('success', 'تنظیمات فروشگاه ذخیره شد.');
    }
}
