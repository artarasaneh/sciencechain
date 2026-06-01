<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    /**
     * نمایش لیست محصولات فروشگاه با فیلتر دسته‌بندی، مرتب‌سازی و جستجو
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        // دریافت پارامترهای فیلتر از request
        $categorySlug    = $request->input('category');
        $sort            = $request->input('sort', 'newest');
        $searchQuery     = $request->input('q');

        // پیدا کردن دسته‌بندی جاری بر اساس slug
        $currentCategory = null;
        if ($categorySlug) {
            $currentCategory = ProductCategory::where('slug', $categorySlug)->first();
        }

        // شروع query پایه — فقط محصولات فعال
        $query = Product::active()->with('category');

        // فیلتر بر اساس دسته‌بندی
        if ($currentCategory) {
            $query->where('category_id', $currentCategory->id);
        }

        // جستجو در عنوان و توضیحات محصول
        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('title', 'LIKE', "%{$searchQuery}%")
                  ->orWhere('description', 'LIKE', "%{$searchQuery}%");
            });
        }

        // مرتب‌سازی بر اساس گزینه انتخابی
        match ($sort) {
            'price_asc'  => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default      => $query->latest(),
        };

        // محاسبه تعداد کل نتایج قبل از صفحه‌بندی
        $totalCount = $query->count();

        // صفحه‌بندی با ۱۶ آیتم در هر صفحه
        $products = $query->paginate(16)->appends($request->query());

        // دریافت تمام دسته‌بندی‌های موجود برای نمایش در sidebar
        $categories = ProductCategory::with('products')->orderBy('name')->get();

        return view('frontend.shop.index', compact(
            'products',
            'categories',
            'currentCategory',
            'totalCount',
            'sort',
            'searchQuery',
            'categorySlug',
        ));
    }
}
