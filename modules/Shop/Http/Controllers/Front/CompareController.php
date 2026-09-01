<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Product;

class CompareController extends Controller
{
    private const SESSION_KEY = 'compare_products';
    private const MAX_ITEMS = 4;

    /** @return View */
    public function index(): View
    {
        $ids = session(self::SESSION_KEY, []);

        $products = Product::with(['mainImage', 'categories'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $product) => array_search($product->id, $ids))
            ->values();

        return view('shop::front.compare.index', compact('products'));
    }

    /**
     * افزودن/حذف یک محصول از لیست مقایسه (toggle)
     *
     * @return RedirectResponse|JsonResponse
     */
    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $ids = session(self::SESSION_KEY, []);

        if (in_array($product->id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$product->id]));
            $added = false;
            $message = 'محصول از لیست مقایسه حذف شد.';
        } elseif (count($ids) >= self::MAX_ITEMS) {
            $message = 'حداکثر ' . self::MAX_ITEMS . ' محصول را می‌توان با هم مقایسه کرد.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        } else {
            $ids[] = $product->id;
            $added = true;
            $message = 'محصول به لیست مقایسه اضافه شد.';
        }

        session([self::SESSION_KEY => $ids]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'added' => $added, 'count' => count($ids), 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    /**
     * حذف یک محصول از لیست مقایسه
     */
    public function remove(Product $product): RedirectResponse
    {
        $ids = session(self::SESSION_KEY, []);
        session([self::SESSION_KEY => array_values(array_diff($ids, [$product->id]))]);

        return back()->with('success', 'محصول از لیست مقایسه حذف شد.');
    }

    /**
     * خالی کردن کامل لیست مقایسه
     */
    public function clear(): RedirectResponse
    {
        session()->forget(self::SESSION_KEY);

        return redirect()->route('shop.compare.index')->with('success', 'لیست مقایسه پاک شد.');
    }
}
