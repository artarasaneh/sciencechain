<?php

namespace Modules\Academy\Support;

/**
 * نمایش قیمت دوره با واحد واقعی فروشگاه (`Modules\Shop\Support\Currency::label()`)، نه «تومان» ثابت.
 */
final class CoursePrice
{
    /**
     * «۱۵۰٬۰۰۰ تومان» — همان App\Support\Price کارت‌های فروشگاه (ارقام فارسی از ۲۰۲۶-۱۲-۰۸).
     *
     * @param  int|float|string  $amount
     * @return string
     */
    public static function format(int|float|string $amount): string
    {
        return \App\Support\Price::format($amount);
    }
}
