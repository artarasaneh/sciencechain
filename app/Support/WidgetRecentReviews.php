<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\ProductReview;

/**
 * ابزارک «نقدهای محصول اخیر» — دقیقاً همون مفهوم ویجت Recent Product Reviews
 * ووکامرس: آخرین نظرهای تأییدشده‌ی محصولات، هرکدوم با تصویر و نام محصول (لینک
 * به صفحه‌ی محصول)، ستاره‌های امتیاز همون نظر و «توسط {نویسنده}».
 *
 * Honest Gap (RULES.md ۴.۵): فقط نظرهای `approved` روی محصول منتشرشده (نظر
 * محصول پیش‌نویس/حذف‌شده لینک شکسته می‌ساخت، عیناً قاعده‌ی «آخرین دیدگاه‌ها»)؛
 * بدون نظر تأییدشده فهرست خالیه. صفحه‌ی محصول برای تک‌تک نظرها anchor نداره،
 * پس لینک به خودِ صفحه‌ی محصوله. نویسنده‌ی حذف‌شده ⇒ بدون «توسط ...» (نه نام ساختگی).
 */
class WidgetRecentReviews
{
    /**
     * @param array{count?:int|string} $opts
     * @return Collection<int, array{id:int, title:string, image:string, url:string, rating:int, author:?string}>
     */
    public static function build(array $opts = []): Collection
    {
        $count = max(1, min(50, (int) ($opts['count'] ?? 10)));
        $hasShowRoute = Route::has('shop.show');

        return ProductReview::approved()
            ->whereHas('product', fn ($q) => $q->where('status', 'published')->whereNotNull('published_at'))
            ->with(['product', 'user:id,name'])
            ->latest()
            ->orderByDesc('id')
            ->take($count)
            ->get()
            ->map(fn (ProductReview $review) => [
                'id'     => $review->id,
                'title'  => $review->product->title,
                'image'  => $review->product->main_image_url,
                'url'    => $hasShowRoute ? route('shop.show', $review->product->slug) : '#',
                'rating' => max(0, min(5, (int) $review->rating)),
                'author' => $review->user?->name,
            ]);
    }
}
