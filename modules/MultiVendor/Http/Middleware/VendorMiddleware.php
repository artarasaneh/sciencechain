<?php

namespace Modules\MultiVendor\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\MultiVendor\Models\Vendor;
use Symfony\Component\HttpFoundation\Response;

/**
 * بررسی می‌کند که کاربر یک vendor فعال دارد
 * vendor object را روی request ست می‌کند
 */
class VendorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $vendor = Vendor::where('user_id', Auth::id())->first();

        if (! $vendor) {
            return redirect()->route('vendor.register')
                ->with('info', 'برای دسترسی به پنل فروشنده، ابتدا ثبت‌نام کنید.');
        }

        if ($vendor->status === Vendor::STATUS_PENDING) {
            return redirect()->route('vendor.pending')
                ->with('info', 'درخواست فروشندگی شما در حال بررسی است.');
        }

        if (in_array($vendor->status, [Vendor::STATUS_SUSPENDED, Vendor::STATUS_REJECTED])) {
            return redirect()->route('vendor.suspended')
                ->with('error', 'حساب فروشنده شما ' . $vendor->statusLabel() . ' است. ' . ($vendor->rejection_reason ?? ''));
        }

        // vendor را روی request و view share کن
        $request->attributes->set('vendor', $vendor);
        view()->share('currentVendor', $vendor);

        return $next($request);
    }
}
