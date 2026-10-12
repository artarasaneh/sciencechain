<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فیلتر محصولات بر اساس امتیاز» — دقیقاً مثل ویجت Filter
 * Products by Rating خودِ ووکامرس: لینک‌های «۵ ستاره و بالاتر» تا «۱
 * ستاره و بالاتر»، هرکدوم به `route('shop.index', ['min_rating'=>N])`
 * (با حفظ بقیه‌ی پارامترهای فیلتر فعلی روی همون صفحه). فیلتر واقعی
 * سمت `ShopController::index()` اعمال می‌شه (ستون `rating_avg`، از قبل
 * با `withAvg` محاسبه می‌شه) — بدون کوئری موازی.
 *
 * Honest Gap (RULES.md ۴.۵): فقط سطوحی که واقعاً حداقل یک محصول
 * منتشرشده دارن نشون داده می‌شن — دقیقاً همون قاعده‌ی «ابر برچسب»/
 * «دسته‌ها» برای اصطلاح‌های خالی. روی یک نصب تازه (بدون نظر تأییدشده‌ی
 * واقعی روی هیچ محصولی) این ابزارک کاملاً خالی رندر می‌شه، نه
 * placeholder جعلی.
 */
class WidgetProductRatingFilter
{
    /**
     * @return Collection<int, array{rating:int, count:int, active:bool, url:string}>
     */
    public static function build(): Collection
    {
        // شمارش با بوکت‌کردن توی PHP (نه having() روی ستون آلیاس rating_avg)
        // چون paginate()/count() کوئری رو توی یک subquery بدون ستون دیگه
        // می‌پیچن و SQLite روی having بدون GROUP BY اونجا خطا می‌ده —
        // دقیقاً همون کلاس باگی که توی ShopController::index() هم پیدا
        // و با whereRaw رفع شد؛ اینجا با fetch یک‌باره کاملاً دور زده می‌شه.
        $products = Product::where('status', 'published')
            ->whereNotNull('published_at')
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->get();

        $currentMinRating = (int) request()->query('min_rating', 0);
        $otherParams = request()->except('min_rating', 'page');
        $hasRoute = Route::has('shop.index');

        $tiers = collect();
        for ($rating = 5; $rating >= 1; $rating--) {
            $count = $products->filter(fn ($p) => $p->rating_avg !== null && (float) $p->rating_avg >= $rating)->count();
            if ($count === 0) {
                continue;
            }

            $tiers->push([
                'rating' => $rating,
                'count'  => $count,
                'active' => $currentMinRating === $rating,
                'url'    => $hasRoute ? route('shop.index', array_merge($otherParams, ['min_rating' => $rating])) : '#',
            ]);
        }

        return $tiers;
    }
}
