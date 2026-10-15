<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;

/**
 * ابزارک «محصولات بر اساس لیست امتیاز» — دقیقاً همون مفهوم ویجت Products by
 * Rating ووکامرس: پرامتیازترین محصولات منتشرشده، به ترتیب میانگین نظرهای
 * تأییدشده (عیناً همون subquery ِ `sort=top-rated` در `ShopController::index()`،
 * با همون tie-break ِ `published_at`).
 *
 * Honest Gap (RULES.md ۴.۵) — تفسیر گزارش‌شده، نه حدس: فقط محصولاتی که حداقل یک
 * نظر تأییدشده دارن؛ محصول بدون امتیاز «پرامتیاز» نیست و ستاره‌ی جعلی نمی‌گیره.
 * روی نصب تازه (بدون نظر تأییدشده) فهرست خالیه — عیناً «فیلتر محصولات بر اساس امتیاز».
 */
class WidgetTopRatedProducts
{
    /**
     * @param array{count?:int|string} $opts
     * @return Collection<int, array{id:int, title:string, image:string, price:string, url:string, rating:float}>
     */
    public static function build(array $opts = []): Collection
    {
        $count = max(1, min(50, (int) ($opts['count'] ?? 5)));
        $hasShowRoute = Route::has('shop.show');
        $approved = fn ($q) => $q->where('status', 'approved');

        return Product::where('status', 'published')
            ->whereNotNull('published_at')
            ->whereHas('reviews', $approved)
            ->withAvg(['reviews as rating_avg' => $approved], 'rating')
            ->orderByDesc(ProductReview::selectRaw('COALESCE(AVG(rating), 0)')
                ->whereColumn('product_reviews.product_id', 'products.id')->where('status', 'approved'))
            ->orderByDesc('published_at')
            ->take($count)
            ->get()
            ->map(fn (Product $product) => [
                'id'     => $product->id,
                'title'  => $product->title,
                'image'  => $product->main_image_url,
                'price'  => $product->formatted_price,
                'url'    => $hasShowRoute ? route('shop.show', $product->slug) : '#',
                'rating' => round((float) $product->rating_avg, 1),
            ]);
    }
}
