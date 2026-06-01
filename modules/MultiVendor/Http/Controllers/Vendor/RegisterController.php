<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Services\VendorService;

class RegisterController extends Controller
{
    public function __construct(private readonly VendorService $vendorService) {}

    /** فرم ثبت‌نام فروشنده */
    public function showForm(): View
    {
        return view('multi-vendor::vendor.register');
    }

    /** پردازش ثبت‌نام */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_name'         => 'required|string|max:100',
            'description'       => 'nullable|string',
            'short_description' => 'nullable|string|max:300',
            'phone'             => 'required|string|max:20',
            'email'             => 'nullable|email|max:191',
            'address'           => 'nullable|string|max:500',
            'documents'         => 'nullable|array',
            'documents.*'       => 'file|max:5120|mimes:pdf,jpg,jpeg,png',
        ]);

        try {
            $this->vendorService->register(auth()->id(), $data);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('vendor.pending')
            ->with('success', 'درخواست فروشندگی شما ثبت شد. پس از تایید ادمین فعال می‌شود.');
    }
}
