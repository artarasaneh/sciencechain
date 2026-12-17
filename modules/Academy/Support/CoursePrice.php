<?php

namespace Modules\Academy\Support;

use App\Support\Price;

final class CoursePrice
{
    /** واحد قیمت در آکادمی. */
    public static function currency(): string
    {
        return config('academy-commerce.currency') === 'IRR' ? 'IRR' : 'IRT';
    }

    /** نمایش قیمت دوره یا مبلغ ثبت‌شده‌ی سفارش. */
    public static function format(int|float|string $amount, ?string $currency = null): string
    {
        return Price::number($amount).' '.(($currency ?? self::currency()) === 'IRR' ? 'ریال' : 'تومان');
    }

    /** مبلغ ریالی برای داده‌ی ساختاریافته. */
    public static function rials(int $amount): int
    {
        return self::currency() === 'IRR' ? $amount : $amount * 10;
    }
}
