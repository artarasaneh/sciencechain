<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductAttribute extends Model
{
    protected $fillable = ['name', 'slug', 'type', 'is_filterable', 'order_column'];

    protected $casts = ['is_filterable' => 'boolean'];

    /** @return HasMany<ProductAttributeValue> */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id')->orderBy('order_column');
    }
}
