<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxClass extends Model
{
    protected $fillable = ['name', 'description'];

    /** @return HasMany<TaxRate> */
    public function rates(): HasMany
    {
        return $this->hasMany(TaxRate::class)->orderBy('priority');
    }

    /** @return HasMany<Product> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
