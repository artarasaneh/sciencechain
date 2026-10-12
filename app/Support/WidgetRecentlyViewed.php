<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فهرست محصولات اخیراً مشاهده‌شده» — به‌جای ساختن یک ردیاب
 * موازی، عیناً همون سازوکار واقعیِ از‌قبل‌موجودِ بخش «اخیراً مشاهده‌شده»ی
 * صفحه‌ی تک‌محصول رو reuse می‌کنه: کلید سشن `bs_recent_products`
 * (آرایه‌ی شناسه‌ی محصول، جدیدترین اول، سقف ۱۲ تا) که
 * `Modules\Shop\Http\Controllers\Front\ShopController::show()` از قبل
 * برای هر بازدیدکننده‌ای (مهمان یا وارد‌شده، بدون نیاز به DB) پر
 * می‌کنه. این ابزارک فقط همون داده‌ی واقعی رو برای یک widget-zone
 * دلخواه (نه فقط صفحه‌ی تک‌محصول) می‌خونه.
 */
class WidgetRecentlyViewed
{
    /**
     * @param array{count?:int|string} $opts
     * @return Collection<int, array{id:int, title:string, image:string, price:string, url:string}>
     */
    public static function build(array $opts = []): Collection
    {
        $count = max(1, (int) ($opts['count'] ?? 10));

        $ids = array_map('intval', (array) session('bs_recent_products', []));
        if ($ids === []) {
            return collect();
        }

        // عیناً همون گیت واقعیِ ShopController::show() برای $recent
        // (فقط status=published، بدون چک جداگانه‌ی published_at — تا
        // دقیقاً همون چیزی که در صفحه‌ی تک‌محصول دیده می‌شه اینجا هم
        // دیده بشه، نه یک گیت سخت‌گیرانه‌تر تازه).
        $hasShowRoute = Route::has('shop.show');

        return Product::where('status', 'published')
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->take($count)
            ->values()
            ->map(fn (Product $product) => [
                'id'    => $product->id,
                'title' => $product->title,
                'image' => $product->main_image_url,
                'price' => $product->formatted_price,
                'url'   => $hasShowRoute ? route('shop.show', $product->slug) : '#',
            ]);
    }
}
