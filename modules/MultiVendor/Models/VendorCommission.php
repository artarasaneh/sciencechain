<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;

class VendorCommission extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_CLEARED  = 'cleared';
    public const STATUS_PAID     = 'paid';
    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'order_id', 'order_item_id', 'vendor_id', 'product_id',
        'gross_amount', 'commission_rate', 'commission_amount', 'net_amount',
        'status', 'cleared_at', 'paid_at',
    ];

    protected $casts = [
        'commission_rate' => 'decimal:2',
        'cleared_at'      => 'datetime',
        'paid_at'         => 'datetime',
    ];

    /** @return BelongsTo<Vendor, $this> */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @param Builder<self> $q */
    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_PENDING);
    }

    /** @param Builder<self> $q */
    public function scopeCleared(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_CLEARED);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING  => 'در انتظار',
            self::STATUS_CLEARED  => 'آزاد شده',
            self::STATUS_PAID     => 'پرداخت شده',
            self::STATUS_REFUNDED => 'مرجوع شده',
            default               => $this->status,
        };
    }
}
