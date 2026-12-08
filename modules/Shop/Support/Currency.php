<?php

namespace Modules\Shop\Support;

use InvalidArgumentException;

/**
 * واحد پول فروشگاه: تنها جایی که معلوم می‌کند یک مبلغ تومان است یا ریال.
 *
 * مبلغ‌ها (قیمت محصول، سبد، سفارش، پرداخت) بدون واحد ذخیره می‌شوند و واحدشان فقط
 * از `config('shop.currency')` معلوم است. تا ۲۰۲۶-۱۲-۰۷ پیش‌فرض آن `IRR` بود، درحالی‌که
 * فرم محصول «قیمت فروش (تومان)» می‌گفت و ویترین «تومان» نشان می‌داد؛ یعنی عددها تومان
 * بودند و برچسبشان ریال. درگاهی که ریال می‌خواهد (بله) باید از همین کلاس تبدیل کند،
 * نه با ضریب ثابت خودش.
 */
final class Currency
{
    /** تومان: یک دهم ریال */
    public const TOMAN = 'IRT';

    /** ریال */
    public const RIAL = 'IRR';

    /**
     * کد واحد فعلی فروشگاه، با حروف بزرگ.
     */
    public static function code(): string
    {
        return strtoupper(trim((string) (config('shop.currency') ?? self::TOMAN)));
    }

    /**
     * یک مبلغ فروشگاه به ریالِ صحیح.
     *
     * @throws InvalidArgumentException وقتی واحد فروشگاه نه تومان است نه ریال
     */
    public static function toRials(int|float|string $amount): int
    {
        $amount = (int) round((float) $amount);

        return match (self::code()) {
            self::TOMAN => $amount * 10,
            self::RIAL  => $amount,
            default     => throw new InvalidArgumentException('واحد پول فروشگاه (' . self::code() . ') به ریال تبدیل‌شدنی نیست.'),
        };
    }

    /**
     * نام واحد برای نمایش، به زبان فعلی؛ برای واحد ناشناخته خودِ کد.
     */
    public static function label(): string
    {
        $key   = 'shop::mail.currency_' . strtolower(self::code());
        $label = __($key);

        return $label === $key ? self::code() : $label;
    }
}
