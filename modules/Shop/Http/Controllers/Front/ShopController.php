<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;

class ShopController extends Controller
{
    /** لیست محصولات با فیلتر */
    public function index(Request $request): View
    {
        $query = Product::with(['mainImage', 'variations'])
            ->where('status', 'published')
            ->whereNotNull('published_at');

        // فیلتر دسته‌بندی
        $category = null;
        if ($slug = $request->query('category')) {
            $category = ProductCategory::where('slug', $slug)->where('is_active', true)->first();
            if ($category) {
                $query->whereHas('categories', fn ($q) => $q->where('product_categories.id', $category->id));
            }
        }

        // جستجو
        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                                       ->orWhere('short_description', 'like', "%{$search}%")
                                       ->orWhere('sku', 'like', "%{$search}%"));
        }

        // فیلتر فقط موجود
        if ($request->boolean('in_stock')) {
            $query->where(fn ($q) => $q->where('stock', '>', 0)
                                       ->orWhereHas('variations', fn ($v) => $v->where('stock', '>', 0)));
        }

        // مرتب‌سازی
        match ($request->query('sort', 'newest')) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular'    => $query->orderByDesc('is_featured')->orderByDesc('id'),
            default      => $query->orderByDesc('published_at'),
        };

        $products   = $query->paginate(12)->withQueryString();
        $categories = ProductCategory::whereNull('parent_id')->where('is_active', true)
                        ->withCount(['products' => fn ($q) => $q->where('status', 'published')])
                        ->orderBy('order_column')
                        ->get();

        return view('shop::front.shop.index', compact('products', 'categories', 'category'));
    }

    /** صفحه محصول */
    public function show(string $slug): View
    {
        $product = Product::with([
            'images',
            'mainImage',
            'variations' => fn ($q) => $q->where('is_active', true),
            'categories',
            'attributeLinks.attribute.values',
        ])
        ->where('slug', $slug)
        ->where('status', 'published')
        ->firstOrFail();

        // افزایش شمارنده بازدید
        $product->increment('views_count');

        // محصولات مشابه از همان دسته
        $related = Product::with('mainImage')
            ->where('status', 'published')
            ->where('id', '!=', $product->id)
            ->whereHas('categories', fn ($q) =>
                $q->whereIn('product_categories.id', $product->categories->pluck('id'))
            )
            ->limit(4)
            ->get();

        return view('shop::front.shop.show', compact('product', 'related'));
    }
}
