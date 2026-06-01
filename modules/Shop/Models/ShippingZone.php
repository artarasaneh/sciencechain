<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = ['name', 'countries', 'provinces', 'cities', 'is_active'];

    protected $casts = [
        'countries'  => 'array',
        'provinces'  => 'array',
        'cities'     => 'array',
        'is_active'  => 'boolean',
    ];

    /** @return HasMany<ShippingMethod> */
    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class, 'zone_id')->orderBy('order');
    }

    /** @param Builder<ShippingZone> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * بررسی می‌کند آیا آدرس داده‌شده در این منطقه قرار دارد
     */
    public function matchesAddress(string $country, string $province = '', string $city = ''): bool
    {
        // منطقه جهانی — بدون محدودیت
        if (empty($this->countries) && empty($this->provinces) && empty($this->cities)) {
            return true;
        }

        if (! empty($this->countries) && ! in_array($country, $this->countries, true)) {
            return false;
        }

        if (! empty($this->provinces) && $province && ! in_array($province, $this->provinces, true)) {
            return false;
        }

        if (! empty($this->cities) && $city && ! in_array($city, $this->cities, true)) {
            return false;
        }

        return true;
    }
}
