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
     * محاسبه مبلغ تخفیف برای یک مبلغ سبد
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
