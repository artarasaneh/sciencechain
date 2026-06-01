<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingMethod extends Model
{
    protected $fillable = [
        'zone_id', 'name', 'description', 'carrier', 'type',
        'cost', 'free_shipping_threshold',
        'min_weight', 'max_weight', 'min_order', 'max_order',
        'estimated_days_min', 'estimated_days_max',
        'is_active', 'order',
    ];

    protected $casts = [
        'cost'                     => 'integer',
        'free_shipping_threshold'  => 'integer',
        'min_weight'               => 'float',
        'max_weight'               => 'float',
        'min_order'                => 'integer',
        'max_order'                => 'integer',
        'is_active'                => 'boolean',
        'order'                    => 'integer',
    ];

    public const TYPE_FLAT       = 'flat';
    public const TYPE_WEIGHT     = 'weight';
    public const TYPE_CART_TOTAL = 'cart_total';
    public const TYPE_FREE       = 'free';

    /** @return BelongsTo<ShippingZone, $this> */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'zone_id');
    }

    /** @param Builder<ShippingMethod> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('order');
    }

    /** برچسب فارسی نوع */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_FLAT       => 'هزینه ثابت',
            self::TYPE_WEIGHT     => 'بر اساس وزن',
            self::TYPE_CART_TOTAL => 'بر اساس مبلغ سبد',
            self::TYPE_FREE       => 'ارسال رایگان',
            default               => $this->type,
        };
    }

    /** متن زمان تحویل تخمینی */
    public function estimatedDeliveryText(): string
    {
        if ($this->estimated_days_min === $this->estimated_days_max) {
            return "{$this->estimated_days_min} روز کاری";
        }

        return "{$this->estimated_days_min}–{$this->estimated_days_max} روز کاری";
    }
}
