<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Modules\Shop\Models\Product;

/**
 * ابزارک «فیلتر محصولات بر اساس قیمت» — دقیقاً همون مفهوم ویجت Filter
 * Products by Price خودِ ووکامرس. فرم تعیین بازه‌ی قیمت (کمینه/بیشینه)
 * که به `route('shop.index', ['price_min'=>..., 'price_max'=>...])`
 * سابمیت می‌شه (با حفظ بقیه‌ی پارامترهای فیلتر فعلی). فیلتر واقعی سمت
 * `ShopController::index()` اعمال می‌شه — بدون کوئری موازی.
 *
 * تفسیر گزارش‌شده، نه حدس: ووکامرس پیش‌فرض یک اسلایدر گرافیکی
 * (noUiSlider) نشون می‌ده، ولی پوشه‌ی vendor تمِ فعالِ این پروژه
 * (bootstrap-classic) فاقد کتابخانه‌ی اسلایدره (فقط تمِ default-shop
 * داره — مستندشده در CLAUDE.md، باگ‌های باز #۳؛ اضافه‌کردنش خارج از
 * scope همین ابزارکه). به‌جای یک اسلایدر جعلی/شکسته، همون شکل واقعیِ
 * fallback خودِ ووکامرس (و دقیقاً همون چیزی که ماژول Aggregator این
 * پروژه برای مفهوم مشابه از قبل داره — فرم min/max با همین نام
 * پارامترها، `price_min`/`price_max`) استفاده شد: دو ورودی عددی
 * کمینه/بیشینه + دکمه‌ی اعمال.
 *
 * Honest Gap (RULES.md ۴.۵): اگه هیچ محصول منتشرشده‌ای وجود نداشته
 * باشه (کمینه/بیشینه‌ی واقعی قابل‌محاسبه نیست)، این ابزارک کاملاً خالی
 * رندر می‌شه، نه یک فرم با بازه‌ی حدسی.
 */
class WidgetProductPriceFilter
{
    /**
     * @return array{min:int, max:int, currentMin:?int, currentMax:?int, active:bool, formUrl:string, hiddenParams:array<string,mixed>, clearUrl:string}|null
     */
    public static function build(): ?array
    {
        $realMin = Product::where('status', 'published')->whereNotNull('published_at')->min('price');
        $realMax = Product::where('status', 'published')->whereNotNull('published_at')->max('price');

        if ($realMin === null || $realMax === null) {
            return null;
        }

        $currentMin = request()->filled('price_min') ? (int) request()->query('price_min') : null;
        $currentMax = request()->filled('price_max') ? (int) request()->query('price_max') : null;
        $hasRoute = Route::has('shop.index');

        return [
            'min'          => (int) $realMin,
            'max'          => (int) $realMax,
            'currentMin'   => $currentMin,
            'currentMax'   => $currentMax,
            'active'       => $currentMin !== null || $currentMax !== null,
            'formUrl'      => $hasRoute ? route('shop.index') : '#',
            'hiddenParams' => request()->except('price_min', 'price_max', 'page'),
            'clearUrl'     => $hasRoute ? route('shop.index', request()->except('price_min', 'price_max', 'page')) : '#',
        ];
    }
}
