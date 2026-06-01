<?php

namespace Modules\MultiVendor\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Vendor $vendor */
        $vendor  = $request->attributes->get('vendor');
        $reviews = $vendor->reviews()->with('user')->latest()->paginate(20);

        return view('multi-vendor::vendor.reviews.index', compact('reviews', 'vendor'));
    }
}
