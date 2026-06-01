<?php

namespace Modules\MultiVendor\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\MultiVendor\Models\Vendor;
use Symfony\Component\HttpFoundation\Response;

/** فقط برای vendorهای کاملاً تایید و verified شده */
class VendorApprovedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        if (! $vendor?->is_verified) {
            return redirect()->back()
                ->with('warning', 'این بخش فقط برای فروشندگان تأیید هویت‌شده در دسترس است.');
        }

        return $next($request);
    }
}
