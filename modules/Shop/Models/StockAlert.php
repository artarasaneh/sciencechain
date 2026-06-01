<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAlert extends Model
{
    protected $fillable = [
        'product_id', 'variation_id', 'warehouse_id',
        'threshold', 'current_stock', 'alert_type', 'notified_at',
    ];

    protected $casts = [
        'threshold'     => 'integer',
        'current_stock' => 'integer',
        'notified_at'   => 'datetime',
    ];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariation, $this> */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class);
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @param Builder<StockAlert> $query */
    public function scopeUnnotified(Builder $query): Builder
    {
        return $query->whereNull('notified_at')
            ->orWhere('notified_at', '<', now()->subHours(24));
    }

    /** آیا نیاز به اطلاع‌رسانی دارد (هر ۲۴ ساعت یک بار) */
    public function needsNotification(): bool
    {
        return is_null($this->notified_at)
            || $this->notified_at->lt(now()->subHours(24));
    }
}
