<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فهرست محصولات» — دقیقاً مثل ویجت Products خودِ ووکامرس (معادل
 * ماژول Shop این پروژه): فهرست واقعی `Modules\Shop\Models\Product` با
 * فیلتر «نمایش» (همه/برجسته/فروش ویژه)، «مرتب‌سازی بر اساس»
 * (تاریخ/قیمت/تصادفی/فروش ویژه) + «ترتیب» (نزولی/صعودی)، و ۲ چک‌باکس
 * («مخفی کردن محصولات رایگان»/«نمایش محصولات مخفی») — هیچ معیار جعلی،
 * همه از روی ستون/اسکوپ‌های واقعیِ همون مدلی که `ShopController::index`
 * خودش استفاده می‌کنه (RULES.md ۴.۵):
 *
 * - «محصولات برجسته» ⇒ ستون واقعی `is_featured` (`scopeFeatured`).
 * - «محصولات در فروش ویژه» ⇒ `compare_price` ست‌شده و از `price` بزرگ‌تره
 *   (`scopeOnSale`) — هیچ ستون/فلگ جداگانه‌ای به اسم «فروش ویژه» وجود
 *   نداره؛ دقیقاً همون چیزی که در صفحه‌ی فروشگاه واقعی به‌عنوان تخفیف
 *   نشون داده می‌شه.
 * - مرتب‌سازی «فروش ویژه» ⇒ عیناً همون فرمول واقعیِ `ShopController::index`
 *   برای `sort=discount-desc/asc` (درصد تخفیف).
 * - «نمایش محصولات مخفی»: تفسیر گزارش‌شده (نه حدس) — این پروژه ستون/
 *   وضعیت جداگانه‌ای به اسم «مخفی» نداره؛ تنها گیت واقعیِ «قابل‌مشاهده
 *   برای عموم» در `ShopController::index` دقیقاً `status=published` +
 *   `published_at` ست‌شده است. پس وقتی این چک‌باکس خاموشه (پیش‌فرض)،
 *   همون گیت واقعی اعمال می‌شه؛ وقتی روشنه، محصولات draft/archived هم
 *   نشون داده می‌شن (یعنی «مخفی» = «غیر published»، نه یک مفهوم ساختگی).
 * - «مخفی کردن محصولات رایگان» ⇒ ستون جداگانه نداره؛ `price == 0`.
 */
class WidgetProductsList
{
    /**
     * @param array{count?:int|string, display?:string, sortBy?:string, order?:string, hideFree?:bool, showHidden?:bool} $opts
     * @return Collection<int, array{id:int, title:string, image:string, price:string, url:string}>
     */
    public static function build(array $opts = []): Collection
    {
        $count      = max(1, (int) ($opts['count'] ?? 5));
        $display    = $opts['display'] ?? 'all';
        $sortBy     = $opts['sortBy'] ?? 'date';
        $order      = ($opts['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $hideFree   = (bool) ($opts['hideFree'] ?? false);
        $showHidden = (bool) ($opts['showHidden'] ?? false);

        $query = Product::query();

        if (! $showHidden) {
            $query->where('status', 'published')->whereNotNull('published_at');
        }

        if ($display === 'featured') {
            $query->featured();
        } elseif ($display === 'sale') {
            $query->onSale();
        }

        if ($hideFree) {
            $query->where('price', '>', 0);
        }

        match ($sortBy) {
            'price'  => $query->orderBy('price', $order),
            'random' => $query->inRandomOrder(),
            // همون فرمول واقعیِ ShopController::index برای sort=discount-desc/asc،
            // با یک رفع باگ دیالکتی اضافه: ضرب در ۱.۰ لازمه چون SQLite (محیط
            // تست این پروژه) تقسیم عدد صحیح/عدد صحیح رو truncate می‌کنه (نتیجه
            // همیشه ۰ می‌شه، ترتیب واقعی گم می‌شه)؛ MySQL (production) خودش
            // float برمی‌گردونه پس این باگ همون‌جا بی‌اثره، ولی فرمول پرتابل‌تر
            // هم ضرری نداره.
            'sale'   => $query->orderByRaw(
                'CASE WHEN compare_price > price THEN (compare_price - price) * 1.0 / compare_price ELSE 0 END ' . strtoupper($order)
            ),
            default  => $query->orderBy('published_at', $order),
        };

        // عیناً همون الگوی دفاعیِ BarMiniCart — ماژول Shop ممکنه فعال نباشه
        // (route ثبت نشده)؛ اینجا لینک '#' می‌گیره، نه throw یک ۵۰۰.
        $hasShowRoute = \Illuminate\Support\Facades\Route::has('shop.show');

        return $query->limit($count)->get()->map(fn (Product $product) => [
            'id'    => $product->id,
            'title' => $product->title,
            'image' => $product->main_image_url,
            'price' => $product->formatted_price,
            'url'   => $hasShowRoute ? route('shop.show', $product->slug) : '#',
        ]);
    }
}
