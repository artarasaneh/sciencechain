<?php

namespace Modules\Shop\Services;

use Illuminate\Support\Facades\Auth;
use Modules\Shop\Models\Cart;
use Modules\Shop\Models\Coupon;
use Modules\Shop\Models\CouponUsage;

class CouponService
{
    /**
     * اعتبارسنجی کامل کد تخفیف
     *
     * @throws \RuntimeException پیام فارسی برای نمایش به کاربر
     */
    public function validate(string $code, Cart $cart): Coupon
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon) {
            throw new \RuntimeException('کد تخفیف معتبر نیست.');
        }

        if (! $coupon->is_active) {
            throw new \RuntimeException('این کد تخفیف فعال نیست.');
        }

        if (! $coupon->isStarted()) {
            throw new \RuntimeException('این کد تخفیف هنوز فعال نشده است.');
        }

        if ($coupon->isExpired()) {
            throw new \RuntimeException('این کد تخفیف منقضی شده است.');
        }

        if ($coupon->hasReachedMaxUses()) {
            throw new \RuntimeException('ظرفیت استفاده از این کد تخفیف پر شده است.');
        }

        // بررسی حداقل مبلغ سفارش
        $subtotal = $cart->subtotal();
        if ($coupon->min_order_amount > 0 && $subtotal < $coupon->min_order_amount) {
            throw new \RuntimeException(
                'حداقل مبلغ سفارش برای استفاده از این کد تخفیف ' .
                \App\Support\Price::number($coupon->min_order_amount) . ' تومان است.'
            );
        }

        // بررسی محدودیت کاربر
        if (Auth::check()) {
            $userId = Auth::id();

            // کوپن مخصوص کاربران خاص
            if (! empty($coupon->user_ids) && ! in_array($userId, $coupon->user_ids)) {
                throw new \RuntimeException('این کد تخفیف برای حساب کاربری شما قابل استفاده نیست.');
            }

            // محدودیت تعداد استفاده هر کاربر
            if ($coupon->max_uses_per_user) {
                $userUsage = CouponUsage::where('coupon_id', $coupon->id)
                    ->where('user_id', $userId)
                    ->count();

                if ($userUsage >= $coupon->max_uses_per_user) {
                    throw new \RuntimeException('شما قبلاً از این کد تخفیف استفاده کرده‌اید.');
                }
            }
        }

        // بررسی محدودیت محصول
        if (! empty($coupon->product_ids)) {
            $cartProductIds = $cart->items->pluck('product_id')->toArray();
            $intersection   = array_intersect($coupon->product_ids, $cartProductIds);

            if (empty($intersection)) {
                throw new \RuntimeException('این کد تخفیف برای محصولات موجود در سبد شما قابل اعمال نیست.');
            }
        }

        // بررسی محدودیت دسته‌بندی
        if (! empty($coupon->category_ids)) {
            $cartProductIds   = $cart->items->pluck('product_id')->toArray();
            $matchedByCategory = \Modules\Shop\Models\Product::whereIn('id', $cartProductIds)
                ->whereHas('categories', fn ($q) => $q->whereIn('product_categories.id', $coupon->category_ids))
                ->exists();

            if (! $matchedByCategory) {
                throw new \RuntimeException('این کد تخفیف برای دسته‌بندی‌های موجود در سبد شما قابل اعمال نیست.');
            }
        }

        return $coupon;
    }

    /**
     * ثبت استفاده از کوپن پس از تکمیل سفارش
     */
    public function recordUsage(Coupon $coupon, int $userId, int $orderId, int $discountAmount): void
    {
        CouponUsage::create([
            'coupon_id'       => $coupon->id,
            'user_id'         => $userId,
            'order_id'        => $orderId,
            'discount_amount' => $discountAmount,
            'used_at'         => now(),
        ]);

        $coupon->increment('uses_count');
    }

    /**
     * همه کوپن‌های فعال را برمی‌گرداند
     */
    public function getActiveCoupons(): \Illuminate\Database\Eloquent\Collection
    {
        return Coupon::active()->latest()->get();
    }
}
