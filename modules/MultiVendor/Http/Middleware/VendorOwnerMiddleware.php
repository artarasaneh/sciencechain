<?php

namespace Modules\MultiVendor\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\MultiVendor\Models\Vendor;
use Symfony\Component\HttpFoundation\Response;

/**
 * بررسی می‌کند که منبع درخواست‌شده متعلق به vendor فعلی است
 * نام route parameter باید 'product' یا 'order' باشد
 */
class VendorOwnerMiddleware
{
    public function handle(Request $request, Closure $next, string $resourceType = 'product'): Response
    {
        /** @var Vendor $vendor */
        $vendor = $request->attributes->get('vendor');

        if (! $vendor) {
            abort(403);
        }

        $resource = $request->route($resourceType);

        if (! $resource) {
            return $next($request);
        }

        $isOwner = match ($resourceType) {
            'product' => (int) $resource->seller_id === (int) $vendor->user_id,
            'order'   => (int) $resource->vendor_id === (int) $vendor->id,
            default   => false,
        };

        if (! $isOwner) {
            abort(403, 'این منبع متعلق به شما نیست.');
        }

        return $next($request);
    }
}
