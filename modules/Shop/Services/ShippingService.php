<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Collection;
use Modules\Shop\Models\Address;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\ShippingMethod;
use Modules\Shop\Models\ShippingZone;

class ShippingService
{
    /**
     * روش‌های ارسال موجود برای سبد و آدرس مشخص را برمی‌گرداند
     *
     * @return Collection<int, ShippingMethod>
     */
    public function getAvailableMethods(Cart $cart, Address $address): Collection
    {
        $subtotal = $cart->subtotal();
        $weight   = $this->cartWeight($cart);

        return ShippingZone::active()
            ->with(['methods' => fn ($q) => $q->active()])
            ->get()
            ->filter(fn (ShippingZone $zone) => $zone->matchesAddress(
                'IR',
                $address->province ?? '',
                $address->city ?? ''
            ))
            ->flatMap(fn (ShippingZone $zone) => $zone->methods)
            ->filter(fn (ShippingMethod $method) => $this->methodIsEligible($method, $subtotal, $weight))
            ->values();
    }

    /**
     * هزینه ارسال یک روش خاص را برای سبد محاسبه می‌کند
     */
    public function calculateCost(ShippingMethod $method, Cart $cart): int
    {
        $subtotal = $cart->subtotal();

        // ارسال رایگان بر اساس آستانه تعریف‌شده
        if ($method->free_shipping_threshold && $subtotal >= $method->free_shipping_threshold) {
            return 0;
        }

        return match ($method->type) {
            ShippingMethod::TYPE_FREE       => 0,
            ShippingMethod::TYPE_FLAT       => $method->cost,
            ShippingMethod::TYPE_WEIGHT     => $this->calculateWeightBasedCost($method, $cart),
            ShippingMethod::TYPE_CART_TOTAL => $this->calculateCartTotalBasedCost($method, $subtotal),
            default                         => $method->cost,
        };
    }

    /**
     * بررسی واجد شرایط بودن روش ارسال
     */
    private function methodIsEligible(ShippingMethod $method, int $subtotal, float $weight): bool
    {
        if ($method->min_order && $subtotal < $method->min_order) {
            return false;
        }

        if ($method->max_order && $subtotal > $method->max_order) {
            return false;
        }

        if ($method->min_weight && $weight < $method->min_weight) {
            return false;
        }

        if ($method->max_weight && $weight > $method->max_weight) {
            return false;
        }

        return true;
    }

    /**
     * هزینه بر اساس وزن — هزینه ثابت + هزینه هر کیلوگرم اضافه
     */
    private function calculateWeightBasedCost(ShippingMethod $method, Cart $cart): int
    {
        $weight = $this->cartWeight($cart);

        // هزینه پایه + ۱۰۰۰ تومان به ازای هر ۱۰۰ گرم مازاد
        $base  = $method->cost;
        $extra = $weight > 1.0 ? (int) (($weight - 1.0) * 10 * 1000) : 0;

        return $base + $extra;
    }

    /**
     * هزینه بر اساس مبلغ سبد — تخفیف پلکانی
     */
    private function calculateCartTotalBasedCost(ShippingMethod $method, int $subtotal): int
    {
        if ($method->free_shipping_threshold && $subtotal >= $method->free_shipping_threshold) {
            return 0;
        }

        // کاهش ۵٪ هزینه به ازای هر ۱۰۰,۰۰۰ تومان مبلغ سبد
        $discount = (int) (floor($subtotal / 100000) * $method->cost * 0.05);

        return max(0, $method->cost - $discount);
    }

    /**
     * وزن کل سبد (کیلوگرم)
     */
    private function cartWeight(Cart $cart): float
    {
        $cart->loadMissing('items.product');

        return $cart->items->sum(function ($item) {
            $weight = $item->product?->weight ?? 0.1;
            return $weight * $item->quantity;
        });
    }
}
