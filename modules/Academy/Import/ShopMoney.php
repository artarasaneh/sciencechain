<?php

namespace Modules\Academy\Import;

use Modules\Shop\Support\Currency;
use RuntimeException;

/**
 * مبلغ مبدأ ⇐ عدد صحیح به واحد فروشگاه این سایت (`Currency::code()`) — ۲۰۲۶-۱۲-۰۷.
 *
 * Rocket LMS همیشه ریال است؛ ووکامرس فارسی واحد هر سفارش را جدا نگه می‌دارد (`IRT` تومان، `IRR`
 * ریال، `IRHT` هزار تومان، `IRHR` هزار ریال) و یک فروشگاه وسط کار عوضش کرده است. واحد ناشناخته
 * خطا می‌دهد، چون حدس زدنش یعنی مبلغ ده برابر یا یک‌دهم.
 */
final class ShopMoney
{
    /** @var array<string, int> واحد مبدأ ⇐ ضریب ریال */
    private const RIALS_PER_UNIT = [
        'IRR'  => 1,
        'IRT'  => 10,
        'IRHR' => 1000,
        'IRHT' => 10000,
    ];

    /**
     * @param  float|int|string  $amount
     * @param  string  $unit  واحد مبدأ
     * @return int
     *
     * @throws RuntimeException واحد مبدأ یا واحد فروشگاه ناشناخته
     */
    public static function convert(float|int|string $amount, string $unit): int
    {
        $unit = strtoupper(trim($unit));
        if (! isset(self::RIALS_PER_UNIT[$unit])) {
            throw new RuntimeException("واحد مبلغ مبدأ «{$unit}» شناخته نیست.");
        }

        $rials = (float) $amount * self::RIALS_PER_UNIT[$unit];

        return match (Currency::code()) {
            Currency::TOMAN => (int) round($rials / 10),
            Currency::RIAL  => (int) round($rials),
            default         => throw new RuntimeException('واحد فروشگاه «' . Currency::code() . '» است؛ مبلغ ریالی مبدأ تبدیل‌شدنی نیست.'),
        };
    }
}
