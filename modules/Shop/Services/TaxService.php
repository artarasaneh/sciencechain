<?php

namespace Modules\Shop\Services;

use Modules\Shop\Models\Address;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\TaxRate;

class TaxService
{
    /**
     * محاسبه مالیات کل سبد خرید بر اساس آدرس مشتری
     *
     * @return array{amount: int, breakdown: array<int, array{name: string, rate: float, amount: int}>}
     */
    public function calculateForCart(Cart $cart, Address $address): array
    {
        $cart->loadMissing('items.product.taxClass.rates');

        $breakdown = [];
        $total     = 0;

        foreach ($cart->items as $item) {
            $taxClass = $item->product?->taxClass;

            if (! $taxClass) {
                continue;
            }

            $itemSubtotal  = $item->price * $item->quantity;
            $itemTax       = $this->calculateForAmount($itemSubtotal, $taxClass->id, $address);
            $total        += $itemTax['amount'];

            foreach ($itemTax['breakdown'] as $entry) {
                $key = $entry['name'];
                if (isset($breakdown[$key])) {
                    $breakdown[$key]['amount'] += $entry['amount'];
                } else {
                    $breakdown[$key] = $entry;
                }
            }
        }

        return ['amount' => $total, 'breakdown' => array_values($breakdown)];
    }

    /**
     * محاسبه مالیات یک مبلغ مشخص برای یک کلاس مالیاتی و آدرس
     *
     * @return array{amount: int, breakdown: array<int, array{name: string, rate: float, amount: int}>}
     */
    public function calculateForAmount(int $amount, int $taxClassId, Address $address): array
    {
        $rates = TaxRate::where('tax_class_id', $taxClassId)
            ->active()
            ->get()
            ->filter(fn (TaxRate $rate) => $rate->appliesToAddress(
                'IR',
                $address->province ?? '',
                $address->city ?? ''
            ));

        $breakdown    = [];
        $taxableBase  = $amount;
        $totalTax     = 0;

        foreach ($rates as $rate) {
            // مالیات مرکب: بر روی مبلغ + مالیات‌های قبلی اعمال می‌شود
            $base    = $rate->is_compound ? ($amount + $totalTax) : $taxableBase;
            $taxAmt  = (int) round($base * ($rate->rate / 100));

            $totalTax   += $taxAmt;
            $breakdown[] = [
                'name'   => $rate->name,
                'rate'   => $rate->rate,
                'amount' => $taxAmt,
            ];
        }

        return ['amount' => $totalTax, 'breakdown' => $breakdown];
    }

    /**
     * محاسبه مالیات یک مبلغ با درصد مستقیم (بدون نیاز به TaxClass)
     */
    public function calculateSimple(int $amount, float $ratePercent): int
    {
        return (int) round($amount * ($ratePercent / 100));
    }

    /**
     * استخراج مالیات از مبلغ شامل مالیات (back-calculation)
     */
    public function extractFromIncluded(int $totalWithTax, float $ratePercent): int
    {
        return (int) round($totalWithTax - ($totalWithTax / (1 + $ratePercent / 100)));
    }
}
