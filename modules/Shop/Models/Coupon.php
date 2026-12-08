<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'title', 'type', 'value', 'min_order_amount', 'max_discount_amount',
        'max_uses', 'uses_count', 'max_uses_per_user',
        'product_ids', 'category_ids', 'user_ids',
        'starts_at', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'value'               => 'integer',
        'min_order_amount'    => 'integer',
        'max_discount_amount' => 'integer',
        'uses_count'          => 'integer',
        'product_ids'         => 'array',
        'category_ids'        => 'array',
        'user_ids'            => 'array',
        'is_active'           => 'boolean',
        'starts_at'           => 'datetime',
        'expires_at'          => 'datetime',
    ];

    /** @return HasMany<CouponUsage> */
    public function usages(): HasMany
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isStarted(): bool
    {
        return ! $this->starts_at || $this->starts_at->isPast();
    }

    public function hasReachedMaxUses(): bool
    {
        return $this->max_uses && $this->uses_count >= $this->max_uses;
    }

    /**
     * آیا کوپن به محصول یا دسته‌ی خاصی محدود است؟ (۲۰۲۶-۱۲-۰۸)
     *
     * @return bool
     */
    public function isRestricted(): bool
    {
        return ! empty($this->product_ids) || ! empty($this->category_ids);
    }

    /**
     * از این محصولات، کدام‌ها تخفیف این کوپن را می‌گیرند (۲۰۲۶-۱۲-۰۸).
     *
     * کوپن بی‌محدودیت ⇐ همه. کوپن محدود ⇐ محصولی که در `product_ids` است یا مستقیم در یکی از دسته‌های
     * `category_ids` (یکی کافی است، مثل ووکامرس). با همین قاعده هر کوپنی که `CouponService::validate()` بپذیرد
     * دست‌کم یک قلم مشمول دارد، چون آن تابع وقتی هر دو محدودیت پر است هر دو را جدا می‌سنجد. زیردسته حساب
     * نمی‌شود (در ووکامرس می‌شود)، چون `validate()` هم فقط دسته‌ی مستقیم را می‌بیند و پذیرفتن و تخفیف باید یک
     * تعریف داشته باشند.
     *
     * @param  array<int, int|string|null>  $productIds
     * @return array<int, int>
     */
    public function eligibleProductIds(array $productIds): array
    {
        $productIds = array_values(array_unique(array_map('intval', array_filter($productIds))));
        if (! $this->isRestricted() || $productIds === []) {
            return $productIds;
        }

        $eligible = array_intersect($productIds, array_map('intval', $this->product_ids ?? []));
        if (! empty($this->category_ids)) {
            $byCategory = Product::query()->whereIn('id', $productIds)
                ->whereHas('categories', fn (Builder $q) => $q->whereIn('product_categories.id', $this->category_ids))
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            $eligible = array_merge($eligible, $byCategory);
        }

        return array_values(array_unique($eligible));
    }

    /**
     * محاسبه مبلغ تخفیف برای یک مبلغ سبد
     *
     * کوپن محدود به محصول یا دسته باید جمع همان اقلام را بگیرد (`Cart::couponSubtotal()`)، نه کل سبد.
     */
    public function calculateDiscount(int $subtotal): int
    {
        if ($this->type === 'free_shipping') {
            return 0;
        }

        if ($this->type === 'percent') {
            $discount = (int) round($subtotal * $this->value / 100);
            if ($this->max_discount_amount) {
                $discount = min($discount, $this->max_discount_amount);
            }
            return $discount;
        }

        // fixed
        return min($this->value, $subtotal);
    }
}
