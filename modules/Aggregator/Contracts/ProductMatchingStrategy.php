<?php

namespace Modules\Aggregator\Contracts;

use Illuminate\Support\Collection;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * قرارداد استراتژی تطبیق محصول بین فروشندگان — پیاده‌سازی فعلی متن‌محور ساده
 * است (SimpleTextMatchingStrategy)؛ جایگزینی با یک استراتژی مبتنی بر AI در
 * آینده فقط با تغییر config('aggregator.matching_strategy') انجام می‌شود،
 * بدون نیاز به تغییر کنترلر/UI.
 */
interface ProductMatchingStrategy
{
    /**
     * کاندیدهای احتمالی canonical product برای این raw product را برمی‌گرداند،
     * مرتب‌شده نزولی بر اساس امتیاز اطمینان (confidence).
     *
     * @return Collection<int, array{canonical: \Modules\Aggregator\Models\AggCanonicalProduct, confidence: int}>
     */
    public function suggest(AggRawProduct $product): Collection;
}
