<?php

namespace Modules\Academy\Support;

/**
 * نمایش قیمت دوره با واحد واقعی فروشگاه (`Modules\Shop\Support\Currency::label()`)، نه «تومان» ثابت.
 */
final class CoursePrice
{
    /**
     * «۱۵۰,۰۰۰ تومان» (ارقام همان number_format کارت‌های فروشگاه).
     *
     * @param  int|float|string  $amount
     * @return string
     */
    public static function format(int|float|string $amount): string
    {
        $label = class_exists(\Modules\Shop\Support\Currency::class) ? \Modules\Shop\Support\Currency::label() : 'تومان';

        return number_format((float) $amount) . ' ' . $label;
    }
}
