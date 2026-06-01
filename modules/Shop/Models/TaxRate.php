<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRate extends Model
{
    protected $fillable = [
        'tax_class_id', 'name', 'rate',
        'country', 'province', 'city',
        'is_compound', 'priority', 'is_active',
    ];

    protected $casts = [
        'rate'        => 'float',
        'is_compound' => 'boolean',
        'priority'    => 'integer',
        'is_active'   => 'boolean',
    ];

    /** @return BelongsTo<TaxClass, $this> */
    public function taxClass(): BelongsTo
    {
        return $this->belongsTo(TaxClass::class);
    }

    /** @param Builder<TaxRate> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('priority');
    }

    /**
     * بررسی می‌کند آیا این نرخ برای آدرس داده‌شده اعمال می‌شود
     */
    public function appliesToAddress(string $country, string $province = '', string $city = ''): bool
    {
        if ($this->country && $this->country !== $country) {
            return false;
        }

        if ($this->province && $this->province !== $province) {
            return false;
        }

        if ($this->city && $this->city !== $city) {
            return false;
        }

        return true;
    }
}
