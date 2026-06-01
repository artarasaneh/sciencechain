<?php

namespace Modules\MultiVendor\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\MultiVendor\Models\Vendor;
use Modules\Shop\Models\Product;

class VendorShopController extends Controller
{
    /** صفحه عمومی فروشگاه فروشنده */
    public function show(Request $request, string $slug): View
    {
        $vendor = Vendor::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $query = Product::where('seller_id', $vendor->user_id)
            ->where('status', 'published')
            ->with(['mainImage', 'categories']);

        if ($search = $request->query('q')) {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($category = $request->query('category')) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $category));
        }

        $sortMap = [
            'newest'    => ['created_at', 'desc'],
            'oldest'    => ['created_at', 'asc'],
            'price_asc' => ['price', 'asc'],
            'price_desc'=> ['price', 'desc'],
        ];

        [$sortField, $sortDir] = $sortMap[$request->query('sort', 'newest')] ?? ['created_at', 'desc'];
        $query->orderBy($sortField, $sortDir);

        $products = $query->paginate(24);

        $reviews = $vendor->reviews()->approved()->with('user')->latest()->limit(5)->get();

        return view('multi-vendor::front.shop', compact('vendor', 'products', 'reviews'));
    }
}
