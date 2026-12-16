<?php

namespace App\Support;

/**
 * نمایش مبلغ در سایت: تنها جایی که شکل رقم‌ها و جداکننده‌ی هزارگان قیمت را تعیین می‌کند.
 *
 * ۲۰۲۶-۱۲-۰۸ (تصمیم کاربر: «ارقام فارسی در همه‌ی فروشگاه»): ارقام فارسی با جداکننده‌ی «٬» (U+066C)، یکدست با
 * امتیاز، تعداد و تاریخ‌های سایت؛ فقط وقتی زبان برنامه فارسی است (نصب انگلیسی همان 1,850,000).
 * رقم لاتین وسط متن فارسی ناتمام دیده می‌شد و بازه‌ی «690,000 – 730,000» در متن راست‌به‌چپ
 * برعکس خوانده می‌شد. هم‌ارز JS: تابع money() در public/js/artmentor/product.js.
 * پنل مدیریت عمداً از این کلاس استفاده نمی‌کند (عدد لاتین برای ورود و مقایسه‌ی داده راحت‌تر است).
 */
final class Price
{
    /**
     * عدد صحیح با ارقام فارسی و جداکننده‌ی هزارگان «٬»، بدون واحد.
     *
     * @param  int|float|string|null  $amount
     * @return string
     */
    public static function number($amount): string
    {
        // زبان غیرفارسی (مثلاً ایمیل یا نصب انگلیسی) ⇒ همان رقم لاتین با «,»
        if (! str_starts_with((string) app()->getLocale(), 'fa')) {
            return number_format((float) $amount);
        }

        return JalaliDate::faDigits(number_format((float) $amount, 0, '.', '٬'));
    }

    /**
     * مبلغ با واحد پول فروشگاه، مثل «۱٬۸۵۰٬۰۰۰ تومان».
     *
     * @param  int|float|string|null  $amount
     * @return string
     */
    public static function format($amount): string
    {
        return self::number($amount) . ' ' . self::currency();
    }

    /**
     * نام واحد پول فروشگاه؛ بدون ماژول فروشگاه «تومان».
     *
     * @return string
     */
    public static function currency(): string
    {
        return class_exists(\Modules\Shop\Support\Currency::class) ? \Modules\Shop\Support\Currency::label() : 'تومان';
    }
}
