<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $fillable = [
        'name', 'code', 'manager_name', 'phone',
        'address', 'province', 'city', 'postal_code',
        'is_default', 'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
    ];

    /** @return HasMany<StockMovement> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->orderByDesc('id');
    }

    /** @return HasMany<StockAlert> */
    public function stockAlerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }

    /** @param Builder<Warehouse> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * تنظیم به‌عنوان انبار پیش‌فرض — تنها یک انبار default می‌تواند باشد
     */
    public function makeDefault(): void
    {
        static::query()->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    /** موجودی فعلی یک محصول/تنوع در این انبار */
    public function currentStock(int $productId, ?int $variationId = null): int
    {
        return (int) $this->stockMovements()
            ->where('product_id', $productId)
            ->where('variation_id', $variationId)
            ->latest('id')
            ->value('quantity_after');
    }
}
